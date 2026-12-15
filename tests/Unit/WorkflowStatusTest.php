<?php

namespace Tests\Unit;

use App\Support\WorkflowStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WorkflowStatusTest extends TestCase
{
    #[DataProvider('waitingStatuses')]
    public function test_waiting_status_explains_who_or_what_is_waited_for(string $context, string $status, string $expected): void
    {
        $meta = WorkflowStatus::resolve($status, $context);

        $this->assertStringContainsString($expected, $meta['tooltip']);
    }

    public static function waitingStatuses(): array
    {
        return [
            ['public_service', 'PENDING', 'petugas pelayanan desa'],
            ['public_service', 'VERIFIED', 'penandatangan yang ditugaskan'],
            ['population_change', 'PENDING', 'Kasi Pemerintahan'],
            ['special_population', 'VERIFIED', 'Kepala Desa'],
            ['outgoing_letter', 'IN_PRECHECK', 'pemeriksa tahap pertama'],
            ['outgoing_letter', 'IN_REVIEW', 'pemeriksa tahap berikutnya'],
            ['announcement', 'IN_REVIEW', 'Sekretaris Desa'],
            ['ocr', 'REVIEW_REQUIRED', 'Kaur Tata Usaha'],
        ];
    }

    public function test_pending_family_decile_names_verifier_and_requires_different_recorder(): void
    {
        $meta = WorkflowStatus::resolve('PENDING', 'family_decile_verification');

        $this->assertSame('Menunggu Verifikasi', $meta['label']);
        $this->assertStringContainsString('Kasi Pemerintahan', $meta['tooltip']);
        $this->assertStringContainsString('Pemeriksa harus berbeda dari pencatat.', $meta['tooltip']);
    }

    public function test_assigned_person_replaces_assignee_placeholder(): void
    {
        $meta = WorkflowStatus::resolve('PENDING', 'disposition', assignee: 'Sekretaris Desa Jampu');

        $this->assertStringContainsString('Sekretaris Desa Jampu', $meta['tooltip']);
        $this->assertStringNotContainsString(':assignee', $meta['tooltip']);
    }

    public function test_visible_label_can_be_overridden_without_losing_explanation(): void
    {
        $meta = WorkflowStatus::resolve('VERIFIED', 'public_service', label: 'Menunggu Persetujuan');

        $this->assertSame('Menunggu Persetujuan', $meta['label']);
        $this->assertStringContainsString('penandatangan yang ditugaskan', $meta['tooltip']);
    }
}
