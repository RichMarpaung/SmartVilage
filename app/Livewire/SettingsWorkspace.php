<?php

namespace App\Livewire;

use App\Actions\ManageVillageLetterAssets;
use App\Models\User;
use App\Models\Village;
use App\Support\AdministrationScope;
use App\Support\SettingsNavigation;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SettingsWorkspace extends Component
{
    #[Locked]
    public string $section = 'settings_overview';

    #[Locked]
    public ?int $villageId = null;

    public string $villageSearch = '';

    public string $search = '';

    public function mount(string $section = 'settings_overview'): void
    {
        $items = SettingsNavigation::items($this->actor());
        abort_unless($items && ($section === 'settings_overview' || in_array($section, array_column($items, 'key'), true)), 403);
        abort_unless(in_array($section, ['settings_overview', 'settings_profile', 'settings_letters', 'settings_regional_logos'], true), 404);
        $this->section = $section;
        if ($this->actor()->scope_type === 'village') {
            $this->villageId = $this->actor()->scope_id;
        }
    }

    public function selectVillage(int $id): void
    {
        abort_unless($this->section === 'settings_letters', 403);
        app(ManageVillageLetterAssets::class)->authorize($this->actor(), $id);
        $this->villageId = $id;
        $this->villageSearch = Village::findOrFail($id)->name;
    }

    public function render()
    {
        $items = SettingsNavigation::items($this->actor());
        abort_unless($items && ($this->section === 'settings_overview' || in_array($this->section, array_column($items, 'key'), true)), 403);
        if ($this->section === 'settings_letters' && $this->villageId) {
            app(ManageVillageLetterAssets::class)->authorize($this->actor(), $this->villageId);
        }
        $term = mb_strtolower(trim(mb_substr($this->search, 0, 100)));

        return view('livewire.settings-workspace', [
            'items' => array_filter($items, fn ($item) => $term === '' || str_contains(mb_strtolower($item['label'].' '.$item['description']), $term)),
            'villageOptions' => mb_strlen(trim($this->villageSearch)) >= 2 ? app(AdministrationScope::class)->apply($this->actor(), Village::query(), 'villages.id')->where('name', 'like', '%'.mb_substr(trim($this->villageSearch), 0, 100).'%')->limit(15)->get()->map(fn ($v) => ['value' => $v->id, 'label' => $v->name])->all() : [],
        ]);
    }

    private function actor(): User
    {
        return auth()->user() ?? abort(403);
    }
}
