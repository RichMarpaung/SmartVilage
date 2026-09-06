# Smart Village Project Instructions

## UI consistency

Before creating or changing UI, inspect the closest existing screen and reuse the project's Blade and Livewire components. Do not introduce a separate visual pattern when an established pattern already exists.

Use these canonical references:

- Data tables, filters, empty states, row actions, and pagination: `resources/views/livewire/population-residents.blade.php`.
- Long create/edit forms: the form modal in `resources/views/livewire/population-residents.blade.php`.
- Read-only detail presentation: use a modal, not an inline panel below the list.
- Shared controls: reuse `x-button`, `x-input`, `x-select`, `x-textarea`, `x-modal`, `x-toast`, `x-filter.bar`, `x-filter.search`, `x-filter.select`, `x-filter.summary`, and `x-searchable-select`.

All management tables must follow the Data Penduduk pattern:

1. Use one `overflow-hidden` card containing the heading, filters, table, and pagination footer.
2. Put the result summary in a `x-filter.bar` above the search/filter bar.
3. Use a full-width table with a subtle header, bordered rows, alternating row background, hover state, and a right-aligned `Aksi` column.
4. Use a designed empty state with an icon, title, explanation, and primary action when permitted.
5. Use the explicit footer format `Halaman X dari Y` with `Sebelumnya` and `Berikutnya` buttons. Reset to page 1 whenever a filter changes.
6. Open record details in a modal. Keep create/edit forms in a separate scrollable modal with a fixed header and footer.
7. Keep labels and user-facing text in clear Indonesian.

## Data entry and references

- Prefer existing reference data over free-text input whenever the value can be selected reliably.
- Use `x-searchable-select` for large or searchable relations such as residents, villages, institutions, and officials.
- Use `x-select` for bounded choices such as status, gender, assignment type, document type, and other enumerations.
- Store relational identifiers such as `resident_id`, `position_id`, and `institution_id`; do not duplicate their names as the primary source of truth.
- Auto-fill derived identity fields from the selected record and make them read-only where appropriate.
- Keep free-text fields only for genuinely open-ended values such as notes, descriptions, or an explicit fallback when no reference record exists.
- If a fallback manual value is necessary, require a clear reason and preserve whether the value came from reference data or manual entry.

## Application boundaries

- Enforce permissions and regional/village scope on the server for every query and mutation.
- Tempatkan Buku Inventaris dan Kekayaan Desa pada `Keuangan Desa → Inventaris & Kekayaan Desa`, bukan pada Administrasi Desa.
- Follow the existing action/service and audit-trail patterns for state changes.
- Preserve unrelated worktree changes.
- Run focused feature tests and formatting after implementation.
