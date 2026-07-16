# 04 — /make-plan Handoff

````
/make-plan Redesign the Smart Village dashboard's Master-Data CRUD surface and fix sidebar navigation honesty. Current design failed a Dieter Rams audit at 18/30, with critical gaps in #3 aesthetic (1) and #6 honest (1). Files: app/Livewire/Dashboard.php, resources/views/livewire/dashboard.blade.php, resources/views/livewire/partials/dashboard-nav.blade.php.

Verdict paragraph (quoted from 03-verdict.md):
> REDESIGN — scoped to the Master-Data CRUD surface and the sidebar navigation (18/30). The dashboard home and the underlying "warm village" design system are genuinely strong and must be preserved; the stiffness the user feels lives entirely in the inner data screens (aesthetic #3 = 1) and in navigation that promises pages it 404s (honest #6 = 1), so those two surfaces are rebuilt from purpose rather than restyled.

Why redesign and not refine: total 18 is below the REFINE threshold and two load-bearing principles (#3 aesthetic, #6 honest) scored 1 on the screen admins use most — restyling won't fix a duplicated heading, a void-filled sparse table, and a navigation that 404s.

Preserve from current design (do NOT touch):
- Design-system tokens: emerald palette, warm stone text, cream canvas, spacing/type scale (resources/css/app.css).
- Dashboard home: hero, stat cards, activity timeline, quick links, master grid (dashboard.blade.php:96-229).
- Sidebar shell + dot-grid ornament + village-scene footer (dashboard.blade.php:36-54, partials/village-scene.blade.php).

Discard (the patterns causing the failures):
- The standalone Master-Data header card (dashboard.blade.php:249-261) + duplicate label (:253 and :266). Caused failure on #3 aesthetic.
- Keyless, non-functional sidebar items rendered as clickable links (dashboard-nav.blade.php:19 + Dashboard.php:73,697-701). Caused failure on #6 honest and #2 useful.
- Fake affordances: decorative header search (dashboard.blade.php:71-75) and permanent bell dot (:76-79). Caused failure on #6 honest.

Top moves from the audit (verbatim):
1. #3 Aesthetic — rebuild the Master-Data screen as ONE cohesive card: merge header into the table card, kill the duplicate heading, add table density (row index/chip, tighter rows, content-hugging right-aligned actions, constrained max-width), and close the empty lower viewport. Evidence: dashboard.blade.php:249-317, aud-master.png.
2. #6 Honest — make the sidebar tell the truth: build the 5 missing pages OR render keyless items as disabled "Segera hadir" (not clickable), so nothing 404s. Evidence: Dashboard.php:73,213,697-701; dashboard-nav.blade.php:19.
3. #6 Honest — stop faking capabilities: wire header search to master search or remove it; drop the bell dot unless real; label placeholder metrics as sample data. Evidence: dashboard.blade.php:71-79; Dashboard.php:704-707.
4. #8 Thorough — add wire:loading skeletons on the table and a busy state on Simpan/pagination. Evidence: no wire:loading in dashboard.blade.php.
5. #2 Useful — replace the bare "Data belum tersedia." cell with an illustrated empty state + primary CTA. Evidence: dashboard.blade.php:303.

Redesign principles in priority order:
1. Honest (#6) — every visible control maps 1:1 to real behavior; nothing 404s, nothing fakes data.
2. Aesthetic (#3) — the master screen obeys the same visible system as the home; density and rhythm, no voids, no duplicate chrome.
3. As little design as possible (#10) — one card, no redundant headers; every element earns its place.

Deliverables for the plan:
- New master-screen layout (one-card IA, labeled low-fi), compared side-by-side to current.
- Nav-honesty decision matrix (build vs. disable) for each keyless item, per role.
- States checklist: empty, loading, error, success, focus, disabled.
- Verification: screenshot each state at 1440/768/500px via the documented login+headless-Chrome flow; run `npx vite build` first (new Tailwind classes need a rebuild).

Anti-patterns to guard against:
- Porting the old two-card structure under new styling.
- Restyling the dashboard home (it scored well — leave it).
- Adding trend decoration instead of fixing density and honesty.
````
