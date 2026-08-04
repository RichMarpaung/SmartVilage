<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class WorkflowStatusTooltipTest extends TestCase
{
    public function test_status_component_renders_accessible_workflow_tooltip(): void
    {
        $html = Blade::render('<x-workflow-status status="PENDING" context="population_change" />');

        $this->assertStringContainsString('Menunggu Verifikasi', $html);
        $this->assertStringContainsString('Menunggu verifikasi perubahan data oleh Kasi Pemerintahan.', $html);
        $this->assertStringContainsString('role="tooltip"', $html);
        $this->assertStringContainsString('tabindex="0"', $html);
        $this->assertStringContainsString('aria-describedby=', $html);
        $this->assertStringNotContainsString('title=', $html);
        $this->assertStringContainsString('bottom: calc(100% + 0.5rem)', $html);
    }

    public function test_status_component_can_name_assigned_disposition_recipient(): void
    {
        $html = Blade::render(
            '<x-workflow-status status="PENDING" context="disposition" assignee="Sekretaris Desa Jampu" />'
        );

        $this->assertStringContainsString('Menunggu dibaca dan ditindaklanjuti oleh Sekretaris Desa Jampu.', $html);
    }
}
