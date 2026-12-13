<?php
/**
 * Optimize Master theme.
 * - Loads the site CSS/JS and the Plus Jakarta Sans font.
 * - On activation, creates the 9 pages as Elementor pages (one HTML widget per section).
 * - Handles the audit and contact forms (admin-ajax -> wp_mail).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'OM_VER', '1.0.0' );
define( 'OM_TO_EMAIL', 'info@optimizemasters.com' ); // form notifications go here

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo' );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'om-font', 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'om-site', get_template_directory_uri() . '/assets/site.css', array(), OM_VER );
	wp_enqueue_script( 'om-site', get_template_directory_uri() . '/assets/site.js', array(), OM_VER, true );
	wp_localize_script( 'om-site', 'OM', array( 'ajax' => admin_url( 'admin-ajax.php' ) ) );
}, 20 );

/* ---------- SEO title / description (only if no SEO plugin is active) ---------- */
function om_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( om_has_seo_plugin() || ! is_singular() ) { return $t; }
	$s = get_post_meta( get_the_ID(), '_om_seo_title', true );
	return $s ? $s : $t;
}, 20 );
add_action( 'wp_head', function () {
	if ( om_has_seo_plugin() ) { return; }
	if ( is_singular() ) {
		$d = get_post_meta( get_the_ID(), '_om_seo_desc', true );
		if ( $d ) { echo '<meta name="description" content="' . esc_attr( $d ) . '">' . "\n"; }
	}
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( get_template_directory_uri() . '/assets/logo.png' ) . '">' . "\n";
	}
}, 1 );

/* ---------- Page installer ---------- */
function om_page_map() {
	return array( 'home', 'citation-services', 'country-aruba', 'pricing', 'about', 'contact', 'blog', 'blog-post', 'legal' );
}

function om_rand_id() { return substr( md5( wp_rand() . microtime() ), 0, 7 ); }

/** Replace placeholders with real URLs for this site. */
function om_fill( $html ) {
	$html = str_replace( '{{OM_ASSETS}}', get_template_directory_uri() . '/assets', $html );
	return preg_replace_callback( '/\{\{OM_URL:([a-z-]+)\}\}/', function ( $m ) {
		return $m[1] === 'home' ? home_url( '/' ) : home_url( '/' . $m[1] . '/' );
	}, $html );
}

/** Build Elementor "_elementor_data" for a list of HTML sections: one container, one HTML widget per section. */
function om_build_elementor_data( array $sections ) {
	$data = array();
	foreach ( $sections as $html ) {
		$data[] = array(
			'id'       => om_rand_id(),
			'elType'   => 'container',
			'isInner'  => false,
			'settings' => array(
				'content_width'  => 'full',
				'flex_direction' => 'column',
				'padding'        => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ),
				'flex_gap'       => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ),
			),
			'elements' => array( array(
				'id'         => om_rand_id(),
				'elType'     => 'widget',
				'widgetType' => 'html',
				'isInner'    => false,
				'settings'   => array( 'html' => $html ),
				'elements'   => array(),
			) ),
		);
	}
	return $data;
}

function om_install_pages() {
	$base = get_template_directory() . '/pages/';
	$ids  = array();
	foreach ( om_page_map() as $slug ) {
		$meta_file = $base . $slug . '/meta.json';
		if ( ! file_exists( $meta_file ) ) { continue; }
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) { $ids[ $slug ] = $existing->ID; continue; } // never overwrite pages the user already edited

		$meta     = json_decode( file_get_contents( $meta_file ), true );
		$sections = array();
		foreach ( $meta['sections'] as $f ) { $sections[] = om_fill( file_get_contents( $base . $slug . '/' . $f ) ); }

		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $meta['title'],
			'post_name'    => $slug,
			'post_content' => implode( "\n", $sections ), // fallback if Elementor is ever disabled
		) );
		if ( is_wp_error( $id ) || ! $id ) { continue; }
		$ids[ $slug ] = $id;

		update_post_meta( $id, '_wp_page_template', 'elementor_canvas' );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		if ( defined( 'ELEMENTOR_VERSION' ) ) { update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION ); }
		update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( om_build_elementor_data( $sections ) ) ) );
		update_post_meta( $id, '_om_seo_title', $meta['seo_title'] );
		update_post_meta( $id, '_om_seo_desc', $meta['description'] );
	}
	if ( ! empty( $ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	update_option( 'om_pages_installed', OM_VER );
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'om_install_pages' );

/* Admin notice: remind to install Elementor + offer manual re-run */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
		echo '<div class="notice notice-warning"><p><strong>Optimize Master:</strong> Install and activate the free <em>Elementor</em> plugin (Plugins &rarr; Add New) to edit the pages visually.</p></div>';
	}
	if ( isset( $_GET['om_done'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>Optimize Master pages checked/created. Existing pages were left untouched.</p></div>';
	}
} );
add_action( 'admin_menu', function () {
	add_theme_page( 'Optimize Master', 'Create / Repair Pages', 'manage_options', 'om-pages', function () {
		if ( isset( $_POST['om_run'] ) && check_admin_referer( 'om_run' ) ) {
			om_install_pages();
			echo '<div class="notice notice-success"><p>Done. Missing pages were created; existing pages were not changed.</p></div>';
		}
		echo '<div class="wrap"><h1>Optimize Master</h1><p>Creates any of the 9 site pages that are missing. Pages you already have are never overwritten.</p><form method="post">';
		wp_nonce_field( 'om_run' );
		echo '<p><button class="button button-primary" name="om_run" value="1">Create / repair pages</button></p></form></div>';
	} );
} );

/* ---------- Forms (audit + contact) ---------- */
function om_form_handler() {
	$clean = function ( $v ) { return trim( sanitize_text_field( wp_unslash( (string) $v ) ) ); };
	if ( ! empty( $_POST['company_fax'] ) ) { wp_send_json_success(); } // honeypot

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : 'x';
	$key = 'om_rl_' . md5( $ip );
	if ( get_transient( $key ) ) { wp_send_json_error( array( 'error' => 'Please wait a moment before trying again.' ), 429 ); }

	$kind  = ( isset( $_POST['form'] ) && $_POST['form'] === 'audit' ) ? 'audit' : 'contact';
	$skip  = array( 'action', 'form', 'page', 'company_fax' );
	$lines = array();
	$email = '';
	foreach ( $_POST as $k => $v ) {
		if ( in_array( $k, $skip, true ) || is_array( $v ) ) { continue; }
		$val = ( $k === 'message' ) ? sanitize_textarea_field( wp_unslash( $v ) ) : $clean( $v );
		if ( strpos( $k, 'email' ) !== false ) { $email = $val; }
		$lines[] = ucfirst( str_replace( '_', ' ', $k ) ) . ': ' . $val;
	}
	if ( ! is_email( $email ) ) { wp_send_json_error( array( 'error' => 'Please enter a valid email address.' ), 400 ); }
	foreach ( $_POST as $k => $v ) {
		if ( ( $k === 'website' || $k === 'website_url' ) && $v !== '' && ! filter_var( $v, FILTER_VALIDATE_URL ) ) {
			wp_send_json_error( array( 'error' => 'Please enter a valid website URL (including https://).' ), 400 );
		}
	}
	set_transient( $key, 1, 30 );

	$subject = $kind === 'audit' ? 'New free audit request' : 'New contact message';
	$body    = $subject . "\n\n" . implode( "\n", $lines ) . "\n\nPage: " . $clean( isset( $_POST['page'] ) ? $_POST['page'] : '' ) . "\nIP: $ip\nTime: " . gmdate( 'c' ) . "\n";
	$ok      = wp_mail( OM_TO_EMAIL, '[Optimize Master] ' . $subject, $body, array( 'Reply-To: ' . $email ) );
	if ( ! $ok ) { wp_send_json_error( array( 'error' => 'We could not send your request. Please email ' . OM_TO_EMAIL . ' directly.' ), 500 ); }
	wp_send_json_success();
}
add_action( 'wp_ajax_nopriv_om_form', 'om_form_handler' );
add_action( 'wp_ajax_om_form', 'om_form_handler' );
