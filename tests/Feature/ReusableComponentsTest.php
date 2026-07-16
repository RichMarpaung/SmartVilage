<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ReusableComponentsTest extends TestCase
{
    public function test_confirmation_dialog_renders_a_deferred_livewire_action(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-confirm-dialog
                action="deleteItem('record-uid')"
                title="Hapus data?"
                message="Data tidak dapat dikembalikan."
                confirm-label="Ya, hapus"
                variant="danger"
            >
                <x-slot:trigger><button type="button">Hapus</button></x-slot:trigger>
            </x-confirm-dialog>
        BLADE);

        $this->assertStringContainsString('Hapus data?', $html);
        $this->assertStringContainsString('Data tidak dapat dikembalikan.', $html);
        $this->assertStringContainsString('deleteItem', $html);
        $this->assertStringContainsString('Ya, hapus', $html);
        $this->assertStringNotContainsString('wire:confirm', $html);
    }

    public function test_searchable_select_renders_lazy_options_and_supports_string_values(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-searchable-select
                label="Desa/Kelurahan"
                search-model="villageSearch"
                select-action="selectVillage"
                search-value="Kata"
                selected-value="village-1"
                :options="[
                    ['value' => 'village-1', 'label' => 'Katangka', 'description' => 'Bontonompo · Gowa'],
                    ['value' => 'village-2', 'label' => 'Katangka Lain', 'description' => 'Wilayah lain'],
                ]"
            />
        BLADE);

        $this->assertStringContainsString('wire:model.live.debounce.300ms="villageSearch"', $html);
        $this->assertStringContainsString('selectVillage', $html);
        $this->assertStringContainsString('Katangka', $html);
        $this->assertStringContainsString('Bontonompo', $html);
        $this->assertStringContainsString('village-1', $html);
    }
}
