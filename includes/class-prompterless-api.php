<?php
/**
 * Prompterless API Client
 *
 * Handles communication with the Prompterless API using platform key auth.
 * All requests include X-Prompterless-Key header.
 *
 * @package Prompterless_Chat
 */

defined( 'ABSPATH' ) || exit;

class Prompterless_Api {

	/**
	 * Canonical list of supported UI languages.
	 * Single source of truth — all validation and dropdowns must use this.
	 */
	public static function get_allowed_languages() {
		return array( 'en', 'fr', 'ar', 'es', 'de', 'it', 'pt', 'nl', 'ru', 'zh', 'ja', 'ko', 'tr' );
	}

	/**
	 * Language labels for UI dropdowns.
	 */
	public static function get_language_labels() {
		return array(
			'en' => 'English',
			'fr' => 'Français',
			'ar' => 'العربية',
			'es' => 'Español',
			'de' => 'Deutsch',
			'it' => 'Italiano',
			'pt' => 'Português',
			'nl' => 'Nederlands',
			'ru' => 'Русский',
			'zh' => '中文',
			'ja' => '日本語',
			'ko' => '한국어',
			'tr' => 'Türkçe',
		);
	}

	/**
	 * Get the API base URL (filterable for self-hosted instances).
	 */
	public static function get_base_url() {
		return untrailingslashit( apply_filters( 'prompterless_api_url', PROMPTERLESS_API_URL ) );
	}

	/**
	 * Read the platform key from wp_options. Generates a new one if missing.
	 * Keys are created on activation or explicit reset.
	 */
	public static function ensure_platform_key() {
		static $cached_key = null;
		if ( null !== $cached_key ) {
			return $cached_key;
		}

		$key = get_option( 'prompterless_platform_key', '' );
		if ( ! empty( $key ) ) {
			$cached_key = $key;
			return $key;
		}

		// Option doesn't exist or is empty — generate a new key
		$key = bin2hex( random_bytes( 32 ) );
		update_option( 'prompterless_platform_key', $key );

		$cached_key = $key;
		return $key;
	}

	/**
	 * Save a specific key to wp_options (used by reset handler).
	 */
	public static function save_platform_key( $key ) {
		update_option( 'prompterless_platform_key', $key );
	}

	/**
	 * Get the stored platform key (validates and regenerates if invalid).
	 */
	public static function get_platform_key() {
		return self::ensure_platform_key();
	}

	/**
	 * Build default headers with platform key.
	 */
	private static function default_headers() {
		return array(
			'Content-Type'       => 'application/json',
			'Accept'             => 'application/json',
			'X-Prompterless-Key' => self::get_platform_key(),
		);
	}

	/**
	 * Make a GET request to the plugin API.
	 *
	 * @param string $endpoint Relative path (e.g. '/status').
	 * @return array|WP_Error Decoded JSON body on success.
	 */
	public static function get( $endpoint ) {
		$url = self::get_base_url() . '/plugin' . $endpoint;

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => self::default_headers(),
			)
		);

		return self::handle_response( $response );
	}

	/**
	 * Make a POST request to the plugin API.
	 *
	 * @param string $endpoint Relative path (e.g. '/auth/login').
	 * @param array  $body     Request body (will be JSON-encoded).
	 * @return array|WP_Error Decoded JSON body on success.
	 */
	public static function post( $endpoint, $body = array(), $timeout = 15 ) {
		$url = self::get_base_url() . '/plugin' . $endpoint;

		// Include platform_key in body for auth endpoints
		if ( strpos( $endpoint, '/auth/' ) === 0 && ! isset( $body['platform_key'] ) ) {
			$body['platform_key'] = self::get_platform_key();
			$body['platform']     = 'WordPress';
			$body['site_url']     = home_url();
		}

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => $timeout,
				'headers' => self::default_headers(),
				'body'    => wp_json_encode( $body ),
			)
		);

		return self::handle_response( $response );
	}

	/**
	 * Handle API response — parse JSON and check for errors.
	 */
	private static function handle_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}

		if ( $code < 200 || $code >= 300 || empty( $data['success'] ) ) {
			$error_msg  = isset( $data['message'] ) ? $data['message'] : ( isset( $data['error'] ) ? $data['error'] : 'Unknown API error' );
			$error_data = array( 'status' => $code );
			if ( ! empty( $data['upgrade_required'] ) ) {
				$error_data['upgrade_required'] = true;
				$error_data['upgrade_url']      = isset( $data['upgrade_url'] ) ? esc_url_raw( $data['upgrade_url'] ) : '';
			}
			$wp_error = new WP_Error( 'prompterless_api_error', sanitize_text_field( $error_msg ), $error_data );
			return $wp_error;
		}

		return $data;
	}

	// ── Convenience methods ──────────────────────────────────────────────────

	/**
	 * Register a new user.
	 */
	public static function register( $name, $email, $password ) {
		return self::post(
			'/auth/register',
			array(
				'name'     => $name,
				'email'    => $email,
				'password' => $password,
			)
		);
	}

	/**
	 * Verify OTP code.
	 */
	public static function verify_otp( $email, $otp ) {
		return self::post(
			'/auth/verify-otp',
			array(
				'email' => $email,
				'otp'   => $otp,
			)
		);
	}

	/**
	 * Login with email & password.
	 */
	public static function login( $email, $password ) {
		return self::post(
			'/auth/login',
			array(
				'email'    => $email,
				'password' => $password,
			)
		);
	}

	/**
	 * Get key status (bound/unbound, user info).
	 */
	public static function get_status() {
		return self::get( '/status' );
	}

	/**
	 * List user's prompts.
	 */
	public static function get_prompts() {
		return self::get( '/prompts' );
	}

	/**
	 * List user's embeds.
	 */
	public static function get_embeds() {
		return self::get( '/embeds' );
	}

	/**
	 * Disconnect (unbind key from user).
	 */
	public static function disconnect() {
		return self::post( '/disconnect' );
	}

	/**
	 * Scrape a website.
	 */
	public static function scrape_website( $url, $depth = 1, $max_pages = 10, $embed_id = '', $prompt_id = '' ) {
		$body = array(
			'url'      => $url,
			'depth'    => $depth,
			'maxPages' => $max_pages,
		);
		if ( ! empty( $embed_id ) ) {
			$body['embedId'] = $embed_id;
		}
		if ( ! empty( $prompt_id ) ) {
			$body['promptId'] = $prompt_id;
		}
		return self::post( '/scrape', $body, 90 );
	}

	/**
	 * Check scrape status for a URL.
	 */
	public static function get_scrape_status( $url ) {
		return self::get( '/scrape/status?url=' . rawurlencode( $url ) );
	}

	/**
	 * Link a scraped file to a prompt.
	 */
	public static function link_scrape_to_prompt( $scrape_id, $prompt_id ) {
		return self::post(
			'/scrape/link',
			array(
				'scrapeId' => $scrape_id,
				'promptId' => $prompt_id,
			)
		);
	}

	/**
	 * Get current subscription status for the connected account.
	 */
	public static function get_subscription_status() {
		return self::get( '/subscription/status' );
	}

	/**
	 * Request subscription cancellation (end-of-period).
	 */
	public static function request_subscription_cancel( $reason = '', $feedback = '' ) {
		$body = array();
		if ( ! empty( $reason ) ) {
			$body['reason'] = sanitize_text_field( $reason );
		}
		if ( ! empty( $feedback ) ) {
			$body['feedback'] = sanitize_textarea_field( $feedback );
		}
		return self::post( '/subscription/request-cancel', $body );
	}

	/**
	 * Build the widget script URL for an embed ID and language.
	 *
	 * @param string $embed_id Embed widget ID.
	 * @param string $language Language code.
	 * @return string
	 */
	public static function script_url( $embed_id, $language = 'en' ) {
		if ( ! in_array( $language, self::get_allowed_languages(), true ) ) {
			$language = 'en';
		}
		return self::get_base_url() . '/chat.js/' . rawurlencode( $embed_id ) . '/' . $language . '/anonymous';
	}

	/**
	 * Whether a string looks like an embed widget ID.
	 *
	 * @param string $embed_id Value to check.
	 * @return bool
	 */
	public static function is_valid_embed_id( $embed_id ) {
		return is_string( $embed_id ) && 1 === preg_match( '/^[a-zA-Z0-9_-]{1,100}$/', $embed_id );
	}

	/**
	 * Read a widget's look and behaviour settings (theme, answer length,
	 * feedback buttons, lead form) and whether this site may load it.
	 *
	 * @param string $embed_id Embed widget ID.
	 * @return array|WP_Error
	 */
	public static function get_widget_settings( $embed_id ) {
		return self::get( '/embeds/' . rawurlencode( $embed_id ) . '/settings?site=' . rawurlencode( home_url() ) );
	}

	/**
	 * Save widget settings. Unsent settings keep their stored values.
	 *
	 * @param string $embed_id   Embed widget ID.
	 * @param array  $settings   Settings to change.
	 * @param bool   $allow_site Also allow this site's domain.
	 * @return array|WP_Error
	 */
	public static function save_widget_settings( $embed_id, $settings, $allow_site = false ) {
		$body = array( 'settings' => (object) $settings );
		if ( $allow_site ) {
			$body['allow_site'] = home_url();
		}
		return self::post( '/embeds/' . rawurlencode( $embed_id ) . '/settings', $body );
	}
}
