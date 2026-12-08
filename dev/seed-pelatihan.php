<?php
/**
 * Seed data contoh pelatihan untuk lingkungan development.
 * Jalankan: wp eval-file wp-content/themes/fresh-consultant/dev/seed-pelatihan.php
 * Data ini HANYA contoh lokal, bukan data produksi.
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WP_CLI' ) ) {
	exit;
}

if ( ! defined( 'FRESH_DIR' ) ) {
	define( 'FRESH_DIR', get_stylesheet_directory() );
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

/**
 * Pasang gambar featured dari file lokal tanpa subprocess.
 *
 * @param string $source  Path file sumber.
 * @param int    $post_id ID pelatihan.
 */
function seed_set_thumbnail( $source, $post_id ) {
	$uploads = wp_upload_dir();
	$dest    = wp_unique_filename( $uploads['path'], basename( $source ) );

	if ( ! copy( $source, $uploads['path'] . '/' . $dest ) ) {
		return;
	}

	$filetype  = wp_check_filetype( $dest );
	$attach_id = wp_insert_attachment( array(
		'post_mime_type' => $filetype['type'],
		'post_title'     => sanitize_file_name( $dest ),
		'post_status'    => 'inherit',
	), $uploads['path'] . '/' . $dest, $post_id );

	if ( is_wp_error( $attach_id ) || ! $attach_id ) {
		return;
	}

	wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $uploads['path'] . '/' . $dest ) );
	set_post_thumbnail( $post_id, $attach_id );
}

$kategori = array( 'K3 & Safety', 'Kelistrikan', 'Kebencanaan', 'Umum' );
foreach ( $kategori as $nama ) {
	if ( ! term_exists( $nama, 'fc_kategori' ) ) {
		wp_insert_term( $nama, 'fc_kategori' );
	}
}

$term_map = array(
	'K3 & Safety'  => 'K3 & Safety',
	'Kelistrikan'  => 'Kelistrikan',
	'Kebencanaan'  => 'Kebencanaan',
	'Umum'         => 'Umum',
);

$items = array(
	array(
		'title'       => 'Pelatihan Ahli K3 Umum',
		'kategori'    => 'K3 & Safety',
		'sertifikasi' => '1',
		'metode'      => 'Online',
		'lokasi'      => 'Yogyakarta',
		'mulai'       => '2026-09-12',
		'akhir'       => '2026-09-14',
		'deskripsi'   => 'Pelatihan Ahli K3 Umum dirancang untuk membekali peserta dengan pemahaman menyeluruh tentang pengelolaan keselamatan dan kesehatan kerja sesuai peraturan perundang-undangan yang berlaku. Materi dibahas dari dasar hingga praktik penilaian risiko di tempat kerja.',
		'modul'       => "## Kelompok Dasar\n- Peraturan Perundang-undangan K3 dalam Penerapan Pada Ketinggian (2 JP)\n- Pengenalan Sistem Manajemen Keselamatan dan Kesehatan Kerja (2 JP)\n## Kelompok Inti\n- Identifikasi Bahaya, Penilaian dan Pengendalian Risiko (4 JP)\n- Pengendalian Faktor Bahaya di Lingkungan Kerja (3 JP)\n## Kelompok Penunjang\n- Investigasi dan Pelaporan Kecelakaan Kerja (2 JP)",
		'persyaratan' => "Berpendidikan sekurang-kurangnya berpendidikan SMK\nBadasan sehat\nMengikuti seluruh sesi pelatihan\nMenyetujui tata tertib pelatihan",
		'fasilitas'   => "Training Kit\nHandout\nSertifikat\n1x Makan Siang & 2x Coffee Break\nSouvenir",
		'metode_latih'=> "Pre Test\nPresentation\nDiscussion\nCase Study\nPost Test\nEvaluation",
		'jadwal'      => "12 - 14 September 2026 | Zoom Online | Yogyakarta\n26 - 28 September 2026 | Zoom Online | Yogyakarta",
	),
	array(
		'title'       => 'Pembinaan dan Sertifikasi Tenaga Kerja Bangunan Tinggi (TKBT) Tingkat 2 by KEMNAKER RI',
		'kategori'    => 'K3 & Safety',
		'sertifikasi' => '1',
		'metode'      => 'Offline',
		'lokasi'      => 'Yogyakarta',
		'mulai'       => '2026-09-02',
		'akhir'       => '2026-09-04',
		'deskripsi'   => 'Tenaga kerja dan ketinggian adalah salah satu penyebab kecelakaan paling umum di lokasi konstruksi. Dalam setiap tahun, terdapat ratusan pekerja yang kecelakaan kerja disebabkan oleh pekerjaan di ketinggian tanpa perlindungan yang memadai. Pelatihan ini membekali peserta dengan keterampilan bekerja di ketinggian sesuai standar KEMNAKER RI.',
		'modul'       => "## Kelompok Dasar\n- Peraturan Perundang-undangan K3 dalam Penerapan Pada Ketinggian (2 JP)\n- Karakteristik Lantai Kerja Tepat dan Lantai Kerja Sementara (1 JP)\n- Alat Pelindung Diri dan Peralatan Jatuh Kolektif serta Alat Pelindung Jatuh (1 JP)\n## Kelompok Inti\n- Teori dan Praktik: Bergerak Horizontal serta Vertikal Menggunakan Struktur Bangunan (4 JP)\n- Teori dan Praktik: Teknik Berkeja Aman pada Struktur Bangunan di Bekerja dengan Posisi Miring dan Struktur Miring (4 JP)\n- Teori dan Praktik: Teknik Menaikan dan Menurunkan Barang dengan Sistem Katrol (1 JP)\n## Kelompok Penunjang\n- Teori dan Praktik: Upaya Penyelamatan dalam Keadaan Darurat (2 JP)",
		'persyaratan' => "Berpendidikan sekurang-kurangnya berpendidikan SD\nBadasan sehat\nBertelembuk pribadi\nBekerja pada instansi yang bersangkutan",
		'fasilitas'   => "Training Kit\nHandout\nSertifikat\n1x Makan Siang & 2x Coffee Break\nSouvenir",
		'metode_latih'=> "Pre Test\nPresentation\nDiscussion\nCase Study\nPost Test\nEvaluation",
		'jadwal'      => "12 - 16 Agustus 2026 | - | Yogyakarta\n2 - 4 September 2026 | - | Yogyakarta",
	),
	array(
		'title'       => 'Pelatihan Ahli K3 Kelistrikan',
		'kategori'    => 'Kelistrikan',
		'sertifikasi' => '1',
		'metode'      => 'Online',
		'lokasi'      => 'Yogyakarta',
		'mulai'       => '2026-10-05',
		'akhir'       => '2026-10-07',
		'deskripsi'   => 'Pelatihan ini membahas potensi bahaya listrik, pengendalian energi, serta prosedur kerja aman pada instalasi kelistrikan industri dan gedung.',
		'modul'       => "## Kelompok Dasar\n- Dasar-dasar kelistrikan dan istilah teknis (2 JP)\n## Kelompok Inti\n- Bahaya listrik dan dampaknya pada tubuh (3 JP)\n- LOTO (Lockout Tagout) dan pengendalian energi (4 JP)",
		'persyaratan' => "Berpendidikan minimal SMK teknik\nBadasan sehat\nMemahami dasar kelistrikan",
		'fasilitas'   => "Training Kit\nHandout\nSertifikat\nCoffee Break",
		'metode_latih'=> "Pre Test\nPresentation\nDiscussion\nPost Test",
		'jadwal'      => "5 - 7 Oktober 2026 | Zoom Online | Yogyakarta",
	),
	array(
		'title'       => 'Pelatihan Ahli K3 Kepemimpinan',
		'kategori'    => 'Umum',
		'sertifikasi' => '1',
		'metode'      => 'Hybrid',
		'lokasi'      => 'Solo',
		'mulai'       => '2026-10-19',
		'akhir'       => '2026-10-21',
		'deskripsi'   => 'Pelatihan untuk manajer dan supervisor dalam membangun budaya K3, pengambilan keputusan berbasis risiko, dan kepemimpinan di lapangan.',
		'modul'       => "## Kelompok Dasar\n- Peran pemimpin dalam sistem manajemen K3 (2 JP)\n## Kelompok Inti\n- Membangun budaya safety di tempat kerja (4 JP)",
		'persyaratan' => "Berpengalaman minimal 2 tahun di bidangnya\nBadasan sehat",
		'fasilitas'   => "Training Kit\nHandout\nSertifikat\nMakan Siang",
		'metode_latih'=> "Presentation\nDiscussion\nCase Study\nEvaluation",
		'jadwal'      => "19 - 21 Oktober 2026 | Hotel Partner | Solo",
	),
	array(
		'title'       => 'Pelatihan Dasar K3',
		'kategori'    => 'K3 & Safety',
		'sertifikasi' => '0',
		'metode'      => 'Online',
		'lokasi'      => 'Yogyakarta',
		'mulai'       => '2026-09-20',
		'akhir'       => '',
		'deskripsi'   => 'Pengenalan dasar keselamatan dan kesehatan kerja untuk semua level karyawan: hazard identification, APD, dan pelaporan kondisi tidak aman.',
		'modul'       => "## Kelompok Dasar\n- Pengenalan K3 dan regulasi dasar (2 JP)\n## Kelompok Inti\n- Pengenalan APD dan penggunaannya (2 JP)",
		'persyaratan' => "Umum, tanpa syarat khusus",
		'fasilitas'   => "E-Certificate\nMateri digital",
		'metode_latih'=> "Presentation\nDiscussion",
		'jadwal'      => "20 September 2026 | Zoom Online | Yogyakarta",
	),
	array(
		'title'       => 'Pelatihan Penanggulangan Kebakaran (Fire Fighting)',
		'kategori'    => 'Kebencanaan',
		'sertifikasi' => '0',
		'metode'      => 'Offline',
		'lokasi'      => 'Semarang',
		'mulai'       => '2026-10-10',
		'akhir'       => '2026-10-11',
		'deskripsi'   => 'Pelatihan praktik penanganan kebakaran awal, evakuasi, dan penggunaan Alat Pemadam Api Ringan (APAR) dengan benar.',
		'modul'       => "## Kelompok Dasar\n- Teori api dan klasifikasi kebakaran (2 JP)\n## Kelompok Inti\n- Praktik penggunaan APAR (4 JP)\n- Prosedur evakuasi dan titik kumpul (2 JP)",
		'persyaratan' => "Kondisi sehat\nMengikuti praktik lapangan",
		'fasilitas'   => "Training Kit\nAPAR untuk praktik\nSertifikat\nMakan Siang",
		'metode_latih'=> "Presentation\nDemonstrasi\nPraktik",
		'jadwal'      => "10 - 11 Oktober 2026 | Lapangan Praktik | Semarang",
	),
	array(
		'title'       => 'Pelatihan Pertolongan Pertama (First Aid)',
		'kategori'    => 'Kebencanaan',
		'sertifikasi' => '0',
		'metode'      => 'Offline',
		'lokasi'      => 'Yogyakarta',
		'mulai'       => '2026-11-07',
		'akhir'       => '',
		'deskripsi'   => 'Keterampilan pertolongan pertama pada kecelakaan kerja: penanganan luka, patah tulang, dan resusitasi dasar.',
		'modul'       => "## Kelompok Dasar\n- Penilaian kondisi korban (1 JP)\n## Kelompok Inti\n- CPR dan penggunaan AED (3 JP)\n- Penanganan luka dan patah tulang (2 JP)",
		'persyaratan' => "Kondisi sehat",
		'fasilitas'   => "Training Kit\nPhantom praktik\nSertifikat",
		'metode_latih'=> "Demonstrasi\nPraktik",
		'jadwal'      => "7 November 2026 | Ruang Praktik | Yogyakarta",
	),
	array(
		'title'       => 'Pelatihan Ruang Terbatas (Confined Space)',
		'kategori'    => 'K3 & Safety',
		'sertifikasi' => '0',
		'metode'      => 'Online',
		'lokasi'      => 'Yogyakarta',
		'mulai'       => '2026-11-21',
		'akhir'       => '',
		'deskripsi'   => 'Prosedur masuk ruang terbatas, pengukuran gas, dan pengaturan pengawas untuk pekerjaan di tangki, sumur, atau saluran.',
		'modul'       => "## Kelompok Dasar\n- Definisi dan klasifikasi ruang terbatas (2 JP)\n## Kelompok Inti\n- Pengukuran gas dan ventilasi (3 JP)\n- Peran entry supervisor dan attendant (2 JP)",
		'persyaratan' => "Bekerja di area dengan ruang terbatas\nKondisi sehat",
		'fasilitas'   => "Training Kit\nHandout\nE-Certificate",
		'metode_latih'=> "Presentation\nCase Study\nDiscussion",
		'jadwal'      => "21 November 2026 | Zoom Online | Yogyakarta",
	),
);

$thumb = FRESH_DIR . '/assets/img/thumb-pelatihan.jpg';

foreach ( $items as $item ) {
	$existing = get_posts( array(
		'post_type'      => 'pelatihan',
		'title'          => $item['title'],
		'posts_per_page' => 1,
		'post_status'    => 'any',
	) );

	if ( $existing ) {
		WP_CLI::log( 'Lewati (sudah ada): ' . $item['title'] );
		continue;
	}

	$post_id = wp_insert_post( array(
		'post_type'    => 'pelatihan',
		'post_status'  => 'publish',
		'post_title'   => $item['title'],
		'post_content' => $item['deskripsi'],
	) );

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		WP_CLI::error( 'Gagal membuat: ' . $item['title'] );
		continue;
	}

	wp_set_object_terms( $post_id, $term_map[ $item['kategori'] ], 'fc_kategori' );

	$meta = array(
		'fc_metode'          => $item['metode'],
		'fc_lokasi'          => $item['lokasi'],
		'fc_tanggal_mulai'   => $item['mulai'],
		'fc_tanggal_akhir'   => $item['akhir'],
		'fc_sertifikasi'     => $item['sertifikasi'],
		'fc_persyaratan'     => $item['persyaratan'],
		'fc_fasilitas'       => $item['fasilitas'],
		'fc_metode_training' => $item['metode_latih'],
		'fc_modul'           => $item['modul'],
		'fc_jadwal'          => $item['jadwal'],
	);
	foreach ( $meta as $key => $value ) {
		update_post_meta( $post_id, $key, $value );
	}

	if ( file_exists( $thumb ) ) {
		seed_set_thumbnail( $thumb, $post_id );
	}

	WP_CLI::log( 'Dibuat: ' . $item['title'] . ' (ID ' . $post_id . ')' );
}

WP_CLI::success( 'Seed data contoh selesai.' );
