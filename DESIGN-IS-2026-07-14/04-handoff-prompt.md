# Handoff → /make-plan

```
/make-plan Redesign halaman Role Picker "SISKA Desa" (halaman /). Audit Dieter Rams saat ini gagal di 14/30 dengan kelemahan kritis pada prinsip #3 aesthetic, #5 unobtrusive, #6 honest, #7 long-lasting, #10 as-little-design.

Verdict (dari audit):
> Desain berfungsi tapi tidak berkarakter: task inti lancar (1 klik) namun eksekusi visual adalah lapisan dekorasi tren-2020an di atas inti generik, muddy, dan berisi konten filler — terbaca sebagai "template AI belum jadi", bukan portal pemerintahan desa yang matang.

Kenapa redesign, bukan refine: lima prinsip gagal berakar pada satu penyakit struktural-visual — dekorasi menggantikan substansi + hero muddy + konten meta/filler. Itu keputusan konsep, bukan poles.

Preserve (jangan dibuang):
- Arsitektur informasi & flow: pilih role (Masyarakat/Desa/Kabupaten) → redirect login. `app/Livewire/RolePicker.php` (logika `selectRole` tetap).
- Palet brand: emerald sebagai primer; font Plus Jakarta Sans (`resources/css/app.css`).
- Aksesibilitas yang sudah ada: focus-visible, disabled, prefers-reduced-motion.

Discard (penyebab kegagalan):
- Kartu statistik "Livewire / Hijau / Interaksi dashboard". Evidence: stat cards di role-picker.blade.php. Gagal #4 #6 — jargon dev sebagai value prop.
- Blok "Template awal / login dummy". Evidence: template note. Gagal #6 — mengiklankan diri sebagai template.
- Overlay emerald tebal di atas ilustrasi AI. Evidence: `bg-gradient-to-tr from-emerald-950`. Gagal #3 — hasil muddy.
- Dekorasi idle: blob melayang, sheen sweep, watermark angka, glow panel. Evidence: `animate-float`, `group-hover:translate-x-[240%]`. Gagal #5 #10.

Top moves (verbatim dari audit):
1. #3/#6 — Buang semua konten filler/meta dari layar user; ganti info nyata (nama desa, jumlah layanan, jam operasional) atau kosongkan.
2. #3 — Selesaikan hero: pilih SATU arah (foto bersih + overlay tipis DAN teks di panel solid) ATAU (grafis murni tanpa gambar: motif lokal + tipografi besar). Jangan setengah-setengah.
3. #5/#10 — Sisakan maksimal satu aksen bergerak; konten jadi figur, UI jadi latar.
4. #3 — Sistemkan token: skala radius tunggal (8/16/24), skala spacing tetap, warna dibatasi (emerald + 1 netral + 1 aksen fungsional).
5. #7 — Bangun identitas desa: ganti ilustrasi AI dengan bahasa visual khas (motif/foto asli/ikon garis konsisten).

Prinsip redesign, urut prioritas:
1. Honest (#6) — setiap teks/badge memetakan 1:1 ke fungsi nyata; tak ada meta-komentar.
2. Aesthetic (#3) — satu sistem visual terlihat; tak ada orphan style; hero tidak muddy.
3. As little design as possible (#10) — tiap elemen berjasa; buang satu = merusak task.

Deliverables plan:
- IA baru (walau flow lama dipertahankan, tata ulang komposisi layar).
- Wireframe low-fi flow utama, dibandingkan side-by-side dengan sekarang.
- States checklist: empty / loading / error / success / focus / disabled.
- Keputusan token (skala tipografi, spacing, cap jumlah warna).
- Audit kejujuran tiap string sebelum ship.

Anti-pattern yang dijaga: port struktur lama di bawah styling baru; redesign mengikuti tren alih-alih prinsip; menganggap daftar Preserve opsional.
```
