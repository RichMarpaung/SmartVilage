<?php

namespace App\Livewire;

use App\Actions\ManagePopulationReconciliation;
use App\Models\BirthRegistration;
use App\Models\DeathRegistration;
use App\Models\MovementRegistration;
use App\Models\PopulationReconciliation;
use App\Models\User;
use App\Models\Village;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class PopulationReconciliations extends Component
{
    use WithFileUploads;

    public ?string $selectedType = null;

    public ?string $selectedUid = null;

    public string $externalReference = '';

    public string $confirmedNik = '';

    public string $confirmedFamilyCardNumber = '';

    public $evidence = null;

    public ?string $notice = null;

    public ?string $error = null;

    public int $flash = 0;

    public function mount(): void
    {
        abort_unless($this->user()->hasPermission('population.approve'), 403);
    }

    public function select(string $type, string $uid): void
    {
        abort_unless(in_array($type, ['BIRTH', 'DEATH', 'MOVEMENT'], true), 404);
        $this->findSubject($type, $uid);
        $this->selectedType = $type;
        $this->selectedUid = $uid;
        $this->externalReference = '';
        $this->confirmedNik = '';
        $this->confirmedFamilyCardNumber = '';
        $this->evidence = null;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->selectedType = $this->selectedUid = null;
        $this->evidence = null;
        $this->resetValidation();
    }

    public function reconcile(ManagePopulationReconciliation $workflow): void
    {
        $subject = $this->findSubject((string) $this->selectedType, (string) $this->selectedUid);
        $rules = [
            'externalReference' => ['nullable', 'string', 'max:255'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpeg,jpg,png,webp', 'max:5120'],
        ];
        if ($subject instanceof BirthRegistration && blank($subject->child_nik)) {
            $rules['confirmedNik'] = ['required', 'digits:16'];
        }
        if ($subject instanceof MovementRegistration) {
            $rules['confirmedFamilyCardNumber'] = ['nullable', 'digits:16'];
        }
        $this->validate($rules);

        $evidencePath = $this->evidence?->store('population/reconciliations/'.now()->format('Y/m'), 'local');
        try {
            $reconciliation = $workflow->prepare(
                $this->user(),
                $subject,
                $this->externalReference,
                array_filter([
                    'nik' => $subject instanceof BirthRegistration ? $this->confirmedNik : null,
                    'family_card_number' => $subject instanceof MovementRegistration ? $this->confirmedFamilyCardNumber : null,
                ], fn ($value) => filled($value)),
                $evidencePath,
            );
            $workflow->reconcile($this->user(), $reconciliation);
        } catch (\Throwable $exception) {
            if ($evidencePath && ! PopulationReconciliation::query()->where('evidence_path', $evidencePath)->exists()) {
                Storage::disk('local')->delete($evidencePath);
            }
            throw $exception;
        }

        $this->cancel();
        $this->notice = 'Peristiwa berhasil direkonsiliasi dengan data penduduk resmi.';
        $this->error = null;
        $this->flash++;
    }

    public function render(): View
    {
        return view('livewire.population-reconciliations', ['items' => $this->items()]);
    }

    private function items(): Collection
    {
        $villageIds = $this->scopedVillageIds();
        $pending = fn (Builder $query) => $query->where('status', 'APPROVED')
            ->where(fn (Builder $query) => $query->whereDoesntHave('reconciliation')->orWhereHas('reconciliation', fn (Builder $query) => $query->where('status', '!=', 'RECONCILED')));

        $births = $pending(BirthRegistration::query()->with(['familyCard', 'reconciliation'])->whereHas('familyCard', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds)))
            ->get()->map(fn (BirthRegistration $item) => ['type' => 'BIRTH', 'uid' => $item->uid, 'number' => $item->registration_number, 'name' => $item->child_name, 'event' => 'Kelahiran', 'date' => $item->birth_date, 'needs_nik' => blank($item->child_nik)]);
        $deaths = $pending(DeathRegistration::query()->with(['resident', 'reconciliation'])->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds)))
            ->get()->map(fn (DeathRegistration $item) => ['type' => 'DEATH', 'uid' => $item->uid, 'number' => $item->registration_number, 'name' => $item->resident?->full_name ?? 'Penduduk', 'event' => 'Kematian', 'date' => $item->death_date, 'needs_nik' => false]);
        $movements = $pending(MovementRegistration::query()->with('reconciliation')->where(fn (Builder $query) => $query->whereIn('origin_village_id', clone $villageIds)->orWhereIn('destination_village_id', clone $villageIds)))
            ->get()->map(fn (MovementRegistration $item) => ['type' => 'MOVEMENT', 'uid' => $item->uid, 'number' => $item->registration_number, 'name' => $item->full_name, 'event' => $item->movement_type === 'ARRIVAL' ? 'Pindah Datang' : 'Pindah Keluar', 'date' => $item->movement_date, 'needs_nik' => false]);

        return $births->concat($deaths)->concat($movements)->sortByDesc('date')->values();
    }

    private function findSubject(string $type, string $uid): Model
    {
        $villageIds = $this->scopedVillageIds();

        return match ($type) {
            'BIRTH' => BirthRegistration::query()->with('reconciliation')->where('status', 'APPROVED')->whereHas('familyCard', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds))->where('uid', $uid)->firstOrFail(),
            'DEATH' => DeathRegistration::query()->with('reconciliation')->where('status', 'APPROVED')->whereHas('resident', fn (Builder $query) => $query->whereIn('village_id', clone $villageIds))->where('uid', $uid)->firstOrFail(),
            'MOVEMENT' => MovementRegistration::query()->with('reconciliation')->where('status', 'APPROVED')->where(fn (Builder $query) => $query->whereIn('origin_village_id', clone $villageIds)->orWhereIn('destination_village_id', clone $villageIds))->where('uid', $uid)->firstOrFail(),
            default => abort(404),
        };
    }

    private function scopedVillageIds(): Builder
    {
        $user = $this->user();
        $query = Village::query();
        if ($user->activeRoleCode() === 'super_admin') {
            return $query->select('villages.id');
        }

        return (match ($user->scope_type) {
            'village' => $query->whereKey($user->scope_id),
            'district' => $query->where('district_id', $user->scope_id),
            'regency' => $query->whereHas('district', fn (Builder $query) => $query->where('regency_id', $user->scope_id)),
            default => $query->whereRaw('1 = 0'),
        })->select('villages.id');
    }

    private function user(): User
    {
        return auth()->user() ?? abort(403);
    }
}
