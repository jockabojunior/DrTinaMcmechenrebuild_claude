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
	// Also localize the AJAX endpoint + nonce the contact/newsletter forms
	// need to actually submit (see drtinamcmechen_handle_form_submit()).
	wp_add_inline_script(
		'drtinamcmechen-main',
		'window.drtinamcmechenAssets = ' . wp_json_encode(
			array( 'imagesUrl' => get_theme_file_uri( 'assets/images/' ) )
		) . ';' .
		'window.drtinamcmechenForms = ' . wp_json_encode(
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'drtinamcmechen_form_submit' ),
			)
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'drtinamcmechen_assets' );

/**
 * Preload the hero background image on the front page (Milestone 4
 * performance pass). It's the largest-contentful-paint element on the one
 * page that has it — everything else below the fold gets loading="lazy"
 * instead (see templates/front-page.html).
 */
function drtinamcmechen_preload_hero_image() {
	if ( is_front_page() && ! is_paged() ) {
		printf(
			'<link rel="preload" as="image" href="%s">' . "\n",
			esc_url( get_theme_file_uri( 'assets/images/hero-background.jpg' ) )
		);
	}
}
add_action( 'wp_head', 'drtinamcmechen_preload_hero_image', 1 );

/**
 * Contact + newsletter form backend (CONTENT-TODO.md #6).
 *
 * The phase-1 static build's forms had no backend at all — main.js just
 * showed a friendly "thanks" message client-side. This wires them to a real
 * WordPress AJAX handler using wp_mail(), which needs no plugin and no
 * client credentials. It's deliberately NOT a page reload / native form
 * POST — assets/js/main.js submits via fetch() so the exact same inline
 * "Thanks for reaching out!" UX is preserved on success; on failure it shows
 * an honest fallback pointing to the direct email address instead.
 *
 * Recipient defaults to the address already published in the site's own
 * Contact section (General & Press Correspondence). Override by defining
 * DRTINAMCMECHEN_CONTACT_EMAIL in wp-config.php if the client wants a
 * different inbox without a code change.
 */
function drtinamcmechen_contact_email() {
	if ( defined( 'DRTINAMCMECHEN_CONTACT_EMAIL' ) && is_email( DRTINAMCMECHEN_CONTACT_EMAIL ) ) {
		return DRTINAMCMECHEN_CONTACT_EMAIL;
	}
	return 'tinamcmechen@gmail.com';
}

function drtinamcmechen_handle_form_submit() {
	check_ajax_referer( 'drtinamcmechen_form_submit', 'nonce' );

	$form_type = isset( $_POST['form_type'] ) ? sanitize_key( wp_unslash( $_POST['form_type'] ) ) : '';
	$to        = drtinamcmechen_contact_email();

	if ( 'newsletter' === $form_type ) {
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'drtinamcmechen' ) ), 400 );
		}
		$subject = 'New newsletter signup — drtinamcmechen.com';
		$body    = "A visitor asked to join the newsletter circle:\n\nEmail: {$email}\n\n" .
			"This site has no email marketing platform (Mailchimp/ConvertKit/etc.) connected yet — " .
			"add this address to whatever list tool you choose. See CONTENT-TODO.md #4/#6.";
		$sent    = wp_mail( $to, $subject, $body );
	} elseif ( 'contact' === $form_type ) {
		$name         = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email        = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$inquiry_type = isset( $_POST['inquiry_type'] ) ? sanitize_text_field( wp_unslash( $_POST['inquiry_type'] ) ) : '';
		$message      = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		if ( '' === $name || ! is_email( $email ) || '' === $message ) {
			wp_send_json_error( array( 'message' => __( 'Please fill in your name, a valid email, and a message.', 'drtinamcmechen' ) ), 400 );
		}

		$subject = 'New site inquiry (' . $inquiry_type . ') — ' . $name;
		$body    = "New inquiry from the drtinamcmechen.com contact form:\n\n" .
			"Name: {$name}\n" .
			"Email: {$email}\n" .
			"Inquiry type: {$inquiry_type}\n\n" .
			"Message:\n{$message}\n";
		$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );
		$sent    = wp_mail( $to, $subject, $body, $headers );
	} else {
		wp_send_json_error( array( 'message' => __( 'Unrecognized form.', 'drtinamcmechen' ) ), 400 );
	}

	if ( $sent ) {
		wp_send_json_success( array( 'message' => __( 'Sent.', 'drtinamcmechen' ) ) );
	}

	// wp_mail() failing usually means the host has no mail transport
	// configured (very common until an SMTP plugin/service is set up) — the
	// visitor still gets an honest, friendly response either way.
	wp_send_json_error( array( 'message' => __( 'Could not send right now.', 'drtinamcmechen' ) ), 500 );
}
add_action( 'wp_ajax_drtinamcmechen_form_submit', 'drtinamcmechen_handle_form_submit' );
add_action( 'wp_ajax_nopriv_drtinamcmechen_form_submit', 'drtinamcmechen_handle_form_submit' );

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

/**
 * SEO meta output (Milestone 4).
 *
 * The static build had no SEO plugin — every meta description, OG/Twitter
 * tag, and JSON-LD block was hand-added directly in each page's <head>
 * (see index.html lines 6-52 and each /blog/*.html article). This ports
 * that exact content into functions.php so nothing is lost in the move to
 * WordPress. rel=canonical is NOT duplicated here — WordPress core already
 * outputs a correct one via wp_head (rel_canonical()) for every URL.
 *
 * If the client later installs Yoast/RankMath/AIOSEO, all of this backs off
 * automatically so tags never duplicate.
 */
function drtinamcmechen_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' )      // Yoast SEO
		|| defined( 'RANK_MATH_VERSION' )  // Rank Math
		|| defined( 'AIOSEO_VERSION' );    // All in One SEO
}

function drtinamcmechen_seo_meta_tags() {
	if ( drtinamcmechen_seo_plugin_active() ) {
		return;
	}

	if ( is_front_page() && ! is_paged() ) {
		$description = "Dr. Tina McMechen's award-winning book A Survival Guide for the Sandwich Generation helps dual-generation caregivers manage guilt, find balance, and care for aging parents while raising children.";
		$title       = 'Dr. Tina McMechen | Author, Speaker & Caregiver Advocate';
		$image       = get_theme_file_uri( 'assets/images/book-cover-front.jpg' );
		$url         = home_url( '/' );

		echo "\n<!-- drtinamcmechen theme: SEO meta (front page) -->\n";
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		echo '<meta property="og:type" content="website">' . "\n";
		printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
		printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $description ) );
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image ) );

		// Book + Person structured data — ported verbatim from index.html's
		// original JSON-LD block, values unchanged (same ISBN, publisher,
		// awards, etc. already on the page in Editions & Specs).
		$json_ld = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Book',
			'name'     => 'A Survival Guide for the Sandwich Generation',
			'author'   => array(
				'@type'   => 'Person',
				'name'    => 'Dr. Tina McMechen',
				'email'   => 'tinamcmechen@gmail.com',
				'address' => array(
					'@type'         => 'PostalAddress',
					'addressLocality' => 'Jonesboro',
					'addressRegion'   => 'AR',
				),
			),
			'publisher'      => 'Horizon House Editorial',
			'datePublished'  => '2026-06-01',
			'numberOfPages'  => '131',
			'inLanguage'     => 'en',
			'genre'          => array( 'Caregiving', 'Self-Help' ),
			'isbn'           => '978-1-5382-9402-1',
			'award'          => array(
				'Nautilus Book Award - Gold Winner',
				'Best Family & Caregiving Book of the Year (IPPY)',
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $json_ld ) . '</script>' . "\n";

	} elseif ( is_singular( 'post' ) ) {
		global $post;
		$description = wp_strip_all_tags( get_the_excerpt( $post ) );
		$title       = get_the_title( $post );
		$url         = get_permalink( $post );
		$image       = get_the_post_thumbnail_url( $post, 'large' );

		echo "\n<!-- drtinamcmechen theme: SEO meta (post) -->\n";
		if ( $description ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		}
		echo '<meta property="og:type" content="article">' . "\n";
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		if ( $description ) {
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
		}
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		if ( $image ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		}
		printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( get_the_date( 'Y-m-d', $post ) ) );

		// Article structured data — same shape as each phase-1 /blog/*.html
		// article's JSON-LD block.
		$json_ld = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'Article',
			'headline'      => $title,
			'datePublished' => get_the_date( 'Y-m-d', $post ),
			'author'        => array(
				'@type' => 'Person',
				'name'  => 'Dr. Tina McMechen',
			),
		);
		if ( $image ) {
			$json_ld['image'] = $image;
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $json_ld ) . '</script>' . "\n";
	}
}
add_action( 'wp_head', 'drtinamcmechen_seo_meta_tags' );

/**
 * Match the exact <title> text the static build used on the homepage. Every
 * other page falls back to WordPress's normal title-tag behavior (already
 * enabled via add_theme_support( 'title-tag' )) — only the front page had
 * a specific, non-generic title worth preserving exactly.
 */
function drtinamcmechen_front_page_title( $title_parts ) {
	if ( is_front_page() && ! drtinamcmechen_seo_plugin_active() ) {
		return array( 'title' => 'Dr. Tina McMechen | Author, Speaker & Caregiver Advocate' );
	}
	return $title_parts;
}
add_filter( 'document_title_parts', 'drtinamcmechen_front_page_title' );
