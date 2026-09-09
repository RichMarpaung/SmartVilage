<?php

namespace App\Actions;

use App\Models\ArchiveFolder;
use App\Models\DigitalArchive;
use App\Models\User;
use App\Support\AdministrationScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageArchiveFolders
{
    private const DEFAULTS = [
        'Persuratan' => ['Surat Masuk', 'Surat Keluar'],
        'Produk Hukum' => ['SK Kepala Desa', 'Perdes', 'Perkades'],
        'Pelayanan Masyarakat' => [],
        'Dokumen Kependudukan' => [],
        'Dokumentasi' => ['Foto', 'Video'],
        'Lainnya' => [],
    ];

    public function __construct(
        private readonly AdministrationScope $scope,
        private readonly RecordUserActivity $activity,
    ) {}

    /** @return Collection<int, ArchiveFolder> */
    public function ensureDefaults(int $villageId): Collection
    {
        return DB::transaction(function () use ($villageId): Collection {
            foreach (self::DEFAULTS as $rootName => $children) {
                $root = $this->firstOrCreate($villageId, null, $rootName, true);
                foreach ($children as $position => $childName) {
                    $child = $this->firstOrCreate($villageId, $root->id, $childName, true);
                    if ($child->sort_order !== $position) {
                        $child->update(['sort_order' => $position]);
                    }
                }
            }

            return ArchiveFolder::query()->where('village_id', $villageId)
                ->orderBy('parent_id')->orderBy('sort_order')->orderBy('name')->get();
        });
    }

    public function defaultFolder(int $villageId, string $category): ArchiveFolder
    {
        $folders = $this->ensureDefaults($villageId);
        [$root, $child] = match ($category) {
            'INCOMING_LETTER' => ['Persuratan', 'Surat Masuk'],
            'OUTGOING_LETTER' => ['Persuratan', 'Surat Keluar'],
            'DECREE' => ['Produk Hukum', 'SK Kepala Desa'],
            'VILLAGE_REGULATION' => ['Produk Hukum', 'Perdes'],
            'HEAD_REGULATION' => ['Produk Hukum', 'Perkades'],
            'PHOTO' => ['Dokumentasi', 'Foto'],
            'VIDEO' => ['Dokumentasi', 'Video'],
            'RESIDENT_DOCUMENT' => ['Dokumen Kependudukan', null],
            'PUBLIC_SERVICE_LETTER' => ['Pelayanan Masyarakat', null],
            default => ['Lainnya', null],
        };
        $rootFolder = $folders->first(fn (ArchiveFolder $folder) => $folder->parent_id === null && $folder->name === $root);

        return $child
            ? $folders->first(fn (ArchiveFolder $folder) => $folder->parent_id === $rootFolder?->id && $folder->name === $child)
            : $rootFolder;
    }

    /** @return array<int, array{id: int, uid: string, label: string}> */
    public function options(int $villageId): array
    {
        $folders = $this->ensureDefaults($villageId)
            ->sortBy(fn (ArchiveFolder $folder) => sprintf('%010d-%05d-%s', $folder->parent_id ?? 0, $folder->sort_order, $folder->name));
        $options = [];
        $walk = function (?int $parentId, int $depth) use (&$walk, &$options, $folders): void {
            foreach ($folders->where('parent_id', $parentId) as $folder) {
                $options[] = [
                    'id' => $folder->id,
                    'uid' => $folder->uid,
                    'label' => str_repeat('— ', $depth).$folder->name,
                ];
                $walk($folder->id, $depth + 1);
            }
        };
        $walk(null, 0);

        return $options;
    }

    public function create(User $actor, int $villageId, ?ArchiveFolder $parent, string $name): ArchiveFolder
    {
        $this->authorizeManage($actor, $villageId);
        $this->ensureParent($villageId, $parent);
        $name = $this->validateName($name);
        $this->ensureUniqueName($villageId, $parent?->id, $name);

        $folder = ArchiveFolder::query()->create([
            'village_id' => $villageId, 'parent_id' => $parent?->id,
            'name' => $name, 'created_by' => $actor->id, 'updated_by' => $actor->id,
        ]);
        $this->activity->handle($actor, 'ARCHIVE_FOLDER_CREATED', 'Folder arsip dibuat.', $folder, villageId: $villageId);

        return $folder;
    }

    public function rename(User $actor, ArchiveFolder $folder, string $name): ArchiveFolder
    {
        $this->authorizeManage($actor, $folder->village_id);
        $this->ensureMutable($folder);
        $name = $this->validateName($name);
        $this->ensureUniqueName($folder->village_id, $folder->parent_id, $name, $folder->id);
        $before = $folder->name;
        $folder->update(['name' => $name, 'updated_by' => $actor->id]);
        $this->activity->handle($actor, 'ARCHIVE_FOLDER_RENAMED', 'Nama folder arsip diperbarui.', $folder, before: ['name' => $before], after: ['name' => $name], villageId: $folder->village_id);

        return $folder->fresh();
    }

    public function move(User $actor, ArchiveFolder $folder, ?ArchiveFolder $parent): ArchiveFolder
    {
        $this->authorizeManage($actor, $folder->village_id);
        $this->ensureMutable($folder);
        $this->ensureParent($folder->village_id, $parent);
        abort_if($parent?->id === $folder->id, 422, 'Folder tidak dapat dipindahkan ke dirinya sendiri.');
        if ($parent && $this->descendantIds($folder)->contains($parent->id)) {
            throw ValidationException::withMessages(['folder' => 'Folder tidak dapat dipindahkan ke salah satu subfoldernya.']);
        }
        $this->ensureUniqueName($folder->village_id, $parent?->id, $folder->name, $folder->id);
        $folder->update(['parent_id' => $parent?->id, 'updated_by' => $actor->id]);
        $this->activity->handle($actor, 'ARCHIVE_FOLDER_MOVED', 'Folder arsip dipindahkan.', $folder, villageId: $folder->village_id);

        return $folder->fresh();
    }

    public function delete(User $actor, ArchiveFolder $folder): void
    {
        $this->authorizeManage($actor, $folder->village_id);
        $this->ensureMutable($folder);
        if ($folder->children()->exists() || $folder->archives()->exists()) {
            throw ValidationException::withMessages(['folder' => 'Folder masih berisi subfolder atau arsip. Pindahkan isinya terlebih dahulu.']);
        }
        $this->activity->handle($actor, 'ARCHIVE_FOLDER_DELETED', 'Folder arsip dihapus.', $folder, villageId: $folder->village_id);
        $folder->delete();
    }

    public function moveArchive(User $actor, DigitalArchive $archive, ArchiveFolder $folder): void
    {
        $this->authorizeManage($actor, $archive->village_id);
        abort_unless($folder->village_id === $archive->village_id, 422);
        $archive->update(['archive_folder_id' => $folder->id]);
        $this->activity->handle($actor, 'DIGITAL_ARCHIVE_MOVED', 'Arsip dipindahkan ke folder lain.', $archive, after: ['folder_uid' => $folder->uid]);
    }

    private function firstOrCreate(int $villageId, ?int $parentId, string $name, bool $system): ArchiveFolder
    {
        return ArchiveFolder::query()->firstOrCreate(
            ['village_id' => $villageId, 'parent_id' => $parentId, 'name' => $name],
            ['is_system' => $system],
        );
    }

    private function authorizeManage(User $actor, int $villageId): void
    {
        abort_unless($actor->hasPermission('arsip_digital.manage'), 403);
        abort_unless($this->scope->allowsVillage($actor, $villageId), 403);
    }

    private function ensureParent(int $villageId, ?ArchiveFolder $parent): void
    {
        abort_if($parent && $parent->village_id !== $villageId, 422, 'Folder induk harus berada pada desa yang sama.');
    }

    private function ensureMutable(ArchiveFolder $folder): void
    {
        if ($folder->is_system) {
            throw ValidationException::withMessages(['folder' => 'Folder bawaan tidak dapat diubah atau dihapus.']);
        }
    }

    private function validateName(string $name): string
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 120 || str_contains($name, '/')) {
            throw ValidationException::withMessages(['folder' => 'Nama folder wajib diisi, maksimal 120 karakter, dan tidak boleh mengandung garis miring.']);
        }

        return $name;
    }

    private function ensureUniqueName(int $villageId, ?int $parentId, string $name, ?int $exceptId = null): void
    {
        $exists = ArchiveFolder::query()->where('village_id', $villageId)->where('parent_id', $parentId)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->exists();
        if ($exists) {
            throw ValidationException::withMessages(['folder' => 'Nama folder sudah digunakan pada lokasi ini.']);
        }
    }

    /** @return Collection<int, int> */
    private function descendantIds(ArchiveFolder $folder): Collection
    {
        $found = collect();
        $pending = collect([$folder->id]);
        while ($pending->isNotEmpty()) {
            $children = ArchiveFolder::query()->whereIn('parent_id', $pending)->pluck('id');
            $found = $found->merge($children);
            $pending = $children;
        }

        return $found;
    }
}
