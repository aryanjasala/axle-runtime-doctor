<?php
/**
 * The regression notice in wp-admin.
 *
 * @package AryanX\Axle\RuntimeDoctor
 */

namespace AryanX\Axle\RuntimeDoctor\Admin;

use AryanX\Axle\RuntimeDoctor\Alerts;
use AryanX\Axle\RuntimeDoctor\Result;
use AryanX\Axle\RuntimeDoctor\Service;
use AryanX\Axle\RuntimeDoctor\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the checks that got worse on the plugin screen, the Dashboard and the
 * Plugins screen, to everyone who may open the screen, until each of them
 * dismisses it. Dismissing hides it for that person only.
 */
final class Notice implements Service {

	public const DISMISSED_META = 'axle_runtime_doctor_notice_dismissed';

	/**
	 * Alerts.
	 *
	 * @var Alerts
	 */
	private Alerts $alerts;

	/**
	 * Sets up the notice.
	 *
	 * @param Alerts $alerts Alerts.
	 */
	public function __construct( Alerts $alerts ) {
		$this->alerts = $alerts;
	}

	/**
	 * Adds the hooks.
	 */
	public function register(): void {
		add_action( is_multisite() ? 'network_admin_notices' : 'admin_notices', array( $this, 'render' ) );
	}

	/**
	 * Prints the notice.
	 */
	public function render(): void {
		if ( ! current_user_can( Settings::capability() ) || ! self::on_allowed_screen() ) {
			return;
		}
		$notice = $this->alerts->notice();
		if ( ! $notice || self::dismissed_by( get_current_user_id(), (int) ( $notice['time'] ?? 0 ) ) ) {
			return;
		}

		echo '<div class="notice notice-error is-dismissible axle-runtime-doctor-notice"><p><strong>' . esc_html__( 'Runtime Doctor: some checks got worse', 'axle-runtime-doctor' ) . '</strong></p><ul>';
		foreach ( (array) $notice['regressions'] as $regression ) {
			printf(
				'<li>%1$s: %2$s</li>',
				esc_html( (string) $regression['label'] ),
				esc_html(
					sprintf(
						/* translators: 1: status before, 2: status now, 3: summary. */
						__( '%1$s to %2$s. %3$s', 'axle-runtime-doctor' ),
						Result::status_label( (string) $regression['before'] ),
						Result::status_label( (string) $regression['after'] ),
						(string) $regression['summary']
					)
				)
			);
		}
		echo '</ul><p><a class="button button-primary" href="' . esc_url( Page::url() ) . '">' . esc_html__( 'See the checks', 'axle-runtime-doctor' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=axle_runtime_doctor_dismiss' ), 'axle_runtime_doctor_dismiss' ) ) . '">' . esc_html__( 'Dismiss', 'axle-runtime-doctor' ) . '</a></p></div>';

		// The X button only hides the box; this saves the choice so it stays hidden.
		wp_print_inline_script_tag(
			"document.addEventListener('click',function(e){var b=e.target.closest('.axle-runtime-doctor-notice .notice-dismiss');if(!b){return;}var a=b.closest('.axle-runtime-doctor-notice').querySelector('a[href*=\"axle_runtime_doctor_dismiss\"]');if(a&&window.fetch){window.fetch(a.href,{credentials:'same-origin',redirect:'manual'});}});"
		);
	}

	/**
	 * Whether the notice may print on the screen being shown.
	 *
	 * @return bool
	 */
	private static function on_allowed_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$id     = $screen ? (string) $screen->id : '';

		/**
		 * Filters the screens that show the regression notice.
		 *
		 * @param string[] $screens Screen IDs: the plugin screen, Dashboard and Plugins by default.
		 */
		$screens = (array) apply_filters(
			'axle_runtime_doctor_notice_screens',
			array( 'dashboard', 'dashboard-network', 'plugins', 'plugins-network', 'tools_page_' . Page::SLUG, 'settings_page_' . Page::SLUG . '-network' )
		);

		return '' !== $id && in_array( $id, $screens, true );
	}

	/**
	 * Whether a person already dismissed the notice raised at this time.
	 *
	 * @param int $user_id User ID.
	 * @param int $time    When the notice was raised.
	 * @return bool
	 */
	public static function dismissed_by( int $user_id, int $time ): bool {
		return $user_id > 0 && (int) get_user_meta( $user_id, self::DISMISSED_META, true ) >= $time && $time > 0;
	}

	/**
	 * Remembers that a person dismissed the notice.
	 *
	 * @param int $user_id User ID.
	 * @param int $time    When the notice was raised.
	 */
	public static function dismiss_for( int $user_id, int $time ): void {
		if ( $user_id > 0 ) {
			update_user_meta( $user_id, self::DISMISSED_META, max( $time, time() ) );
		}
	}
}
