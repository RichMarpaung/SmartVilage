<x-layouts.app title="Ganti Password - Smart Village">
    <main class="grid min-h-screen place-items-center px-4 py-10">
        <section class="w-full max-w-lg rounded-[2rem] border border-white/80 bg-white/95 p-6 shadow-xl shadow-emerald-950/10 sm:p-8">
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100">
                <x-icon name="lock" class="h-6 w-6" />
            </span>
            <p class="mt-5 text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Keamanan Akun</p>
            <h1 class="mt-2 text-2xl font-bold text-stone-900">Buat password pribadi</h1>
            <p class="mt-2 text-sm leading-6 text-stone-500">Password sementara hanya boleh digunakan sekali. Gunakan minimal 12 karakter dengan huruf besar, huruf kecil, dan angka.</p>

            <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-5">
                @csrf
                @method('PUT')

                <label class="block">
                    <span class="mb-2 block text-sm font-bold text-stone-700">Password sementara</span>
                    <x-input type="password" name="current_password" autocomplete="current-password" required />
                    @error('current_password')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label class="block">
                    <span class="mb-2 block text-sm font-bold text-stone-700">Password baru</span>
                    <x-input type="password" name="password" autocomplete="new-password" required />
                    @error('password')<span class="mt-2 block text-sm font-semibold text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label class="block">
                    <span class="mb-2 block text-sm font-bold text-stone-700">Ulangi password baru</span>
                    <x-input type="password" name="password_confirmation" autocomplete="new-password" required />
                </label>

                <div class="flex flex-wrap justify-end gap-3 border-t border-stone-100 pt-5">
                    <x-button type="submit">Simpan Password</x-button>
                </div>
            </form>
        </section>
    </main>
</x-layouts.app>
