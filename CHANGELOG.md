# Changelog

Semua perubahan penting pada tema Fresh Consultant dicatat di sini.
Format mengikuti Keep a Changelog; urutan mengikuti riwayat commit.

## 10 Desember 2026

### Keamanan

- Pendaftaran disimpan sebagai post `private`; list `Pendaftaran` di dashboard hanya bisa dibuka role dengan `manage_options` (email dan no HP tidak lagi terbaca Contributor/Author).
- Rate limit per jam (maksimal 10 submit) di atas rate limit 15 detik per IP.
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
- CSS dikonsolidasi dari 10 menjadi 8 file dengan enqueue kondisional per halaman (homepage memuat 5 stylesheet, sebelumnya 10).
- Layout layar kecil (425px ke bawah sampai 320px) tanpa overflow horizontal.
- Toast interruptible, easing sesuai budget animasi; skeleton, spinner, dan animasi wizard ikut berhenti saat `prefers-reduced-motion: reduce`.

### Dokumentasi

- README: langkah instalasi, penggunaan AI, dan catatan ronde audit; kredensial dev dihapus dari repo.

## 8 Desember 2026

### Ditambah

- Fondasi tema: style.css (meta + design token), functions.php, struktur `inc/`.
- Header, footer, helper, dan set ikon SVG inline.
- Katalog pelatihan dengan filter AJAX (kategori, mode, pencarian) tanpa reload.
- Halaman detail pelatihan: meta box harga, durasi, mode, lokasi, jadwal, dan checklist materi.
- Wizard pendaftaran tiga langkah (kebutuhan pelatihan, data pribadi, konfirmasi).
- Seed data contoh pelatihan untuk dev lokal.
- README: panduan instalasi dan laporan penggunaan AI.

### Perbaikan

- Badge ganda pada kartu pelatihan.
