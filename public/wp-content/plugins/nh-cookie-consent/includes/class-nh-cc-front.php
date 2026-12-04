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
			echo 'gtag("consent","update",' . wp_json_encode( $update_payload ) . ");\n";
			echo 'window.dataLayer.push(' . wp_json_encode(
				array(
					'event'      => 'nh_consent_default_applied',
					'nh_consent' => $stored['categories'],
				)
			) . ");\n";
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
				'cookieName'      => NH_CC_COOKIE,
				'expiryDays'      => (int) $s['cookie_expiry_days'],
				'revision'        => (int) $s['consent_revision'],
				'mode'            => (string) $s['mode'],
				'gtmId'           => (string) $s['gtm_id'],
				'injectGtm'       => ! empty( $s['inject_gtm'] ),
				'showReopen'      => ! empty( $s['show_reopen_button'] ),
				'hasChoice'       => (bool) $stored,
				'categories'      => $stored ? $stored['categories'] : NH_CC_Consent::reject_all(),
				'signalsDenied'   => NH_CC_Consent::denied_signals(),
				'adsDataRedaction'=> ! empty( $s['ads_data_redaction'] ),
				'urlPassthrough'  => ! empty( $s['url_passthrough'] ),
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
		$stored  = self::stored_consent();
		$cats    = $stored ? $stored['categories'] : NH_CC_Consent::reject_all();
		$privacy = NH_CC_Settings::privacy_url( $s );
		$cookie  = ! empty( $s['cookie_policy_url'] ) ? (string) $s['cookie_policy_url'] : '';
		$hidden  = $stored ? ' hidden' : '';
		?>
		<div id="nh-cc" class="nh-cc" data-has-choice="<?php echo $stored ? '1' : '0'; ?>"<?php echo $hidden ? ' hidden' : ''; ?> role="dialog" aria-modal="true" aria-labelledby="nh-cc-title" aria-describedby="nh-cc-desc">
			<div class="nh-cc__panel">
				<div class="nh-cc__intro">
					<h2 id="nh-cc-title" class="nh-cc__title"><?php echo esc_html( (string) $s['title'] ); ?></h2>
					<p id="nh-cc-desc" class="nh-cc__desc"><?php echo esc_html( (string) $s['description'] ); ?></p>
					<?php if ( $privacy || $cookie ) : ?>
						<p class="nh-cc__links">
							<?php if ( $privacy ) : ?>
								<a href="<?php echo esc_url( $privacy ); ?>"><?php echo esc_html( (string) $s['policy_link_label'] ); ?></a>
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
					<button type="button" class="nh-cc__btn nh-cc__btn--primary" data-nh-cc-accept><?php echo esc_html( (string) $s['btn_accept'] ); ?></button>
					<button type="button" class="nh-cc__btn nh-cc__btn--ghost" data-nh-cc-reject><?php echo esc_html( (string) $s['btn_reject'] ); ?></button>
					<button type="button" class="nh-cc__btn nh-cc__btn--text" data-nh-cc-customize aria-expanded="false" aria-controls="nh-cc-prefs"><?php echo esc_html( (string) $s['btn_customize'] ); ?></button>
				</div>

				<div id="nh-cc-prefs" class="nh-cc__prefs" hidden>
					<h3 class="nh-cc__prefs-title"><?php echo esc_html( (string) $s['prefs_title'] ); ?></h3>
					<ul class="nh-cc__cats">
						<li class="nh-cc__cat">
							<label class="nh-cc__cat-head">
								<span><?php echo esc_html( (string) $s['necessary_label'] ); ?></span>
								<input type="checkbox" checked disabled data-nh-cc-cat="necessary" />
							</label>
							<p><?php echo esc_html( (string) $s['necessary_desc'] ); ?></p>
						</li>
						<?php
						self::category_row( 'preferences', (string) $s['preferences_label'], (string) $s['preferences_desc'], ! empty( $cats['preferences'] ) );
						self::category_row( 'analytics', (string) $s['analytics_label'], (string) $s['analytics_desc'], ! empty( $cats['analytics'] ) );
						self::category_row( 'marketing', (string) $s['marketing_label'], (string) $s['marketing_desc'], ! empty( $cats['marketing'] ) );
						?>
					</ul>
					<div class="nh-cc__prefs-actions">
						<button type="button" class="nh-cc__btn nh-cc__btn--primary" data-nh-cc-save><?php echo esc_html( (string) $s['btn_save'] ); ?></button>
					</div>
				</div>
			</div>
		</div>

		<?php if ( ! empty( $s['show_reopen_button'] ) ) : ?>
			<button type="button" id="nh-cc-reopen" class="nh-cc-reopen"<?php echo $stored ? '' : ' hidden'; ?> data-nh-cc-reopen>
				<?php echo esc_html( (string) $s['btn_reopen'] ); ?>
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
		$s = NH_CC_Settings::get();
		$label = (string) $s['btn_reopen'];
		return '<button type="button" class="nh-cc-settings-link" data-nh-cc-reopen>' . esc_html( $label ) . '</button>';
	}

	/**
	 * Shortcode: category declaration table.
	 *
	 * @return string
	 */
	public static function shortcode_table() {
		$s = NH_CC_Settings::get();
		$rows = array(
			array( $s['necessary_label'], $s['necessary_desc'], __( 'Always active', 'nh-cookie-consent' ) ),
			array( $s['preferences_label'], $s['preferences_desc'], 'personalization_storage' ),
			array( $s['analytics_label'], $s['analytics_desc'], 'analytics_storage' ),
			array( $s['marketing_label'], $s['marketing_desc'], 'ad_storage, ad_user_data, ad_personalization' ),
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
