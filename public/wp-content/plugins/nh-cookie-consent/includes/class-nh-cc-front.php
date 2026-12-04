<?php
/**
 * Front-end Consent Mode bootstrap, banner markup, and shortcodes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_CC_Front {

	/**
	 * Wire front hooks.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'print_consent_bootstrap' ), 0 );
		add_action( 'wp_head', array( __CLASS__, 'print_gtm_head' ), 1 );
		add_action( 'wp_body_open', array( __CLASS__, 'print_gtm_noscript' ), 0 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render_banner' ), 5 );

		add_shortcode( 'nh_cookie_settings', array( __CLASS__, 'shortcode_settings' ) );
		add_shortcode( 'nh_cookie_table', array( __CLASS__, 'shortcode_table' ) );
	}

	/**
	 * Plugin enabled on front.
	 *
	 * @return bool
	 */
	private static function is_active() {
		if ( is_admin() ) {
			return false;
		}
		$s = NH_CC_Settings::get();
		return ! empty( $s['enabled'] );
	}

	/**
	 * Current stored consent from cookie, if valid.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function stored_consent() {
		$s = NH_CC_Settings::get();
		if ( empty( $_COOKIE[ NH_CC_COOKIE ] ) ) {
			return null;
		}
		return NH_CC_Consent::parse_cookie(
			wp_unslash( $_COOKIE[ NH_CC_COOKIE ] ),
			(int) $s['consent_revision']
		);
	}

	/**
	 * Early Consent Mode v2 defaults (+ immediate update when cookie exists).
	 * Must run before GTM / gtag measurement commands.
	 */
	public static function print_consent_bootstrap() {
		if ( ! self::is_active() ) {
			return;
		}

		$s       = NH_CC_Settings::get();
		$stored  = self::stored_consent();
		$default = NH_CC_Consent::denied_signals();
		$wait    = (int) $s['wait_for_update'];

		$default_payload = $default;
		if ( $wait > 0 ) {
			$default_payload['wait_for_update'] = $wait;
		}

		$update_payload = $stored ? $stored['signals'] : null;
		$url_pass       = ! empty( $s['url_passthrough'] );
		$redact         = ! empty( $s['ads_data_redaction'] );

		echo "<script id=\"nh-cc-consent-default\">\n";
		echo "window.dataLayer=window.dataLayer||[];\n";
		echo "function gtag(){dataLayer.push(arguments);}\n";
		echo 'gtag("consent","default",' . wp_json_encode( $default_payload ) . ");\n";
		if ( $url_pass ) {
			echo 'gtag("set","url_passthrough",true);' . "\n";
		}
		if ( $redact ) {
			echo 'gtag("set","ads_data_redaction",true);' . "\n";
		}
		if ( is_array( $update_payload ) ) {
			$cats       = $stored['categories'];
			$update_via = isset( $s['update_via'] ) ? (string) $s['update_via'] : 'gtm';
			$dlv        = array(
				'nh_consent'                    => $cats,
				'nh_consent_source'             => 'stored_choice',
				'nh_cm_ad_storage'              => $update_payload['ad_storage'],
				'nh_cm_ad_user_data'            => $update_payload['ad_user_data'],
				'nh_cm_ad_personalization'      => $update_payload['ad_personalization'],
				'nh_cm_analytics_storage'       => $update_payload['analytics_storage'],
				'nh_cm_functionality_storage'   => $update_payload['functionality_storage'],
				'nh_cm_personalization_storage' => $update_payload['personalization_storage'],
				'nh_cm_security_storage'        => $update_payload['security_storage'],
				'ad_storage'                    => $update_payload['ad_storage'],
				'ad_user_data'                  => $update_payload['ad_user_data'],
				'ad_personalization'            => $update_payload['ad_personalization'],
				'analytics_storage'             => $update_payload['analytics_storage'],
				'functionality_storage'         => $update_payload['functionality_storage'],
				'personalization_storage'       => $update_payload['personalization_storage'],
				'security_storage'              => $update_payload['security_storage'],
			);

			// Plugin mode: update Google Consent Mode here. GTM mode: only push dataLayer;
			// the GTM “Consent - Update” tag (Google + Microsoft) owns the update command.
			if ( 'plugin' === $update_via ) {
				echo 'gtag("consent","update",' . wp_json_encode( $update_payload ) . ");\n";
			}

			// Two-step dataLayer push so GTM Data Layer Variables resolve before the event.
			echo 'window.dataLayer.push(' . wp_json_encode( $dlv ) . ");\n";
			echo 'window.dataLayer.push(' . wp_json_encode( array( 'event' => 'nh_consent_update' ) ) . ");\n";
		}
		echo "</script>\n";
	}

	/**
	 * Optional GTM head snippet.
	 */
	public static function print_gtm_head() {
		if ( ! self::is_active() ) {
			return;
		}

		$s = NH_CC_Settings::get();
		if ( empty( $s['inject_gtm'] ) || empty( $s['gtm_id'] ) ) {
			return;
		}

		if ( 'basic' === $s['mode'] ) {
			$stored = self::stored_consent();
			$allow  = $stored && ( ! empty( $stored['categories']['analytics'] ) || ! empty( $stored['categories']['marketing'] ) );
			if ( ! $allow ) {
				// JS will inject GTM after a later accept in basic mode.
				echo '<script id="nh-cc-gtm-deferred">window.NH_CC_GTM_DEFERRED=' . wp_json_encode( (string) $s['gtm_id'] ) . ';</script>' . "\n";
				return;
			}
		}

		self::echo_gtm_script( (string) $s['gtm_id'] );
	}

	/**
	 * GTM noscript iframe.
	 */
	public static function print_gtm_noscript() {
		if ( ! self::is_active() ) {
			return;
		}
		$s = NH_CC_Settings::get();
		if ( empty( $s['inject_gtm'] ) || empty( $s['gtm_id'] ) ) {
			return;
		}
		if ( 'basic' === $s['mode'] ) {
			$stored = self::stored_consent();
			$allow  = $stored && ( ! empty( $stored['categories']['analytics'] ) || ! empty( $stored['categories']['marketing'] ) );
			if ( ! $allow ) {
				return;
			}
		}
		$id = rawurlencode( (string) $s['gtm_id'] );
		echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $id ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
	}

	/**
	 * Print standard GTM loader.
	 *
	 * @param string $gtm_id Container ID.
	 */
	private static function echo_gtm_script( $gtm_id ) {
		$gtm_id = preg_replace( '/[^A-Z0-9\-]/', '', strtoupper( $gtm_id ) );
		if ( $gtm_id === '' ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- GTM ID sanitized above; snippet is fixed Google loader.
		echo "<script id=\"nh-cc-gtm\">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . $gtm_id . "');</script>\n";
	}

	/**
	 * Front assets.
	 */
	public static function enqueue() {
		if ( ! self::is_active() ) {
			return;
		}

		$s      = NH_CC_Settings::get();
		$stored = self::stored_consent();
		$ver    = NH_CC_VERSION;

		wp_enqueue_style(
			'nh-cookie-consent',
			NH_CC_URL . 'assets/css/banner.css',
			array(),
			$ver
		);
		wp_enqueue_script(
			'nh-cookie-consent',
			NH_CC_URL . 'assets/js/consent.js',
			array(),
			$ver,
			true
		);

		wp_localize_script(
			'nh-cookie-consent',
			'NH_CC',
			array(
				'cookieName'       => NH_CC_COOKIE,
				'expiryDays'       => (int) $s['cookie_expiry_days'],
				'revision'         => (int) $s['consent_revision'],
				'mode'             => (string) $s['mode'],
				'updateVia'        => (string) ( $s['update_via'] ?? 'gtm' ),
				'gtmId'            => (string) $s['gtm_id'],
				'injectGtm'        => ! empty( $s['inject_gtm'] ),
				'showReopen'       => ! empty( $s['show_reopen_button'] ),
				'hasChoice'        => (bool) $stored,
				'categories'       => $stored ? $stored['categories'] : NH_CC_Consent::reject_all(),
				'signalsDenied'    => NH_CC_Consent::denied_signals(),
				'adsDataRedaction' => ! empty( $s['ads_data_redaction'] ),
				'urlPassthrough'   => ! empty( $s['url_passthrough'] ),
			)
		);
	}

	/**
	 * Banner + preferences markup.
	 */
	public static function render_banner() {
		if ( ! self::is_active() ) {
			return;
		}

		$s       = NH_CC_Settings::get();
		$copy    = NH_CC_Settings::front_copy();
		$stored  = self::stored_consent();
		$cats    = $stored ? $stored['categories'] : NH_CC_Consent::reject_all();
		$privacy = NH_CC_Settings::privacy_url( $s );
		$cookie  = ! empty( $s['cookie_policy_url'] ) ? (string) $s['cookie_policy_url'] : '';
		$reopen  = $copy['btn_reopen'];
		$hidden  = $stored ? ' hidden' : '';
		?>
		<div id="nh-cc" class="nh-cc" data-has-choice="<?php echo $stored ? '1' : '0'; ?>"<?php echo $hidden ? ' hidden' : ''; ?> role="dialog" aria-modal="true" aria-labelledby="nh-cc-title" aria-describedby="nh-cc-desc">
			<div class="nh-cc__panel">
				<div class="nh-cc__intro">
					<h2 id="nh-cc-title" class="nh-cc__title"><?php echo esc_html( $copy['title'] ); ?></h2>
					<p id="nh-cc-desc" class="nh-cc__desc"><?php echo esc_html( $copy['description'] ); ?></p>
					<?php if ( $privacy || $cookie ) : ?>
						<p class="nh-cc__links">
							<?php if ( $privacy ) : ?>
								<a href="<?php echo esc_url( $privacy ); ?>"><?php echo esc_html( $copy['policy_link_label'] ); ?></a>
							<?php endif; ?>
							<?php if ( $privacy && $cookie ) : ?>
								<span aria-hidden="true"> · </span>
							<?php endif; ?>
							<?php if ( $cookie ) : ?>
								<a href="<?php echo esc_url( $cookie ); ?>"><?php echo esc_html__( 'Cookie policy', 'nh-cookie-consent' ); ?></a>
							<?php endif; ?>
						</p>
					<?php endif; ?>
				</div>

				<div class="nh-cc__actions" data-nh-cc-actions>
					<button type="button" class="nh-cc__btn nh-cc__btn--primary" data-nh-cc-accept><?php echo esc_html( $copy['btn_accept'] ); ?></button>
					<button type="button" class="nh-cc__btn nh-cc__btn--ghost" data-nh-cc-reject><?php echo esc_html( $copy['btn_reject'] ); ?></button>
					<button type="button" class="nh-cc__btn nh-cc__btn--text" data-nh-cc-customize aria-expanded="false" aria-controls="nh-cc-prefs"><?php echo esc_html( $copy['btn_customize'] ); ?></button>
				</div>

				<div id="nh-cc-prefs" class="nh-cc__prefs" hidden>
					<h3 class="nh-cc__prefs-title"><?php echo esc_html( $copy['prefs_title'] ); ?></h3>
					<ul class="nh-cc__cats">
						<li class="nh-cc__cat">
							<label class="nh-cc__cat-head">
								<span><?php echo esc_html( $copy['necessary_label'] ); ?></span>
								<input type="checkbox" checked disabled data-nh-cc-cat="necessary" />
							</label>
							<p><?php echo esc_html( $copy['necessary_desc'] ); ?></p>
						</li>
						<?php
						self::category_row( 'preferences', $copy['preferences_label'], $copy['preferences_desc'], ! empty( $cats['preferences'] ) );
						self::category_row( 'analytics', $copy['analytics_label'], $copy['analytics_desc'], ! empty( $cats['analytics'] ) );
						self::category_row( 'marketing', $copy['marketing_label'], $copy['marketing_desc'], ! empty( $cats['marketing'] ) );
						?>
					</ul>
					<div class="nh-cc__prefs-actions">
						<button type="button" class="nh-cc__btn nh-cc__btn--primary" data-nh-cc-save><?php echo esc_html( $copy['btn_save'] ); ?></button>
					</div>
				</div>
			</div>
		</div>

		<?php if ( ! empty( $s['show_reopen_button'] ) ) : ?>
			<button type="button" id="nh-cc-reopen" class="nh-cc-reopen"<?php echo $stored ? '' : ' hidden'; ?> data-nh-cc-reopen aria-label="<?php echo esc_attr( $reopen ); ?>" title="<?php echo esc_attr( $reopen ); ?>">
				<span class="nh-cc-reopen__icon" aria-hidden="true">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" focusable="false">
						<path fill="currentColor" d="M12 2a9.5 9.5 0 0 0-1.1 18.94A9.5 9.5 0 0 0 21.5 12.8c0-.3-.24-.54-.54-.5a3.4 3.4 0 0 1-3.66-3.66c.04-.3-.2-.54-.5-.54A9.5 9.5 0 0 0 12 2Zm-2.4 6.1a1.15 1.15 0 1 1 0 2.3 1.15 1.15 0 0 1 0-2.3Zm4.55 1.7a1 1 0 1 1 0 2 1 1 0 0 1 0-2ZM8.9 13.2a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5Zm4.8.95a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2Z"/>
					</svg>
				</span>
			</button>
		<?php endif; ?>
		<?php
	}

	/**
	 * One preference category row.
	 *
	 * @param string $key Category key.
	 * @param string $label Label.
	 * @param string $desc Description.
	 * @param bool   $checked Checked.
	 */
	private static function category_row( $key, $label, $desc, $checked ) {
		?>
		<li class="nh-cc__cat">
			<label class="nh-cc__cat-head">
				<span><?php echo esc_html( $label ); ?></span>
				<input type="checkbox" data-nh-cc-cat="<?php echo esc_attr( $key ); ?>" <?php checked( $checked ); ?> />
			</label>
			<p><?php echo esc_html( $desc ); ?></p>
		</li>
		<?php
	}

	/**
	 * Shortcode: reopen preferences button.
	 *
	 * @return string
	 */
	public static function shortcode_settings() {
		$label = NH_CC_Settings::copy( 'btn_reopen' );
		return '<button type="button" class="nh-cc-settings-link" data-nh-cc-reopen>' . esc_html( $label ) . '</button>';
	}

	/**
	 * Shortcode: category declaration table.
	 *
	 * @return string
	 */
	public static function shortcode_table() {
		$copy = NH_CC_Settings::front_copy();
		$rows = array(
			array( $copy['necessary_label'], $copy['necessary_desc'], __( 'Always active', 'nh-cookie-consent' ) ),
			array( $copy['preferences_label'], $copy['preferences_desc'], 'personalization_storage' ),
			array( $copy['analytics_label'], $copy['analytics_desc'], 'analytics_storage' ),
			array( $copy['marketing_label'], $copy['marketing_desc'], 'ad_storage, ad_user_data, ad_personalization' ),
		);

		ob_start();
		echo '<table class="nh-cc-table"><thead><tr>';
		echo '<th>' . esc_html__( 'Category', 'nh-cookie-consent' ) . '</th>';
		echo '<th>' . esc_html__( 'Purpose', 'nh-cookie-consent' ) . '</th>';
		echo '<th>' . esc_html__( 'Consent Mode signals', 'nh-cookie-consent' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr>';
			echo '<td>' . esc_html( (string) $row[0] ) . '</td>';
			echo '<td>' . esc_html( (string) $row[1] ) . '</td>';
			echo '<td><code>' . esc_html( (string) $row[2] ) . '</code></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
		return (string) ob_get_clean();
	}
}
