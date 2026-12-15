<?php

namespace App\Livewire;

use App\Models\User;
use App\Support\PopulationAdministrationBookData;
use App\Support\VillageRegisterCatalog;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class VillageBooksWorkspace extends Component
{
    public ?string $activeBook = null;

    public function mount(?string $initialBook = null): void
    {
        $books = $this->accessibleBooks();
        abort_unless($books !== [], 403);

        $requested = $initialBook ?: (string) request()->query('buku', '');
        if ($requested !== '' && isset($books[$requested])) {
            $this->activeBook = $requested;
        }
    }

    public function openBook(string $key): void
    {
        $books = $this->accessibleBooks();
        abort_unless(isset($books[$key]), 403);
        $this->activeBook = $key;
    }

    public function closeBook(): void
    {
        $this->activeBook = null;
    }

    public function render(): View
    {
        $books = $this->accessibleBooks();
        $activeMeta = $this->activeBook ? ($books[$this->activeBook] ?? null) : null;

        return view('livewire.village-books-workspace', [
            'books' => array_values($books),
            'activeMeta' => $activeMeta,
            'totalSubBooks' => collect($books)->sum('book_count'),
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function catalogFor(?User $user): array
    {
        if (! $user instanceof User || $user->isCitizen()) {
            return [];
        }

        $definitions = [
            'administration_regulations' => [
                'key' => 'administration_regulations',
                'category_key' => 'umum_hukum',
                'category' => 'Hukum & Umum',
                'name' => 'Buku Peraturan di Desa',
                'subtitle' => 'Peraturan Desa, Peraturan Bersama Kades, dan Peraturan Kades',
                'description' => 'Pencatatan resmi peraturan desa, penetapan, pengundangan, serta cetak register buku peraturan.',
                'icon' => 'file',
                'tone' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
                'book_count' => 1,
                'allowed' => $user->hasPermission('peraturan_desa.view'),
            ],
            'administration_head_decisions' => [
                'key' => 'administration_head_decisions',
                'category_key' => 'umum_hukum',
                'category' => 'Hukum & Umum',
                'name' => 'Buku Keputusan Kepala Desa',
                'subtitle' => 'Register SK Kepala Desa beserta dokumen & status berlaku',
                'description' => 'Inventarisasi seluruh Keputusan Kepala Desa (SK Kades) secara kronologis dan siap cetak.',
                'icon' => 'check',
                'tone' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
                'book_count' => 1,
                'allowed' => $user->hasPermission('keputusan_kepala_desa.view'),
            ],
            'administration_general_books' => [
                'key' => 'administration_general_books',
                'category_key' => 'umum_hukum',
                'category' => 'Hukum & Umum',
                'name' => 'Buku Administrasi Umum',
                'subtitle' => '3 Buku: Buku Agenda, Buku Ekspedisi, Lembaran & Berita Desa',
                'description' => 'Buku Agenda Surat Masuk/Keluar, Buku Ekspedisi pengiriman surat, serta Buku Lembaran Desa dan Berita Desa.',
                'icon' => 'folder',
                'tone' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
                'book_count' => 3,
                'allowed' => $user->hasPermission('buku_agenda.view')
                    || $user->hasPermission('buku_ekspedisi.view')
                    || $user->hasPermission('buku_lembaran_berita.view'),
            ],
            'population_administration_books' => [
                'key' => 'population_administration_books',
                'category_key' => 'kependudukan',
                'category' => 'Kependudukan',
                'name' => 'Buku Administrasi Penduduk',
                'subtitle' => '5 Buku: Induk, Mutasi, Rekapitulasi, Penduduk Sementara, KTP & KK',
                'description' => 'Lima buku wajib administrasi kependudukan desa (Buku Induk, Mutasi, Rekapitulasi Bulanan, Penduduk Sementara, serta Buku KTP & KK).',
                'icon' => 'users',
                'tone' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
                'book_count' => 5,
                'allowed' => PopulationAdministrationBookData::supportsVillageWideAccess($user)
                    && $user->hasPermission('administrasi_penduduk.view'),
            ],
            'administration_village_lands' => [
                'key' => 'administration_village_lands',
                'category_key' => 'pertanahan',
                'category' => 'Pertanahan',
                'name' => 'Buku Tanah di Desa',
                'subtitle' => 'Register bidang tanah, status hak, penggunaan lahan & peta persil',
                'description' => 'Pencatatan kepemilikan, luas, penggunaan, dan legalitas seluruh bidang tanah di wilayah desa.',
                'icon' => 'map',
                'tone' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                'book_count' => 1,
                'allowed' => $user->hasPermission('tanah_di_desa.view'),
            ],
            'finance_village_land' => [
                'key' => 'finance_village_land',
                'category_key' => 'pertanahan',
                'category' => 'Pertanahan',
                'name' => 'Buku Tanah Kas Desa',
                'subtitle' => 'Register tanah kas / bengkok milik pemerintah desa',
                'description' => 'Pencatatan luas, batas, asal perolehan, dan pemanfaatan tanah kas milik desa.',
                'icon' => 'map',
                'tone' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                'book_count' => 1,
                'allowed' => $user->hasPermission('tanah_kas_desa.view'),
            ],
            'finance_cash_book' => [
                'key' => 'finance_cash_book',
                'category_key' => 'keuangan_aset',
                'category' => 'Keuangan & Aset',
                'name' => 'Buku Kas Umum',
                'subtitle' => 'Catatan mutasi penerimaan, pengeluaran, dan saldo kas desa',
                'description' => 'Buku pencatatan harian seluruh transaksi penerimaan dan pengeluaran kas desa sesuai APBDes.',
                'icon' => 'chart',
                'tone' => 'bg-purple-50 text-purple-800 ring-purple-600/20',
                'book_count' => 1,
                'allowed' => $user->hasPermission('kas_desa.view'),
            ],
            'finance_inventory' => [
                'key' => 'finance_inventory',
                'category_key' => 'keuangan_aset',
                'category' => 'Keuangan & Aset',
                'name' => 'Buku Inventaris & Kekayaan Desa',
                'subtitle' => 'Register barang inventaris, kekayaan, kondisi & nilai perolehan desa',
                'description' => 'Pencatatan seluruh inventaris dan kekayaan milik desa beserta asal usul, kondisi, dan penghapusannya.',
                'icon' => 'folder',
                'tone' => 'bg-purple-50 text-purple-800 ring-purple-600/20',
                'book_count' => 1,
                'allowed' => $user->hasPermission('inventaris_desa.view'),
            ],
        ];

        foreach (VillageRegisterCatalog::groups() as $groupKey => $group) {
            $definitions[$groupKey] = [
                'key' => $group['key'],
                'category_key' => $group['category_key'],
                'category' => $group['category'],
                'name' => $group['name'],
                'subtitle' => $group['subtitle'],
                'description' => $group['description'],
                'icon' => $group['icon'],
                'tone' => $group['tone'],
                'book_count' => count($group['books']),
                'allowed' => $user->hasPermission($group['permission']),
            ];
        }

        $allowed = [];
        foreach ($definitions as $key => $item) {
            if ($item['allowed']) {
                unset($item['allowed']);
                $allowed[$key] = $item;
            }
        }

        return $allowed;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function accessibleBooks(): array
    {
        return self::catalogFor(auth()->user());
    }
}
