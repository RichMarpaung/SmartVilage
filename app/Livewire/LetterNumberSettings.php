<?php

namespace App\Livewire;

use App\Actions\ManageLetterNumberSettings;
use App\Models\LetterNumberSequence;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\LetterNumberFormat;
use App\Support\LocalTime;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LetterNumberSettings extends Component
{
    #[Locked]
    public ?int $villageId = null;

    #[Locked]
    public string $editingType = '';

    public string $villageSearch = '';

    public string $typeFilter = '';

    public bool $formOpen = false;

    public bool $sequenceOpen = false;

    public array $form = [];

    public array $sequenceForm = [];

    public ?string $notice = null;

    public function mount(): void
    {
        $actor = $this->actor();
        abort_unless($actor->is_active && ! $actor->isCitizen() && ($actor->hasPermission('profil_desa.manage') || $actor->hasPermission('profil_desa.approve')), 403);
        if ($actor->scope_type === 'village') {
            $this->villageId = $actor->scope_id;
            $this->authorizeVillage();
        }
    }

    public function selectVillage(int $id): void
    {
        app(ManageLetterNumberSettings::class)->authorize($this->actor(), $id);
        $this->villageId = $id;
        $this->villageSearch = Village::findOrFail($id)->name;
        $this->formOpen = $this->sequenceOpen = false;
        $this->notice = null;
        $this->resetValidation();
    }

    public function edit(string $type): void
    {
        $this->authorizeVillage();
        abort_unless(isset(LetterNumberFormat::TYPES[$type]), 404);
        $this->editingType = $type;
        $this->form = LetterNumberFormat::settings($this->villageId, $type);
        $this->formOpen = true;
        $this->resetValidation();
    }

    public function save(ManageLetterNumberSettings $action): void
    {
        $this->authorizeVillage();
        $action->save($this->actor(), $this->villageId, $this->editingType, $this->form);
        $this->formOpen = false;
        $this->notice = 'Pengaturan nomor disimpan untuk penerbitan berikutnya. Nomor surat yang sudah terbit tetap tersimpan.';
    }

    public function openSequence(): void
    {
        $this->authorizeVillage();
        $this->sequenceForm = ['year' => LocalTime::now()->year, 'next_number' => $this->nextNumber(LocalTime::now()->year)];
        $this->sequenceOpen = true;
        $this->resetValidation();
    }

    public function updatedSequenceFormYear(): void
    {
        $this->authorizeVillage();
        $this->sequenceForm['next_number'] = $this->nextNumber((int) ($this->sequenceForm['year'] ?? 0));
    }

    public function saveSequence(ManageLetterNumberSettings $action): void
    {
        $this->authorizeVillage();
        $action->setNext($this->actor(), $this->villageId, $this->sequenceForm);
        $this->sequenceOpen = false;
        $this->notice = 'Nomor urut berikutnya disimpan untuk tahun yang dipilih.';
    }

    public function updatedTypeFilter(): void
    {
        abort_unless($this->typeFilter === '' || isset(LetterNumberFormat::TYPES[$this->typeFilter]), 422);
    }

    public function render()
    {
        $village = null;
        $rows = [];
        $preview = null;
        if ($this->villageId) {
            $this->authorizeVillage();
            $village = Village::with('district')->findOrFail($this->villageId);
            $date = LocalTime::now();
            $next = $this->nextNumber($date->year);
            foreach (LetterNumberFormat::TYPES as $type => $label) {
                if ($this->typeFilter !== '' && $type !== $this->typeFilter) {
                    continue;
                }
                $settings = LetterNumberFormat::settings($village->id, $type);
                $rows[] = ['type' => $type, 'label' => $label, ...$settings, 'example' => LetterNumberFormat::render($settings, $village, $next, $date)];
            }
            if ($this->formOpen) {
                try {
                    $preview = LetterNumberFormat::render(LetterNumberFormat::validate($this->form), $village, $next, $date);
                } catch (ValidationException) {
                    $preview = 'Lengkapi kode dan format yang valid untuk melihat contoh.';
                }
            }
        }

        return view('livewire.letter-number-settings', ['village' => $village, 'rows' => $rows, 'types' => LetterNumberFormat::TYPES,
            'preview' => $preview, 'year' => LocalTime::now()->year, 'nextNumber' => $this->villageId ? $this->nextNumber(LocalTime::now()->year) : 1,
            'villageOptions' => mb_strlen($this->villageSearch) >= 2 ? app(AdministrationScope::class)->apply($this->actor(), Village::query(), 'villages.id')->where('name', 'like', '%'.mb_substr($this->villageSearch, 0, 100).'%')->limit(15)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all() : [],
        ]);
    }

    private function nextNumber(int $year): int
    {
        return (int) LetterNumberSequence::where('village_id', $this->villageId)->where('type', 'OUTGOING_LETTER')->where('year', $year)->value('current_number') + 1;
    }

    private function actor(): User
    {
        return auth()->user() ?? abort(403);
    }

    private function authorizeVillage(): void
    {
        app(ManageLetterNumberSettings::class)->authorize($this->actor(), $this->villageId ?? 0);
    }
}
