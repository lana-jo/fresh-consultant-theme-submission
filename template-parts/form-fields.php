<?php
/**
 * Field formulir reusable: nama lengkap, perusahaan, email, dan no HP.
 *
 * Argumen:
 * - prefix (string)  : awalan id field, mis. 'fc' (form sidebar) atau 'fw' (wizard).
 * - fields (array)   : nama field yang dirender, default semua.
 *
 * @package fresh-consultant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$prefix = isset( $args['prefix'] ) ? sanitize_key( $args['prefix'] ) : 'fc';
$fields = isset( $args['fields'] ) ? (array) $args['fields'] : array( 'nama_lengkap', 'perusahaan', 'email', 'no_hp' );

$defs = array(
	'nama_lengkap' => array(
		'id'           => 'nama',
		'name'         => 'nama_lengkap',
		'label'        => __( 'Nama Lengkap', 'fresh-consultant' ),
		'type'         => 'text',
		'validate'     => 'name',
		'maxlength'    => 100,
		'placeholder'  => __( 'Masukkan nama lengkap Anda', 'fresh-consultant' ),
		'autocomplete' => 'name',
	),
	'perusahaan'   => array(
		'id'           => 'perusahaan',
		'name'         => 'nama_perusahaan',
		'label'        => __( 'Nama Perusahaan', 'fresh-consultant' ),
		'type'         => 'text',
		'validate'     => 'person',
		'maxlength'    => 120,
		'placeholder'  => __( 'Masukkan nama perusahaan', 'fresh-consultant' ),
		'autocomplete' => 'organization',
	),
	'email'        => array(
		'id'           => 'email',
		'name'         => 'email',
		'label'        => __( 'Email', 'fresh-consultant' ),
		'type'         => 'email',
		'validate'     => 'email',
		'maxlength'    => 254,
		'placeholder'  => __( 'Masukkan email Anda', 'fresh-consultant' ),
		'autocomplete' => 'email',
	),
	'no_hp'        => array(
		'id'           => 'hp',
		'name'         => 'no_hp',
		'label'        => __( 'No HP', 'fresh-consultant' ),
		'type'         => 'tel',
		'validate'     => 'phone',
		'maxlength'    => 17,
		'placeholder'  => __( 'Masukkan nomor HP Anda', 'fresh-consultant' ),
		'autocomplete' => 'tel',
	),
);

foreach ( $defs as $key => $def ) {
	if ( ! in_array( $key, $fields, true ) ) {
		continue;
	}

	$id = $prefix . '-' . $def['id'];
	?>
	<div class="fc-field">
		<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $def['label'] ); ?> <span class="fc-req">*</span></label>
		<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $def['name'] ); ?>" type="<?php echo esc_attr( $def['type'] ); ?>" data-validate="<?php echo esc_attr( $def['validate'] ); ?>" maxlength="<?php echo esc_attr( $def['maxlength'] ); ?>" placeholder="<?php echo esc_attr( $def['placeholder'] ); ?>" required autocomplete="<?php echo esc_attr( $def['autocomplete'] ); ?>"<?php if ( 'email' === $key ) : ?> spellcheck="false"<?php elseif ( 'no_hp' === $key ) : ?> inputmode="tel" pattern="[0-9+]*"<?php endif; ?>>
		<p class="fc-field__error" hidden aria-live="polite"></p>
	</div>
	<?php
}
