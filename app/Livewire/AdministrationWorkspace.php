<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class AdministrationWorkspace extends Component
{
    #[Reactive]
    public string $section;

    public function render(): View
    {
        $component = [
            'administration_general_books' => 'general-administration-books',
            'administration_regulations' => 'village-regulations',
            'administration_head_decisions' => 'village-head-decisions',
            'administration_incoming' => 'incoming-letters',
            'administration_outgoing' => 'outgoing-letters',
            'administration_archives' => 'digital-archives',
            'administration_revenues' => 'village-tax-workspace',
            'administration_agendas' => 'village-agendas',
            'administration_announcements' => 'village-announcements',
            'administration_reports' => 'administration-reports',
            'administration_audit' => 'administration-audit-trail',
        ][$this->section] ?? null;

        abort_unless($component, 404);

        return view('livewire.administration-workspace', compact('component'));
    }
}
