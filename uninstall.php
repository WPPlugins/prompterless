<?php
/**
 * Uninstall handler for Prompterless Chat.
 *
 * Removes all plugin options from the database when the plugin is deleted
 * via the WordPress admin Plugins screen.
 *
 * @package Prompterless_Chat
 */

// Exit if not called by WordPress.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$prompterless_options = array(
	'prompterless_platform_key',
	'prompterless_embed_id',
	'prompterless_embed_url',
	'prompterless_embed_name',
	'prompterless_embed_script',
	'prompterless_embed_active',
	'prompterless_active',
	'prompterless_user_name',
	'prompterless_user_email',
	'prompterless_language',
	'prompterless_wizard_step',
	'prompterless_direct_prompt_id',
	'prompterless_direct_language',
	'prompterless_scrape_id',
	'prompterless_scrape_domain',
);

foreach ( $prompterless_options as $prompterless_option ) {
	delete_option( $prompterless_option );
}
