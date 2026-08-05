<?php
/**
 * Dr. Tina McMechen theme — bootstrap.
 *
 * This is a block theme (FSE). Design tokens live in theme.json. This file
 * only handles: theme supports, asset enqueueing, and nav menu registration.
 * No template markup lives here — see /templates and /parts.
 *
 * CSS extraction strategy (Milestone 1 deliverable — see also README-THEME.md):
 * The phase-1 static rebuild's Tailwind-compiled stylesheet (assets/css/main.css)
 * is ported into this theme unchanged and enqueued below as the site's actual
 * visual layer — every utility class already in the markup (ported into
 * templates/parts as we build them) keeps working exactly as it did in the
 * static build. theme.json's color palette and font families are a *parallel*,
 * hand-mirrored copy of the same brand tokens (see assets/css/input.css's
 * @theme block), so WordPress's native block-editor controls (color picker,
 * typography picker, etc.) offer the correct brand values. The two are kept in
 * sync manually: if a brand token ever changes, update it in both
 * assets/css/input.css (recompile main.css) and theme.json. We are
 * deliberately not attempting a live Tailwind build inside WordPress —
 * that would require a Node build step in the deploy pipeline, which is out
 * of scope for this client's hosting setup.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme setup: supports + editor style registration.
 */
function drtinamcmechen_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'script', 'style' ) );

	// Editor styles so the block editor preview roughly matches the front end.
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/main.css' );

	// Register nav menu locations. "primary" is the desktop mega-menu / mobile
	// menu built in Milestone 2; "footer" covers the footer link columns.
	register_nav_menus(
		array(
			'primary' => __( 'Primary Navigation', 'drtinamcmechen' ),
			'footer'  => __( 'Footer Navigation', 'drtinamcmechen' ),
		)
	);
}
add_action( 'after_setup_theme', 'drtinamcmechen_setup' );

/**
 * Enqueue the compiled stylesheet and the ported interaction JS.
 *
 * main.css is the Tailwind-compiled output carried over from the phase-1
 * static rebuild (see the CSS extraction strategy note above) — it is the
 * source of truth for layout/visual design. main.js contains the plain-JS
 * behavior for widgets that have no native block-editor equivalent: the
 * mobile nav toggle, mega-menu dropdowns, FAQ accordion, chapter-preview
 * flipbook, book "Learn More" modal, and testimonial carousel.
 */
function drtinamcmechen_assets() {
	$theme_version = wp_get_theme()->get( 'Version' );

	wp_enqueue_style(
		'drtinamcmechen-main',
		get_theme_file_uri( 'assets/css/main.css' ),
		array(),
		$theme_version
	);

	wp_enqueue_script(
		'drtinamcmechen-main',
		get_theme_file_uri( 'assets/js/main.js' ),
		array(),
		$theme_version,
		true
	);

	// The chapter-preview flipbook (assets/js/main.js) builds image URLs at
	// runtime rather than reading them from markup — it needs the theme's
	// actual images URL, which only PHP can know. Localize it as a small
	// inline script rather than hardcoding a path in the JS file.
	wp_add_inline_script(
		'drtinamcmechen-main',
		'window.drtinamcmechenAssets = ' . wp_json_encode(
			array( 'imagesUrl' => get_theme_file_uri( 'assets/images/' ) )
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'drtinamcmechen_assets' );

/**
 * Register the theme's block style patterns directory (Milestones 3-4 will
 * populate /patterns with the homepage sections, book cards, testimonial
 * carousel block, etc.). Declaring the path now so later milestones can just
 * drop files in without another functions.php change.
 */
function drtinamcmechen_block_patterns() {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'drtinamcmechen',
			array( 'label' => __( 'Dr. Tina McMechen', 'drtinamcmechen' ) )
		);
	}
}
add_action( 'init', 'drtinamcmechen_block_patterns' );

/**
 * Register the SVG feather-logo favicon asset as the site icon fallback if
 * the client hasn't set one in Settings > General yet. This does not
 * override an admin-configured site icon; it only provides a sane default.
 */
function drtinamcmechen_fallback_site_icon( $url ) {
	if ( empty( $url ) && ! get_option( 'site_icon' ) ) {
		return get_theme_file_uri( 'assets/images/favicon.svg' );
	}
	return $url;
}
add_filter( 'get_site_icon_url', 'drtinamcmechen_fallback_site_icon' );
