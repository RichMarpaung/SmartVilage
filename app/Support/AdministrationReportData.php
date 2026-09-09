<?php

namespace App\Support;

use App\Models\DigitalArchive;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageAnnouncement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

final class AdministrationReportData
{
    public const TYPES = [
        'INCOMING' => 'Surat Masuk', 'OUTGOING' => 'Surat Keluar', 'DISPOSITIONS' => 'Disposisi',
        'ARCHIVES' => 'Arsip Digital', 'AGENDAS' => 'Agenda Desa', 'ANNOUNCEMENTS' => 'Pengumuman',
    ];

    public static function query(User $user, array $filters): Builder
    {
        $start = $filters['start'].' 00:00:00';
        $end = $filters['end'].' 23:59:59';
        $scope = app(AdministrationScope::class);
        $query = match ($filters['type']) {
            'INCOMING' => $scope->apply($user, IncomingLetter::query()->with('village'), 'incoming_letters.village_id')->whereDate('received_date', '>=', $filters['start'])->whereDate('received_date', '<=', $filters['end']),
            'OUTGOING' => $scope->apply($user, OutgoingLetter::query()->with('village'), 'outgoing_letters.village_id')->whereBetween('created_at', [$start, $end]),
            'DISPOSITIONS' => LetterDisposition::query()->with(['incomingLetter.village', 'sender', 'recipient'])->whereBetween('created_at', [$start, $end])->whereHas('incomingLetter', fn (Builder $nested) => $scope->apply($user, $nested, 'incoming_letters.village_id')),
            'ARCHIVES' => $scope->apply($user, DigitalArchive::query()->with('village'), 'digital_archives.village_id')->whereBetween('created_at', [$start, $end]),
            'AGENDAS' => app(AgendaScope::class)->visible($user)->with(['village', 'district', 'regency', 'responsibleUser'])->whereBetween('starts_at', [$start, $end]),
            'ANNOUNCEMENTS' => $scope->apply($user, VillageAnnouncement::query()->with('village'), 'village_announcements.village_id')->whereBetween('created_at', [$start, $end]),
            default => throw ValidationException::withMessages(['type' => 'Jenis laporan tidak valid.']),
        };

        if (! empty($filters['village_id'])) {
            abort_unless($scope->allowsVillage($user, (int) $filters['village_id']), 403);
            if ($filters['type'] === 'DISPOSITIONS') {
                $query->whereHas('incomingLetter', fn (Builder $nested) => $nested->where('village_id', $filters['village_id']));
            } elseif ($filters['type'] === 'AGENDAS') {
                $village = Village::query()->with('district')->findOrFail($filters['village_id']);
                $query->where(fn (Builder $agenda) => $agenda
                    ->where('village_id', $village->id)
                    ->orWhere(fn (Builder $parent) => $parent->where('district_id', $village->district_id)->where('status', '!=', 'DRAFT'))
                    ->orWhere(fn (Builder $parent) => $parent->where('regency_id', $village->district->regency_id)->where('status', '!=', 'DRAFT')));
            } else {
                $query->where(self::villageColumn($filters['type']), $filters['village_id']);
            }
        }
        if (! empty($filters['status'])) {
            $query->where(self::statusColumn($filters['type']), $filters['status']);
        }
        if (! empty($filters['classification'])) {
            if (! in_array($filters['type'], ['INCOMING', 'OUTGOING', 'ARCHIVES'], true)) {
                throw ValidationException::withMessages(['classification' => 'Filter klasifikasi tidak tersedia untuk laporan ini.']);
            }
            $query->where('classification_code', $filters['classification']);
        }

        return $query;
    }

    public static function headers(string $type): array
    {
        return match ($type) {
            'INCOMING' => ['Desa', 'No. Agenda', 'No. Surat', 'Pengirim', 'Perihal', 'Tanggal Terima', 'Klasifikasi', 'Status'],
            'OUTGOING' => ['Desa', 'No. Surat', 'Penerima', 'Perihal', 'Tanggal Surat', 'Klasifikasi', 'Status'],
            'DISPOSITIONS' => ['Desa', 'Surat', 'Dari', 'Kepada', 'Instruksi', 'Tenggat', 'Selesai', 'Status'],
            'ARCHIVES' => ['Desa', 'No. Arsip', 'Judul', 'Kategori', 'Tanggal Dokumen', 'Klasifikasi', 'OCR', 'Status'],
            'AGENDAS' => ['Asal/Cakupan', 'Jenis', 'Agenda', 'Mulai', 'Lokasi', 'Penanggung Jawab', 'Status', 'Hasil'],
            'ANNOUNCEMENTS' => ['Desa', 'Judul', 'Audiens', 'Mulai Tayang', 'Selesai Tayang', 'Status'],
            default => [],
        };
    }

    public static function row(string $type, mixed $record): array
    {
        return match ($type) {
            'INCOMING' => [$record->village?->name, $record->agenda_number, $record->letter_number, $record->sender_name, $record->subject, $record->received_date?->format('d/m/Y'), $record->classification_code, $record->status],
            'OUTGOING' => [$record->village?->name, $record->letter_number, $record->recipient_name, $record->subject, $record->letter_date?->format('d/m/Y'), $record->classification_code, $record->status],
            'DISPOSITIONS' => [$record->incomingLetter?->village?->name, $record->incomingLetter?->agenda_number ?: $record->incomingLetter?->letter_number, $record->sender?->name, $record->recipient?->name, $record->instruction, $record->due_date?->format('d/m/Y'), $record->completed_at?->format('d/m/Y H:i'), $record->status],
            'ARCHIVES' => [$record->village?->name, $record->archive_number, $record->title, $record->category, $record->document_date?->format('d/m/Y'), $record->classification_code, $record->ocr_status, $record->status],
            'AGENDAS' => [$record->ownerLabel(), $record->typeLabel(), $record->title, $record->starts_at?->format('d/m/Y H:i'), $record->location, $record->responsibleUser?->name, $record->status, $record->outcome],
            'ANNOUNCEMENTS' => [$record->village?->name, $record->title, $record->audience, $record->starts_at?->format('d/m/Y H:i'), $record->ends_at?->format('d/m/Y H:i'), $record->status],
            default => [],
        };
    }

    private static function villageColumn(string $type): string
    {
        return match ($type) {
            'INCOMING' => 'incoming_letters.village_id', 'OUTGOING' => 'outgoing_letters.village_id',
            'ARCHIVES' => 'digital_archives.village_id',
            'ANNOUNCEMENTS' => 'village_announcements.village_id', default => 'village_id',
        };
    }

    private static function statusColumn(string $type): string
    {
        return match ($type) {
            'INCOMING' => 'incoming_letters.status', 'OUTGOING' => 'outgoing_letters.status',
            'DISPOSITIONS' => 'letter_dispositions.status', 'ARCHIVES' => 'digital_archives.status',
            'AGENDAS' => 'village_agendas.status', 'ANNOUNCEMENTS' => 'village_announcements.status',
            default => 'status',
        };
    }
}
