<?php

namespace App\Livewire;

use App\Models\District;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class AdministrationAuditTrail extends Component
{
    use WithPagination;

    public string $search = '';

    public string $action = '';

    public string $actorId = '';

    public string $start = '';

    public string $end = '';

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('audit_administrasi.view'), 403);
        $this->start = now()->subMonth()->toDateString();
        $this->end = now()->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'action', 'actorId', 'start', 'end'], true)) {
            $this->resetPage();
        }
    }

    public function render(AdministrationScope $scope): View
    {
        $base = $this->visibleLogs($scope);
        $query = (clone $base)->with(['actor', 'village', 'district', 'regency', 'subject'])
            ->whereBetween('occurred_at', [$this->start.' 00:00:00', $this->end.' 23:59:59'])
            ->when($this->action, fn ($builder) => $builder->where('action', $this->action))
            ->when($this->actorId, fn ($builder) => $builder->where('actor_id', $this->actorId))
            ->when($this->search, fn ($builder) => $builder->where(fn ($nested) => $nested->where('description', 'like', '%'.$this->search.'%')->orWhere('action', 'like', '%'.$this->search.'%')))
            ->latest('occurred_at');

        return view('livewire.administration-audit-trail', [
            'logs' => $query->paginate(20),
            'actions' => (clone $base)->whereNotNull('action')->distinct()->orderBy('action')->pluck('action'),
            'actors' => User::query()->whereIn('id', (clone $base)->select('actor_id'))->orderBy('name')->get(),
        ]);
    }

    private function visibleLogs(AdministrationScope $scope): Builder
    {
        $user = $this->user();
        if ($user->activeRoleCode() === 'super_admin') {
            return UserActivityLog::query();
        }
        $villageIds = $scope->apply($user, Village::query(), 'villages.id')->select('villages.id');
        if ($user->scope_type === 'regency' && $user->scope_id) {
            $districtIds = District::query()->where('regency_id', $user->scope_id)->select('id');

            return UserActivityLog::query()->where(fn (Builder $query) => $query->whereIn('village_id', $villageIds)->orWhereIn('district_id', $districtIds)->orWhere('regency_id', $user->scope_id));
        }
        if ($user->scope_type === 'district' && $user->scope_id) {
            return UserActivityLog::query()->where(fn (Builder $query) => $query->whereIn('village_id', $villageIds)->orWhere('district_id', $user->scope_id));
        }

        return $scope->apply($user, UserActivityLog::query(), 'user_activity_logs.village_id');
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
