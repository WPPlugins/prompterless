<?php
/**
 * Prompterless Admin — Embed Widget + Docs Scraping
 *
 * Option 1: Add Code Directly (Embed Widget ID + Language → script generation)
 * Option 2: Get Code from App (Login → select embed → integrate)
 * + Website Knowledge Sync (docs scraping)
 *
 * Green dot indicator when script is active.
 *
 * @package Prompterless_Chat
 */

defined( 'ABSPATH' ) || exit;

class Prompterless_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// AJAX handlers — embed widget.
		add_action( 'wp_ajax_prompterless_login', array( $this, 'ajax_login' ) );
		add_action( 'wp_ajax_prompterless_disconnect', array( $this, 'ajax_disconnect' ) );
		add_action( 'wp_ajax_prompterless_get_embeds', array( $this, 'ajax_get_embeds' ) );
		add_action( 'wp_ajax_prompterless_save_direct_code', array( $this, 'ajax_save_direct_code' ) );
		add_action( 'wp_ajax_prompterless_integrate_embed', array( $this, 'ajax_integrate_embed' ) );
		add_action( 'wp_ajax_prompterless_integrate_app_embed', array( $this, 'ajax_integrate_app_embed' ) );
		add_action( 'wp_ajax_prompterless_deactivate_embed', array( $this, 'ajax_deactivate_embed' ) );
		add_action( 'wp_ajax_prompterless_reset', array( $this, 'ajax_reset' ) );
		add_action( 'wp_ajax_prompterless_verify_config', array( $this, 'ajax_verify_config' ) );
		add_action( 'wp_ajax_prompterless_subscription_status', array( $this, 'ajax_subscription_status' ) );
		add_action( 'wp_ajax_prompterless_request_cancel', array( $this, 'ajax_request_cancel' ) );
		add_action( 'wp_ajax_prompterless_get_widget_settings', array( $this, 'ajax_get_widget_settings' ) );
		add_action( 'wp_ajax_prompterless_save_widget_settings', array( $this, 'ajax_save_widget_settings' ) );

		// AJAX handlers — docs scraping.
		add_action( 'wp_ajax_prompterless_scrape_website', array( $this, 'ajax_scrape_website' ) );
		add_action( 'wp_ajax_prompterless_scrape_status', array( $this, 'ajax_scrape_status' ) );
	}

	/**
	 * The embed widget ID in use, from either setup path.
	 *
	 * @return string
	 */
	public static function active_embed_id() {
		$direct = get_option( 'prompterless_direct_prompt_id', '' );
		if ( ! empty( $direct ) ) {
			return $direct;
		}
		$app = get_option( 'prompterless_embed_id', '' );
		if ( ! empty( $app ) ) {
			return $app;
		}
		// Older versions stored only the script URL for the account path.
		$script = get_option( 'prompterless_embed_script', '' );
		if ( preg_match( '#/chat\.js/([a-zA-Z0-9_-]+)/#', $script, $m ) ) {
			return $m[1];
		}
		return '';
	}

	// ── Menu ─────────────────────────────────────────────────────────────────

	public function add_menu_page() {
		add_options_page(
			__( 'Prompterless', 'prompterless' ),
			__( 'Prompterless', 'prompterless' ),
			'manage_options',
			'prompterless-chat',
			array( $this, 'render_settings_page' )
		);
	}

	// ── Assets ───────────────────────────────────────────────────────────────

	public function enqueue_assets( $hook ) {
		if ( 'settings_page_prompterless-chat' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'prompterless-admin',
			PROMPTERLESS_CHAT_PLUGIN_URL . 'admin/css/admin-style.css',
			array(),
			PROMPTERLESS_CHAT_VERSION
		);
		wp_enqueue_script(
			'prompterless-admin-js',
			PROMPTERLESS_CHAT_PLUGIN_URL . 'admin/js/admin-script.js',
			array( 'jquery' ),
			PROMPTERLESS_CHAT_VERSION,
			true
		);

		$user_email     = get_option( 'prompterless_user_email', '' );
		$wizard_step    = get_option( 'prompterless_wizard_step', '1' );
		$is_connected   = ! empty( $user_email ) || intval( $wizard_step ) >= 2;
		$saved_embed_id = get_option( 'prompterless_direct_prompt_id', '' );
		$app_embed      = get_option( 'prompterless_embed_id', '' );
		$embed_active   = get_option( 'prompterless_embed_active', '0' ) === '1';
		$embed_script   = get_option( 'prompterless_embed_script', '' );

		wp_localize_script(
			'prompterless-admin-js',
			'prompterlessData',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'prompterless_admin' ),
				'isConnected'   => $is_connected,
				'hasEmbed'      => ! empty( $saved_embed_id ) || ! empty( $app_embed ) || $embed_active,
				'embedIsActive' => $embed_active && ! empty( $embed_script ),
				'embedId'       => self::active_embed_id(),
				'canEditWidget' => ! empty( $user_email ) && '' !== self::active_embed_id(),
				'i18n'          => array(
					'enterEmbedId'         => __( 'Please enter an Embed Widget ID.', 'prompterless' ),
					'saving'               => __( 'Saving…', 'prompterless' ),
					'save'                 => __( 'Save', 'prompterless' ),
					'integrating'          => __( 'Integrating…', 'prompterless' ),
					'integrate'            => __( 'Integrate', 'prompterless' ),
					'fillAllFields'        => __( 'Please fill in all fields.', 'prompterless' ),
					'loggingIn'            => __( 'Logging in…', 'prompterless' ),
					'login'                => __( 'Login', 'prompterless' ),
					'connected'            => __( 'Connected!', 'prompterless' ),
					'loginFailed'          => __( 'Login failed.', 'prompterless' ),
					'loadingWidgets'       => __( 'Loading your widgets…', 'prompterless' ),
					'noWidgets'            => __( 'No widgets found. Create one in your Prompterless dashboard.', 'prompterless' ),
					'loadWidgetsFailed'    => __( 'Could not load widgets. Please try again.', 'prompterless' ),
					'selectWidget'         => __( 'Please select a widget first.', 'prompterless' ),
					'confirmDisconnect'    => __( 'Disconnect your account?', 'prompterless' ),
					'confirmReset'         => __( 'Are you sure? This will disconnect your account and reset all configurations.', 'prompterless' ),
					'resetting'            => __( 'Resetting…', 'prompterless' ),
					'resetPlugin'          => __( 'Reset Plugin', 'prompterless' ),
					'resyncWebsite'        => __( 'Re-sync Website Content', 'prompterless' ),
					'confirmSync'          => __( 'Sync your website content? This may take a moment depending on the number of pages.', 'prompterless' ),
					'syncing'              => __( 'Syncing…', 'prompterless' ),
					'syncWebsite'          => __( 'Sync Website Content', 'prompterless' ),
					'requestFailed'        => __( 'Request failed. Please try again.', 'prompterless' ),
					'requestFailedShort'   => __( 'Request failed.', 'prompterless' ),
					'deactivating'         => __( 'Deactivating…', 'prompterless' ),
					'deactivate'           => __( 'Deactivate', 'prompterless' ),
					'loadingSubscription'  => __( 'Loading subscription status…', 'prompterless' ),
					'noActiveSubscription' => __( 'No active paid subscription found.', 'prompterless' ),
					'requestingCancel'     => __( 'Requesting cancellation…', 'prompterless' ),
					'requestCancel'        => __( 'Request Cancellation', 'prompterless' ),
					'confirmCancelRequest' => __( 'Request cancellation at the end of your current billing period?', 'prompterless' ),
					'settingsFailed'       => __( 'Could not load the widget settings. You can still change them in your Prompterless dashboard.', 'prompterless' ),
					'saveSettings'         => __( 'Save widget settings', 'prompterless' ),
					'siteNotAllowed'       => __( 'This widget only answers on other domains, so visitors on this site cannot chat yet.', 'prompterless' ),
					'invalidEmail'         => __( 'Please enter a valid email address, or leave it empty.', 'prompterless' ),
					'statusLabel'          => __( 'Status:', 'prompterless' ),
					'cycleLabel'           => __( 'Cycle:', 'prompterless' ),
					'providerLabel'        => __( 'Provider:', 'prompterless' ),
					'cancelScheduled'      => __( 'Cancellation is scheduled for the end of your billing period.', 'prompterless' ),
					'periodEnds'           => __( 'Current period ends:', 'prompterless' ),
					'inactive'             => __( 'inactive', 'prompterless' ),
					/* translators: %d: number of pages synced. */
					'pagesCount'           => __( '%d pages', 'prompterless' ),
					'cancelSent'           => __( 'Cancellation request sent.', 'prompterless' ),
					'error'                => __( 'Error', 'prompterless' ),
				),
			)
		);
	}

	// ── Settings Page ────────────────────────────────────────────────────────

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$embed_script    = get_option( 'prompterless_embed_script', '' );
		$embed_active    = get_option( 'prompterless_embed_active', '0' ) === '1';
		$user_name       = get_option( 'prompterless_user_name', '' );
		$user_email      = get_option( 'prompterless_user_email', '' );
		$wizard_step     = get_option( 'prompterless_wizard_step', '1' );
		$is_connected    = ! empty( $user_email ) || intval( $wizard_step ) >= 2;
		$saved_embed_id  = get_option( 'prompterless_direct_prompt_id', '' );
		$saved_language  = get_option( 'prompterless_direct_language', 'en' );
		$platform_key    = get_option( 'prompterless_platform_key', '' );
		$is_auth         = ! empty( $platform_key ) && ! empty( $user_email );
		$app_embed       = get_option( 'prompterless_embed_id', '' );
		$has_embed       = ! empty( $saved_embed_id ) || ! empty( $app_embed );
		$base_url        = Prompterless_Api::get_base_url();
		$active_embed_id = self::active_embed_id();
		$allowed_langs   = Prompterless_Api::get_language_labels();
		?>
		<div class="wrap prompterless-wrap">
			<h1 class="prompterless-title">
				<span class="prompterless-logo">⚡</span>
				<?php esc_html_e( 'Prompterless', 'prompterless' ); ?>
				<?php if ( $embed_active ) : ?>
					<span class="prompterless-green-dot" title="<?php esc_attr_e( 'Script is active', 'prompterless' ); ?>"></span>
				<?php endif; ?>
			</h1>
			<p class="prompterless-subtitle"><?php esc_html_e( 'AI Chat Widget & Content Sync for WordPress', 'prompterless' ); ?></p>

			<!-- Global notice area -->
			<div id="prompterless-global-notice" class="prompterless-notice" style="display:none;"></div>

			<!-- ═══════════════ EMBED WIDGET SECTION ═══════════════ -->
			<div class="prompterless-offer" id="offer-chatbot">
				<div class="prompterless-offer-header">
					<span class="prompterless-offer-icon">🌐</span>
					<div>
						<h2><?php esc_html_e( 'Chat Widget', 'prompterless' ); ?></h2>
						<p><?php esc_html_e( 'Add an AI-powered chat widget to your website that answers visitor questions 24/7.', 'prompterless' ); ?></p>
					</div>
				</div>

				<?php if ( $embed_active && ! empty( $embed_script ) ) : ?>
				<div class="prompterless-active-banner">
					<div class="prompterless-active-banner-left">
						<span class="prompterless-active-pulse"></span>
						<div>
							<strong><?php esc_html_e( 'Embed is connected successfully', 'prompterless' ); ?></strong>
							<p style="margin:4px 0 0;font-size:13px;color:#64748b;"><?php esc_html_e( 'Your chat widget is live on your website.', 'prompterless' ); ?></p>
						</div>
					</div>
					<button type="button" class="button prompterless-btn-deactivate" id="btn-deactivate">
						<?php esc_html_e( 'Deactivate', 'prompterless' ); ?>
					</button>
				</div>
				<div class="prompterless-card" style="margin-top:16px;">
					<h3 style="margin:0 0 8px;font-size:15px;font-weight:600;color:#0f172a;"><?php esc_html_e( 'Embed Code', 'prompterless' ); ?></h3>
					<p style="margin:0 0 12px;font-size:13px;color:#64748b;"><?php esc_html_e( 'This script is automatically injected into your site. You can also copy it for manual use.', 'prompterless' ); ?></p>
					<div class="prompterless-script-preview" style="display:block;">
						<code><?php echo esc_html( $embed_script ); ?></code>
					</div>
				</div>
					<?php $this->render_widget_settings( $is_auth, $active_embed_id, $base_url ); ?>
				<div class="prompterless-tip-card" style="margin-top:16px;">
					<div class="prompterless-tip-icon">💡</div>
					<div class="prompterless-tip-content">
						<strong><?php esc_html_e( 'Tip: See what your visitors are asking', 'prompterless' ); ?></strong>
						<p><?php esc_html_e( 'Your Prompterless dashboard shows the questions visitors ask, the leads your widget collected and the answers they rated.', 'prompterless' ); ?></p>
						<a href="<?php echo esc_url( $active_embed_id && $is_auth ? $base_url . '/dashboard/embeds/' . rawurlencode( $active_embed_id ) . '/insights' : $base_url . '/dashboard/my-sessions' ); ?>" target="_blank" rel="noopener" class="prompterless-tip-link">
							<?php esc_html_e( 'See questions, leads and feedback →', 'prompterless' ); ?>
						</a>
					</div>
				</div>
				<?php endif; ?>

			<?php if ( ! $embed_active || empty( $embed_script ) ) : ?>
			<!-- ═══════════════ TWO OPTION CARDS ═══════════════ -->
			<div class="prompterless-options-grid" id="options-grid">
				<div class="prompterless-option-card prompterless-option-recommended" id="option-app">
					<span class="prompterless-recommended-badge"><?php esc_html_e( 'Recommended', 'prompterless' ); ?></span>
					<div class="prompterless-option-icon">🔗</div>
					<h2 class="prompterless-option-title"><?php esc_html_e( 'Connect Your Account', 'prompterless' ); ?></h2>
					<p class="prompterless-option-desc"><?php esc_html_e( 'Sign in to your Prompterless account, select a pre-configured widget, and activate it with one click.', 'prompterless' ); ?></p>
				</div>
				<div class="prompterless-option-card" id="option-direct">
					<div class="prompterless-option-icon">📝</div>
					<h2 class="prompterless-option-title"><?php esc_html_e( 'Quick Setup with Widget ID', 'prompterless' ); ?></h2>
					<p class="prompterless-option-desc"><?php esc_html_e( 'Enter your Widget ID and select a language to activate instantly. Ideal if you already have your Widget ID from the Prompterless dashboard.', 'prompterless' ); ?></p>
				</div>
			</div>

			<!-- ═══════════════ OPTION 1: Direct Code ═══════════════ -->
			<div class="prompterless-panel" id="panel-direct" style="display:none;">
				<div class="prompterless-card">
					<button type="button" class="prompterless-back-btn" id="btn-back-direct">&larr; <?php esc_html_e( 'Back to options', 'prompterless' ); ?></button>
					<h2><?php esc_html_e( 'Quick Setup with Widget ID', 'prompterless' ); ?></h2>
					<p class="prompterless-step-desc"><?php esc_html_e( 'Enter your Widget ID and choose the default language. You can find your Widget ID in the Prompterless dashboard under Embeds.', 'prompterless' ); ?></p>
					<div class="prompterless-field">
						<label for="direct-embed-id"><?php esc_html_e( 'Embed Widget ID', 'prompterless' ); ?></label>
						<input type="text" id="direct-embed-id" class="regular-text" value="<?php echo esc_attr( $saved_embed_id ); ?>" placeholder="<?php esc_attr_e( 'e.g. abc123 or my-widget', 'prompterless' ); ?>" />
					</div>
					<div class="prompterless-field">
						<label for="direct-language"><?php esc_html_e( 'Language', 'prompterless' ); ?></label>
						<select id="direct-language" class="regular-text">
							<?php foreach ( Prompterless_Api::get_language_labels() as $code => $label ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $saved_language, $code ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="button" class="button button-primary prompterless-btn-primary" id="btn-save-direct">
						<?php esc_html_e( 'Save', 'prompterless' ); ?>
					</button>
					<div id="direct-preview" class="prompterless-script-preview" style="display:none;">
						<code id="direct-preview-code"></code>
					</div>
					<button type="button" class="button button-primary prompterless-btn-integrate" id="btn-integrate-direct" style="display:none;">
						<?php esc_html_e( 'Integrate', 'prompterless' ); ?>
					</button>
					<div id="direct-notice" class="prompterless-notice" style="display:none;"></div>
				</div>
			</div>

			<!-- ═══════════════ OPTION 2: Get Code from App ═══════════════ -->
			<div class="prompterless-panel" id="panel-app" style="display:none;">
				<div class="prompterless-card">
					<button type="button" class="prompterless-back-btn" id="btn-back-app">&larr; <?php esc_html_e( 'Back to options', 'prompterless' ); ?></button>
					<h2><?php esc_html_e( 'Connect Your Account', 'prompterless' ); ?></h2>
					<?php if ( $is_connected ) : ?>
						<div class="prompterless-connected-info">
							<div class="prompterless-status-indicator"></div>
							<div>
								<strong><?php esc_html_e( 'Connected', 'prompterless' ); ?></strong>
								<p><?php /* translators: %1$s: user name, %2$s: user email address */ printf( esc_html__( 'Signed in as %1$s (%2$s)', 'prompterless' ), esc_html( $user_name ), esc_html( $user_email ) ); ?></p>
							</div>
							<button type="button" class="button prompterless-btn-disconnect" id="btn-disconnect">
								<?php esc_html_e( 'Disconnect', 'prompterless' ); ?>
							</button>
						</div>
						<div id="embed-selection-section">
							<p class="prompterless-step-desc"><?php esc_html_e( 'Select a widget from your account to activate on this site.', 'prompterless' ); ?></p>
							<div id="embeds-list" class="prompterless-list"></div>
							<div class="prompterless-field">
								<label for="app-language"><?php esc_html_e( 'Widget language', 'prompterless' ); ?></label>
								<select id="app-language" class="regular-text">
									<?php foreach ( $allowed_langs as $code => $label ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $saved_language, $code ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="prompterless-actions-row">
								<button type="button" class="button" id="btn-refresh-embeds"><?php esc_html_e( 'Refresh', 'prompterless' ); ?></button>
								<a href="<?php echo esc_url( $base_url . '/dashboard/embeds' ); ?>" target="_blank" rel="noopener" class="button">
									<?php esc_html_e( 'Create New Widget →', 'prompterless' ); ?>
								</a>
							</div>
							<button type="button" class="button button-primary prompterless-btn-integrate" id="btn-integrate-app" disabled>
								<?php esc_html_e( 'Integrate', 'prompterless' ); ?>
							</button>
						</div>
						<div id="prompterless-subscription-panel" class="prompterless-card prompterless-subscription-panel" style="display:none; margin-top:16px;">
							<h3><?php esc_html_e( 'Subscription', 'prompterless' ); ?></h3>
							<p id="prompterless-subscription-line" class="prompterless-step-desc" style="margin-top:0;"></p>
							<p id="prompterless-subscription-meta" class="prompterless-step-desc"></p>
							<button type="button" class="button prompterless-btn-deactivate" id="btn-request-cancel" style="display:none;">
								<?php esc_html_e( 'Request Cancellation', 'prompterless' ); ?>
							</button>
							<div id="subscription-notice" class="prompterless-notice" style="display:none;"></div>
						</div>
					<?php else : ?>
						<p class="prompterless-step-desc"><?php esc_html_e( 'Sign in to your Prompterless account to manage your chat widgets.', 'prompterless' ); ?></p>
						<div class="prompterless-field">
							<label for="login-email"><?php esc_html_e( 'Email', 'prompterless' ); ?></label>
							<input type="email" id="login-email" class="regular-text" autocomplete="email" />
						</div>
						<div class="prompterless-field">
							<label for="login-password"><?php esc_html_e( 'Password', 'prompterless' ); ?></label>
							<div class="prompterless-password-wrap">
								<input type="password" id="login-password" class="regular-text" autocomplete="current-password" />
								<button type="button" class="prompterless-toggle-password" data-target="login-password" aria-label="<?php esc_attr_e( 'Show password', 'prompterless' ); ?>">&#x1F441;</button>
							</div>
						</div>
						<button type="button" class="button button-primary prompterless-btn-primary" id="btn-login">
							<?php esc_html_e( 'Login', 'prompterless' ); ?>
						</button>
						<div id="login-notice" class="prompterless-notice" style="display:none;"></div>
						<p style="margin-top:14px; font-size:13px; color:#64748b;">
							<?php esc_html_e( "Don't have an account?", 'prompterless' ); ?>
							<a href="<?php echo esc_url( $base_url ); ?>" target="_blank" rel="noopener" style="color:#667eea; font-weight:600;">
								<?php esc_html_e( 'Create a free account →', 'prompterless' ); ?>
							</a>
						</p>
					<?php endif; ?>
					<div id="app-notice" class="prompterless-notice" style="display:none;"></div>
				</div>
			</div>

			<?php endif; /* end hide setup panels when embed active */ ?>

			<!-- ═══════════════ WEBSITE KNOWLEDGE SYNC ═══════════════ -->
			<div class="prompterless-subsection" style="margin-top:24px; padding-top:20px; border-top:1px solid #e2e8f0;">
				<h3 style="font-size:16px; font-weight:600; color:#0f172a; margin:0 0 8px;">📊 <?php esc_html_e( 'Website Knowledge Sync', 'prompterless' ); ?></h3>
				<p class="prompterless-step-desc"><?php esc_html_e( 'Sync your website content so the AI chat widget can give accurate, site-specific answers. Data is stored securely and linked to your widget.', 'prompterless' ); ?></p>
				<div id="scraper-status" class="prompterless-scraper-status" style="display:none;">
					<div class="prompterless-scraper-status-info">
						<span class="prompterless-scraper-badge">✓ <?php esc_html_e( 'Synced', 'prompterless' ); ?></span>
						<span id="scraper-pages-count"></span>
						<span id="scraper-date"></span>
					</div>
				</div>
				<?php if ( ! $is_auth ) : ?>
					<div class="prompterless-notice prompterless-notice-error" style="display:block;">
						<?php esc_html_e( '⚠️ Please sign in to your Prompterless account (using "Connect Your Account" above) before syncing website data.', 'prompterless' ); ?>
					</div>
				<?php elseif ( ! $has_embed ) : ?>
					<div class="prompterless-notice prompterless-notice-error" style="display:block;">
						<?php esc_html_e( '⚠️ Please set up a chat widget above first. Synced data will be automatically linked to your widget.', 'prompterless' ); ?>
					</div>
				<?php else : ?>
					<div class="prompterless-scraper-actions">
						<button type="button" class="button button-primary prompterless-btn-primary" id="btn-scrape">
							<?php esc_html_e( 'Sync Website Content', 'prompterless' ); ?>
						</button>
						<span id="scraper-spinner" class="spinner" style="float:none;margin:0 0 0 8px;"></span>
					</div>
					<div id="scraper-notice" class="prompterless-notice" style="display:none;"></div>
				<?php endif; ?>
			</div>

			</div><!-- /.prompterless-offer #offer-chatbot -->

			<!-- ═══════════════ Reset ═══════════════ -->
			<div class="prompterless-card prompterless-reset-card" style="margin-top:32px;">
				<h2><?php esc_html_e( 'Reset Plugin', 'prompterless' ); ?></h2>
				<p class="prompterless-step-desc"><?php esc_html_e( 'Clear all settings and start fresh. This will disconnect your account and reset all configurations.', 'prompterless' ); ?></p>
				<button type="button" class="button prompterless-btn-reset" id="btn-reset">
					<?php esc_html_e( 'Reset Plugin', 'prompterless' ); ?>
				</button>
			</div>

		</div><!-- /.wrap -->

		<?php
	}

	// ══════════════════════════════════════════════════════════════════════════
	// AJAX Handlers
	// ══════════════════════════════════════════════════════════════════════════

	public function ajax_login() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$password = isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Password intentionally not sanitized to preserve special characters

		if ( empty( $email ) || empty( $password ) ) {
			wp_send_json_error( array( 'message' => __( 'All fields are required.', 'prompterless' ) ) );
		}

		$result = Prompterless_Api::login( $email, $password );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		if ( isset( $result['user'] ) ) {
			$name        = sanitize_text_field( $result['user']['name'] ?? '' );
			$saved_email = sanitize_email( $result['user']['email'] ?? '' );
			update_option( 'prompterless_user_name', $name );
			update_option( 'prompterless_user_email', $saved_email );
			if ( ! empty( $saved_email ) ) {
				update_option( 'prompterless_wizard_step', '2' );
			}
		}

		wp_send_json_success(
			array(
				'message'    => $result['message'] ?? __( 'Logged in and connected.', 'prompterless' ),
				'user_name'  => get_option( 'prompterless_user_name', '' ),
				'user_email' => get_option( 'prompterless_user_email', '' ),
			)
		);
	}

	public function ajax_disconnect() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		Prompterless_Api::disconnect();

		delete_option( 'prompterless_embed_id' );
		delete_option( 'prompterless_embed_url' );
		delete_option( 'prompterless_embed_name' );
		update_option( 'prompterless_active', '0' );
		delete_option( 'prompterless_user_name' );
		delete_option( 'prompterless_user_email' );
		update_option( 'prompterless_wizard_step', '1' );

		wp_send_json_success( array( 'message' => __( 'Disconnected.', 'prompterless' ) ) );
	}

	public function ajax_get_embeds() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$result = Prompterless_Api::get_embeds();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'embeds' => $result['data']['embeds'] ?? array(),
			)
		);
	}

	public function ajax_subscription_status() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$result = Prompterless_Api::get_subscription_status();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'subscription' => $result['data'] ?? array(),
			)
		);
	}

	public function ajax_request_cancel() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$reason   = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		$feedback = isset( $_POST['feedback'] ) ? sanitize_textarea_field( wp_unslash( $_POST['feedback'] ) ) : '';

		$result = Prompterless_Api::request_subscription_cancel( $reason, $feedback );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => $result['message'] ?? __( 'Cancellation request sent.', 'prompterless' ),
				'data'    => $result['data'] ?? array(),
			)
		);
	}

	public function ajax_save_direct_code() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$embed_id = isset( $_POST['embed_id'] ) ? sanitize_text_field( wp_unslash( $_POST['embed_id'] ) ) : '';
		$language = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : 'en';

		if ( empty( $embed_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter an Embed Widget ID.', 'prompterless' ) ) );
		}

		if ( ! Prompterless_Api::is_valid_embed_id( $embed_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid Embed Widget ID format.', 'prompterless' ) ) );
		}

		$allowed_langs = Prompterless_Api::get_allowed_languages();
		if ( ! in_array( $language, $allowed_langs, true ) ) {
			$language = 'en';
		}

		$script_url = Prompterless_Api::script_url( $embed_id, $language );
		delete_option( 'prompterless_embed_id' );

		update_option( 'prompterless_direct_prompt_id', $embed_id );
		update_option( 'prompterless_direct_language', $language );
		update_option( 'prompterless_embed_script', $script_url );

		wp_send_json_success(
			array(
				'message' => __( 'Script generated! Click Integrate to activate it on your site.', 'prompterless' ),
				'url'     => $script_url,
			)
		);
	}

	public function ajax_integrate_embed() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$embed_script = get_option( 'prompterless_embed_script', '' );
		if ( empty( $embed_script ) ) {
			wp_send_json_error( array( 'message' => __( 'No script saved. Please save first.', 'prompterless' ) ) );
		}

		update_option( 'prompterless_embed_active', '1' );

		wp_send_json_success(
			array(
				'message' => __( 'Activated! Your chat widget is now live on your site.', 'prompterless' ),
			)
		);
	}

	public function ajax_integrate_app_embed() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$embed_id   = isset( $_POST['embed_id'] ) ? sanitize_text_field( wp_unslash( $_POST['embed_id'] ) ) : '';
		$embed_name = isset( $_POST['embed_name'] ) ? sanitize_text_field( wp_unslash( $_POST['embed_name'] ) ) : '';
		$language   = isset( $_POST['language'] ) ? sanitize_key( wp_unslash( $_POST['language'] ) ) : 'en';

		if ( ! Prompterless_Api::is_valid_embed_id( $embed_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please select a widget.', 'prompterless' ) ) );
		}
		if ( ! in_array( $language, Prompterless_Api::get_allowed_languages(), true ) ) {
			$language = 'en';
		}

		// The account path replaces any Widget ID entered by hand.
		delete_option( 'prompterless_direct_prompt_id' );
		update_option( 'prompterless_embed_id', $embed_id );
		update_option( 'prompterless_direct_language', $language );
		update_option( 'prompterless_embed_script', Prompterless_Api::script_url( $embed_id, $language ) );
		update_option( 'prompterless_embed_name', $embed_name );
		update_option( 'prompterless_embed_active', '1' );

		wp_send_json_success(
			array(
				'message' => __( 'Activated! Your chat widget is now live on your site.', 'prompterless' ),
			)
		);
	}

	public function ajax_deactivate_embed() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		update_option( 'prompterless_embed_active', '0' );

		wp_send_json_success( array( 'message' => __( 'Widget deactivated.', 'prompterless' ) ) );
	}

	public function ajax_scrape_website() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$platform_key = get_option( 'prompterless_platform_key', '' );
		$user_email   = get_option( 'prompterless_user_email', '' );
		if ( empty( $platform_key ) || empty( $user_email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please sign in to your Prompterless account before syncing website content.', 'prompterless' ) ) );
		}

		$embed_id_slug = self::active_embed_id();
		if ( '' === $embed_id_slug ) {
			wp_send_json_error( array( 'message' => __( 'Please set up a chat widget first. Synced content will be linked to your widget.', 'prompterless' ) ) );
		}

		$site_url = home_url();

		$result = Prompterless_Api::scrape_website( $site_url, 1, 10, $embed_id_slug );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$data = $result['data'] ?? array();

		update_option( 'prompterless_scrape_id', $data['id'] ?? '' );
		update_option( 'prompterless_scrape_domain', $data['domain'] ?? '' );

		wp_send_json_success(
			array(
				'message'   => sprintf(
				/* translators: %1$d: page count, %2$s: domain name */
					__( 'Successfully synced %1$d pages from %2$s!', 'prompterless' ),
					$data['pageCount'] ?? 0,
					esc_html( $data['domain'] ?? $site_url )
				),
				'pageCount' => $data['pageCount'] ?? 0,
				'domain'    => $data['domain'] ?? '',
				'id'        => $data['id'] ?? '',
			)
		);
	}

	public function ajax_scrape_status() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$site_url = home_url();
		$result   = Prompterless_Api::get_scrape_status( $site_url );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			$result['data'] ?? array(
				'scraped' => false,
				'file'    => null,
			)
		);
	}

	public function ajax_reset() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		Prompterless_Api::disconnect();

		$options = array(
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
		foreach ( $options as $opt ) {
			delete_option( $opt );
		}

		$new_key = bin2hex( random_bytes( 32 ) );
		update_option( 'prompterless_platform_key', $new_key );
		update_option( 'prompterless_wizard_step', '1' );

		wp_send_json_success( array( 'message' => __( 'Plugin reset. All settings cleared.', 'prompterless' ) ) );
	}

	public function ajax_verify_config() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$platform_key = get_option( 'prompterless_platform_key', '' );
		if ( empty( $platform_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Not connected.', 'prompterless' ) ) );
		}

		$embed_id = self::active_embed_id();
		if ( empty( $embed_id ) || '' === get_option( 'prompterless_user_email', '' ) ) {
			wp_send_json_success(
				array(
					'embed_exists'  => false,
					'has_prompts'   => false,
					'has_documents' => false,
				)
			);
			return;
		}

		$base_url = Prompterless_Api::get_base_url();
		$response = wp_safe_remote_get(
			$base_url . '/plugin/verify-config?embed_id=' . rawurlencode( $embed_id ),
			array(
				'headers' => array( 'X-Prompterless-Key' => $platform_key ),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_success(
				array(
					'embed_exists' => true,
					'skip_reason'  => 'network_error',
				)
			);
			return;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			$body = array();
		}
		$status = wp_remote_retrieve_response_code( $response );

		if ( 401 === $status || 403 === $status ) {
			delete_option( 'prompterless_embed_script' );
			delete_option( 'prompterless_embed_active' );
			delete_option( 'prompterless_direct_prompt_id' );
			delete_option( 'prompterless_embed_name' );
			delete_option( 'prompterless_embed_id' );
			delete_option( 'prompterless_user_email' );
			delete_option( 'prompterless_user_name' );
			wp_send_json_success(
				array(
					'embed_exists' => false,
					'reset'        => 'auth_invalid',
				)
			);
			return;
		}

		if ( ! empty( $body['success'] ) && ! empty( $body['data'] ) ) {
			$data = $body['data'];
			if ( empty( $data['embed_exists'] ) || empty( $data['embed_active'] ) ) {
				delete_option( 'prompterless_embed_script' );
				delete_option( 'prompterless_embed_active' );
				delete_option( 'prompterless_direct_prompt_id' );
				delete_option( 'prompterless_embed_name' );
				delete_option( 'prompterless_embed_id' );
				wp_send_json_success(
					array(
						'embed_exists'  => false,
						'has_prompts'   => ! empty( $data['has_prompts'] ),
						'has_documents' => ! empty( $data['has_documents'] ),
						'reset'         => 'embed_deleted',
					)
				);
				return;
			}
			wp_send_json_success( $data );
			return;
		}

		wp_send_json_success(
			array(
				'embed_exists' => true,
				'skip_reason'  => 'unknown_response',
			)
		);
	}

	// ── Widget settings ──────────────────────────────────────────────────────

	/**
	 * Print the widget settings card (theme, answers, feedback, lead form).
	 *
	 * @param bool   $is_auth  Whether an account is connected.
	 * @param string $embed_id Active embed widget ID.
	 * @param string $base_url Prompterless base URL.
	 */
	private function render_widget_settings( $is_auth, $embed_id, $base_url ) {
		$edit_url = $embed_id ? $base_url . '/dashboard/embeds/' . rawurlencode( $embed_id ) . '/edit' : $base_url . '/dashboard/embeds';
		?>
		<div class="prompterless-card prompterless-widget-settings" style="margin-top:16px;">
			<h3><?php esc_html_e( 'Widget settings', 'prompterless' ); ?></h3>
			<?php if ( ! $is_auth || '' === $embed_id ) : ?>
				<p class="prompterless-step-desc">
					<?php esc_html_e( 'Theme, answer length, feedback buttons and the lead form are set in your Prompterless dashboard. Connect your account on this page to change them without leaving WordPress.', 'prompterless' ); ?>
				</p>
				<a href="<?php echo esc_url( $edit_url ); ?>" target="_blank" rel="noopener" class="button"><?php esc_html_e( 'Open widget settings →', 'prompterless' ); ?></a>
			<?php else : ?>
				<div id="ws-site-warning" class="prompterless-notice prompterless-notice-error" style="display:none;">
					<span id="ws-site-warning-text"></span>
					<button type="button" class="button" id="ws-allow-site"><?php esc_html_e( 'Allow this site', 'prompterless' ); ?></button>
				</div>
				<p id="ws-loading" class="prompterless-step-desc"><?php esc_html_e( 'Loading widget settings…', 'prompterless' ); ?></p>
				<form id="ws-form" style="display:none;" novalidate>
					<div class="prompterless-ws-grid">
						<div class="prompterless-field">
							<label for="ws-theme"><?php esc_html_e( 'Theme', 'prompterless' ); ?></label>
							<select id="ws-theme">
								<option value="light"><?php esc_html_e( 'Light', 'prompterless' ); ?></option>
								<option value="dark"><?php esc_html_e( 'Dark', 'prompterless' ); ?></option>
								<option value="auto"><?php esc_html_e( 'Match the visitor’s device', 'prompterless' ); ?></option>
							</select>
						</div>
						<div class="prompterless-field">
							<label for="ws-answer-length"><?php esc_html_e( 'Answer length', 'prompterless' ); ?></label>
							<select id="ws-answer-length">
								<option value="short"><?php esc_html_e( 'Short (recommended)', 'prompterless' ); ?></option>
								<option value="normal"><?php esc_html_e( 'Normal', 'prompterless' ); ?></option>
								<option value="detailed"><?php esc_html_e( 'Detailed', 'prompterless' ); ?></option>
							</select>
						</div>
						<div class="prompterless-field">
							<label for="ws-position"><?php esc_html_e( 'Position', 'prompterless' ); ?></label>
							<select id="ws-position">
								<option value="bottom-right"><?php esc_html_e( 'Bottom right', 'prompterless' ); ?></option>
								<option value="bottom-left"><?php esc_html_e( 'Bottom left', 'prompterless' ); ?></option>
							</select>
						</div>
						<div class="prompterless-field">
							<label for="ws-color"><?php esc_html_e( 'Main colour', 'prompterless' ); ?></label>
							<input type="color" id="ws-color" value="#4f46e5" />
						</div>
					</div>
					<div class="prompterless-field">
						<label for="ws-title"><?php esc_html_e( 'Title', 'prompterless' ); ?></label>
						<input type="text" id="ws-title" class="regular-text" maxlength="100" />
					</div>
					<div class="prompterless-field">
						<label for="ws-welcome"><?php esc_html_e( 'Welcome message', 'prompterless' ); ?></label>
						<textarea id="ws-welcome" class="large-text" rows="2" maxlength="500"></textarea>
					</div>
					<p class="prompterless-check">
						<label><input type="checkbox" id="ws-feedback" /> <?php esc_html_e( 'Show “helpful / not helpful” buttons under answers', 'prompterless' ); ?></label>
					</p>
					<fieldset class="prompterless-leads">
						<legend>
							<label><input type="checkbox" id="ws-lead-enabled" /> <?php esc_html_e( 'Ask visitors for their contact details (lead form)', 'prompterless' ); ?></label>
						</legend>
						<div id="ws-lead-fields">
							<div class="prompterless-field">
								<label for="ws-lead-after"><?php esc_html_e( 'Show the form after this many answers', 'prompterless' ); ?></label>
								<input type="number" id="ws-lead-after" min="0" max="20" step="1" class="small-text" />
							</div>
							<div class="prompterless-field">
								<label for="ws-lead-prompt"><?php esc_html_e( 'Form message', 'prompterless' ); ?></label>
								<input type="text" id="ws-lead-prompt" class="regular-text" maxlength="200" placeholder="<?php esc_attr_e( 'Leave your email and we’ll get back to you.', 'prompterless' ); ?>" />
							</div>
							<p class="prompterless-check">
								<label><input type="checkbox" id="ws-lead-phone" /> <?php esc_html_e( 'Also ask for a phone number', 'prompterless' ); ?></label>
							</p>
							<div class="prompterless-field">
								<label for="ws-lead-notify"><?php esc_html_e( 'Email me new leads at', 'prompterless' ); ?></label>
								<input type="email" id="ws-lead-notify" class="regular-text" maxlength="200" />
							</div>
							<p class="description"><?php esc_html_e( 'Leads are stored in your Prompterless account. Mention this in your site’s privacy policy.', 'prompterless' ); ?></p>
						</div>
					</fieldset>
					<p>
						<button type="submit" class="button button-primary prompterless-btn-primary" id="ws-save"><?php esc_html_e( 'Save widget settings', 'prompterless' ); ?></button>
						<a href="<?php echo esc_url( $edit_url ); ?>" target="_blank" rel="noopener" class="prompterless-ws-more"><?php esc_html_e( 'More settings in your dashboard →', 'prompterless' ); ?></a>
					</p>
				</form>
				<div id="ws-notice" class="prompterless-notice" style="display:none;"></div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * AJAX: read the active widget's settings.
	 */
	public function ajax_get_widget_settings() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$embed_id = self::active_embed_id();
		if ( '' === $embed_id ) {
			wp_send_json_error( array( 'message' => __( 'No widget is set up yet.', 'prompterless' ) ) );
		}

		$result = Prompterless_Api::get_widget_settings( $embed_id );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result['data'] ?? array() );
	}

	/**
	 * AJAX: save the active widget's settings.
	 */
	public function ajax_save_widget_settings() {
		check_ajax_referer( 'prompterless_admin', '_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'prompterless' ) ) );
		}

		$embed_id = self::active_embed_id();
		if ( '' === $embed_id ) {
			wp_send_json_error( array( 'message' => __( 'No widget is set up yet.', 'prompterless' ) ) );
		}

		$allow_site = ! empty( $_POST['allow_site'] );
		$settings   = array();
		$choices    = array(
			'theme'         => array( 'light', 'dark', 'auto' ),
			'answer_length' => array( 'short', 'normal', 'detailed' ),
			'position'      => array( 'bottom-right', 'bottom-left' ),
		);

		foreach ( $choices as $field => $allowed ) {
			if ( isset( $_POST[ $field ] ) ) {
				$value = sanitize_key( wp_unslash( $_POST[ $field ] ) );
				if ( in_array( $value, $allowed, true ) ) {
					$settings[ $field ] = $value;
				}
			}
		}
		if ( isset( $_POST['primary_color'] ) ) {
			$color = sanitize_hex_color( wp_unslash( $_POST['primary_color'] ) );
			if ( $color && 7 === strlen( $color ) ) {
				$settings['primary_color'] = $color;
			}
		}
		if ( isset( $_POST['title'] ) ) {
			$settings['title'] = mb_substr( sanitize_text_field( wp_unslash( $_POST['title'] ) ), 0, 100 );
		}
		if ( isset( $_POST['welcome_message'] ) ) {
			$settings['welcome_message'] = mb_substr( sanitize_textarea_field( wp_unslash( $_POST['welcome_message'] ) ), 0, 500 );
		}
		if ( isset( $_POST['feedback_enabled'] ) ) {
			$settings['feedback_enabled'] = '1' === sanitize_text_field( wp_unslash( $_POST['feedback_enabled'] ) );
		}
		if ( isset( $_POST['lead_enabled'] ) ) {
			$notify = isset( $_POST['lead_notify_email'] ) ? sanitize_email( wp_unslash( $_POST['lead_notify_email'] ) ) : '';
			$after  = isset( $_POST['lead_after_messages'] ) ? absint( wp_unslash( $_POST['lead_after_messages'] ) ) : 2;

			$settings['lead_capture'] = array(
				'enabled'        => '1' === sanitize_text_field( wp_unslash( $_POST['lead_enabled'] ) ),
				'after_messages' => min( 20, $after ),
				'prompt'         => isset( $_POST['lead_prompt'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['lead_prompt'] ) ), 0, 200 ) : '',
				'ask_phone'      => isset( $_POST['lead_ask_phone'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['lead_ask_phone'] ) ),
				'notify_email'   => $notify ? $notify : '',
			);
		}

		$result = Prompterless_Api::save_widget_settings( $embed_id, $settings, $allow_site );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message'  => __( 'Widget settings saved. Visitors see the change within a few minutes.', 'prompterless' ),
				'settings' => $result['data'] ?? array(),
			)
		);
	}
}
