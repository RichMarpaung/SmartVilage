<?php

namespace App\Livewire;

use App\Actions\RecordUserActivity;
use App\Models\Province;
use App\Models\Regency;
use App\Support\VillageLetterPresentation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class RegionalLogos extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $type = 'province';

    public string $search = '';

    public string $selectedName = '';

    #[Locked]
    public ?int $selectedId = null;

    public $logo = null;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function setType(string $type): void
    {
        $this->authorizeAdmin();
        abort_unless(in_array($type, ['province', 'regency'], true), 404);
        $this->type = $type;
        $this->search = $this->selectedName = '';
        $this->selectedId = null;
        $this->logo = null;
        $this->notice = null;
    }

    public function updatedSearch(): void
    {
        if ($this->search !== $this->selectedName) {
            $this->selectedId = null;
        }
    }

    public function selectRegion(int $id): void
    {
        $this->authorizeAdmin();
        $region = $this->query()->findOrFail($id);
        $this->selectedId = $region->id;
        $this->selectedName = $this->search = $region->name;
        $this->logo = null;
        $this->notice = null;
    }

    public function save(RecordUserActivity $activity): void
    {
        $this->authorizeAdmin();
        $this->validate(['logo' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=4096,max_height=4096']]);
        $region = $this->selected();
        $path = $this->logo->store('regional-logos/'.$this->type.'/'.$region->id, 'local');
        try {
            DB::transaction(function () use ($activity, $region, $path): void {
                $locked = $this->query()->lockForUpdate()->findOrFail($region->id);
                $before = $locked->toArray();
                $locked->update(['logo_path' => $path]);
                $activity->handle(auth()->user(), 'REGIONAL_LOGO_UPDATED', 'Logo '.($this->type === 'province' ? 'provinsi' : 'kabupaten/kota').' diperbarui.', $locked, $before, $locked->fresh()->toArray());
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        $this->logo = null;
        $this->notice = 'Logo wilayah berhasil disimpan.';
    }

    public function render(): View
    {
        $this->authorizeAdmin();
        abort_unless(in_array($this->type, ['province', 'regency'], true), 404);
        $region = $this->selectedId ? $this->selected() : null;
        $term = trim($this->search);

        return view('livewire.regional-logos', [
            'region' => $region,
            'logoImage' => $region ? VillageLetterPresentation::image($region->logo_path) : null,
            'options' => mb_strlen($term) >= 2 ? $this->query()->where(fn ($query) => $query->where('name', 'like', '%'.mb_substr($term, 0, 100).'%')->orWhere('code', 'like', '%'.mb_substr($term, 0, 100).'%'))
                ->orderBy('name')->limit(20)->get()->map(fn ($item) => ['value' => $item->id, 'label' => $item->name, 'description' => $item->code])->all() : [],
        ]);
    }

    private function query()
    {
        return $this->type === 'province' ? Province::query() : Regency::query();
    }

    private function selected(): Model
    {
        abort_unless($this->selectedId, 404);

        return $this->query()->findOrFail($this->selectedId);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->activeRoleCode() === 'super_admin', 403);
    }
}
