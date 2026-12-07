<?php

namespace App\Actions;

use App\Models\TourismAttraction;
use App\Models\TourismCategory;
use App\Models\TourismDailyVisit;
use App\Models\TourismDestination;
use App\Models\TourismDestinationMedium;
use App\Models\User;
use App\Support\FinanceScope;
use App\Support\LocalTime;
use App\Support\TourismScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageTourism
{
    public function __construct(private readonly TourismScope $scope, private readonly FinanceScope $villages, private readonly RecordUserActivity $activity) {}

    public function saveDestination(User $actor, ?TourismDestination $destination, array $data): TourismDestination
    {
        $this->manage($actor);
        $villageId = (int) ($data['village_id'] ?? 0);
        abort_unless($this->villages->allowsVillage($actor, $villageId), 403);
        if ($destination) {
            abort_unless($this->scope->allows($actor, $destination), 403);
            abort_if($destination->trashed(), 422, 'Pulihkan destinasi sebelum mengubah datanya.');
            abort_if((int) $destination->village_id !== $villageId, 422, 'Desa destinasi tidak dapat dipindahkan.');
        }
        abort_unless(TourismCategory::query()->whereKey($data['tourism_category_id'] ?? null)->where('is_active', true)->exists(), 422, 'Kategori tidak valid.');
        $values = [
            'village_id' => $villageId,
            'tourism_category_id' => (int) $data['tourism_category_id'],
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'tagline' => trim($data['tagline'] ?? '') ?: null,
            'description' => trim($data['description'] ?? '') ?: null,
            'address' => trim($data['address']),
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'operating_hours' => trim($data['operating_hours'] ?? '') ?: null,
            'ticket_price' => max(0, (int) ($data['ticket_price'] ?? 0)),
            'ticket_note' => trim($data['ticket_note'] ?? '') ?: null,
            'manager_name' => trim($data['manager_name'] ?? '') ?: null,
            'whatsapp_number' => trim($data['whatsapp_number'] ?? '') ?: null,
            'instagram_handle' => ltrim(trim($data['instagram_handle'] ?? ''), '@') ?: null,
            'facilities' => array_values(array_unique($data['facilities'] ?? [])),
            'operational_status' => $data['operational_status'],
            'is_published' => array_key_exists('is_published', $data) ? (bool) $data['is_published'] : true,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'duplicate_reason' => trim($data['duplicate_reason'] ?? '') ?: null,
        ];
        $duplicate = $this->duplicateCandidate($villageId, $values['name'], (float) $values['latitude'], (float) $values['longitude'], $destination?->id);
        if ($duplicate && ! $values['duplicate_reason']) {
            throw ValidationException::withMessages(['form.duplicate_reason' => 'Destinasi mirip ditemukan di sekitar lokasi. Jelaskan alasan tetap menyimpan.']);
        }

        return DB::transaction(function () use ($actor, $destination, $values, $duplicate) {
            $before = $destination?->toArray();
            if ($destination) {
                $destination->update($values);
            } else {
                $destination = TourismDestination::query()->create([...$values, 'created_by' => $actor->id]);
            }
            $this->activity->handle($actor, $before ? 'TOURISM_DESTINATION_UPDATED' : 'TOURISM_DESTINATION_CREATED', $before ? 'Destinasi wisata diperbarui.' : 'Destinasi wisata dibuat.', $destination, $before, [...$destination->fresh()->toArray(), 'duplicate_candidate_id' => $duplicate?->id], (int) $destination->village_id);

            return $destination->fresh(['category', 'village']);
        });
    }

    public function saveAttraction(User $actor, TourismDestination $destination, ?TourismAttraction $attraction, array $data): TourismAttraction
    {
        $this->assertActive($actor, $destination);
        if ($attraction) {
            abort_if((int) $attraction->tourism_destination_id !== (int) $destination->id, 403);
            abort_if($attraction->trashed(), 422, 'Pulihkan atraksi sebelum mengubah datanya.');
        }

        return DB::transaction(function () use ($actor, $destination, $attraction, $data) {
            TourismDestination::query()->whereKey($destination->id)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
            $before = $attraction?->toArray();
            $values = ['tourism_destination_id' => $destination->id, 'code' => strtoupper(trim($data['code'])), 'name' => trim($data['name']), 'type' => $data['type'], 'description' => trim($data['description'] ?? '') ?: null, 'is_active' => (bool) $data['is_active']];
            if ($attraction) {
                $attraction->update($values);
            } else {
                $attraction = TourismAttraction::query()->create([...$values, 'created_by' => $actor->id]);
            }
            $this->activity->handle($actor, $before ? 'TOURISM_ATTRACTION_UPDATED' : 'TOURISM_ATTRACTION_CREATED', $before ? 'Atraksi wisata diperbarui.' : 'Atraksi wisata dibuat.', $attraction, $before, $attraction->fresh()->toArray(), (int) $destination->village_id);

            return $attraction->fresh('destination');
        });
    }

    public function saveVisit(User $actor, TourismDestination $destination, ?TourismDailyVisit $visit, array $data): TourismDailyVisit
    {
        $this->assertActive($actor, $destination);
        abort_if($data['visit_date'] > LocalTime::now()->toDateString(), 422, 'Tanggal kunjungan tidak boleh di masa depan.');

        return DB::transaction(function () use ($actor, $destination, $visit, $data) {
            TourismDestination::query()->lockForUpdate()->findOrFail($destination->id);
            $values = ['visit_date' => $data['visit_date'], 'domestic_count' => (int) $data['domestic_count'], 'international_count' => (int) $data['international_count'], 'unclassified_count' => (int) $data['unclassified_count'], 'source_type' => $data['source_type'], 'source_note' => trim($data['source_note']), 'notes' => trim($data['notes'] ?? '') ?: null];
            if (! $visit) {
                $visit = TourismDailyVisit::query()->create([...$values, 'tourism_destination_id' => $destination->id, 'status' => 'RECORDED', 'recorded_by' => $actor->id, 'lock_version' => 1]);
                $before = null;
            } else {
                abort_if((int) $visit->tourism_destination_id !== (int) $destination->id || $visit->status !== 'RECORDED', 422);
                abort_if($visit->visit_date->toDateString() !== $data['visit_date'], 422, 'Tanggal rekap tidak dapat diubah melalui koreksi angka. Gunakan Koreksi Tujuan.');
                if (empty($data['correction_reason'])) {
                    throw ValidationException::withMessages(['form.correction_reason' => 'Alasan koreksi wajib diisi.']);
                }
                $before = $visit->toArray();
                $version = (int) $data['lock_version'];
                $changed = TourismDailyVisit::query()->whereKey($visit->id)->where('lock_version', $version)->where('status', 'RECORDED')->update([...$values, 'updated_by' => $actor->id, 'lock_version' => $version + 1]);
                if ($changed !== 1) {
                    throw ValidationException::withMessages(['form.lock_version' => 'Data telah berubah. Muat ulang sebelum mengoreksi.']);
                }
                $visit->refresh();
            }
            $after = [...$visit->toArray(), 'correction_reason' => $data['correction_reason'] ?? null];
            $this->activity->handle($actor, $before ? 'TOURISM_VISIT_CORRECTED' : 'TOURISM_VISIT_CREATED', $before ? 'Rekap kunjungan dikoreksi.' : 'Rekap kunjungan dibuat.', $visit, $before, $after, (int) $destination->village_id);

            return $visit;
        });
    }

    public function cancelVisit(User $actor, TourismDailyVisit $visit, int $version, string $reason): TourismDailyVisit
    {
        $destination = $visit->destination;
        $this->assertActive($actor, $destination);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['mutationReason' => 'Alasan pembatalan wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $visit, $version, $reason, $destination) {
            TourismDestination::query()->lockForUpdate()->findOrFail($destination->id);
            $before = $visit->toArray();
            $changed = TourismDailyVisit::query()->whereKey($visit->id)->where('lock_version', $version)->where('status', 'RECORDED')->update(['status' => 'CANCELLED', 'cancellation_reason' => trim($reason), 'cancelled_by' => $actor->id, 'cancelled_at' => now(), 'updated_by' => $actor->id, 'lock_version' => $version + 1]);
            if ($changed !== 1) {
                throw ValidationException::withMessages(['mutationReason' => 'Data telah berubah atau sudah dibatalkan.']);
            }
            $visit->refresh();
            $this->activity->handle($actor, 'TOURISM_VISIT_CANCELLED', 'Rekap kunjungan dibatalkan.', $visit, $before, $visit->toArray(), (int) $destination->village_id);

            return $visit;
        });
    }

    public function reactivateVisit(User $actor, TourismDailyVisit $visit, int $version, string $reason): TourismDailyVisit
    {
        $destination = $visit->destination;
        $this->assertActive($actor, $destination);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['mutationReason' => 'Alasan pengaktifan wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $visit, $version, $reason, $destination) {
            TourismDestination::query()->whereKey($destination->id)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
            $before = $visit->toArray();
            $changed = TourismDailyVisit::query()->whereKey($visit->id)->where('lock_version', $version)->where('status', 'CANCELLED')->update(['status' => 'RECORDED', 'cancellation_reason' => null, 'cancelled_by' => null, 'cancelled_at' => null, 'updated_by' => $actor->id, 'lock_version' => $version + 1]);
            if ($changed !== 1) {
                throw ValidationException::withMessages(['mutationReason' => 'Data telah berubah atau sudah aktif.']);
            }
            $visit->refresh();
            $this->activity->handle($actor, 'TOURISM_VISIT_REACTIVATED', 'Rekap kunjungan diaktifkan kembali.', $visit, $before, [...$visit->toArray(), 'reactivation_reason' => trim($reason)], (int) $destination->village_id);

            return $visit;
        });
    }

    public function moveVisit(User $actor, TourismDailyVisit $source, TourismDestination $target, string $targetDate, int $version, string $reason): TourismDailyVisit
    {
        $this->assertActive($actor, $source->destination);
        $this->assertActive($actor, $target);
        abort_if($source->status !== 'RECORDED' || ($source->tourism_destination_id === $target->id && $source->visit_date->toDateString() === $targetDate), 422);
        abort_if($targetDate > LocalTime::now()->toDateString(), 422, 'Tanggal tujuan tidak boleh di masa depan.');
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['mutationReason' => 'Alasan koreksi tujuan wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $source, $target, $targetDate, $version, $reason) {
            TourismDestination::query()->whereIn('id', [$source->tourism_destination_id, $target->id])->orderBy('id')->lockForUpdate()->get();
            $existing = TourismDailyVisit::query()->where('tourism_destination_id', $target->id)->whereDate('visit_date', $targetDate)->lockForUpdate()->first();
            if ($existing && $existing->status === 'RECORDED') {
                throw ValidationException::withMessages(['mutationReason' => 'Tujuan sudah memiliki rekap aktif.']);
            }
            $operation = (string) Str::ulid();
            $before = $source->toArray();
            $changed = TourismDailyVisit::query()->whereKey($source->id)->where('lock_version', $version)->where('status', 'RECORDED')->update(['status' => 'CANCELLED', 'cancellation_reason' => trim($reason), 'cancelled_by' => $actor->id, 'cancelled_at' => now(), 'updated_by' => $actor->id, 'lock_version' => $version + 1]);
            if ($changed !== 1) {
                throw ValidationException::withMessages(['mutationReason' => 'Rekap sumber telah berubah.']);
            }
            $values = ['tourism_destination_id' => $target->id, 'visit_date' => $targetDate, 'domestic_count' => $source->domestic_count, 'international_count' => $source->international_count, 'unclassified_count' => $source->unclassified_count, 'status' => 'RECORDED', 'source_type' => $source->source_type, 'source_note' => $source->source_note, 'notes' => $source->notes, 'updated_by' => $actor->id, 'cancellation_reason' => null, 'cancelled_by' => null, 'cancelled_at' => null];
            if ($existing) {
                $existingBefore = $existing->toArray();
                $existing->update([...$values, 'lock_version' => $existing->lock_version + 1]);
                $targetVisit = $existing;
            } else {
                $existingBefore = null;
                $targetVisit = TourismDailyVisit::query()->create([...$values, 'recorded_by' => $actor->id, 'lock_version' => 1]);
            }
            $source->refresh();
            $context = ['operation_id' => $operation, 'reason' => trim($reason), 'other_visit_uid' => $targetVisit->uid];
            $this->activity->handle($actor, 'TOURISM_VISIT_MOVED_SOURCE', 'Sumber koreksi tujuan kunjungan dibatalkan.', $source, $before, [...$source->toArray(), ...$context], (int) $source->destination->village_id);
            $this->activity->handle($actor, 'TOURISM_VISIT_MOVED_TARGET', 'Tujuan koreksi kunjungan dicatat.', $targetVisit, $existingBefore, [...$targetVisit->toArray(), ...$context, 'other_visit_uid' => $source->uid], (int) $target->village_id);

            return $targetVisit;
        });
    }

    public function setArchived(User $actor, Model $record, bool $archived, string $reason): void
    {
        $this->manage($actor);
        abort_unless($record instanceof TourismDestination || $record instanceof TourismAttraction || $record instanceof TourismDestinationMedium, 422);
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['mutationReason' => 'Alasan wajib diisi.']);
        }
        $destination = $record instanceof TourismDestination ? $record : $record->destination;
        abort_unless($this->scope->allows($actor, $destination), 403);
        if (! $record instanceof TourismDestination) {
            abort_if($destination->trashed(), 422, 'Pulihkan destinasi terlebih dahulu.');
        }
        DB::transaction(function () use ($actor, $record, $archived, $reason, $destination) {
            TourismDestination::withTrashed()->whereKey($destination->id)->lockForUpdate()->firstOrFail();
            if (! $archived && $record instanceof TourismDestinationMedium && TourismDestinationMedium::query()->where('tourism_destination_id', $destination->id)->count() >= 10) {
                throw ValidationException::withMessages(['mutationReason' => 'Batas 10 foto aktif telah tercapai.']);
            }
            $before = $record->toArray();
            $archived ? $record->delete() : $record->restore();
            $record->refresh();
            $this->activity->handle($actor, $archived ? 'TOURISM_RECORD_ARCHIVED' : 'TOURISM_RECORD_RESTORED', ($archived ? 'Data pariwisata diarsipkan: ' : 'Data pariwisata dipulihkan: ').trim($reason), $record, $before, $record->toArray(), (int) $destination->village_id);
        });
    }

    private function manage(User $actor): void
    {
        abort_unless($actor->hasPermission('pariwisata.manage'), 403);
    }

    private function assertActive(User $actor, TourismDestination $destination): void
    {
        $this->manage($actor);
        abort_unless($this->scope->allows($actor, $destination), 403);
        abort_if($destination->trashed(), 422, 'Destinasi yang diarsipkan tidak dapat diubah.');
    }

    private function duplicateCandidate(int $villageId, string $name, float $lat, float $lng, ?int $ignore): ?TourismDestination
    {
        $normalized = mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));

        return TourismDestination::withTrashed()->where('village_id', $villageId)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->get()->first(function ($item) use ($normalized, $lat, $lng) {
            $same = mb_strtolower(preg_replace('/\s+/u', ' ', trim($item->name))) === $normalized;
            $distance = 6371000 * 2 * asin(sqrt(sin(deg2rad(((float) $item->latitude - $lat) / 2)) ** 2 + cos(deg2rad($lat)) * cos(deg2rad((float) $item->latitude)) * sin(deg2rad(((float) $item->longitude - $lng) / 2)) ** 2));

            return $same || $distance <= 50;
        });
    }
}
