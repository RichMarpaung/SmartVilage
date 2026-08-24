<?php

namespace Tests\Feature;

use App\Actions\RecordUserActivity;
use App\Actions\RequestPopulationReportExport;
use App\Jobs\GeneratePopulationReportExport;
use App\Models\ReportExport;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class QueuedReportExportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_queued_xlsx_export_is_private_complete_and_keeps_identifiers_as_text(): void
    {
        $user = $this->activateOperator();
        $export = app(RequestPopulationReportExport::class)->handle($user, [
            'type' => 'RESIDENTS', 'start' => '2026-01-01', 'end' => '2026-08-08', 'search' => '',
        ], 'xlsx')->fresh();

        $this->assertSame('COMPLETED', $export->status);
        $this->assertSame('operator_desa', $export->active_role_code);
        $this->assertGreaterThan(0, $export->row_count);
        Storage::disk('local')->assertExists($export->path);
        $sheet = IOFactory::load(Storage::disk('local')->path($export->path))->getActiveSheet();
        $this->assertSame('Laporan Jumlah Penduduk', $sheet->getCell('B1')->getValue());
        $this->assertSame('s', $sheet->getCell('A7')->getDataType());
        $this->assertMatchesRegularExpression('/^\d{16}$/', $sheet->getCell('A7')->getValue());

        $this->get(route('report-exports.download', $export->uid))->assertOk();
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'REPORT_EXPORT_DOWNLOADED']);
    }

    public function test_worker_uses_the_role_selected_when_the_export_was_requested(): void
    {
        $user = $this->activateOperator();
        $export = app(RequestPopulationReportExport::class)->handle($user, [
            'type' => 'RESIDENTS', 'start' => '2026-01-01', 'end' => '2026-08-08', 'search' => '',
        ], 'csv')->fresh();

        session()->forget('smart_village_role_code');
        $export->forceFill(['status' => 'QUEUED', 'path' => null])->save();
        (new GeneratePopulationReportExport($export->id))->handle(app(RecordUserActivity::class));

        $this->assertSame('COMPLETED', $export->fresh()->status);
    }

    public function test_expired_or_foreign_export_cannot_be_downloaded(): void
    {
        $user = $this->activateOperator();
        $export = ReportExport::query()->create([
            'user_id' => $user->id, 'report_type' => 'POPULATION', 'format' => 'csv', 'filters' => [],
            'status' => 'COMPLETED', 'disk' => 'local', 'path' => 'exports/test.csv', 'original_name' => 'test.csv',
            'expires_at' => now()->subMinute(),
        ]);
        Storage::disk('local')->put($export->path, 'test');

        $this->get(route('report-exports.download', $export->uid))->assertNotFound();
    }

    private function activateOperator(): User
    {
        $user = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($user);
        session(['smart_village_role' => 'village', 'smart_village_role_code' => 'operator_desa', 'smart_village_user_id' => $user->id]);

        return $user;
    }
}
