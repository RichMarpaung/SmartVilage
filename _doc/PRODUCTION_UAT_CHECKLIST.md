# Production UAT dan Release Gate

- [ ] P0/P1 remediation ditandatangani owner bisnis dan keamanan.
- [ ] `production-check`, test, Pint, build, Composer audit, dan npm audit lulus.
- [ ] Rehearsal PostgreSQL/MySQL dari database kosong lulus.
- [ ] Backup terenkripsi dan restore drill terisolasi berhasil; RPO/RTO tercatat.
- [ ] Worker, scheduler heartbeat, mail, OCR, storage, alert, dan failed-job simulation lulus.
- [ ] HTTPS, cookie secure, session encryption, debug off, dan secret manager terverifikasi.
- [ ] UAT role: Super Admin, kabupaten, kecamatan, Kepala Desa, Sekdes, Kaur TU,
  Kasi Pemerintahan, Operator Desa, loket, pelayanan, dan masyarakat.
- [ ] IDOR lintas desa/kecamatan/kabupaten ditolak untuk foto, dokumen, bukti, arsip,
  ekspor, cetak, dan seluruh action langsung.
- [ ] Kelahiran, kematian, datang/pindah: submit, reject/resubmit, persetujuan surat,
  konfirmasi eksternal manual, rekonsiliasi idempotent, dan koreksi diaudit.
- [ ] UI menyebut “Surat Desa”, “Terverifikasi Desa”, “Mode Lokal”, serta tidak
  mengklaim Dukcapil/TTE terhubung.
- [ ] Keyboard, zoom 200%, mobile, screen reader dasar, loading/empty/error/expired diuji.
- [ ] Owner menyetujui kebijakan retensi, PIC insiden, SLA, dan dasar pemrosesan GIS.
