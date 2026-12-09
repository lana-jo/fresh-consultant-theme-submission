<?php
/**
 * Ikon SVG inline agar tidak butuh library ikon.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kembalikan markup SVG ikon.
 *
 * @param string $name  Nama ikon.
 * @param string $class Kelas tambahan.
 * @return string
 */
function fresh_icon( $name, $class = '' ) {
	$icons = array(
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
		'pin'       => '<path d="M12 21s-7-5.5-7-11a7 7 0 1 1 14 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'monitor'   => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8m-4-4v4"/>',
		'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'chevron'   => '<path d="m6 9 6 6 6-6"/>',
		'check'     => '<path d="m5 12 4 4L19 6"/>',
		'arrow'     => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
		'linkedin'  => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 11v5M8 8v.01M12 16v-3a2 2 0 0 1 4 0v3"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17 7h.01"/>',
		'facebook'  => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>',
		'youtube'   => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/>',
		'tiktok'    => '<path d="M9 12a4 4 0 1 0 4 4V4c1 2.5 3 4 6 4"/>',
	);

	$path = isset( $icons[ $name ] ) ? $icons[ $name ] : $icons['chevron'];

	return sprintf(
		'<svg class="fc-icon %1$s" viewBox="0 0 24 24" aria-hidden="true" focusable="false">%2$s</svg>',
		esc_attr( $class ),
		$path
	);
}
