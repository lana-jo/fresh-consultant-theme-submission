# Fresh Consultant — Tema WordPress Kustom

Tema WordPress kustom untuk portal pelatihan dan sertifikasi **Fresh Consultant** (PT Fresh Galang Mandiri). Dibuat sebagai tes rekrutmen **Fullstack Website Developer** di PT Arena Wisata Mandiri.

Tema mengimplementasikan 3 desain yang diberikan:

1. **Katalog pelatihan** (halaman depan + arsip) dengan filter AJAX (kategori, mode, pencarian).
2. **Detail pelatihan** dengan checklist materi, info sesi, dan form pendaftaran cepat di sidebar.
3. **Wizard pendaftaran 3 langkah** dengan ringkasan data sebelum kirim.

## Instalasi

1. Salin folder tema ke `wp-content/themes/fresh-consultant`.
2. Aktifkan tema di **Dashboard > Tampilan > Tema**.
3. Buat ulang permalink: **Settings > Permalinks > Save** (struktur apa pun yang memuat `%postname%`, misal `Post name`).
4. Ikuti langkah setup konten di bawah agar semua halaman tampil sesuai desain.

### Kebutuhan

- WordPress 6.0+ (diuji sampai WP 7.2), PHP 7.4+.
- Tanpa plugin tambahan: semua fitur (CPT, AJAX, wizard) bawaan tema.

## Setup Konten

### Post type `Pelatihan`

Setelah tema aktif, muncul menu **Pelatihan** di dashboard:

- **Judul**: nama pelatihan.
- **Editor**: deskripsi pelatihan.
- **Excerpt**: ringkasan singkat untuk kartu katalog.
- **Featured image**: thumbnail kartu (rasio 4:3 disarankan).
- **Kategori Pelatihan** (taxonomy `fc_kategori`): contoh `Sertifikasi`, `Non-Sertifikasi`.
- Meta box **Detail Pelatihan** berisi: harga, durasi, mode (Online/Offline), lokasi, jadwal, dan daftar materi (checklist).

### Halaman Pendaftaran (wizard)

1. Buat halaman baru berjudul **Pendaftaran**.
2. Set **slug** halaman menjadi `pendaftaran` (template `page-pendaftaran.php` otomatis dipakai untuk slug ini).
3. Kosongkan isi editor; konten wizard sudah ada di template.

Halaman depan tema otomatis menampilkan katalog (template `front-page.php`), jadi tidak perlu set static front page.

### Menu

Buat menu di **Dashboard > Tampilan > Menu**:

- **Primary**: beranda, pelatihan (arsip), halaman statis lain (Tentang Kami, Kontak, Aktivitas, Artikel), tombol **Daftar** menuju `/pendaftaran/`.
- **Footer**: menu sekunder untuk footer.

Assign menu ke lokasi **Primary** dan **Footer**.

## Data Contoh (Development)

Skrip seed mengisi 8 pelatihan contoh (4 sertifikasi, 4 non-sertifikasi) lengkap dengan kategori, meta, dan gambar:

```bash
cd folder-wordpress
wp eval-file wp-content/themes/fresh-consultant/dev/seed-pelatihan.php
```

Data ini hanya contoh lokal, bukan data produksi. Skrip aman dijalankan berulang (idempotent per slug).

## Fitur Utama

- **Filter AJAX** katalog: kategori (Sertifikasi/Non), mode (Online/Offline), dan pencarian, tanpa reload halaman.
- **Form pendaftaran cepat** di halaman detail: validasi inline, honeypot anti-spam, rate limit 15 detik per IP, data tersimpan sebagai post `Pendaftaran` di dashboard.
- **Wizard 3 langkah**: kebutuhan pelatihan, data diri, konfirmasi + ringkasan; notifikasi sukses/gagal inline.
- **Responsif**: tata letak menyesuaikan desktop, tablet, dan ponsel.
- **Tanggal bahasa Indonesia** diformat manual (tanpa dependensi language pack).
- **Aksesibilitas**: label form, fokus keyboard terlihat, kontras memenuhi WCAG AA.

## Penggunaan AI

Pengembangan tema dibantu AI (pembuatan struktur, penulisan kode, dan pengujian otomatis), dengan review dan perbaikan manual di setiap tahap. Rincian:

| Bagian | Peran AI | Catatan perbaikan manual |
| --- | --- | --- |
| Struktur tema, CPT, meta box, template PHP | Generate awal dari spesifikasi desain | Review konvensi WP, sanitasi input, i18n |
| CSS (8 file per area) | Generate dari mockup | Penyesuaian spacing/warna saat diverifikasi visual |
| JS katalog, form, wizard | Generate logika interaksi | Perbaikan bug di bawah |
| Pengujian E2E (skrip Playwright) | Generate skrip | Skenario dan interpretasi hasil manual |

Bug yang ditemukan saat pengujian dan diperbaiki manual:

1. **Searchbox filter tertutup**: atribut `hidden` kalah dari `display: flex` CSS; ditambahkan aturan `[hidden]` eksplisit.
2. **Wizard tidak termuat**: `is_page_template()` tidak cocok untuk template berbasis slug; enqueuing diubah agar selalu dimuat.
3. **Seed gambar gagal via subprocess**: diganti proses attachment in-process.
4. **Loop dependensi skrip**: `fresh-main` mendaftar bergantung pada dirinya sendiri menyebabkan timeout; dipetakan ulang dependensinya.
5. **Ronde audit keamanan, frontend, UI/UX, dan E2E**: validasi wizard tidak berjalan (input tanpa `required`), error server mendarat di langkah tersembunyi, parameter prefill `?pelatihan=` bentrok dengan query var CPT (diganti `fc_daftar`), data pendaftaran tersimpan sebagai post publik (diganti private), nomor referensi sekuensial (diganti token acak `FC-`), kontras teks hero di bawah ambang WCAG (ditambah scrim gelap terukur), focus ring tidak terlihat di latar gelap, dan file CSS dikonsolidasi 10 menjadi 8 dengan enqueue kondisional per halaman.

## Struktur Folder

```
fresh-consultant/
├── style.css                  # Meta tema + design token
├── functions.php              # Bootstrap + enqueue
├── inc/
│   ├── setup.php              # Theme supports, menu, ukuran gambar
│   ├── icons.php              # Set ikon SVG inline
│   ├── cpt.php                # CPT pelatihan + pendaftaran, taxonomy
│   ├── metabox.php            # Meta box detail pelatihan
│   ├── helpers.php            # Helper format tanggal, harga, dsb
│   ├── render.php             # Render kartu, badge, dsb
│   ├── ajax.php               # Endpoint filter katalog
│   └── registration.php       # Endpoint submit pendaftaran
├── template-parts/
│   ├── card-pelatihan.php     # Kartu katalog
│   ├── filter-bar.php         # Bar filter AJAX
│   ├── checklist.php          # Checklist materi
│   ├── form-daftar.php        # Form pendaftaran sidebar
│   └── wizard-form.php        # Form wizard 3 langkah
├── assets/css/                # 8 file CSS per area
├── assets/js/                 # main, catalog, form, wizard
├── assets/img/                # Gambar hero + thumbnail
├── front-page.php             # Katalog (beranda)
├── archive-pelatihan.php      # Arsip pelatihan
├── single-pelatihan.php       # Detail pelatihan
├── page-pendaftaran.php       # Wizard (slug: pendaftaran)
├── header.php, footer.php, index.php
```
