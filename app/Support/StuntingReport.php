<?php

namespace App\Support;

use App\Actions\RecordUserActivity;
use App\Models\StuntingEnrollment;
use App\Models\StuntingIntervention;
use App\Models\StuntingRecord;
use App\Models\StuntingReportSnapshot;
use App\Models\StuntingVisit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class StuntingReport
{
    public function filters(array $input): array
    {
        $d = validator($input, [
            'start' => 'required|date_format:Y-m-d', 'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start', 'before_or_equal:'.LocalTime::now()->toDateString()],
            'village_id' => 'nullable|integer', 'posyandu_id' => 'nullable|integer', 'hamlet_id' => 'nullable|integer', 'detail' => 'nullable|boolean',
        ])->validate();
        abort_if(CarbonImmutable::parse($d['start'])->diffInDays(CarbonImmutable::parse($d['end'])) > 366, 422, 'Periode maksimal 367 hari.');

        return $d;
    }

    public function data(User $actor, array $input, bool $includeComparison = true): array
    {
        abort_unless($actor->hasPermission('stunting.view'), 403);
        $filters = $this->filters($input);
        $includeDetail = (bool) ($filters['detail'] ?? false);
        abort_if($includeDetail && ! $actor->hasPermission('stunting.individual'), 403);
        $scope = app(StuntingScope::class);
        $villages = $scope->villages($actor);
        if (! empty($filters['village_id'])) {
            $villages->whereKey($filters['village_id']);
            abort_unless((clone $villages)->exists(), 403);
        }
        $rows = [];
        $individualRows = [];
        $interventionRows = [];
        // Empty villages have no administrative cohort. Avoid scanning the entire
        // national reference catalogue for an unfiltered super-admin report.
        $villages->whereIn('villages.id', StuntingEnrollment::query()->select('village_id'));
        foreach ($villages->orderBy('name')->get() as $v) {
            $enrollments = $scope->apply($actor, StuntingEnrollment::query(), $actor->hasPermission('stunting.individual'))
                ->with('subject')->where('village_id', $v->id)->whereDate('starts_at', '<=', $filters['end'])
                ->when($includeDetail, fn ($q) => $q->with(['subject.resident', 'subject.birth', 'posyandu']))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $filters['end']))
                ->when($filters['posyandu_id'] ?? null, fn ($q, $id) => $q->where('posyandu_id', $id))
                ->when($filters['hamlet_id'] ?? null, fn ($q, $id) => $q->where('hamlet_id', $id))->get();
            $enrollments = $enrollments->filter(fn ($e) => $e->subject->kind === 'PREGNANCY'
                || $e->birth_date_snapshot->copy()->addYears(5)->gt($filters['end']));
            $children = $enrollments->filter(fn ($e) => $e->subject->kind === 'CHILD' && $e->birth_date_snapshot->copy()->addYears(5)->gt($filters['end']));
            $pregnancies = $enrollments->where('subject.kind', 'PREGNANCY');
            $records = StuntingRecord::whereIn('enrollment_id', $enrollments->pluck('id'))->whereBetween('recorded_at', [$filters['start'], $filters['end']])->whereDoesntHave('replacement')->orderByDesc('recorded_at')->orderByDesc('id')->get();
            $measured = $records->where('kind', 'MEASUREMENT')->whereIn('enrollment_id', $children->pluck('id'))->unique('enrollment_id');
            $valid = $records->where('kind', 'MEASUREMENT')->where('status', 'VALIDATED')->whereIn('enrollment_id', $children->pluck('id'))->unique('enrollment_id');
            $cases = $valid->filter(fn ($r) => in_array($r->payload['assessment']['classifications']['hfa'], ['STUNTED', 'SEVERELY_STUNTED'], true))->count();
            $plans = StuntingIntervention::whereIn('enrollment_id', $enrollments->pluck('id'))->whereDate('starts_at', '<=', $filters['end'])->get();
            $services = $records->where('kind', 'SERVICE')->where('status', 'VALIDATED');
            // A household may have several enrolled children/pregnancies. Its
            // most recent assessment wins, not the oldest positive sibling record.
            $risks = $records->where('kind', 'RISK')->where('status', 'VALIDATED')
                ->unique(fn ($r) => $enrollments->firstWhere('id', $r->enrollment_id)->family_card_id);
            if ($includeDetail) {
                foreach ($children->merge($pregnancies) as $e) {
                    $measurement = $valid->firstWhere('enrollment_id', $e->id);
                    $anc = $records->where('kind', 'ANC')->where('status', 'VALIDATED')->firstWhere('enrollment_id', $e->id);
                    $individualRows[] = ['uid' => $e->uid, 'name' => $e->subject->name(), 'kind' => $e->subject->kind === 'CHILD' ? 'Balita' : 'Ibu hamil',
                        'village' => $v->name, 'posyandu' => $e->posyandu->name, 'birth_date' => $e->birth_date_snapshot->toDateString(),
                        'measurement_date' => $measurement?->recorded_at->toDateString(), 'weight_kg' => $measurement?->payload['weight_kg'], 'height_cm' => $measurement?->payload['height_cm'],
                        'hfa_z' => isset($measurement?->payload['assessment']['z_scores']['hfa']) ? round($measurement->payload['assessment']['z_scores']['hfa'], 2) : null,
                        'classification' => StuntingCatalog::CLASSES[$measurement?->payload['assessment']['classifications']['hfa'] ?? 'UNAVAILABLE'],
                        'anc_date' => $anc?->recorded_at->toDateString(), 'gestational_weeks' => $anc?->payload['gestational_weeks'],
                        'planned_interventions' => $plans->where('enrollment_id', $e->id)->count(), 'service_events' => $services->where('enrollment_id', $e->id)->count()];
                }
                foreach ($plans as $plan) {
                    $e = $enrollments->firstWhere('id', $plan->enrollment_id);
                    $interventionRows[] = ['uid' => $plan->uid, 'name' => $e->subject->name(), 'village' => $v->name,
                        'category' => $plan->category === 'SPECIFIC' ? 'Spesifik' : 'Sensitif', 'service' => StuntingCatalog::SERVICES[$plan->service_code],
                        'start' => $plan->starts_at->toDateString(), 'due' => $plan->due_at->toDateString(), 'status' => StuntingCatalog::STATUSES[$plan->status]];
                }
            }
            $rows[] = [
                'village_id' => $v->id, 'village' => $v->name, 'children' => $children->count(), 'measured' => $measured->count(),
                'validated' => $valid->count(), 'stunted' => $cases, 'unmeasured' => $children->count() - $measured->count(),
                'coverage_percent' => $children->count() ? round(100 * $measured->count() / $children->count(), 2) : null,
                'case_percent' => $valid->count() ? round(100 * $cases / $valid->count(), 2) : null,
                'pregnancies' => $pregnancies->count(), 'anc_recipients' => $records->where('kind', 'ANC')->where('status', 'VALIDATED')->unique('enrollment_id')->count(),
                'risk_families' => $risks->filter(fn ($r) => ($r->payload['risk_summary'] ?? '') === 'FOLLOW_UP')->map(fn ($r) => $enrollments->firstWhere('id', $r->enrollment_id)->family_card_id)->unique()->count(),
                'planned_interventions' => $plans->count(), 'completed_interventions' => $plans->where('status', 'COMPLETED')->count(),
                'service_events' => $services->count(), 'service_recipients' => $services->unique('enrollment_id')->count(),
                'overdue_visits' => StuntingVisit::whereIn('enrollment_id', $enrollments->pluck('id'))->where('status', 'SCHEDULED')->whereDate('scheduled_at', '<', $filters['end'])->count(),
            ];
        }

        $comparison = null;
        if ($includeComparison) {
            $days = (int) CarbonImmutable::parse($filters['start'])->diffInDays(CarbonImmutable::parse($filters['end'])) + 1;
            $previousEnd = CarbonImmutable::parse($filters['start'])->subDay();
            $previous = $this->data($actor, [...$filters, 'detail' => false, 'start' => $previousEnd->subDays($days - 1)->toDateString(), 'end' => $previousEnd->toDateString()], false);
            $comparison = ['start' => $previous['filters']['start'], 'end' => $previous['filters']['end'], 'rows' => collect($rows)->map(function ($row) use ($previous) {
                $before = collect($previous['rows'])->firstWhere('village_id', $row['village_id']);
                $old = $before['case_percent'] ?? null;
                $new = $row['case_percent'];

                return ['village' => $row['village'], 'previous_percent' => $old, 'current_percent' => $new,
                    'difference_pp' => $old !== null && $new !== null ? round($new - $old, 2) : null];
            })->all()];
        }

        return ['filters' => $filters, 'generated_at' => LocalTime::now()->toIso8601String(), 'reference' => ChildGrowthCalculator::VERSION, 'comparison' => $comparison,
            'definition' => 'Sasaran aktif pada akhir periode; balita berusia <5 tahun. Anak diukur dihitung unik. Status gizi menggunakan hasil sah terakhir dalam periode; versi yang dikoreksi tidak dihitung. Persentase kasus = kasus pendek/sangat pendek ÷ anak dengan penilaian sah, bukan estimasi prevalensi populasi. Penyebut nol: belum ada data. Data dihitung pada waktu pembuatan, kecuali snapshot final.',
            'rows' => $rows, 'individual_rows' => $individualRows, 'intervention_rows' => $interventionRows];
    }

    public function access(User $actor): array
    {
        return ['role' => $actor->activeRoleCode(), 'scope_type' => $actor->scope_type, 'scope_id' => $actor->scope_id,
            'villages' => app(StuntingScope::class)->villages($actor)->orderBy('id')->pluck('id')->all(),
            'assignments' => app(StuntingScope::class)->assignments($actor)->orderBy('id')->pluck('id')->all()];
    }

    public function finalize(User $actor, array $filters, ?string $previousUid = null, ?string $reason = null): StuntingReportSnapshot
    {
        abort_unless($actor->hasPermission('stunting.finalize') && $actor->hasPermission('stunting.export'), 403);

        return DB::transaction(function () use ($actor, $filters, $previousUid, $reason) {
            $previous = $previousUid ? $this->snapshot($actor, $previousUid) : null;
            if ($previous) {
                validator(['revision_reason' => $reason], ['revision_reason' => 'required|string|max:2000'])->validate();
            }
            $data = $this->data($actor, $filters);
            $snapshot = StuntingReportSnapshot::create(['created_by' => $actor->id, 'access_scope' => $this->access($actor), 'filters' => $data['filters'],
                'payload' => $data, 'supersedes_id' => $previous?->id, 'revision_reason' => $reason]);
            app(RecordUserActivity::class)->handle($actor, 'STUNTING_REPORT_FINALIZED', 'Snapshot laporan stunting difinalisasi.', $snapshot, after: ['uid' => $snapshot->uid]);

            return $snapshot;
        });
    }

    public function snapshot(User $actor, string $uid): StuntingReportSnapshot
    {
        abort_unless($actor->hasPermission('stunting.export') && $actor->hasPermission('stunting.view'), 403);
        $s = StuntingReportSnapshot::where('uid', $uid)->where('created_by', $actor->id)->firstOrFail();
        abort_if(($s->filters['detail'] ?? false) && ! $actor->hasPermission('stunting.individual'), 403);
        abort_unless($s->access_scope === $this->access($actor), 403, 'Cakupan berubah. Buat laporan baru.');

        return $s;
    }
}
