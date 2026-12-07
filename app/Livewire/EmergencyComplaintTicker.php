<?php

namespace App\Livewire;

use App\Models\Complaint;
use App\Models\User;
use App\Support\ComplaintScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class EmergencyComplaintTicker extends Component
{
    public function placeholder(): string
    {
        return '<div class="h-0"></div>';
    }

    /**
     * Query pengaduan darurat aktif sesuai cakupan user (tanpa N+1 pada assignments).
     *
     * @return Collection<int, Complaint>
     */
    public static function queryAlertsFor(?User $user): Collection
    {
        $isCitizenSession = session('smart_village_role') === 'citizen';

        if (! $user instanceof User || $isCitizenSession || $user->isCitizen() || ! $user->hasPermission('pengaduan.view')) {
            return collect();
        }

        $activeAssignmentStatuses = ['PENDING', 'READ', 'IN_PROGRESS'];

        return app(ComplaintScope::class)
            ->apply($user, Complaint::query())
            ->with([
                'category:id,name',
                'village:id,name',
                'assignments:id,complaint_id,status,started_at,response_due_at',
            ])
            ->where('urgency', 'EMERGENCY')
            ->whereIn('status', ['SUBMITTED', 'VERIFIED', 'ASSIGNED', 'IN_PROGRESS', 'REOPENED'])
            ->where(function (Builder $query) use ($user, $activeAssignmentStatuses): void {
                // 1. Hanya tampil ke akun yang ditugaskan langsung (atau operator dinas instansi terkait).
                $query->whereHas('assignments', function (Builder $assignment) use ($user, $activeAssignmentStatuses): void {
                    $assignment->whereIn('status', $activeAssignmentStatuses)
                        ->where(function (Builder $target) use ($user): void {
                            $target->where('to_user_id', $user->id);

                            if ($user->hasActiveRole('operator_dinas') && $user->institution_id) {
                                $target->orWhere(function (Builder $inst) use ($user): void {
                                    $inst->where('institution_id', $user->institution_id);
                                    if ($user->institution_division_id) {
                                        $inst->where(fn (Builder $div) => $div
                                            ->whereNull('institution_division_id')
                                            ->orWhere('institution_division_id', $user->institution_division_id));
                                    }
                                });
                            }
                        });
                });

                // 2. Jika belum ada penugasan aktif sama sekali, tampilkan hanya ke petugas yang berwenang memverifikasi/mendisposisi.
                if ($user->hasPermission('pengaduan.assign') || $user->hasPermission('pengaduan.verify')) {
                    $query->orWhereDoesntHave(
                        'assignments',
                        fn (Builder $assignment) => $assignment->whereIn('status', $activeAssignmentStatuses),
                    );
                }
            })
            ->orderBy('response_due_at')
            ->limit(20)
            ->get();
    }

    /**
     * Ringkasan ringan yang di-cache singkat (30 detik) untuk shell statis agar tidak menambah
     * komponen Livewire + 5 query SQL di setiap perpindahan halaman.
     *
     * @return list<array<string, mixed>>
     */
    public static function cachedTickerItemsFor(?User $user): array
    {
        $isCitizenSession = session('smart_village_role') === 'citizen';

        if (! $user instanceof User || $isCitizenSession || $user->isCitizen() || ! $user->hasPermission('pengaduan.view')) {
            return [];
        }

        $resolver = static fn (): array => self::queryAlertsFor($user)
            ->map(fn (Complaint $alert): array => [
                'ticket_number' => $alert->ticket_number,
                'category_name' => $alert->category?->name ?? '',
                'village_name' => $alert->village?->name ?? '',
                'status_text' => $alert->first_response_at ? 'Sedang ditindaklanjuti' : 'Menunggu respons',
                'response_due_text' => ($alert->response_due_at && ! $alert->first_response_at)
                    ? $alert->response_due_at->format('d/m H:i')
                    : null,
                'sla_badge' => $alert->responseIsOverdue()
                    ? 'SLA respons terlewati'
                    : ($alert->resolutionIsOverdue() ? 'SLA penyelesaian terlewati' : null),
            ])
            ->values()
            ->all();

        if (app()->runningUnitTests()) {
            return $resolver();
        }

        $cacheKey = sprintf(
            'sv_emergency_ticker_u%d_r%s_v%s_d%s_i%s',
            $user->id,
            (string) $user->activeRoleCode(),
            (string) ($user->village_id ?? '0'),
            (string) ($user->district_id ?? '0'),
            (string) ($user->institution_id ?? '0'),
        );

        return Cache::remember($cacheKey, now()->addSeconds(30), $resolver);
    }

    public function render()
    {
        return view('livewire.emergency-complaint-ticker', [
            'alerts' => self::queryAlertsFor(auth()->user()),
        ]);
    }
}
