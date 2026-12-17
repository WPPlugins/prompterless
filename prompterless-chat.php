<?php
/**
 * Plugin Name: Prompterless
 * Plugin URI:  https://prompterless.com/lp/wordpress-chatbot
 * Description: Add an AI-powered chat widget to your WordPress site and sync your content for smarter AI answers.
 * Version:     3.2.0
 * Author:      Prompterless
 * Author URI:  https://prompterless.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: prompterless
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 *
 * @package Prompterless_Chat
 */

defined( 'ABSPATH' ) || exit;

define( 'PROMPTERLESS_CHAT_VERSION', '3.2.0' );
define( 'PROMPTERLESS_CHAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PROMPTERLESS_CHAT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Default API base URL. Override with:
 *   define( 'PROMPTERLESS_API_URL', 'https://your-self-hosted-instance.com' );
 * in wp-config.php, or use the 'prompterless_api_url' filter.
 */
if ( ! defined( 'PROMPTERLESS_API_URL' ) ) {
	define( 'PROMPTERLESS_API_URL', 'https://prompterless.com/' );
}

// ── Includes ─────────────────────────────────────────────────────────────────

require_once PROMPTERLESS_CHAT_PLUGIN_DIR . 'includes/class-prompterless-api.php';
require_once PROMPTERLESS_CHAT_PLUGIN_DIR . 'admin/class-prompterless-admin.php';

/**
 * Log a debug message. Only writes when WP_DEBUG is enabled.
 *
 * @param string $message Log message.
 */
function prompterless_log( $message ) {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		error_log( $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}

// ── Translations ─────────────────────────────────────────────────────────────

add_action( 'init', 'prompterless_load_bundled_translations' );

/**
 * Load the French, Arabic and Spanish translations shipped in /languages.
 *
 * A language pack from translate.wordpress.org, when one exists for the site's
 * language, is preferred and loaded by WordPress itself.
 */
function prompterless_load_bundled_translations() {
	$locale = determine_locale();
	if ( file_exists( WP_LANG_DIR . '/plugins/prompterless-' . $locale . '.mo' ) ) {
		return;
	}
	$mofile = PROMPTERLESS_CHAT_PLUGIN_DIR . 'languages/prompterless-' . $locale . '.mo';
	if ( is_readable( $mofile ) ) {
		load_textdomain( 'prompterless', $mofile, $locale );
	}
}

// ── Activation / Deactivation ────────────────────────────────────────────────

register_activation_hook( __FILE__, 'prompterless_chat_activate' );
register_deactivation_hook( __FILE__, 'prompterless_chat_deactivate' );

function prompterless_chat_activate() {
	// Generate a platform key only if one doesn't exist yet.
	$existing_key = get_option( 'prompterless_platform_key', '' );
	if ( empty( $existing_key ) ) {
		$key = bin2hex( random_bytes( 32 ) );
		update_option( 'prompterless_platform_key', $key );
	}

	add_option( 'prompterless_embed_id', '' );
	add_option( 'prompterless_embed_url', '' );
	add_option( 'prompterless_embed_name', '' );
	add_option( 'prompterless_embed_script', '' );
	add_option( 'prompterless_embed_active', '0' );
	add_option( 'prompterless_active', '0' );
	add_option( 'prompterless_direct_prompt_id', '' );
	add_option( 'prompterless_direct_language', 'en' );
	add_option( 'prompterless_language', 'en' );
	add_option( 'prompterless_user_name', '' );
	add_option( 'prompterless_user_email', '' );
	add_option( 'prompterless_wizard_step', '1' );
}

function prompterless_chat_deactivate() {
	// Options are kept so the user doesn't lose settings on accidental deactivation.
	// Use uninstall.php or a "Disconnect" action for full cleanup.
}

// ── Frontend: Inject Chat Widget Script ──────────────────────────────────────

add_action( 'wp_enqueue_scripts', 'prompterless_chat_enqueue_widget' );

/**
 * Return the widget script URL to load, or an empty string when the widget is off.
 *
 * Only URLs on the Prompterless API host are accepted, so a stored value can
 * never make the site load a script from anywhere else.
 *
 * @return string
 */
function prompterless_chat_widget_url() {
	$is_active = get_option( 'prompterless_embed_active' ) === '1' || get_option( 'prompterless_active' ) === '1';
	if ( ! $is_active ) {
		return '';
	}

	$embed_url = get_option( 'prompterless_embed_script', '' );
	if ( empty( $embed_url ) ) {
		$embed_url = get_option( 'prompterless_embed_url', '' );
	}
	if ( empty( $embed_url ) ) {
		return '';
	}

	// Older versions could store a whole <script> tag.
	if ( preg_match( '/src=["\']([^"\']+)["\']/', $embed_url, $m ) ) {
		$embed_url = $m[1];
	}

	$embed_url = esc_url_raw( $embed_url );
	$api_host  = wp_parse_url( Prompterless_Api::get_base_url(), PHP_URL_HOST );
	if ( empty( $embed_url ) || wp_parse_url( $embed_url, PHP_URL_HOST ) !== $api_host ) {
		return '';
	}

	return $embed_url;
}

/**
 * Enqueue the chat widget on the front end.
 */
function prompterless_chat_enqueue_widget() {
	$embed_url = prompterless_chat_widget_url();
	if ( '' === $embed_url ) {
		return;
	}

	// The widget script is versioned by Prompterless, so no ?ver= is added.
	wp_enqueue_script(
		'prompterless-chat-widget',
		$embed_url,
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Remote script versioned by its host.
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

add_filter( 'script_loader_tag', 'prompterless_chat_add_defer', 10, 2 );

/**
 * Add the defer attribute on WordPress versions before 6.3, which ignore the
 * loading strategy argument.
 *
 * @param string $tag    Script tag.
 * @param string $handle Script handle.
 * @return string
 */
function prompterless_chat_add_defer( $tag, $handle ) {
	if ( 'prompterless-chat-widget' === $handle && false === strpos( $tag, 'defer' ) ) {
		$tag = str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}

// ── Admin: Initialise Settings Page ──────────────────────────────────────────

if ( is_admin() ) {
	new Prompterless_Admin();
}
