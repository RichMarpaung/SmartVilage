<?php

namespace App\Livewire\Concerns;

use App\Models\Village;
use App\Support\AdministrationScope;
use Illuminate\Database\Eloquent\Builder;

trait InteractsWithAdministrationVillage
{
    public string $villageSearch = '';

    public string $selectedVillageLabel = '';

    public function updatedVillageSearch(): void
    {
        if ($this->villageSearch === $this->selectedVillageLabel) {
            return;
        }

        $this->form['village_id'] = '';
        $this->selectedVillageLabel = '';
        $this->administrationVillageChanged(null);
    }

    public function selectVillage(int $id, AdministrationScope $scope): void
    {
        $village = $scope->apply($this->user(), Village::query(), 'villages.id')->findOrFail($id);
        $this->form['village_id'] = $village->id;
        $this->selectedVillageLabel = $village->name;
        $this->villageSearch = $village->name;
        $this->administrationVillageChanged($village);
        $this->resetValidation('form.village_id');
    }

    protected function initializeAdministrationVillage(?int $villageId = null): void
    {
        $villageId ??= $this->user()->scope_type === 'village'
            ? (int) $this->user()->scope_id
            : ($this->user()->isCitizen() ? (int) $this->user()->resident?->village_id : null);
        $village = $villageId ? Village::query()->find($villageId) : null;
        $this->form['village_id'] = $village?->id ?? '';
        $this->selectedVillageLabel = $village?->name ?? '';
        $this->villageSearch = $this->selectedVillageLabel;
    }

    protected function administrationVillageOptions(AdministrationScope $scope): array
    {
        $term = trim($this->villageSearch);
        if (! $this->formOpen || ! $this->requiresAdministrationVillageSelection() || mb_strlen($term) < 2) {
            return [];
        }

        return $scope->apply($this->user(), Village::query(), 'villages.id')
            ->where(fn (Builder $query) => $query->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'code'])
            ->map(fn (Village $village) => [
                'value' => $village->id,
                'label' => $village->name,
                'description' => 'Kode wilayah '.$village->code,
            ])
            ->all();
    }

    protected function requiresAdministrationVillageSelection(): bool
    {
        return $this->user()->scope_type !== 'village' && ! $this->user()->isCitizen();
    }

    protected function enforceAdministrationVillageScope(): void
    {
        if ($this->user()->scope_type === 'village') {
            $this->form['village_id'] = (int) $this->user()->scope_id;
        } elseif ($this->user()->isCitizen() && $this->user()->resident?->village_id) {
            $this->form['village_id'] = (int) $this->user()->resident->village_id;
        }
    }

    protected function administrationVillageChanged(?Village $village): void
    {
        // Komponen dapat mengosongkan opsi turunan saat desa berubah.
    }
}
