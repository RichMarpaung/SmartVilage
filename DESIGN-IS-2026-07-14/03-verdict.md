# Verdict — REDESIGN (14/30)

Desain ini **berfungsi tapi tidak berkarakter**: task intinya lancar (1 klik), namun eksekusi visualnya adalah lapisan dekorasi tren-2020an di atas inti yang generik, muddy, dan berisi konten filler — sehingga terbaca sebagai "template AI yang belum jadi", bukan produk pemerintahan desa yang matang.

Total 14/30 < 20 → **REDESIGN** secara mekanis. Yang gagal adalah dimensi *aesthetic (#3)*, *unobtrusive (#5)*, *honest (#6)*, *long-lasting (#7)*, dan *as-little-design (#10)* — semuanya berakar pada satu penyakit: **dekorasi menggantikan substansi**. Ini redesign konsep-visual, BUKAN membongkar arsitektur informasi (IA & flow sudah benar).

## 5 langkah paling berdampak

1. **#3/#6 — Buang konten filler & meta.** Statistik "Livewire / Hijau / Interaksi dashboard" dan blok "Template awal / login dummy" harus hilang dari layar user. Ganti dengan info nyata (nama desa, jumlah layanan, jam operasional) atau kosongkan. Evidence: `role-picker.blade.php` stat cards + template note.
2. **#3 — Selesaikan hero yang muddy.** Overlay emerald tebal mematikan ilustrasi. Pilih SATU arah: (a) foto/ilustrasi bersih dengan overlay tipis + teks di panel solid, atau (b) buang gambar, pakai komposisi grafis murni (pattern batik/kontur sawah + tipografi besar). Jangan setengah-setengah. Evidence: `bg-gradient-to-tr from-emerald-950...`.
3. **#5/#10 — Kurangi dekorasi.** Hapus blob melayang, sheen sweep, watermark angka, glow panel. Sisakan maksimal satu aksen bergerak. Konten jadi figur, UI jadi latar. Evidence: `animate-float`, `group-hover:translate-x-[240%]`.
4. **#3 — Sistemkan token.** Satukan skala radius (mis. 8/16/24px saja), skala spacing, dan batasi warna: emerald primer + 1 netral + 1 aksen fungsional. Hilangkan hijau-di-atas-hijau-di-atas-hijau. Evidence: radius `2rem/1.5rem/1.4rem/1.35rem/full` bercampur.
5. **#7 — Bangun identitas desa.** Ganti ilustrasi AI dengan bahasa visual khas (motif lokal, ikon garis konsisten, foto asli balai desa). Ini yang mengubah "template mana saja" jadi "portal desa ini".

REFINE ditolak: masalahnya struktural-visual (konsep hero + filler + dekorasi), bukan sekadar poles yang sudah 3.
