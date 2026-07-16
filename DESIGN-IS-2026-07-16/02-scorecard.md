# 02 — Scorecard (Dieter Rams, 0–3 each)

Rule applied: score the **worst representative instance** per principle; tie-break **lower**.

1. **Innovative — 2/3**
   Evidence: home refreshes the generic admin shell with a genuine "warm village" identity (hero, ornament); the master surface is a stock table.
   Justification: a clear tasteful refresh of an existing pattern, not a new form and not a plain clone.

2. **Useful — 2/3**
   Evidence: master CRUD works end-to-end (search `:274`, paginate `:310`, create/edit/delete `:256/296/297`), but 5/7 nav items 404 (`Dashboard.php:73`).
   Justification: the primary task completes, but the surrounding navigation is broken — adjacent surface adds dead-ends.

3. **Aesthetic — 1/3**
   Evidence: master page duplicates its heading (`:253` + `:266`), 2-column table on full-width canvas with actions floating across a void and an empty lower viewport (`aud-master.png`).
   Justification: one jarring violation plus 3+ density/layout inconsistencies on the screen admins live in — worst instance governs.

4. **Understandable — 2/3**
   Evidence: action labels are clear (Tambah Data / Edit / Hapus / Cari), but the doubled "Data Provinsi" heading and 404 nav mislead about structure.
   Justification: controls read correctly; the confusion is structural (dead nav) not per-control.

5. **Unobtrusive — 2/3**
   Evidence: chrome is quiet on home; on the master page the standalone header card is chrome that repeats the table card and content is thin.
   Justification: chrome visible but quiet; it repeats rather than dominates.

6. **Honest — 1/3**
   Evidence: 5 sidebar labels 404; placeholder metrics shown as live (`Dashboard.php:704-707,649-650`); non-functional search box + permanent bell dot (`:71-79`).
   Justification: multiple label→behavior mismatches — the UI claims capabilities it does not have.

7. **Long-lasting — 2/3**
   Evidence: flat, restrained, no skeuomorph/fad type; glassmorphism (`backdrop-blur-xl`) used throughout.
   Justification: mostly timeless; heavy frosted-glass is one mild dated marker.

8. **Thorough — 2/3**
   Evidence: empty/disabled/focus/error/success states present (`:303/313/274/366/236`); **no loading state**, and 404 dead-links are an unhandled path.
   Justification: one clear state (loading) missing plus rough dead-link handling.

9. **Environmentally friendly — 2/3**
   Evidence: tiny custom JS, reduced-motion honored (`app.css`); but always-on idle `animate-ping` (`:162`) and a 1024² hero image.
   Justification: light and gated, short of pristine because idle motion always runs.

10. **As little design as possible — 2/3**
    Evidence: removable redundancy on master page — the separate header card (`:249-261`) and the duplicate label add nothing the table card lacks.
    Justification: ≤2 clearly removable elements on the audited surface.

**Total: 18 / 30**
