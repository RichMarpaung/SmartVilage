# 01 — Evidence

## Structural
- Dashboard blade has exactly **two** content branches: `@if ($activePage === 'dashboard')` (`dashboard.blade.php:96`) and `@else` (`:230`). The `@else` resolves `$masterData[$activePage] ?? $masterData['master_provinces']` (`:232`) — every non-dashboard, non-master page silently falls back to the Provinsi table.
- **Dead navigation:** keyless menu items (`configs()`: village `:697-701`, super-admin `:641-644`) get a slug key in the nav partial (`$menu['key'] ?? str($menu['label'])->slug('_')`, `dashboard-nav.blade.php:19`) and render `wire:click="showPage('profil_desa')"` etc. `allowedPages()` (`Dashboard.php:213`) plucks only real `key`s, so these are absent → `showPage()` `abort_unless(..., 404)` (`Dashboard.php:73`). **5 of 7 village sidebar items → 404** (Profil Desa, Data Penduduk, Administrasi, Surat Menyurat, Pengaturan); **4 of 6 super-admin items → 404** (Role & Permission, Pengguna, Audit Sistem, Pengaturan).
- **Duplicate heading** on master page: `$activeMaster['label']` big (`:253`) then `$masterDefinition['label']` again as table header (`:266`) — "Data Provinsi" printed twice within 150px vertical.
- Master table renders only **2 data columns** (KODE, NAMA PROVINSI) + Aksi on a full-width canvas (screenshot `aud-master.png`), leaving a large empty middle and a full empty lower viewport.

## Visual (measured from screenshots + source)
- Spacing: consistent Tailwind scale (`p-4/5/6/8`, `gap-3/4/6`) — coherent.
- Type scale: `text-xs / sm / base / lg / xl / 2xl / 3xl / 5xl` — coherent, one system.
- Color: emerald primary, tone accents (sky/amber/rose) only on home stat cards, warm stone text, cream canvas — coherent.
- **States present:** empty ✅ (`:303` "Data belum tersedia."), disabled ✅ (`:313-314` pagination), focus ✅ (`focus:ring-4 focus:ring-emerald-100` on inputs), error ✅ (validation `:366-368`, toast `:236`), success ✅ (toast). **Missing:** loading/pending (no `wire:loading` anywhere), and dead-link 404 is an unhandled "state".
- Home is dense and figure-rich; **master table is sparse** — tall rows (`py-4`) on 2 columns → low information density, reads empty.

## Copy & Honesty
- Hardcoded placeholder metrics presented as live: village stats `'2.450' / '680' / '42' / '18'` (`Dashboard.php:704-707`), super-admin `'11' role / '56' permission` (`:649-650`), activity timestamps all literal `2 Juli 2026, 09:30 WITA` (`dashboard.blade.php:178`).
- Search box in header is decorative — `<div>` with placeholder text, no input, `⌘K` kbd hint but no handler (`:71-75`).
- Bell shows a permanent unread dot with no notifications behind it (`:76-79`).
- Sidebar labels (Profil Desa, etc.) promise pages that 404 — label→behavior mismatch.

## Weight & Friction
- JS: Livewire + Alpine bundled (`livewire.js`), no custom heavy JS; app JS build ~0KB (`app-*.js` 0.02KB gz).
- `village-hero.png` (1024×1024) loaded on home hero and previously role-picker.
- Idle animations: `animate-ping` on logo spark (×2) and "Hari ini" dot (`:162`) — small, always-on.
- `prefers-reduced-motion: reduce` **is** honored (`app.css` @layer utilities).
- Initial view: 1 decorative notification dot, 0 modals on load.
