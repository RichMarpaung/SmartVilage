# Scorecard — Role Picker (SISKA Desa)

Surface audited: `resources/views/livewire/role-picker.blade.php` + screenshot (halaman `/`).
Primary user: warga / operator desa / staf kabupaten. Primary task: pilih peran → masuk dashboard.

| # | Prinsip | Skor | Bukti singkat |
|---|---------|:----:|---------------|
| 1 | Innovative | 1/3 | Pola "split hero + kartu login" = template SaaS standar. Meniru, bukan memajukan. |
| 2 | Useful | 2/3 | Task inti (klik role → login) 1 klik, jelas. Tapi kartu statistik menambah noise tanpa nilai. |
| 3 | Aesthetic | 1/3 | Overlay emerald tebal membuat ilustrasi jadi *muddy*; atap oranye bentrok hijau; 3+ radius berbeda; hijau-di-atas-hijau tanpa fokus. Satu pelanggaran mencolok + beberapa inkonsistensi. |
| 4 | Understandable | 2/3 | Kartu role jelas. Tapi statistik "Livewire / Interaksi dashboard", "Hijau / Soft dan natural" = jargon developer dipajang ke user. |
| 5 | Unobtrusive | 1/3 | Blob melayang, glass, sheen, angka watermark, gradient glow — dekorasi bersaing dengan konten. |
| 6 | Honest | 1/3 | "Template awal — Login masih dummy" + statistik meta dipajang ke end-user. Demo yang mengiklankan dirinya sebagai template; angka non-nilai dibungkus seolah value prop. |
| 7 | Long-lasting | 1/3 | Glassmorphism + mesh-gradient blobs + big-number watermark + ilustrasi AI = penanda tren 2020-an. Akan terlihat usang. |
| 8 | Thorough | 2/3 | Focus-visible, disabled, `wire:loading`, reduced-motion sudah ada (baik). Loading minim, tanpa skeleton. |
| 9 | Environmentally friendly | 2/3 | JS tipis, CSS 69KB (10.9KB gzip). Tapi 3 blob + pulse loop animasi idle tanpa henti (reduced-motion dihormati). |
| 10 | As little design as possible | 1/3 | 5+ elemen bisa dibuang tanpa merusak task: blob, sheen, watermark angka, statistik filler, glow panel, pill amber. |

**Total: 14 / 30**

Aturan: skor kasus terburuk, tie-break ke bawah. Skor mengukur yang *ter-render*, bukan niat.
