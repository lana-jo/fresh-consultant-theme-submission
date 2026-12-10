# Changelog

Semua perubahan penting pada tema Fresh Consultant dicatat di sini.
Format mengikuti Keep a Changelog; urutan mengikuti riwayat commit.

## 10 Desember 2026: Ronde QA (v1.1.0)

### Keamanan

- Data pribadi pendaftaran disimpan terenkripsi, dengan retensi data dibatasi 12 bulan.
- Anti-automation form pendaftaran diperkuat: limiter jam komposit (IP + email), time trap, dan honeypot.

### Perbaikan

- Section "Non Sertifikasi" kembali tampil di beranda, arsip, dan filter AJAX (sebelumnya selalu kosong).
- Submit pendaftaran: dedupe atomik di level database (INSERT IGNORE di atas UNIQUE KEY opsi), teruji race paralel (4 proses paralel, tepat 1 pemenang).
- Pagination AJAX section "Non Sertifikasi" memakai nomor halaman section-nya sendiri (sebelumnya selalu nomor halaman section "Sertifikasi").
- Preloader tidak lagi memblokir klik maupun menunda LCP.
- Fokus keyboard pada accordion, tabs, dan wizard diperbaiki agar tidak terpotong dan tidak hilang.
- CSS direstrukturisasi: source dipecah per area (`tokens.css`, `layout.css`, `components.css`, `loading.css`, `responsive.css`, `pages-home.css`, `pages-detail.css`, `pages-wizard.css`, `pages-blog.css`) dan digabung otomatis oleh `scripts/build-css.py` menjadi `assets/css/fresh.min.css`; `style.css` hanya menyisakan header tema. Runtime memuat 3 stylesheet: `fresh.min.css`, `responsive.css`, dan satu file `pages-*` kondisional.
- Gambar hero dikonversi ke WebP.

### Dokumentasi

- README disinkronkan dengan kode: daftar field meta box, versi WordPress teruji (7.1), jumlah file CSS, dan penghapusan referensi skrip seed/Playwright yang tidak ada di repo.

## 10 Desember 2026

### Keamanan

- Pendaftaran disimpan sebagai post `private`; list `Pendaftaran` di dashboard hanya bisa dibuka role dengan `manage_options` (email dan no HP tidak lagi terbaca Contributor/Author).
- Rate limit komposit (20/jam per IP + 5/jam per email) di atas cooldown 15 detik per IP.
- Nomor referensi pendaftaran menjadi token acak `FC-XXXXXXXX` (sebelumnya post ID yang sekuensial).
- Escaping output lengkap (`the_title`, atribut `bloginfo`) dan guard `ABSPATH` di semua template-parts.
- Kegagalan `wp_mail` notifikasi admin dicatat ke log server.

### Ditambah

- Halaman 404 dengan form pencarian.
- Panel sukses pendaftaran menampilkan nomor referensi.
- Logo Fresh Consultant latar transparan dengan resolusi 4x lipat.
- Validasi berlapis di peramban: masking live per field, batas karakter, deteksi email sementara, pembatasan ketik angka realtime.
- Preloader halaman, skeleton katalog, dan spinner tombol kirim.
- Template `search.php`, `page.php`, dan hero bersama untuk beranda + arsip.
- Font Inter variable di-hosting lokal (preload di `wp_head`, tanpa request ke Google Fonts).

### Perbaikan

- Validasi wizard berjalan: input wajib dipasang, error server melompat ke langkah yang salah, Enter memajukan langkah (bukan mengirim form).
- Prefill wizard lewat `?fc_daftar=` (parameter `?pelatihan=` lama bentrok dengan query var CPT).
- Aksesibilitas: kontras hero dan pesan error memenuhi WCAG AA (terukur), focus ring dua lapis terlihat di semua latar, tap target minimal 44px, atribut aria pada error/paginasi/progress, navigasi penuh keyboard.
- CSS dikonsolidasi dengan enqueue kondisional per halaman; restrukturisasi final (build `fresh.min.css`) dirampungkan di ronde QA.
- Layout layar kecil (425px ke bawah sampai 320px) tanpa overflow horizontal.
- Toast interruptible, easing sesuai budget animasi; skeleton, spinner, dan animasi wizard ikut berhenti saat `prefers-reduced-motion: reduce`.

### Dokumentasi

- README: langkah instalasi, penggunaan AI, dan catatan ronde audit; kredensial dev dihapus dari repo.

## 8 Desember 2026

### Ditambah

- Fondasi tema: style.css (meta + design token), functions.php, struktur `inc/`.
- Header, footer, helper, dan set ikon SVG inline.
- Katalog pelatihan dengan filter AJAX (kategori, mode, pencarian) tanpa reload.
- Halaman detail pelatihan: meta box metode, lokasi, tanggal mulai/selesai, sertifikasi, persyaratan, fasilitas, modul, jadwal, dan checklist materi.
- Wizard pendaftaran tiga langkah (kebutuhan pelatihan, data pribadi, konfirmasi).
- Seed data contoh pelatihan untuk dev lokal.
- README: panduan instalasi dan laporan penggunaan AI.

### Perbaikan

- Badge ganda pada kartu pelatihan.
