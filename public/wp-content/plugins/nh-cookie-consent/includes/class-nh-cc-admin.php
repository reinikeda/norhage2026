<?php
/**
 * Settings screen for NH Cookie Consent.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_CC_Admin {

	/**
	 * Wire admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Settings submenu under Settings.
	 */
	public static function menu() {
		add_options_page(
			__( 'Cookie Consent', 'nh-cookie-consent' ),
			__( 'Cookie Consent', 'nh-cookie-consent' ),
			'manage_options',
			'nh-cookie-consent',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register option.
	 */
	public static function register() {
		register_setting(
			'nh_cookie_consent',
			NH_CC_OPT,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'NH_CC_Settings', 'sanitize' ),
				'default'           => NH_CC_Settings::defaults(),
			)
		);
	}

	/**
	 * Render settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s = NH_CC_Settings::get();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'NH Cookie Consent', 'nh-cookie-consent' ); ?></h1>
			<p><?php echo esc_html__( 'Consent Mode v2 banner for GTM-based tracking. Disable Complianz before enabling this plugin on a site.', 'nh-cookie-consent' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'nh_cookie_consent' ); ?>

				<h2 class="title"><?php echo esc_html__( 'General', 'nh-cookie-consent' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enable banner', 'nh-cookie-consent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( NH_CC_OPT ); ?>[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?> />
								<?php echo esc_html__( 'Show the cookie banner on the front end', 'nh-cookie-consent' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_cc_gtm_id"><?php echo esc_html__( 'GTM container ID', 'nh-cookie-consent' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="nh_cc_gtm_id" name="<?php echo esc_attr( NH_CC_OPT ); ?>[gtm_id]" value="<?php echo esc_attr( (string) $s['gtm_id'] ); ?>" placeholder="GTM-XXXXXXX" />
							<p class="description"><?php echo esc_html__( 'Optional. Leave empty if GTM is already injected elsewhere — consent defaults still run first.', 'nh-cookie-consent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Inject GTM', 'nh-cookie-consent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( NH_CC_OPT ); ?>[inject_gtm]" value="1" <?php checked( ! empty( $s['inject_gtm'] ) ); ?> />
								<?php echo esc_html__( 'Load the GTM snippet from this plugin (after Consent Mode defaults)', 'nh-cookie-consent' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_cc_mode"><?php echo esc_html__( 'Consent Mode style', 'nh-cookie-consent' ); ?></label></th>
						<td>
							<select id="nh_cc_mode" name="<?php echo esc_attr( NH_CC_OPT ); ?>[mode]">
								<option value="advanced" <?php selected( $s['mode'], 'advanced' ); ?>><?php echo esc_html__( 'Advanced (load GTM with denied defaults; cookieless pings possible)', 'nh-cookie-consent' ); ?></option>
								<option value="basic" <?php selected( $s['mode'], 'basic' ); ?>><?php echo esc_html__( 'Basic (load GTM only after Analytics or Marketing is accepted)', 'nh-cookie-consent' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'Ask legal which style to use. Advanced enables Google modeling; Basic blocks tags until consent.', 'nh-cookie-consent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_cc_update_via"><?php echo esc_html__( 'Consent update via', 'nh-cookie-consent' ); ?></label></th>
						<td>
							<select id="nh_cc_update_via" name="<?php echo esc_attr( NH_CC_OPT ); ?>[update_via]">
								<option value="gtm" <?php selected( ( $s['update_via'] ?? 'gtm' ), 'gtm' ); ?>><?php echo esc_html__( 'GTM tag (required for Microsoft Clarity/Bing Consent Mode)', 'nh-cookie-consent' ); ?></option>
								<option value="plugin" <?php selected( ( $s['update_via'] ?? 'gtm' ), 'plugin' ); ?>><?php echo esc_html__( 'This plugin (Google only; pause the GTM Consent - Update tag)', 'nh-cookie-consent' ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'GTM mode: plugin sets defaults + pushes nh_consent_update; your Simo Ahava “Consent - Update” tag applies Google + Microsoft updates. Do not also let the plugin update, or you get a double Consent Update.', 'nh-cookie-consent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_cc_wait"><?php echo esc_html__( 'wait_for_update (ms)', 'nh-cookie-consent' ); ?></label></th>
						<td>
							<input type="number" min="0" max="5000" id="nh_cc_wait" name="<?php echo esc_attr( NH_CC_OPT ); ?>[wait_for_update]" value="<?php echo esc_attr( (string) (int) $s['wait_for_update'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'URL passthrough', 'nh-cookie-consent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( NH_CC_OPT ); ?>[url_passthrough]" value="1" <?php checked( ! empty( $s['url_passthrough'] ) ); ?> />
								<?php echo esc_html__( 'Enable url_passthrough when ad/analytics storage is denied', 'nh-cookie-consent' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Ads data redaction', 'nh-cookie-consent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( NH_CC_OPT ); ?>[ads_data_redaction]" value="1" <?php checked( ! empty( $s['ads_data_redaction'] ) ); ?> />
								<?php echo esc_html__( 'Redact ads click identifiers when ad_storage is denied', 'nh-cookie-consent' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_cc_expiry"><?php echo esc_html__( 'Consent cookie lifetime (days)', 'nh-cookie-consent' ); ?></label></th>
						<td>
							<input type="number" min="1" max="730" id="nh_cc_expiry" name="<?php echo esc_attr( NH_CC_OPT ); ?>[cookie_expiry_days]" value="<?php echo esc_attr( (string) (int) $s['cookie_expiry_days'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_cc_rev"><?php echo esc_html__( 'Consent revision', 'nh-cookie-consent' ); ?></label></th>
						<td>
							<input type="number" min="1" id="nh_cc_rev" name="<?php echo esc_attr( NH_CC_OPT ); ?>[consent_revision]" value="<?php echo esc_attr( (string) (int) $s['consent_revision'] ); ?>" />
							<p class="description"><?php echo esc_html__( 'Increase this number to force every visitor to choose again (e.g. after a policy change).', 'nh-cookie-consent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Reopen button', 'nh-cookie-consent' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( NH_CC_OPT ); ?>[show_reopen_button]" value="1" <?php checked( ! empty( $s['show_reopen_button'] ) ); ?> />
								<?php echo esc_html__( 'Show a floating “Cookie settings” control after consent is saved', 'nh-cookie-consent' ); ?>
							</label>
							<p class="description"><?php echo esc_html__( 'Also available via shortcode [nh_cookie_settings] on the privacy page.', 'nh-cookie-consent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_cc_privacy"><?php echo esc_html__( 'Privacy policy URL', 'nh-cookie-consent' ); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="nh_cc_privacy" name="<?php echo esc_attr( NH_CC_OPT ); ?>[privacy_policy_url]" value="<?php echo esc_attr( (string) $s['privacy_policy_url'] ); ?>" placeholder="https://" />
							<p class="description"><?php echo esc_html__( 'Leave empty to use the WordPress Privacy Policy page.', 'nh-cookie-consent' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="nh_cc_cookie_policy"><?php echo esc_html__( 'Cookie policy URL', 'nh-cookie-consent' ); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="nh_cc_cookie_policy" name="<?php echo esc_attr( NH_CC_OPT ); ?>[cookie_policy_url]" value="<?php echo esc_attr( (string) $s['cookie_policy_url'] ); ?>" placeholder="https://" />
						</td>
					</tr>
				</table>

				<h2 class="title"><?php echo esc_html__( 'Banner copy', 'nh-cookie-consent' ); ?></h2>
				<p class="description"><?php echo esc_html__( 'Leave English defaults unchanged to use the built-in translations for each site language. Custom text overrides translations.', 'nh-cookie-consent' ); ?></p>
				<table class="form-table" role="presentation">
					<?php
					self::text_row( 'title', __( 'Title', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'description', __( 'Description', 'nh-cookie-consent' ), $s, 'textarea' );
					self::text_row( 'btn_accept', __( 'Accept all label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'btn_reject', __( 'Reject all label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'btn_customize', __( 'Customize label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'btn_save', __( 'Save preferences label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'btn_reopen', __( 'Reopen button label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'prefs_title', __( 'Preferences panel title', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'policy_link_label', __( 'Privacy link label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'necessary_label', __( 'Necessary label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'necessary_desc', __( 'Necessary description', 'nh-cookie-consent' ), $s, 'textarea' );
					self::text_row( 'preferences_label', __( 'Preferences label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'preferences_desc', __( 'Preferences description', 'nh-cookie-consent' ), $s, 'textarea' );
					self::text_row( 'analytics_label', __( 'Analytics label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'analytics_desc', __( 'Analytics description', 'nh-cookie-consent' ), $s, 'textarea' );
					self::text_row( 'marketing_label', __( 'Marketing label', 'nh-cookie-consent' ), $s, 'text' );
					self::text_row( 'marketing_desc', __( 'Marketing description', 'nh-cookie-consent' ), $s, 'textarea' );
					?>
				</table>

				<?php submit_button(); ?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'GTM + Microsoft checklist', 'nh-cookie-consent' ); ?></h2>
			<ol>
				<li><?php echo esc_html__( 'Settings above: Consent update via = GTM tag.', 'nh-cookie-consent' ); ?></li>
				<li><?php echo esc_html__( 'GTM4WP → Consent mode: turn OFF “Google Consent Mode” (this plugin still sends the default command).', 'nh-cookie-consent' ); ?></li>
				<li><?php echo esc_html__( 'GTM Admin → Container Settings → Enable consent overview. Require analytics_storage on GA4; ad_storage / ad_user_data / ad_personalization on Ads tags.', 'nh-cookie-consent' ); ?></li>
				<li><?php echo esc_html__( 'Data Layer Variables (name = Data Layer Variable Name): nh_cm_ad_storage, nh_cm_ad_user_data, nh_cm_ad_personalization, nh_cm_analytics_storage, nh_cm_personalization_storage, nh_cm_functionality_storage, nh_cm_security_storage.', 'nh-cookie-consent' ); ?></li>
				<li><?php echo esc_html__( 'Trigger: Custom Event = nh_consent_update (remove Complianz triggers).', 'nh-cookie-consent' ); ?></li>
				<li><?php echo esc_html__( 'Tag “Consent - Update” (Simo Ahava): Command = Update; enable Microsoft Consent Mode; map every consent field to the matching nh_cm_* variable (not hardcoded granted). Built-in consent checks: not required / no additional checks.', 'nh-cookie-consent' ); ?></li>
				<li><?php echo esc_html__( 'Preview: Accept → one Consent Update with granted signals; Reject → one update with ads/analytics denied. Variables on nh_consent_update must not be empty.', 'nh-cookie-consent' ); ?></li>
				<li><?php echo esc_html__( 'Deactivate Complianz.', 'nh-cookie-consent' ); ?></li>
			</ol>
			<p><code>[nh_cookie_settings]</code> — <?php echo esc_html__( 'button that reopens preferences.', 'nh-cookie-consent' ); ?><br />
			<code>[nh_cookie_table]</code> — <?php echo esc_html__( 'category declaration table for the privacy/cookie page.', 'nh-cookie-consent' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Helper for copy fields.
	 *
	 * @param string               $key Field key.
	 * @param string               $label Label.
	 * @param array<string,mixed>  $s Settings.
	 * @param string               $type text|textarea.
	 */
	private static function text_row( $key, $label, array $s, $type ) {
		$name  = NH_CC_OPT . '[' . $key . ']';
		$value = isset( $s[ $key ] ) ? (string) $s[ $key ] : '';
		echo '<tr><th scope="row"><label for="nh_cc_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) {
			printf(
				'<textarea class="large-text" rows="3" id="nh_cc_%1$s" name="%2$s">%3$s</textarea>',
				esc_attr( $key ),
				esc_attr( $name ),
				esc_textarea( $value )
			);
		} else {
			printf(
				'<input type="text" class="regular-text" id="nh_cc_%1$s" name="%2$s" value="%3$s" />',
				esc_attr( $key ),
				esc_attr( $name ),
				esc_attr( $value )
			);
		}
		echo '</td></tr>';
	}
}
