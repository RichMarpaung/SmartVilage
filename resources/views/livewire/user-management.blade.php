<div>
    @php
        $sectionMeta = [
            'user_accounts' => ['Pengguna', 'Kelola akun, role, cakupan wilayah, dan status akses.', 'users'],
            'user_roles' => ['Role & Hak Akses', 'Atur permission untuk setiap role sistem.', 'shield'],
            'user_permissions' => ['Permission', 'Katalog hak akses sistem yang tersedia.', 'lock'],
            'user_login_audits' => ['Audit Login', 'Riwayat login berhasil dan gagal pada seluruh portal.', 'clock'],
            'user_activities' => ['Aktivitas Pengguna', 'Audit perubahan akun dan hak akses oleh Super Admin.', 'file'],
        ][$section];
    @endphp

    <x-toast :notice="$notice" :error="$error" :seq="$flash">
        @if($generatedPassword)
            <p class="mt-2 select-all rounded-xl bg-stone-900 px-3 py-2 font-mono text-sm font-bold tracking-wider text-white">{{ $generatedPassword }}</p>
        @endif
    </x-toast>

    <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/90 shadow-lg shadow-emerald-950/5 backdrop-blur">
        <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
            <div><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-[0.62rem] font-bold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-emerald-100">Super Admin</span><h2 class="mt-2.5 text-2xl font-bold tracking-tight text-stone-900">{{ $sectionMeta[0] }}</h2><p class="mt-1.5 text-sm leading-6 text-stone-500">{{ $sectionMeta[1] }}</p></div>
            @if ($section === 'user_accounts')
                <x-button variant="primary" wire:click="openCreate"><x-icon name="file-plus" class="h-4 w-4" /> Tambah Pengguna</x-button>
            @endif
        </div>

        @if (!in_array($section, ['user_accounts', 'user_roles'], true))
            <x-filter.bar>
                <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" />
                <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari data..." :label="'Cari '.$sectionMeta[0]" loading-target="search" wrapper-class="w-full sm:w-80" />
            </x-filter.bar>
        @endif

        @if ($section === 'user_accounts')
            <div class="grid gap-3 border-t border-stone-100 bg-stone-50/40 p-5 sm:grid-cols-2 xl:grid-cols-4 sm:px-6">
                @foreach ([
                    ['label' => 'Total akun', 'value' => $accountStats['total'], 'icon' => 'users', 'tone' => 'bg-sky-50 text-sky-600 ring-sky-100'],
                    ['label' => 'Akun aktif', 'value' => $accountStats['active'], 'icon' => 'check', 'tone' => 'bg-emerald-50 text-emerald-600 ring-emerald-100'],
                    ['label' => 'Akun nonaktif', 'value' => $accountStats['inactive'], 'icon' => 'alert', 'tone' => 'bg-rose-50 text-rose-600 ring-rose-100'],
                    ['label' => 'Terhubung penduduk', 'value' => $accountStats['linked'], 'icon' => 'user', 'tone' => 'bg-amber-50 text-amber-600 ring-amber-100'],
                ] as $stat)
                    <article class="flex items-center justify-between rounded-2xl border border-white bg-white p-4 shadow-sm">
                        <div><p class="text-xs font-semibold text-stone-500">{{ $stat['label'] }}</p><p class="mt-1 text-2xl font-bold tabular-nums text-stone-900">{{ number_format($stat['value'], 0, ',', '.') }}</p></div>
                        <span class="grid h-10 w-10 place-items-center rounded-xl ring-1 ring-inset {{ $stat['tone'] }}"><x-icon :name="$stat['icon']" class="h-5 w-5" /></span>
                    </article>
                @endforeach
            </div>

            <div class="border-t border-stone-100">
                <x-filter.bar layout="accounts" class="border-t-0 py-4">
                    <x-filter.search wire:model.live.debounce.300ms="search" placeholder="Cari nama, email, username, atau NIK..." label="Cari pengguna" loading-target="search" />
                    <x-filter.select wire:model.live="roleFilter" label="Filter role"><option value="">Semua role</option>@foreach($roleOptions as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</x-filter.select>
                    <x-filter.select wire:model.live="statusFilter" label="Filter status akun"><option value="">Semua status</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option></x-filter.select>
                    @if($search !== '' || $roleFilter !== '' || $statusFilter !== '')<x-filter.reset wire:click="clearAccountFilters" />@endif
                </x-filter.bar>
                <x-filter.summary :total="$table['total']" :from="$table['from']" :to="$table['to']" noun="akun ditemukan" class="px-5 pb-4 text-xs font-medium sm:px-6" />
            </div>

            <div class="overflow-x-auto border-t border-stone-100">
                <table class="min-w-[72rem] w-full">
                    <thead><tr class="bg-stone-50/70 text-left">@foreach(['Pengguna','Role & cakupan','Status','Login terakhir','Aksi'] as $heading)<th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500 {{ $heading === 'Aksi' ? 'text-right' : '' }}">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse($table['rows'] as $user)
                            @php
                                $role = $user->roles->first();
                                $scopeKey = $user->scope_type && $user->scope_id ? $user->scope_type.':'.$user->scope_id : null;
                                $scopeTypeLabel = match($user->scope_type) { 'regency' => 'Kabupaten', 'district' => 'Kecamatan', 'village' => 'Desa', 'community_unit' => 'RW', 'neighborhood_unit' => 'RT', default => 'Global / pribadi' };
                                $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                            @endphp
                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/25 hover:bg-emerald-50/40">
                                <td class="px-5 py-4"><div class="flex items-center gap-3"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-sm font-bold text-emerald-700 ring-1 ring-emerald-100">{{ $initials }}</span><div><div class="flex items-center gap-2"><p class="text-sm font-bold text-stone-800">{{ $user->name }}</p>@if($user->is(auth()->user()))<span class="rounded-full bg-violet-50 px-2 py-0.5 text-[0.62rem] font-bold text-violet-700">Anda</span>@endif</div><p class="mt-0.5 text-xs text-stone-500">{{ $user->email }} · {{ '@'.$user->username }}</p>@if($user->resident)<p class="mt-1 inline-flex items-center gap-1 text-xs font-semibold tabular-nums text-emerald-700"><x-icon name="user" class="h-3 w-3" /> NIK {{ \App\Support\SensitiveData::maskIdentifier($user->resident->nik) }}</p>@else<p class="mt-1 text-xs text-stone-400">Belum terhubung ke penduduk</p>@endif</div></div></td>
                                <td class="px-5 py-4"><span class="inline-flex rounded-full bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-700 ring-1 ring-sky-100">{{ $role?->name ?? 'Tanpa role' }}</span>@if($user->institution)<p class="mt-2 text-sm font-semibold text-stone-700">{{ $user->institution->name }}</p>@if($user->division)<p class="mt-0.5 text-xs font-medium text-emerald-700">{{ $user->division->name }}</p>@endif @endif<p class="mt-1 text-sm font-semibold text-stone-700">{{ $scopeKey ? ($scopeLabels[$scopeKey] ?? 'Wilayah tidak ditemukan') : $scopeTypeLabel }}</p>@if($scopeKey)<p class="mt-0.5 text-xs text-stone-400">Cakupan {{ $scopeTypeLabel }}</p>@endif</td>
                                <td class="px-5 py-4"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold ring-1 ring-inset {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-rose-50 text-rose-700 ring-rose-100' }}"><span class="h-1.5 w-1.5 rounded-full {{ $user->is_active ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="px-5 py-4">@if($user->last_login_at)<p class="text-sm font-semibold text-stone-700">{{ $user->last_login_at->format('d M Y') }}</p><p class="mt-0.5 text-xs text-stone-400">pukul {{ $user->last_login_at->format('H:i') }}</p>@else<p class="text-sm font-medium text-stone-400">Belum pernah login</p>@endif</td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <x-button variant="soft" size="sm" wire:click="openEdit('{{ $user->uid }}')"><x-icon name="pencil" class="h-3.5 w-3.5" /> Edit</x-button>
                                        <details class="group relative">
                                            <summary aria-label="Aksi lainnya" class="grid h-9 w-9 cursor-pointer list-none place-items-center rounded-xl border border-stone-200 bg-white text-lg font-bold leading-none text-stone-500 transition hover:bg-stone-50 [&::-webkit-details-marker]:hidden">···</summary>
                                            <div class="absolute right-0 z-20 mt-2 w-52 overflow-hidden rounded-2xl border border-stone-100 bg-white p-1.5 shadow-xl shadow-stone-900/10">
                                                <x-confirm-dialog action="resetPassword('{{ $user->uid }}')" title="Reset password?" message="Password lama tidak akan dapat digunakan lagi. Password sementara baru hanya ditampilkan satu kali." confirm-label="Reset password" variant="warning">
                                                    <x-slot:trigger><button type="button" class="flex w-full cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-amber-700 hover:bg-amber-50"><x-icon name="lock" class="h-4 w-4" /> Reset password</button></x-slot:trigger>
                                                </x-confirm-dialog>
                                                @if(!$user->is(auth()->user()))
                                                    <x-confirm-dialog action="toggleStatus('{{ $user->uid }}')" :title="$user->is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?'" :message="$user->is_active ? 'Pengguna tidak akan dapat masuk sampai akun diaktifkan kembali.' : 'Pengguna akan kembali dapat masuk sesuai role dan cakupan wilayahnya.'" :confirm-label="$user->is_active ? 'Nonaktifkan' : 'Aktifkan'" :variant="$user->is_active ? 'danger' : 'primary'">
                                                        <x-slot:trigger><button type="button" class="flex w-full cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold {{ $user->is_active ? 'text-rose-700 hover:bg-rose-50' : 'text-emerald-700 hover:bg-emerald-50' }}"><x-icon :name="$user->is_active ? 'alert' : 'check'" class="h-4 w-4" /> {{ $user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</button></x-slot:trigger>
                                                    </x-confirm-dialog>
                                                @endif
                                            </div>
                                        </details>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="border-t border-stone-100"><td colspan="5" class="px-5 py-16"><div class="mx-auto flex max-w-sm flex-col items-center text-center"><span class="grid h-16 w-16 place-items-center rounded-3xl bg-emerald-50 text-emerald-500 ring-1 ring-emerald-100"><x-icon :name="$search !== '' ? 'search' : 'users'" class="h-7 w-7" /></span><p class="mt-4 font-bold text-stone-800">{{ $search !== '' || $roleFilter !== '' || $statusFilter !== '' ? 'Pengguna tidak ditemukan' : 'Belum ada pengguna' }}</p><p class="mt-1 text-sm text-stone-500">{{ $search !== '' || $roleFilter !== '' || $statusFilter !== '' ? 'Coba ubah kata kunci atau filter.' : 'Tambahkan akun pertama untuk mulai mengatur akses.' }}</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @elseif ($section === 'user_roles')
            @php
                $permissionTotal = $permissionsByModule->flatten()->count();
            @endphp
            <div class="border-t border-stone-100 bg-emerald-50/35 px-5 py-4 sm:px-6"><div class="flex items-start gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-emerald-600 ring-1 ring-emerald-100"><x-icon name="shield" class="h-5 w-5" /></span><div><p class="text-sm font-bold text-emerald-900">Hak akses berbasis role</p><p class="mt-1 text-sm leading-6 text-emerald-800/70">Perubahan permission berlaku untuk semua pengguna yang memiliki role tersebut. Super Admin selalu memiliki akses penuh.</p></div></div></div>
            <div class="grid gap-4 border-t border-stone-100 p-5 sm:grid-cols-2 xl:grid-cols-3 sm:p-6">
                @foreach($roles as $role)
                    @php
                        $coverage = $role->code === 'super_admin' ? 100 : ($permissionTotal ? round(($role->permissions_count / $permissionTotal) * 100) : 0);
                    @endphp
                    <article class="group flex min-h-72 flex-col rounded-3xl border border-stone-100 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-emerald-100 hover:shadow-lg hover:shadow-emerald-950/5"><div class="flex items-start justify-between gap-3"><span class="grid h-11 w-11 place-items-center rounded-2xl {{ $role->code === 'super_admin' ? 'bg-violet-50 text-violet-600 ring-violet-100' : 'bg-emerald-50 text-emerald-600 ring-emerald-100' }} ring-1"><x-icon name="shield" class="h-5 w-5" /></span><span class="rounded-full bg-stone-50 px-2.5 py-1 text-xs font-bold text-stone-500 ring-1 ring-stone-100">{{ $role->users_count }} pengguna</span></div><h3 class="mt-4 text-base font-bold text-stone-900">{{ $role->name }}</h3><p class="mt-1 font-mono text-[0.68rem] text-stone-400">{{ $role->code }}</p><p class="mt-3 text-sm leading-6 text-stone-500">{{ $role->description }}</p><div class="mt-4"><div class="flex justify-between text-xs font-semibold"><span class="text-stone-500">Cakupan hak akses</span><span class="tabular-nums text-stone-700">{{ $role->code === 'super_admin' ? 'Penuh' : $role->permissions_count.' / '.$permissionTotal }}</span></div><div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100"><span class="block h-full rounded-full {{ $role->code === 'super_admin' ? 'bg-violet-500' : 'bg-emerald-500' }}" style="width: {{ $coverage }}%"></span></div></div><div class="mt-auto pt-5">@if($role->code !== 'super_admin')<button type="button" wire:click="openRoleAccess('{{ $role->uid }}')" class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2.5 text-sm font-bold text-emerald-700 transition hover:bg-emerald-100"><x-icon name="lock" class="h-4 w-4" /> Atur hak akses</button>@else<span class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-violet-50 px-3 py-2.5 text-sm font-bold text-violet-700"><x-icon name="check" class="h-4 w-4" /> Akses penuh</span>@endif</div></article>
                @endforeach
            </div>
        @elseif ($section === 'user_permissions')
            <div class="overflow-x-auto border-t border-stone-100"><table class="min-w-full"><thead><tr class="bg-stone-50/70 text-left"><th class="px-5 py-3 text-xs font-bold uppercase text-stone-500">Hak Akses</th><th class="px-5 py-3 text-xs font-bold uppercase text-stone-500">Kode Teknis</th><th class="px-5 py-3 text-xs font-bold uppercase text-stone-500">Modul</th><th class="px-5 py-3 text-xs font-bold uppercase text-stone-500">Tindakan</th></tr></thead><tbody>@foreach($table['rows'] as $permission)@php $moduleMeta = $permissionModules[$permission->module] ?? null; @endphp<tr class="border-t border-stone-100 odd:bg-stone-50/30"><td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $permission->name }}</p><p class="mt-1 max-w-xl text-xs leading-5 text-stone-500">{{ $moduleMeta['description'] ?? 'Hak akses fitur sistem.' }}</p></td><td class="px-5 py-3.5 font-mono text-xs text-emerald-700">{{ $permission->code }}</td><td class="px-5 py-3.5 text-sm font-semibold text-stone-700">{{ $moduleMeta['label'] ?? str($permission->module)->replace('_', ' ')->title() }}</td><td class="px-5 py-3.5"><span class="inline-flex rounded-full bg-stone-100 px-2.5 py-1 text-xs font-bold text-stone-600">{{ \App\Support\PermissionCatalog::actionLabel($permission->action) }}</span></td></tr>@endforeach</tbody></table></div>
        @elseif ($section === 'user_login_audits')
            <div class="overflow-x-auto border-t border-stone-100"><table class="min-w-full"><thead><tr class="bg-stone-50/70 text-left">@foreach(['Waktu','Pengguna','Portal','Status','IP / Perangkat'] as $h)<th class="px-5 py-3 text-xs font-bold uppercase text-stone-500">{{ $h }}</th>@endforeach</tr></thead><tbody>@forelse($table['rows'] as $audit)<tr class="border-t border-stone-100 odd:bg-stone-50/30"><td class="px-5 py-3.5 whitespace-nowrap text-sm text-stone-600">{{ $audit->occurred_at->format('d/m/Y H:i:s') }}</td><td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $audit->user?->name ?? $audit->identifier }}</p><p class="text-xs text-stone-400">{{ $audit->identifier }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">{{ $audit->portal }}</td><td class="px-5 py-3.5"><x-workflow-status :status="$audit->status" context="login_audit" :label="$audit->status === 'SUCCESS' ? 'Berhasil' : 'Gagal'" />@if($audit->failure_reason)<p class="mt-1 text-xs text-rose-500">{{ $audit->failure_reason }}</p>@endif</td><td class="max-w-xs px-5 py-3.5 text-xs text-stone-500"><p>{{ $audit->ip_address ?? '-' }}</p><p class="mt-1 truncate">{{ $audit->user_agent ?? '-' }}</p></td></tr>@empty<tr><td colspan="5" class="px-5 py-16 text-center text-stone-500">Belum ada audit login.</td></tr>@endforelse</tbody></table></div>
        @else
            <div class="overflow-x-auto border-t border-stone-100"><table class="min-w-full"><thead><tr class="bg-stone-50/70 text-left">@foreach(['Waktu','Pelaku','Aktivitas','Pengguna Terkait','IP'] as $h)<th class="px-5 py-3 text-xs font-bold uppercase text-stone-500">{{ $h }}</th>@endforeach</tr></thead><tbody>@forelse($table['rows'] as $log)<tr class="border-t border-stone-100 odd:bg-stone-50/30"><td class="px-5 py-3.5 whitespace-nowrap text-sm text-stone-600">{{ $log->occurred_at->format('d/m/Y H:i:s') }}</td><td class="px-5 py-3.5 text-sm font-bold text-stone-800">{{ $log->actor?->name ?? 'Sistem' }}</td><td class="px-5 py-3.5"><p class="text-sm font-bold text-stone-800">{{ $log->description }}</p><p class="mt-1 font-mono text-xs text-emerald-700">{{ $log->action }}</p></td><td class="px-5 py-3.5 text-sm text-stone-600">{{ $log->subjectUser?->name ?? '-' }}</td><td class="px-5 py-3.5 text-xs text-stone-500">{{ $log->ip_address ?? '-' }}</td></tr>@empty<tr><td colspan="5" class="px-5 py-16 text-center text-stone-500">Belum ada aktivitas pengguna.</td></tr>@endforelse</tbody></table></div>
        @endif

        @if ($section !== 'user_roles' && $table['lastPage'] > 1)
            <div class="flex justify-between border-t border-stone-100 px-5 py-4"><p class="text-sm text-stone-500">Halaman {{ $table['page'] }} dari {{ $table['lastPage'] }}</p><div class="flex gap-2"><x-button variant="secondary" wire:click="previousPage" :disabled="$table['page']<=1">Sebelumnya</x-button><x-button variant="secondary" wire:click="nextPage" :disabled="$table['page'] >= $table['lastPage']">Berikutnya</x-button></div></div>
        @endif
    </section>

    @if($formOpen)
        @php
            $input = 'h-12 w-full rounded-2xl border border-stone-200 bg-white px-4 text-sm font-medium text-stone-700 outline-none transition focus:border-emerald-400 focus:ring-4 focus:ring-emerald-100';
            $scopeLabel = match($scopeType) { 'regency' => 'Kabupaten', 'district' => 'Kecamatan', 'village' => 'Desa', 'community_unit' => 'RW', 'neighborhood_unit' => 'RT', default => null };
        @endphp
        <div class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm">
            <div class="flex max-h-[calc(100vh-2rem)] w-full max-w-4xl flex-col overflow-hidden rounded-[1.7rem] bg-white shadow-2xl shadow-emerald-950/20">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">{{ $editingUid ? 'Edit pengguna' : 'Pengguna baru' }}</p><h3 class="mt-1 text-xl font-bold text-stone-900">Akun dan Hak Akses</h3><p class="mt-1 text-sm text-stone-500">Lengkapi identitas akun, lalu tentukan role dan wilayah kewenangannya.</p></div><button type="button" wire:click="closeForm" aria-label="Tutup" class="grid h-10 w-10 shrink-0 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100 hover:text-stone-800"><x-icon name="close" class="h-5 w-5" /></button></div>
                <form wire:submit="save" class="min-h-0 flex-1 overflow-y-auto">
                    <div class="space-y-5 p-5 sm:p-6">
                        <section class="rounded-3xl border border-stone-100 bg-stone-50/50 p-4 sm:p-5"><div class="mb-4 flex items-start gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-sm font-bold text-emerald-700 ring-1 ring-emerald-100">1</span><div><h4 class="text-sm font-bold text-stone-800">Data penduduk</h4><p class="mt-0.5 text-xs leading-5 text-stone-500">Opsional untuk akun petugas, wajib untuk akun masyarakat.</p></div></div><label><span class="mb-2 block text-sm font-bold text-stone-700">Cari nama atau NIK</span><div class="flex gap-2"><div class="relative flex-1"><x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" /><input wire:model.live.debounce.300ms="residentSearch" placeholder="Contoh: Warga Desa atau 7306..." class="{{ $input }} pl-11"></div>@if($userForm['resident_id'])<button type="button" wire:click="clearResident" class="cursor-pointer rounded-2xl border border-rose-100 bg-rose-50 px-4 text-sm font-bold text-rose-700 transition hover:bg-rose-100">Lepas</button>@endif</div></label>@if($userForm['resident_id'])<p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700"><x-icon name="check" class="h-3.5 w-3.5" /> Data penduduk terhubung</p>@endif @if($residentOptions)<div class="mt-2 max-h-40 overflow-y-auto rounded-2xl border border-stone-200 bg-white p-1.5 shadow-lg">@foreach($residentOptions as $id=>$label)<button type="button" wire:click="selectResident({{ $id }})" class="flex w-full cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-stone-700 transition hover:bg-emerald-50 hover:text-emerald-800"><x-icon name="user" class="h-4 w-4 text-stone-400" /> {{ $label }}</button>@endforeach</div>@endif @error('userForm.resident_id')<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror</section>

                        <section class="rounded-3xl border border-stone-100 bg-white p-4 ring-1 ring-stone-50 sm:p-5"><div class="mb-4 flex items-start gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sm font-bold text-sky-700 ring-1 ring-sky-100">2</span><div><h4 class="text-sm font-bold text-stone-800">Informasi akun</h4><p class="mt-0.5 text-xs leading-5 text-stone-500">Informasi yang dipakai untuk identitas dan proses login.</p></div></div><div class="grid gap-4 sm:grid-cols-2">@foreach([['name','Nama lengkap','Nama sesuai identitas'],['email','Email','nama@contoh.id'],['phone','Nomor HP','08xxxxxxxxxx'],['username','Username','Tanpa spasi']] as [$field,$label,$placeholder])<label><span class="mb-2 block text-sm font-bold text-stone-700">{{ $label }}</span><x-input type="{{ $field==='email'?'email':'text' }}" wire:model="userForm.{{ $field }}" placeholder="{{ $placeholder }}" />@error('userForm.'.$field)<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror</label>@endforeach</div></section>

                        <section class="rounded-3xl border border-stone-100 bg-stone-50/50 p-4 sm:p-5">
                            <div class="mb-4 flex items-start gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-violet-50 text-sm font-bold text-violet-700 ring-1 ring-violet-100">3</span><div><h4 class="text-sm font-bold text-stone-800">Role dan keamanan</h4><p class="mt-0.5 text-xs leading-5 text-stone-500">Role menentukan menu dan tindakan; wilayah membatasi data yang dapat dilihat.</p></div></div>
                            <div class="grid gap-4 sm:grid-cols-2"><label><span class="mb-2 block text-sm font-bold text-stone-700">Role</span><x-select wire:model.live="userForm.role_code"><option value="">Pilih role pengguna</option>@foreach($roleOptions as $code=>$name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</x-select>@error('userForm.role_code')<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror</label><label><span class="mb-2 block text-sm font-bold text-stone-700">Password {{ $editingUid ? 'baru' : 'awal' }}</span><x-input type="password" wire:model="userForm.password" placeholder="{{ $editingUid ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}" />@error('userForm.password')<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror</label></div>
                            @if(($userForm['role_code'] ?? '') !== 'masyarakat')
                                <div class="mt-4"><x-searchable-select label="Instansi asal {{ in_array($userForm['role_code'] ?? '', ['operator_dinas', 'petugas_dinas'], true) ? '(wajib)' : '(opsional)' }}" search-model="institutionSearch" select-action="selectInstitution" :options="$institutionOptions" :search-value="$institutionSearch" :selected-value="$userForm['institution_id'] ?? null" placeholder="Cari instansi..." />@error('userForm.institution_id')<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror</div>
                                @if(!empty($divisionOptions))
                                    <div class="mt-4"><label class="block"><span class="mb-2 block text-sm font-bold text-stone-700">Bidang / Unit Kerja {{ ($userForm['role_code'] ?? '') === 'petugas_dinas' ? '(bidang pelaksana)' : '(opsional)' }}</span><x-select wire:model="userForm.institution_division_id"><option value="">Semua Bidang / Operator Dinas</option>@foreach($divisionOptions as $divId => $divName)<option value="{{ $divId }}">{{ $divName }}</option>@endforeach</x-select></label>@error('userForm.institution_division_id')<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror</div>
                                @endif
                            @endif
                            @if($scopeType)
                                <div class="mt-4 rounded-2xl border border-violet-100 bg-violet-50/50 p-4">
                                    <div class="mb-3"><p class="text-sm font-bold text-violet-900">Wilayah kewenangan · {{ $scopeLabel }}</p><p class="mt-1 text-xs leading-5 text-violet-700/70">Pilih wilayah secara berjenjang agar akun hanya mengakses data dalam cakupan yang benar.</p></div>
                                    <div class="grid gap-3 {{ in_array($scopeType, ['community_unit','neighborhood_unit']) ? 'lg:grid-cols-4' : ($scopeType === 'village' ? 'lg:grid-cols-3' : ($scopeType === 'district' ? 'sm:grid-cols-2' : '')) }}">
                                        <label><span class="mb-2 block text-xs font-bold uppercase tracking-wider text-violet-700">Kabupaten</span><select wire:model.live="{{ $scopeType === 'regency' ? 'userForm.scope_id' : 'scopeRegencyId' }}" class="{{ $input }} border-violet-100"><option value="">Pilih kabupaten</option>@foreach($regencyOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
                                        @if(in_array($scopeType, ['district', 'village', 'community_unit', 'neighborhood_unit'], true))
                                            <label><span class="mb-2 block text-xs font-bold uppercase tracking-wider text-violet-700">Kecamatan</span><select wire:model.live="{{ $scopeType === 'district' ? 'userForm.scope_id' : 'scopeDistrictId' }}" @disabled(!$scopeRegencyId) class="{{ $input }} border-violet-100 disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">{{ $scopeRegencyId ? 'Pilih kecamatan' : 'Pilih kabupaten dahulu' }}</option>@foreach($districtOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
                                        @endif
                                        @if(in_array($scopeType, ['village', 'community_unit', 'neighborhood_unit'], true))
                                            <label><span class="mb-2 block text-xs font-bold uppercase tracking-wider text-violet-700">Desa</span><select wire:model.live="{{ $scopeType === 'village' ? 'userForm.scope_id' : 'scopeVillageId' }}" @disabled(!$scopeDistrictId) class="{{ $input }} border-violet-100 disabled:cursor-not-allowed disabled:bg-stone-100"><option value="">{{ $scopeDistrictId ? 'Pilih desa' : 'Pilih kecamatan dahulu' }}</option>@foreach($villageOptions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
                                        @endif
                                        @if($scopeType === 'community_unit')
                                            <label><span class="mb-2 block text-xs font-bold uppercase tracking-wider text-violet-700">RW</span><select wire:model="userForm.scope_id" @disabled(!$scopeVillageId) class="{{ $input }}"><option value="">Pilih RW</option>@foreach($communityUnitOptions as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
                                        @elseif($scopeType === 'neighborhood_unit')
                                            <label><span class="mb-2 block text-xs font-bold uppercase tracking-wider text-violet-700">RT</span><select wire:model="userForm.scope_id" @disabled(!$scopeVillageId) class="{{ $input }}"><option value="">Pilih RT</option>@foreach($neighborhoodUnitOptions as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
                                        @endif
                                    </div>
                                    @error('userForm.scope_id')<p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>@enderror
                                </div>
                            @endif
                            <div class="mt-4 flex items-center justify-between gap-4 rounded-2xl border border-stone-200 bg-white px-4 py-3"><div><p class="text-sm font-bold text-stone-800">Status akun</p><p class="mt-0.5 text-xs text-stone-500">Akun nonaktif tidak dapat masuk ke aplikasi.</p></div><label class="relative inline-flex cursor-pointer items-center"><input type="checkbox" wire:model="userForm.is_active" class="peer sr-only"><span class="h-7 w-12 rounded-full bg-stone-200 transition after:absolute after:left-1 after:top-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-emerald-500 peer-checked:after:translate-x-5"></span><span class="sr-only">Akun aktif</span></label></div>
                        </section>
                    </div>
                    <div class="sticky bottom-0 border-t border-stone-100 bg-white/95 px-5 py-4 backdrop-blur sm:px-6">
                        @if($errors->any())
                            <p role="alert" class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ $errors->first() }}</p>
                        @endif
                        <div class="flex items-center justify-between gap-3"><p class="hidden text-xs text-stone-400 sm:block">Pastikan role dan cakupan wilayah sudah benar.</p><div class="ml-auto flex gap-3"><x-button variant="secondary" wire:click="closeForm">Batal</x-button><x-button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save"><x-icon name="check" class="h-4 w-4" /> Simpan pengguna</x-button></div></div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($roleAccess)
        <div class="fixed inset-0 z-50 grid place-items-center bg-emerald-950/45 p-4 backdrop-blur-sm"><div class="flex max-h-[calc(100vh-2rem)] w-full max-w-5xl flex-col overflow-hidden rounded-[1.7rem] bg-white shadow-2xl shadow-emerald-950/20"><div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5 sm:px-6"><div class="flex items-start gap-3"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100"><x-icon name="shield" class="h-5 w-5" /></span><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Atur hak akses</p><h3 class="mt-1 text-xl font-bold text-stone-900">{{ $roleAccess->name }}</h3><p class="mt-1 max-w-2xl text-sm leading-6 text-stone-500">{{ $roleAccess->description }}</p><p class="mt-1 text-xs text-stone-400"><span class="font-bold tabular-nums text-stone-700">{{ count($selectedPermissions) }}</span> dari {{ $permissionsByModule->flatten()->count() }} hak akses dipilih.</p></div></div><button type="button" wire:click="closeRoleAccess" aria-label="Tutup" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 transition hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button></div><form wire:submit="saveRoleAccess" class="min-h-0 flex flex-1 flex-col"><div class="border-b border-amber-100 bg-amber-50 px-5 py-3 text-sm font-medium leading-6 text-amber-800 sm:px-6"><p>Perubahan ini langsung berlaku untuk seluruh pengguna dengan role <strong>{{ $roleAccess->name }}</strong>.</p><p class="mt-1 text-xs text-amber-700">Permission induk yang diperlukan oleh menu atau tindakan akan disertakan otomatis saat disimpan.</p></div><div class="min-h-0 flex-1 overflow-y-auto p-5 sm:p-6"><div class="grid gap-4 lg:grid-cols-2">@foreach($permissionsByModule as $module=>$modulePermissions)@php $moduleMeta = $permissionModules[$module] ?? null; @endphp<section class="overflow-hidden rounded-3xl border border-stone-100 bg-stone-50/50"><div class="flex items-start justify-between gap-3 border-b border-stone-100 bg-white px-4 py-3"><div><h4 class="text-sm font-bold text-stone-800">{{ $moduleMeta['label'] ?? str($module)->replace('_',' ')->title() }}</h4><p class="mt-1 text-xs leading-5 text-stone-500">{{ $moduleMeta['description'] ?? 'Hak akses fitur sistem.' }}</p><p class="mt-1 text-[0.68rem] font-semibold text-stone-400">{{ $modulePermissions->count() }} tindakan tersedia</p></div><span class="grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon name="lock" class="h-4 w-4" /></span></div><div class="space-y-2 p-3">@foreach($modulePermissions as $permission)<label class="group flex cursor-pointer items-start gap-3 rounded-2xl border border-transparent bg-white p-3 transition hover:border-emerald-100 hover:bg-emerald-50/50"><input type="checkbox" wire:model.live="selectedPermissions" value="{{ $permission->id }}" class="mt-0.5 h-5 w-5 shrink-0 rounded border-stone-300 text-emerald-600 focus:ring-emerald-500"><span><span class="block text-sm font-semibold text-stone-700 group-hover:text-emerald-900">{{ \App\Support\PermissionCatalog::actionLabel($permission->action) }}</span><span class="mt-0.5 block font-mono text-[0.65rem] text-stone-400">{{ $permission->code }}</span></span></label>@endforeach</div></section>@endforeach</div></div><div class="flex shrink-0 items-center justify-between gap-3 border-t border-stone-100 bg-white/95 px-5 py-4 backdrop-blur sm:px-6"><p class="hidden text-xs text-stone-400 sm:block">Hak akses dicatat dalam audit aktivitas.</p><div class="ml-auto flex gap-3"><x-button variant="secondary" wire:click="closeRoleAccess">Batal</x-button><x-button type="submit" variant="primary"><x-icon name="check" class="h-4 w-4" /> Simpan hak akses</x-button></div></div></form></div></div>
    @endif
</div>
