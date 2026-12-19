<?php
/**
 * Application Deadline Module.
 *
 * Automatically locks job applications once the closing date passes
 * and renders dynamic visual status labels ("Cierra en X días" / "Cerrada").
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Deadline;

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Module
 */
final class Module {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Returns singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_filter( 'pdt_can_apply_to_job', array( $this, 'enforce_deadline_lock' ), 10, 2 );
	}

	/**
	 * Computes the deadline status for a given job ID.
	 *
	 * @param int $job_id Job post ID.
	 * @return array{has_deadline: bool, is_expired: bool, is_soon: bool, days_left: int|null, label: string, date: string}
	 */
	public static function get_deadline_status( int $job_id ): array {
		$deadline = (string) get_post_meta( $job_id, '_pdt_application_deadline', true );
		if ( '' === $deadline ) {
			return array(
				'has_deadline' => false,
				'is_expired'   => false,
				'is_soon'      => false,
				'days_left'    => null,
				'label'        => '',
				'date'         => '',
			);
		}

		$dl_time     = trim( (string) get_post_meta( $job_id, '_pdt_application_deadline_time', true ) );
		$time_str    = '' !== $dl_time ? $dl_time . ':00' : '23:59:59';
		$deadline_ts = strtotime( $deadline . ' ' . $time_str );
		if ( false === $deadline_ts ) {
			return array(
				'has_deadline' => false,
				'is_expired'   => false,
				'is_soon'      => false,
				'days_left'    => null,
				'label'        => '',
				'date'         => $deadline,
			);
		}

		$now_ts    = current_time( 'timestamp' );
		$days_left = (int) ceil( ( $deadline_ts - $now_ts ) / DAY_IN_SECONDS );
		$soon_days = max( 1, (int) Plugin::instance()->get_option( 'deadline_closing_soon_days', 5 ) );

		if ( $days_left < 0 ) {
			$label = __( 'Cerrada', 'portal-de-trabajo' );
		} elseif ( 0 === $days_left ) {
			$label = __( 'Cierra hoy', 'portal-de-trabajo' );
		} else {
			$label = sprintf(
				/* translators: %d: Days remaining. */
				_n( 'Cierra en %d día', 'Cierra en %d días', $days_left, 'portal-de-trabajo' ),
				$days_left
			);
		}

		return array(
			'has_deadline' => true,
			'is_expired'   => $days_left < 0,
			'is_soon'      => $days_left >= 0 && $days_left <= $soon_days,
			'days_left'    => $days_left,
			'label'        => $label,
			'date'         => date_i18n( get_option( 'date_format' ), $deadline_ts ),
		);
	}

	/**
	 * Blocks new applications automatically when the deadline has passed.
	 *
	 * @param bool     $can_apply Current eligibility.
	 * @param \WP_Post $job       Job post object.
	 * @return bool
	 */
	public function enforce_deadline_lock( bool $can_apply, \WP_Post $job ): bool {
		if ( ! $can_apply ) {
			return false;
		}

		if ( ! Plugin::instance()->get_option( 'deadline_block_expired', true ) ) {
			return true;
		}

		$status = self::get_deadline_status( $job->ID );
		return ! $status['is_expired'];
	}

	/**
	 * Displays a visual deadline banner above the application trigger on single job pages.
	 *
	 * @param \WP_Post             $job  Job post object.
	 * @param array<string, mixed> $meta Job metadata.
	 * @return void
	 */
	public function render_deadline_notice( \WP_Post $job, array $meta ): void {
		$status = self::get_deadline_status( $job->ID );
		if ( ! $status['has_deadline'] || $status['is_expired'] ) {
			return;
		}

		$class = $status['is_soon'] ? 'pdt-alert--warning' : 'pdt-alert--info';
		printf(
			'<div class="pdt-alert %1$s" style="margin-bottom:16px;">%2$s <span><strong>%3$s</strong> — %4$s %5$s</span></div>',
			esc_attr( $class ),
			wp_kses( Icons::get( 'calendar', array( 'size' => 17 ) ), Icons::get_allowed_svg_html() ),
			esc_html( $status['label'] ),
			esc_html__( 'Fecha límite:', 'portal-de-trabajo' ),
			esc_html( $status['date'] )
		);
	}
}
