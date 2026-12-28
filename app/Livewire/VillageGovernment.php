<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class VillageGovernment extends Component
{
    public string $tab = 'structure';

    public function mount(string $initialTab = 'structure'): void
    {
        abort_unless($this->user()->hasPermission('pemerintah_desa.view') || $this->user()->hasPermission('aparatur_pemerintah_desa.view'), 403);
        $this->tab = in_array($initialTab, ['structure', 'officials', 'history'], true)
            ? $initialTab
            : 'structure';
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['structure', 'officials', 'history'], true), 404);
        $this->tab = $tab;
    }

    public function render(): View
    {
        return view('livewire.village-government');
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
