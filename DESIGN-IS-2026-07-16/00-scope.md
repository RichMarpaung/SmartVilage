# 00 — Scope

**Audited:** the authenticated **Dashboard** surface (`/dashboard`) — the only non-auth UI in the app. Role-picker & login excluded per request.

**Component:** `app/Livewire/Dashboard.php` (780 lines) + `resources/views/livewire/dashboard.blade.php` (385 lines) + partials `dashboard-nav.blade.php`, `village-scene.blade.php`.

**Rendered states audited (village role, `kepala.desa@smart-village.test`):**
1. **Dashboard home** (`activePage='dashboard'`) — hero, 4 stat cards, activity timeline, quick links, master-data grid.
2. **Master Data table** (`activePage='master_*'`) — the `@else` branch: header card + table card + pagination.
3. **Master create/edit form** — modal (`$masterFormOpen`), read from source `dashboard.blade.php:319-380`.
4. **Non-master nav items** (Profil Desa, Data Penduduk, Administrasi, Surat Menyurat, Pengaturan).

**Primary user:** desa/kabupaten admin staff. **Primary task:** manage reference/master data (CRUD) and scan operational status.

**Constraints:** Laravel + Livewire v4 + Alpine + Tailwind v4; locked "warm village" emerald palette; user reviews via screenshots.

**Materials:** 4 headless screenshots at 1440px (`scratchpad/aud-*.png`), full source read.
