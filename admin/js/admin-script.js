/**
 * Prompterless Chat — Admin Script
 *
 * @package Prompterless_Chat
 */

(function( $ ) {
	'use strict';

	var data = window.prompterlessData || {};
	var ajaxUrl = data.ajaxUrl || '';
	var nonce = data.nonce || '';
	var isConnected = data.isConnected || false;
	var hasEmbed = data.hasEmbed || false;
	var embedIsActive = data.embedIsActive || false;
	var i18n = data.i18n || {};

	// ── Config Verification on Page Load ─────────────────────
	if ( isConnected && hasEmbed ) {
		$.post( ajaxUrl, { action: 'prompterless_verify_config', _nonce: nonce }, function( res ) {
			if ( res.success && res.data ) {
				if ( res.data.reset === 'embed_deleted' || res.data.reset === 'auth_invalid' ) {
					location.reload();
				}
			}
		});
	}

	// ── Notices ──────────────────────────────────────────────
	function showNotice( selector, type, msg ) {
		var $el = $( selector ).removeClass( 'prompterless-notice-success prompterless-notice-error' )
			.addClass( type === 'success' ? 'prompterless-notice-success' : 'prompterless-notice-error' );
		if ( msg instanceof jQuery || msg instanceof HTMLElement ) {
			$el.empty().append( msg );
		} else {
			$el.text( msg );
		}
		$el.show();
	}

	function renderSubscriptionStatus( sub ) {
		var panel = $( '#prompterless-subscription-panel' );
		var line = $( '#prompterless-subscription-line' );
		var meta = $( '#prompterless-subscription-meta' );
		var cancelBtn = $( '#btn-request-cancel' );

		if ( ! panel.length ) {
			return;
		}

		panel.show();

		if ( ! sub || ! sub.has_subscription || ! sub.status || sub.status === 'none' ) {
			line.text( i18n.noActiveSubscription || 'No active paid subscription found.' );
			meta.text( '' );
			cancelBtn.hide();
			return;
		}

		var parts = [];
		if ( sub.package_name ) {
			parts.push( sub.package_name );
		}
		parts.push( ( i18n.statusLabel || 'Status:' ) + ' ' + sub.status );
		if ( sub.billing_cycle ) {
			parts.push( ( i18n.cycleLabel || 'Cycle:' ) + ' ' + sub.billing_cycle );
		}
		if ( sub.provider ) {
			parts.push( ( i18n.providerLabel || 'Provider:' ) + ' ' + sub.provider );
		}

		line.text( parts.join( ' | ' ) );

		if ( sub.cancel_at_period_end ) {
			meta.text( i18n.cancelScheduled || 'Cancellation is scheduled for the end of your billing period.' );
			cancelBtn.hide();
		} else {
			meta.text( sub.current_period_end ? ( ( i18n.periodEnds || 'Current period ends:' ) + ' ' + sub.current_period_end ) : '' );
			if ( sub.cancellable ) {
				cancelBtn.show();
			} else {
				cancelBtn.hide();
			}
		}
	}

	function fetchSubscriptionStatus() {
		if ( ! isConnected ) {
			return;
		}

		var panel = $( '#prompterless-subscription-panel' );
		if ( panel.length ) {
			panel.show();
			$( '#prompterless-subscription-line' ).text( i18n.loadingSubscription || 'Loading subscription status...' );
			$( '#prompterless-subscription-meta' ).text( '' );
		}

		$.post( ajaxUrl, { action: 'prompterless_subscription_status', _nonce: nonce }, function( res ) {
			if ( res.success && res.data ) {
				renderSubscriptionStatus( res.data.subscription || {} );
			} else if ( panel.length ) {
				renderSubscriptionStatus( null );
			}
		}).fail( function() {
			if ( panel.length ) {
				renderSubscriptionStatus( null );
			}
		});
	}

	// ── Password toggle ──────────────────────────────────────
	$( '.prompterless-toggle-password' ).on( 'click', function() {
		var target = $( '#' + $( this ).data( 'target' ) );
		target.attr( 'type', target.attr( 'type' ) === 'password' ? 'text' : 'password' );
	});

	// ── Option Cards navigation ──────────────────────────────
	$( '#option-direct' ).on( 'click', function() {
		$( '#options-grid' ).slideUp( 200, function() { $( '#panel-direct' ).slideDown( 200 ); });
	});
	$( '#option-app' ).on( 'click', function() {
		$( '#options-grid' ).slideUp( 200, function() {
			$( '#panel-app' ).slideDown( 200 );
			if ( isConnected ) {
				fetchEmbeds();
			}
		});
	});
	$( '#btn-back-direct' ).on( 'click', function() {
		$( '#panel-direct' ).slideUp( 200, function() { $( '#options-grid' ).slideDown( 200 ); });
	});
	$( '#panel-app' ).on( 'click', '#btn-back-app', function() {
		$( '#panel-app' ).slideUp( 200, function() { $( '#options-grid' ).slideDown( 200 ); });
	});

	// ── OPTION 1: Save Direct Code ───────────────────────────
	$( '#btn-save-direct' ).on( 'click', function() {
		var btn = $( this );
		var embedId = $.trim( $( '#direct-embed-id' ).val() );
		var lang = $( '#direct-language' ).val();
		if ( ! embedId ) {
			showNotice( '#direct-notice', 'error', i18n.enterEmbedId );
			return;
		}
		btn.prop( 'disabled', true ).text( i18n.saving );
		$.post( ajaxUrl, {
			action: 'prompterless_save_direct_code', _nonce: nonce,
			embed_id: embedId, language: lang
		}, function( res ) {
			btn.prop( 'disabled', false ).text( i18n.save );
			if ( res.success ) {
				showNotice( '#direct-notice', 'success', res.data.message );
				$( '#direct-preview-code' ).text( res.data.url || '' );
				$( '#direct-preview' ).show();
				$( '#btn-integrate-direct' ).show();
			} else {
				showNotice( '#direct-notice', 'error', res.data ? res.data.message : ( i18n.error || 'Error' ) );
			}
		}).fail( function() {
			btn.prop( 'disabled', false ).text( i18n.save );
			showNotice( '#direct-notice', 'error', i18n.requestFailedShort );
		});
	});

	// ── OPTION 1: Integrate Direct ───────────────────────────
	$( '#btn-integrate-direct' ).on( 'click', function() {
		var btn = $( this );
		btn.prop( 'disabled', true ).text( i18n.integrating );
		$.post( ajaxUrl, { action: 'prompterless_integrate_embed', _nonce: nonce }, function( res ) {
			btn.prop( 'disabled', false ).text( i18n.integrate );
			if ( res.success ) {
				showNotice( '#direct-notice', 'success', res.data.message );
				setTimeout( function() { location.reload(); }, 800 );
			} else {
				showNotice( '#direct-notice', 'error', res.data ? res.data.message : ( i18n.error || 'Error' ) );
			}
		}).fail( function() {
			btn.prop( 'disabled', false ).text( i18n.integrate );
			showNotice( '#direct-notice', 'error', i18n.requestFailedShort );
		});
	});

	// ── OPTION 2: Login ──────────────────────────────────────
	$( '#btn-login' ).on( 'click', function() {
		var btn = $( this );
		var email = $.trim( $( '#login-email' ).val() );
		var password = $( '#login-password' ).val();
		if ( ! email || ! password ) {
			showNotice( '#login-notice', 'error', i18n.fillAllFields );
			return;
		}
		btn.prop( 'disabled', true ).text( i18n.loggingIn );
		$.post( ajaxUrl, {
			action: 'prompterless_login', _nonce: nonce,
			email: email, password: password
		}, function( res ) {
			btn.prop( 'disabled', false ).text( i18n.login );
			if ( res.success ) {
				showNotice( '#login-notice', 'success', res.data.message || i18n.connected );
				setTimeout( function() { location.reload(); }, 800 );
			} else {
				showNotice( '#login-notice', 'error', res.data ? res.data.message : i18n.loginFailed );
			}
		}).fail( function() {
			btn.prop( 'disabled', false ).text( i18n.login );
			showNotice( '#login-notice', 'error', i18n.requestFailedShort );
		});
	});

	// ── OPTION 2: Fetch Embeds ───────────────────────────────
	function fetchEmbeds() {
		var list = $( '#embeds-list' );
		if ( ! list.length ) {
			return;
		}
		list.html( '<p class="prompterless-loading">' + $( '<span>' ).text( i18n.loadingWidgets ).html() + '</p>' );
		$.post( ajaxUrl, { action: 'prompterless_get_embeds', _nonce: nonce }, function( res ) {
			if ( res.success && res.data.embeds ) {
				var embeds = res.data.embeds;
				if ( embeds.length === 0 ) {
					list.html( '<p class="prompterless-empty">' + $( '<span>' ).text( i18n.noWidgets ).html() + '</p>' );
					return;
				}
				var html = '';
				$.each( embeds, function( i, e ) {
					var label = e.name + ( e.prompt_name ? ' (' + e.prompt_name + ')' : '' );
					if ( ! e.is_active ) {
						label += ' [' + ( i18n.inactive || 'inactive' ) + ']';
					}
					html += '<div class="prompterless-list-item" role="button" tabindex="0" data-id="' + $( '<span>' ).text( e.embed_id ).html() + '" data-name="' + $( '<span>' ).text( e.name ).html() + '">';
					html += '<strong>' + $( '<span>' ).text( label ).html() + '</strong>';
					html += '</div>';
				});
				list.html( html );
				list.find( '.prompterless-list-item' ).on( 'click keydown', function( ev ) {
					if ( ev.type === 'keydown' && ev.key !== 'Enter' && ev.key !== ' ' ) {
						return;
					}
					ev.preventDefault();
					list.find( '.prompterless-list-item' ).removeClass( 'selected' ).attr( 'aria-pressed', 'false' );
					$( this ).addClass( 'selected' ).attr( 'aria-pressed', 'true' );
					$( '#btn-integrate-app' ).prop( 'disabled', false )
						.data( 'embed-id', String( $( this ).data( 'id' ) ) )
						.data( 'embed-name', $( this ).data( 'name' ) );
				});
			} else {
				list.html( '<p class="prompterless-empty">' + $( '<span>' ).text( i18n.loadWidgetsFailed ).html() + '</p>' );
			}
		});
	}
	$( '#panel-app' ).on( 'click', '#btn-refresh-embeds', function() { fetchEmbeds(); });

	// ── OPTION 2: Integrate App Embed ────────────────────────
	$( '#panel-app' ).on( 'click', '#btn-integrate-app', function() {
		var btn = $( this );
		var embedId = btn.data( 'embed-id' );
		if ( ! embedId ) {
			showNotice( '#app-notice', 'error', i18n.selectWidget );
			return;
		}
		btn.prop( 'disabled', true ).text( i18n.integrating );
		$.post( ajaxUrl, {
			action: 'prompterless_integrate_app_embed', _nonce: nonce,
			embed_id: embedId, embed_name: btn.data( 'embed-name' ) || '',
			language: $( '#app-language' ).val() || 'en'
		}, function( res ) {
			btn.prop( 'disabled', false ).text( i18n.integrate );
			if ( res.success ) {
				showNotice( '#app-notice', 'success', res.data.message );
				setTimeout( function() { location.reload(); }, 800 );
			} else {
				showNotice( '#app-notice', 'error', res.data ? res.data.message : ( i18n.error || 'Error' ) );
			}
		}).fail( function() {
			btn.prop( 'disabled', false ).text( i18n.integrate );
			showNotice( '#app-notice', 'error', i18n.requestFailedShort );
		});
	});

	// ── Deactivate ───────────────────────────────────────────
	$( '#btn-deactivate' ).on( 'click', function() {
		var btn = $( this );
		btn.prop( 'disabled', true ).text( i18n.deactivating );
		$.post( ajaxUrl, { action: 'prompterless_deactivate_embed', _nonce: nonce }, function( res ) {
			if ( res.success ) {
				location.reload();
			} else {
				btn.prop( 'disabled', false ).text( i18n.deactivate );
			}
		});
	});

	// ── Disconnect ───────────────────────────────────────────
	$( '#panel-app' ).on( 'click', '#btn-disconnect', function() {
		if ( ! confirm( i18n.confirmDisconnect ) ) {
			return;
		}
		var btn = $( this );
		btn.prop( 'disabled', true );
		$.post( ajaxUrl, { action: 'prompterless_disconnect', _nonce: nonce }, function( res ) {
			if ( res.success ) {
				window.location.reload();
			} else {
				btn.prop( 'disabled', false );
			}
		});
	});

	// ── Request Cancellation ─────────────────────────────────
	$( '#panel-app' ).on( 'click', '#btn-request-cancel', function() {
		if ( ! confirm( i18n.confirmCancelRequest || 'Request cancellation at the end of your current billing period?' ) ) {
			return;
		}

		var btn = $( this );
		btn.prop( 'disabled', true ).text( i18n.requestingCancel || 'Requesting cancellation...' );

		$.post( ajaxUrl, {
			action: 'prompterless_request_cancel',
			_nonce: nonce
		}, function( res ) {
			btn.prop( 'disabled', false ).text( i18n.requestCancel || 'Request Cancellation' );
			if ( res.success ) {
				showNotice( '#subscription-notice', 'success', (res.data && res.data.message) ? res.data.message : ( i18n.cancelSent || 'Cancellation request sent.' ) );
				fetchSubscriptionStatus();
			} else {
				showNotice( '#subscription-notice', 'error', res.data ? res.data.message : ( i18n.requestFailedShort || 'Request failed.' ) );
			}
		}).fail( function() {
			btn.prop( 'disabled', false ).text( i18n.requestCancel || 'Request Cancellation' );
			showNotice( '#subscription-notice', 'error', i18n.requestFailedShort || 'Request failed.' );
		});
	});

	// ── Reset Plugin ─────────────────────────────────────────
	$( '#btn-reset' ).on( 'click', function() {
		if ( ! confirm( i18n.confirmReset ) ) {
			return;
		}
		var btn = $( this );
		btn.prop( 'disabled', true ).text( i18n.resetting );
		$.post( ajaxUrl, { action: 'prompterless_reset', _nonce: nonce }, function( res ) {
			if ( res.success ) {
				window.location.reload();
			} else {
				btn.prop( 'disabled', false ).text( i18n.resetPlugin );
				alert( res.data ? res.data.message : ( i18n.error || 'Error' ) );
			}
		});
	});

	// ── Website Data Sync ────────────────────────────────
	function checkScrapeStatus() {
		$.post( ajaxUrl, { action: 'prompterless_scrape_status', _nonce: nonce }, function( res ) {
			if ( res.success && res.data.scraped && res.data.file ) {
				var f = res.data.file;
				$( '#scraper-status' ).show();
				$( '#scraper-pages-count' ).text( ( i18n.pagesCount || '%d pages' ).replace( '%d', f.pages_scraped ) );
				$( '#scraper-date' ).text( '• ' + f.created_at );
				$( '#btn-scrape' ).text( i18n.resyncWebsite );
			}
		});
	}
	checkScrapeStatus();

	$( '#btn-scrape' ).on( 'click', function() {
		var btn = $( this );
		if ( ! confirm( i18n.confirmSync ) ) {
			return;
		}
		btn.prop( 'disabled', true ).text( i18n.syncing );
		$( '#scraper-spinner' ).addClass( 'is-active' );
		$( '#scraper-notice' ).hide();
		$.post( ajaxUrl, { action: 'prompterless_scrape_website', _nonce: nonce }, function( res ) {
			btn.prop( 'disabled', false );
			$( '#scraper-spinner' ).removeClass( 'is-active' );
			if ( res.success ) {
				btn.text( i18n.resyncWebsite );
				showNotice( '#scraper-notice', 'success', res.data.message );
				checkScrapeStatus();
			} else {
				btn.text( i18n.syncWebsite );
				showNotice( '#scraper-notice', 'error', res.data ? res.data.message : ( i18n.error || 'Error' ) );
			}
		}).fail( function() {
			btn.prop( 'disabled', false ).text( i18n.syncWebsite );
			$( '#scraper-spinner' ).removeClass( 'is-active' );
			showNotice( '#scraper-notice', 'error', i18n.requestFailed );
		});
	});

	// ── Widget settings (theme, answers, feedback, lead form) ─
	var $wsForm = $( '#ws-form' );

	function wsNotice( type, msg ) {
		showNotice( '#ws-notice', type, msg );
	}

	function wsShowSite( view ) {
		if ( view && view.site_allowed === false ) {
			$( '#ws-site-warning-text' ).text( i18n.siteNotAllowed );
			$( '#ws-site-warning' ).show();
		} else {
			$( '#ws-site-warning' ).hide();
		}
	}

	function wsToggleLead() {
		$( '#ws-lead-fields' ).toggle( $( '#ws-lead-enabled' ).is( ':checked' ) );
	}

	function wsFill( view ) {
		var st = ( view && view.settings ) || {};
		var lc = st.lead_capture || {};
		$( '#ws-theme' ).val( st.theme || 'light' );
		$( '#ws-answer-length' ).val( st.answer_length || 'short' );
		$( '#ws-position' ).val( st.position || 'bottom-right' );
		if ( /^#[0-9a-fA-F]{6}$/.test( st.primary_color || '' ) ) {
			$( '#ws-color' ).val( st.primary_color );
		}
		$( '#ws-title' ).val( st.title || '' );
		$( '#ws-welcome' ).val( st.welcome_message || '' );
		$( '#ws-feedback' ).prop( 'checked', st.feedback_enabled !== false );
		$( '#ws-lead-enabled' ).prop( 'checked', !! lc.enabled );
		$( '#ws-lead-after' ).val( typeof lc.after_messages === 'number' ? lc.after_messages : 2 );
		$( '#ws-lead-prompt' ).val( lc.prompt || '' );
		$( '#ws-lead-phone' ).prop( 'checked', !! lc.ask_phone );
		$( '#ws-lead-notify' ).val( lc.notify_email || '' );
		wsToggleLead();
		wsShowSite( view );
	}

	function wsLoad() {
		if ( ! $wsForm.length || ! data.canEditWidget ) {
			return;
		}
		$.post( ajaxUrl, { action: 'prompterless_get_widget_settings', _nonce: nonce }, function( res ) {
			$( '#ws-loading' ).hide();
			if ( res.success && res.data ) {
				wsFill( res.data );
				$wsForm.show();
			} else {
				wsNotice( 'error', i18n.settingsFailed );
			}
		}).fail( function() {
			$( '#ws-loading' ).hide();
			wsNotice( 'error', i18n.settingsFailed );
		});
	}

	function wsSave( payload, $btn ) {
		var label = $btn.text();
		$btn.prop( 'disabled', true ).text( i18n.saving );
		payload.action = 'prompterless_save_widget_settings';
		payload._nonce = nonce;
		$.post( ajaxUrl, payload, function( res ) {
			$btn.prop( 'disabled', false ).text( label );
			if ( res.success ) {
				wsNotice( 'success', res.data.message );
				if ( res.data.settings ) {
					wsShowSite( res.data.settings );
				}
			} else {
				wsNotice( 'error', res.data ? res.data.message : i18n.requestFailedShort );
			}
		}).fail( function() {
			$btn.prop( 'disabled', false ).text( label );
			wsNotice( 'error', i18n.requestFailedShort );
		});
	}

	$( '#ws-lead-enabled' ).on( 'change', wsToggleLead );

	$wsForm.on( 'submit', function( ev ) {
		ev.preventDefault();
		var notify = $.trim( $( '#ws-lead-notify' ).val() );
		if ( notify && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( notify ) ) {
			wsNotice( 'error', i18n.invalidEmail );
			return;
		}
		wsSave( {
			theme: $( '#ws-theme' ).val(),
			answer_length: $( '#ws-answer-length' ).val(),
			position: $( '#ws-position' ).val(),
			primary_color: $( '#ws-color' ).val(),
			title: $( '#ws-title' ).val(),
			welcome_message: $( '#ws-welcome' ).val(),
			feedback_enabled: $( '#ws-feedback' ).is( ':checked' ) ? '1' : '0',
			lead_enabled: $( '#ws-lead-enabled' ).is( ':checked' ) ? '1' : '0',
			lead_after_messages: $( '#ws-lead-after' ).val(),
			lead_prompt: $( '#ws-lead-prompt' ).val(),
			lead_ask_phone: $( '#ws-lead-phone' ).is( ':checked' ) ? '1' : '0',
			lead_notify_email: notify
		}, $( '#ws-save' ) );
	});

	$( '#ws-allow-site' ).on( 'click', function() {
		wsSave( { allow_site: '1' }, $( this ) );
	});

	wsLoad();

	// ── Auto-show embed list if already connected ────────────
	if ( isConnected && ! embedIsActive ) {
		$( '#options-grid' ).hide();
		$( '#panel-app' ).show();
		if ( hasEmbed ) {
			fetchEmbeds();
		}
	}

	fetchSubscriptionStatus();

})( jQuery );
