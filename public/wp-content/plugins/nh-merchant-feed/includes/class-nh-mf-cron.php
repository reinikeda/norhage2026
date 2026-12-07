<?php
/**
 * Nightly feed generation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NH_MF_Cron {

	/**
	 * Wire hooks.
	 */
	public static function init() {
		add_action( NH_MF_CRON_HOOK, array( __CLASS__, 'run' ) );
		add_action( 'init', array( __CLASS__, 'ensure_scheduled' ), 20 );
		add_action( 'update_option_' . NH_MF_OPT, array( __CLASS__, 'reschedule_on_settings_change' ), 10, 2 );
	}

	/**
	 * @param mixed $old Old value.
	 * @param mixed $new New value.
	 */
	public static function reschedule_on_settings_change( $old, $new ) {
		unset( $old, $new );
		self::unschedule();
		self::schedule();
	}

	/**
	 * Schedule daily event at the configured local hour.
	 */
	public static function schedule() {
		$settings = NH_MF_Settings::get();
		if ( empty( $settings['enabled'] ) && empty( $settings['reviews_enabled'] ) ) {
			return;
		}
		if ( wp_next_scheduled( NH_MF_CRON_HOOK ) ) {
			return;
		}

		$timestamp = self::next_run_timestamp( (int) $settings['cron_hour'] );
		wp_schedule_event( $timestamp, 'daily', NH_MF_CRON_HOOK );
	}

	/**
	 * Clear all scheduled runs.
	 */
	public static function unschedule() {
		$timestamp = wp_next_scheduled( NH_MF_CRON_HOOK );
		while ( $timestamp ) {
			wp_unschedule_event( $timestamp, NH_MF_CRON_HOOK );
			$timestamp = wp_next_scheduled( NH_MF_CRON_HOOK );
		}
	}

	/**
	 * Ensure cron exists after deploys / cache clears.
	 */
	public static function ensure_scheduled() {
		$settings = NH_MF_Settings::get();
		if ( empty( $settings['enabled'] ) && empty( $settings['reviews_enabled'] ) ) {
			self::unschedule();
			return;
		}
		self::schedule();
	}

	/**
	 * Next Unix timestamp for local hour today or tomorrow.
	 *
	 * @param int $hour 0–23 in site timezone.
	 * @return int
	 */
	public static function next_run_timestamp( $hour ) {
		$hour = max( 0, min( 23, (int) $hour ) );
		$tz   = wp_timezone();
		$now  = new DateTimeImmutable( 'now', $tz );
		$run  = $now->setTime( $hour, 0, 0 );
		if ( $run <= $now ) {
			$run = $run->modify( '+1 day' );
		}
		return $run->getTimestamp();
	}

	/**
	 * Cron callback.
	 */
	public static function run() {
		$settings = NH_MF_Settings::get();
		if ( ! function_exists( 'wc_get_product' ) ) {
			return;
		}
		if ( ! empty( $settings['enabled'] ) ) {
			NH_MF_Builder::generate();
		}
		if ( ! empty( $settings['reviews_enabled'] ) ) {
			NH_MF_Reviews_Builder::generate();
		}
	}
}
