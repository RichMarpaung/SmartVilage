<?php

namespace App\Livewire;

use App\Models\User;
use App\Support\ExecutiveDashboardData;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ExecutiveSummary extends Component
{
    #[Locked]
    public ?int $villageId = null;

    public string $villageSearch = '';

    public function selectVillage(int $id): void
    {
        abort_unless($this->canSelectVillage(), 403);
        $village = app(ExecutiveDashboardData::class)->villages($this->user())->find($id);
        abort_unless($village, 403);
        $this->villageId = $village->id;
        $this->villageSearch = $village->name;
    }

    public function clearVillage(): void
    {
        $this->villageId = null;
        $this->villageSearch = '';
    }

    public function render(ExecutiveDashboardData $data): View
    {
        $user = $this->user();
        $summary = $data->data($user, $this->villageId);
        $options = [];
        if ($this->canSelectVillage() && mb_strlen(trim($this->villageSearch)) >= 2) {
            $options = $data->villages($user)->where('name', 'like', '%'.mb_substr($this->villageSearch, 0, 100).'%')
                ->orderBy('name')->limit(15)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name, 'description' => $v->code])->all();
        }

        return view('livewire.executive-summary', [
            ...$summary, 'villageOptions' => $options, 'canSelectVillage' => $this->canSelectVillage(),
            'selectionLabel' => $this->villageId ? $data->villages($user)->findOrFail($this->villageId)->name : 'Seluruh cakupan akun',
        ]);
    }

    private function canSelectVillage(): bool
    {
        return $this->user()->hasActiveRole('super_admin') || in_array($this->user()->scope_type, ['district', 'regency'], true);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->is_active && ! $user->isCitizen(), 403);

        return $user;
    }
}
