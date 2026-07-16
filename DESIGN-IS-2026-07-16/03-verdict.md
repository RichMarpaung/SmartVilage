# 03 — Verdict

**REDESIGN — scoped to the Master-Data CRUD surface and the sidebar navigation (18/30).** The dashboard home and the underlying "warm village" design system are genuinely strong and must be preserved; the stiffness the user feels lives entirely in the inner data screens (aesthetic #3 = 1) and in navigation that promises pages it 404s (honest #6 = 1), so those two surfaces are rebuilt from purpose rather than restyled.

Total 18 is below the REFINE threshold (≥20), driven by two load-bearing failures on the screen admins use most — not by the home, which scores well. Scope is therefore the master surface + nav, not the whole dashboard.

## Highest-leverage moves
1. **#3 Aesthetic — rebuild the Master-Data screen as one cohesive card.** Merge the redundant header card into the table card (kill the duplicate "Data Provinsi" heading `:253`+`:266`); give the table real density — row index/avatar chip, zebra or tighter `py-3` rows, a right-aligned action column that hugs content, and a constrained `max-w` so it doesn't float across a void. Fill the empty lower viewport with a compact summary strip or leave the ornament to close it. Evidence: `dashboard.blade.php:249-317`, `aud-master.png`.
2. **#6 Honest — make the sidebar tell the truth.** Either build the 5 missing pages or mark keyless items as "Segera hadir" / disabled (not clickable) so nothing 404s. Evidence: `Dashboard.php:73,213,697-701`; `dashboard-nav.blade.php:19`.
3. **#6 Honest — stop faking capabilities.** Wire the header search to the master search (or remove it), drop the permanent bell dot unless notifications exist, and label placeholder metrics as sample data until wired. Evidence: `dashboard.blade.php:71-79`; `Dashboard.php:704-707`.
4. **#8 Thorough — add loading/skeleton states.** Add `wire:loading` skeletons on the table and a busy state on Simpan/pagination. Evidence: no `wire:loading` in `dashboard.blade.php`.
5. **#2 Useful — a real empty/first-run table treatment.** Replace the bare "Data belum tersedia." cell (`:303`) with an illustrated empty state + primary "Tambah Data" CTA so new modules don't read as broken.

## Preserve (do NOT touch)
- Design system tokens: emerald palette, warm stone text, cream canvas, spacing/type scale.
- Dashboard **home** (hero, stat cards, activity timeline, quick links, master grid) — `dashboard.blade.php:96-229`.
- Sidebar shell, dot-grid ornament, `village-scene` footer.
