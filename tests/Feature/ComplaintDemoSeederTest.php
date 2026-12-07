<?php

namespace Tests\Feature;

use App\Livewire\ComplaintWorkspace;
use App\Models\Complaint;
use App\Models\User;
use Database\Seeders\ComplaintDemoSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PopulationFamilyDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ComplaintDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_complaint_demo_seeder_populates_diverse_tickets_is_idempotent_and_renders_workspace(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(PopulationFamilyDemoSeeder::class);
        $this->seed(ComplaintDemoSeeder::class);

        $this->assertSame(12, Complaint::query()->count());
        $this->assertSame(0, Complaint::query()->whereNull('uid')->count());
        $this->assertSame(2, Complaint::query()->where('urgency', 'EMERGENCY')->count());
        $this->assertSame(1, Complaint::query()->where('confidentiality', 'CONFIDENTIAL')->count());
        $this->assertDatabaseHas('complaints', ['status' => 'CLOSED', 'ticket_number' => sprintf('PGD/73.12.02.2005/%d/000001', now()->year)]);
        $this->assertDatabaseHas('complaints', ['status' => 'DRAFT', 'ticket_number' => null]);

        $sequence = DB::table('complaint_number_sequences')
            ->where('year', (int) now()->year)
            ->value('current_number');
        $this->assertGreaterThanOrEqual(11, (int) $sequence);

        // Re-run to verify idempotency
        $this->seed(ComplaintDemoSeeder::class);
        $this->assertSame(12, Complaint::query()->count());

        $operator = User::query()->where('username', 'operator_desa')->firstOrFail();
        $this->actingAs($operator);

        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_dashboard'])
            ->assertSee('Dashboard Pengaduan')
            ->assertSee('Perbaikan Lampu Penerangan Jalan Poros Dusun Jampu');

        Livewire::test(ComplaintWorkspace::class, ['section' => 'complaint_list'])
            ->assertSee('Daftar Pengaduan')
            ->assertSee('Kebakaran Lahan Kering Dekat Kebun Warga Dusun Jampu');

        $citizen = User::query()->where('username', 'masyarakat')->firstOrFail();
        $this->actingAs($citizen);

        Livewire::test(ComplaintWorkspace::class, ['section' => 'citizen_complaints_mine'])
            ->assertSee('Pengaduan Saya')
            ->assertSee('Permohonan Informasi Jadwal Pendaftaran Beasiswa Anak Desa');
    }
}
