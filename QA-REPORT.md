# QA Report — fresh-consultant-theme

Tanggal: 2026-12-10. Mode: REVIEW (gate R80). 8 reviewer paralel: security-hardener, pen-tester, bug-hunter, code-reviewer, performance-optimizer, database-optimizer, ui-ux-specialist, frontend-specialist. Semua temuan diverifikasi ke kode (kutipan file:line); temuan top diverifikasi ulang manual oleh integrator.

## Executive Summary

Tema berfungsi dan fondasi keamanannya solid (nonce, capability, escaping, dan escaping output lolos verifikasi semua reviewer; 0 temuan SQLi/XSS/CSRF/BOLA). Namun QA GAGAL exit criteria: ada 1 BLOCKER yang mematikan setengah katalog, 2 CRITICAL pada jalur submit pendaftaran dan preloader, serta 8 HIGH yang mencakup bug fungsional jalur utama, celah anti-automation, dan masalah performa/a11y.

## Risk Score

**Grade: D / 4-10** — tidak layak rilis sebelum BLOCKER + CRITICAL diperbaiki.

## Review Summary

| Reviewer | BLOCKER | CRITICAL | HIGH | MEDIUM | LOW |
|----------|---------|----------|------|--------|-----|
| Security | 0 | 0 | 1 | 2 | 4 |
| Pen-test | 0 | 0 | 1 | 2 | 7 |
| Bug Hunter | 0 | 2 | 1 | 6 | 7 |
| Code Quality | 0 | 0 | 3 | 8 | 7 |
| Performance | 0 | 1 | 2 | 4 | 4 |
| Database | 0 | 1 | 2 | 6 | 2 |
| UI/UX | 0 | 0 | 2 | 8 | 12 |
| Frontend | 0 | 0 | 2 | 7 | 12 |

(Angka per reviewer sebelum de-dupikasi; daftar di bawah sudah digabung.)

## Findings

### BLOCKER (1)

- **B1. Section "Non Sertifikasi" selalu kosong di beranda, arsip, dan filter AJAX.** `inc/metabox.php:144-150` menyimpan `fc_sertifikasi = '1'` saat dicentang tapi `delete_post_meta` saat tidak dicentang; nilai `'0'` tidak pernah ada di DB. Query `inc/ajax.php:51-56` memfilter `fc_sertifikasi = '0'` (compare `=`, INNER JOIN) sehingga post non-sertifikasi tereliminasi di semua jalur (`fresh_render_section('n', 0, ...)` di front-page.php:36, archive-pelatihan.php:32, ajax.php:140). Fix: saat unchecked tulis `update_post_meta($post_id, $key, '0')` + migrasi satu kali untuk post lama; atau ubah meta_query jadi OR antara `value '0'` dan `NOT EXISTS`.

### CRITICAL (2)

- **C1. Race duplikasi pendaftaran (server + client).** `inc/registration.php:149-178`: cek duplikat `get_transient` (150) baru ditulis `set_transient` SETELAH insert (178) — dua request identik bersamaan sama-sama lolos dan membuat dua post + dua email. Jendela dedup hanya 5 menit. Klien: `assets/js/main.js:50-57` men-disable tombol tapi tanpa early-return, event submit kedua tetap menembak fetch kedua. Fix: kunci atomik server sebelum insert (`add_option`/`GET_LOCK`, atau set `$dup_key` sebelum insert dan hapus bila gagal) + early-return `if (button.disabled) return;` di `submitForm`. Terkait (M6): counter rate limit juga non-atomik.
- **C2. Preloader memblok klik dan menunda LCP ~2,5 detik di semua halaman.** `assets/css/loading.css:5-16`: overlay `position:fixed; inset:0; z-index:9999; background:#fff` tanpa `pointer-events:none` di state awal (baru ada di `.is-done` baris 21). `assets/js/main.js:189-194`: hide di `window load` atau fallback 2500ms. Fix: hide di `DOMContentLoaded`/hero decode, tambah `pointer-events:none` state awal, tampilkan hanya kunjungan pertama (sessionStorage).

### HIGH (8)

- **H1. Anti-automation lemah: rate limit hanya per-IP, honeypot statis, tanpa CAPTCHA.** `inc/registration.php:126-138`: kunci hanya `REMOTE_ADDR` — di belakang proxy jadi bucket global (20 request siapa pun melumpuhkan form 1 jam), tanpa proxy bisa dilewati rotasi IP. Honeypot `template-parts/form-daftar.php:15` statis dan hanya menyaring bot naif. Hasil: spam massal + mail bombing admin (`registration.php:181`). Fix: challenge (Turnstile/hCaptcha), limiter komposit IP+email+payload, increment atomik.
- **H2. Race guard filter katalog mendrop request diam-diam.** `assets/js/catalog.js:79-82`: `if (state.loading) return;` — perubahan filter kedua saat request berjalan dibuang tanpa feedback; hasil tampil untuk filter lama sementara form menampilkan filter baru. Fix: `AbortController` (batalkan request lama) + antrikan params terakhir, jangan drop.
- **H3. Tabs sticky mobile tertutup header sticky.** `assets/css/responsive.css:127-129` memaksa `.fc-tabs { top: 0 }` sementara header tetap sticky `z-index: 50` (layout.css:5-11) di atas tabs `z-index: 20`; navigasi bagian detail hilang di ponsel. Fix: pertahankan `top: calc(var(--fc-header-h) + 1px)` atau ukur tinggi header via JS (header wrap 2 baris di mobile).
- **H4. Fokus keyboard accordion terpotong `overflow: hidden`.** `assets/css/pages-detail.css:152` memotong `box-shadow` focus ring (style.css:83-86) di sisi atas/kiri/kanan — pelanggaran WCAG 2.4.7. Fix: `:focus-visible { box-shadow: inset 0 0 0 3px var(--fc-primary); }` atau pindahkan clipping ke panel-inner.
- **H5. 7 stylesheet render-blocking terpisah, tanpa minifikasi.** `functions.php:46-73` memuat fonts, style, layout, components, loading, responsive + 1 page CSS = 7 request di head. Fix: concat jadi 1 base + 1 page CSS.
- **H6. hero-pelatihan.jpg 111KB dipakai 3 konteks tanpa WebP/srcset/fetchpriority.** front-page.php:12 (LCP full-bleed), single-pelatihan.php:36, page-pendaftaran.php:17 (slot 320px, oversized 3.4x). Fix: WebP/AVIF + `fetchpriority="high"` di front page + srcset/sizes + width/height.
- **H7. Pagination AJAX section "n" selalu memakai halaman section "s".** `inc/ajax.php:50,139-143`: query `n` dibangun dari `$filters['page_s']`; `page_n` hanya di-echo. Klik halaman 2 di Non Sertifikasi tetap render halaman 1. Fix: parameter bagian di `fresh_filter_query_args()` dan pilih `paged` per bagian.
- **H8. `wp_insert_post` gagal mengembalikan `0`, bukan `WP_Error` — user diberi respons sukses palsu.** `inc/registration.php:158-166`: tanpa argumen kedua, `is_wp_error(0)` false; `update_post_meta(0, ...)` gagal diam-diam dan user menerima "Pendaftaran berhasil" + nomor referensi. Fix: `wp_insert_post($args, true)` + cek `is_wp_error($post_id) || empty($post_id)`.

### MEDIUM (32)

1. AJAX selalu jalankan 2 `WP_Query` walau satu section disembunyikan — inc/ajax.php:138-141 (juga payload 24 kartu). Fix: skip section ter-hidden.
2. Dropdown lokasi hanya dari 12 post terbaru — inc/helpers.php:171-175 (`posts_per_page => 12`); kota post ke-13+ hilang dari filter. Fix: `posts_per_page => -1` + `fields => ids` + cache.
3. `fresh_pelatihan_meta()` di-parse 2x per kartu — template-parts/card-pelatihan.php:12-15 via inc/helpers.php:133-156. Fix: pass array meta ke `fresh_date_range()`.
4. `wp_mail` sinkron dalam request submit — inc/registration.php:181,219. Fix: `wp_schedule_single_event` + retry backoff.
5. Rate limit jam menghitung request gagal validasi; throttle 15 detik tidak pernah aktif untuk percobaan gagal — inc/registration.php:133-138 vs 179. Fix: set `$ip_key` di awal request; increment setelah validasi.
6. Counter rate limit & dedup non-atomik (TOCTOU) — inc/registration.php:133-138,149-156. Fix: `wp_cache_incr` / `add_option` atomik. (Root sama dengan C1.)
7. Endpoint filter publik tanpa throttle/cache: 2 query berat per hit — inc/ajax.php:131-155 + functions.php:96-101 (nonce publik). Fix: 30 req/menit + cache respons per-hash filter 60-300s.
8. PII (nama, email, HP) plaintext tanpa retensi/penghapusan — inc/registration.php:158-177 (UU PDP). Fix: enkripsi sodium email/HP + retention job + mask di kolom admin.
9. validation.js + `freshData` penuh (i18n wizard + token disposable) dimuat di semua halaman — functions.php:77,96-138. Fix: enqueue hanya `is_singular('pelatihan') || is_page('pendaftaran')`.
10. logo-fresh.png 34KB ditampilkan 36px di semua halaman — header.php:31, footer.php:15. Fix: resize 136x72 atau SVG.
11. `.screen-reader-text` tidak didefinisikan — label "Search for:" 404.php:21 dan "Posts navigation" index.php:36-44, search.php:36-44 jadi kasat mata. Fix: alias identik `.fc-sr-only` di style.css.
12. Tombol tutup toast di bawah target sentuh 24px — components.css:225-232 (±18px). Fix: padding minimal 24x24, ideal 44x44.
13. Panel accordion tertutup tetap di accessibility tree — pages-detail.css:172-180 (kolaps via `0fr` saja). Fix: `visibility: hidden` saat tertutup.
14. Fokus hilang setelah wizard sukses — assets/js/wizard.js:147-157 (`form.hidden = true` menjatuhkan fokus ke body). Fix: `panel.setAttribute('tabindex','-1'); panel.focus();`.
15. State filter/pagination katalog tidak masuk URL — assets/js/catalog.js:34-49,135-144; refresh menghapus filter, Back meninggalkan halaman. Fix: `URLSearchParams` + `pushState` + restore dari URL/popstate.
16. Panah pagination blog/search tanpa nama aksesibel — index.php:40-41, search.php:40-41 (`&lsaquo;` polos). Fix: tambah `fc-sr-only` label seperti `fresh_pagination` (render.php:69-74).
17. Link sosial footer mati `href="#"` — footer.php:64-68. Fix: URL resmi atau sembunyikan.
18. `scroll-margin-top: 90px` kurang untuk header+tabs wrap di mobile — responsive.css:131-133. Fix: ±140px atau hitung dinamis.
19. Semua fetch tanpa timeout/abort — main.js:60, catalog.js:89; jaringan menggantung = UI stuck. Fix: `AbortController` + timeout 15s.
20. Pagination AJAX kehilangan URL nyata dan fokus — catalog.js:36-48 (`href="#"`), 97-105 (fokus jatuh ke body). Fix: href `add_query_arg` sama seperti PHP + kelola fokus.
21. Pagination section "n" rusak di arsip non-JS — archive-pelatihan.php:25,32 membaca `paged` untuk dua-duanya padahal link `paged_n` (render.php:61-62). Fix: baca `get_query_var('paged_n')`.
22. loading.css tidak berlayer, melanggar kontrak layer style.css:14-15 — loading.css:5. Fix: bungkus `@layer fc-base`.
23. Pagination blog/search nested `<nav>` invalid + link unstyled — index.php:36-44, search.php:36-44. Fix: markup manual `.fc-page` atau wrapper class.
24. Font weight 500 tidak terdaftar; nav tampil tipis — fonts.css:9-47 vs layout.css:25-31. Fix: satu `@font-face` variable `font-weight: 100 900`.
25. Empty state dua markup berbeda: load awal vs AJAX — inc/render.php:40 vs inc/ajax.php:113-114. Fix: satu partial.
26. Duplikasi loop kartu artikel index.php vs search.php — 21-30 kedua file. Fix: `template-parts/card-post.php`.
27. Duplikasi blok section katalog front-page.php vs archive-pelatihan.php. Fix: partial `katalog-sections.php`.
28. Duplikasi field form form-daftar.php vs wizard-form.php (nama, perusahaan, email, HP). Fix: partial field reusable.
29. README menunjuk `dev/seed-pelatihan.php` dan skrip Playwright yang tidak ada di repo — README.md:59,82. Fix: tambahkan folder dev/ atau koreksi README.
30. README/CHANGELOG menyebut meta "harga, durasi" yang tidak ada di metabox — README.md:34, CHANGELOG.md:46 vs inc/metabox.php:30-73. Fix: sinkronkan.
31. CHANGELOG rate limit "10 submit" vs kode 20 — CHANGELOG.md:11 vs registration.php:134. Fix: samakan.
32. Tanggal meta tidak tervalidasi kalender — inc/metabox.php:156-160 hanya regex; `2026-02-30` menggulung ke Maret, `2026-13-45` fallback hari ini (helpers.php:118-125,148-155). Fix: `checkdate()` + guard di `fresh_date_range()`.

### LOW (ringkas, 30)

- **Keamanan**: parameter array (`email[]=x`) fatal TypeError PHP 8 (registration.php:48,122; ajax.php:23-24,132) — guard `is_string`; daftar token disposable bocor ke klien + hanya 18 domain (functions.php:136, disposable-email.php:19-59); dedupe bisa dilewati variasi case + respons jadi oracle (registration.php:149-156); honeypot terpicu tetap membakar budget jam; `paged` GET tanpa clamp atas (front-page.php:27,36) — DoS OFFSET murah; LIKE wildcard `%`/`_` tidak di-escape (ajax.php:75-81); form tanpa consent checkbox PII (UU PDP); nomor referensi tanpa cek unik (registration.php:176-177).
- **Performa**: 5 `@font-face` duplikat untuk 1 file variable (fonts.css:9-47); thumb 400x300 untuk slot 96px (card-pelatihan.php:22); `filemtime` script tanpa guard (functions.php:91); meta LIKE + orderby meta tanpa index (ajax.php:59-81) — jangka panjang jadikan taxonomy.
- **UI/UX/a11y**: "Baca selengkapnya" generik berulang (index.php:28, search.php:28); tabel jadwal tanpa caption; sukses form sidebar hanya toast (form.js:35-42); empty state blog tanpa arahan (index.php:46); border input pucat 1.15:1 (#e6ecf5); badge kartu 11px; teks artikel di-justify; skeleton tidak match kartu asli; klaim badge sertifikasi tanpa sumber (footer.php:21-33); skip link tidak memindahkan fokus (header.php:70); email tidak di-lowercase (validation.js:22-24); dua CTA label sama tujuan beda (single-pelatihan.php:30 vs form-daftar.php:53).
- **Frontend**: state `pages` awal basi saat load `?paged=2` (catalog.js:7); `state.pages` tidak di-rollback saat fetch gagal; `toast(result.data.message)` tanpa fallback "undefined" (wizard.js:181); null-guard `$('button[type=submit]', form)` (main.js:51-52,120); `total = 3` hardcoded (wizard.js:12); error server dibuang jadi pesan jaringan generik (catalog.js:93-96); `aria-describedby` asli dihapus saat valid (validation.js:102); error server tak tampil bila elemen error tidak ada (validation.js:117-126); forced-colors menghapus indikator fokus (style.css:83-86); toast root `aria-atomic="true"` baca ulang semua toast (footer.php:74); placeholder "10 Peserta" vs mask buang huruf (wizard-form.php:29); wizard tidak reset setelah sukses (wizard.js:102-158); off-by-one zona waktu tanggal untuk offset negatif (helpers.php:142-155); `no_hp` `+` di tengah ditelan senyap (registration.php:57-61); `fresh_parse_groups` menghasilkan elemen kosong (helpers.php:63-76); entitas `&lsaquo;` di-escape dua kali jadi teks literal (render.php:73,97); dead defensive branch catalog.js:16-17; select metode tanpa whitelist (metabox.php:161-163); URL pagination non-JS selalu home_url (render.php:67,78,91); markup pagination duplikat PHP/JS (render.php vs catalog.js); email admin tanpa text domain (registration.php:199-207); docs drift versi WP (7.2 vs 7.1) dan jumlah file CSS (8 vs 9); token CSS mati (`--fc-navy-2`), `#fff` hardcoded, z-index ad hoc; `color-scheme` tidak di-set; hover mengalahkan disabled (components.css:243 vs 24); rule redundan `[hidden]` (layout.css:80); spinner gap ganda (loading.css:104); `--fc-header-h` tidak di-update mobile.

## Yang Terverifikasi Baik (0 temuan)

- SQL injection, XSS (stored/reflected), CSRF, BOLA/IDOR, hardcoded secret, path traversal: 0.
- N+1 `get_post_meta` di loop kartu: 0 (meta cache ter-priming WP_Query).
- Event listener leak, double-submit guard klien (tombol disabled), reduced-motion, kontras AA teks: lolos.
- R73 (file <= 250 baris): lolos, terpanjang 249.
- Dead code: 0 (semua fungsi terverifikasi dipakai).

## Fix Roadmap

| Priority | Issue | Effort | Impact |
|----------|-------|--------|--------|
| P0 | B1 meta fc_sertifikasi | 15 min + migrasi | Katalog setengahnya hidup |
| P0 | C1 idempotency atomik + early-return | 30 min | Anti data ganda |
| P0 | C2 preloader non-blocking | 15 min | Interaksi & LCP |
| P0 | H8 wp_insert_post($args, true) | 5 min | Anti sukses palsu |
| P1 | H1 anti-automation (Turnstile + limiter komposit) | 1-2 jam | Anti spam/mail bombing |
| P1 | H7 pagination section n | 30 min | Navigasi katalog |
| P1 | H2 race filter + H3 tabs mobile + H4 focus accordion | 1 jam | UX inti |
| P2 | H5 concat CSS + H6 hero WebP/srcset | 1-2 jam | FCP/LCP |
| P2 | MEDIUM item 1-8, 11-15 | 3-4 jam | Stabilitas, a11y, PII |
| P3 | Sisa MEDIUM + LOW + docs drift | bertahap | Polish |

## Residu & Batasan

- Review statis: tidak ada runtime WordPress, DB, atau browser di lingkungan ini. `EXPLAIN` query, uji konkrensi dua submit simultan, dan render visual belum dijalankan.
- Folder `dev/` (seed + Playwright) tidak ada di repo sehingga E2E tidak bisa dijalankan dari repo ini.
- Klaim performa berbasis mekanisme (ukuran file, jumlah request, pola query), bukan pengukuran.
- Kontras dihitung dari nilai hex, bukan screenshot.

## Exit Criteria (R82)

BELUM LOLOS: 1 BLOCKER + 2 CRITICAL + 8 HIGH tersisa. Wajib fix P0-P1 lalu gate R80 diulang.
