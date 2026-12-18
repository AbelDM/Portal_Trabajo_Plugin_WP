<?php
/**
 * Job Analytics tracker (impressions & unique views).
 *
 * Uses {$wpdb->prefix}pdt_analytics for lightweight, privacy-friendly tracking.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Jobs;

defined( 'ABSPATH' ) || exit;

/**
 * Class Analytics
 */
final class Analytics {

	/**
	 * Records a unique daily view for a single job listing.
	 *
	 * @param int $job_id Job post ID.
	 * @return void
	 */
	public static function record_view( int $job_id ): void {
		if ( $job_id <= 0 || is_admin() || wp_doing_cron() ) {
			return;
		}

		// Ignore basic bots.
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( '' !== $user_agent && preg_match( '/bot|crawl|slurp|spider|mediapartners/i', $user_agent ) ) {
			return;
		}

		self::record_event( $job_id, 'view' );
	}

	/**
	 * Records search result impressions for a batch of job IDs.
	 *
	 * @param array<int, int> $job_ids List of job post IDs shown in search results.
	 * @return void
	 */
	public static function record_impressions( array $job_ids ): void {
		if ( empty( $job_ids ) || wp_doing_cron() ) {
			return;
		}

		$clean_ids = array_values( array_unique( array_filter( array_map( 'absint', $job_ids ) ) ) );
		foreach ( $clean_ids as $job_id ) {
			self::record_event( $job_id, 'impression' );
		}
	}

	/**
	 * Inserts or increments a daily analytics event.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $event_type Event type: view, impression, apply_click.
	 * @return void
	 */
	public static function record_event( int $post_id, string $event_type ): void {
		global $wpdb;

		$allowed_types = array( 'view', 'impression', 'apply_click' );
		if ( ! in_array( $event_type, $allowed_types, true ) ) {
			return;
		}

		$table        = $wpdb->prefix . 'pdt_analytics';
		$user_id      = get_current_user_id();
		$visitor_hash = self::get_visitor_hash( $user_id );
		$event_date   = current_time( 'Y-m-d' );

		// Unique daily views only count once per visitor/day; impressions increment.
		if ( 'view' === $event_type ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$table} (post_id, event_type, visitor_hash, user_id, event_date, count) VALUES (%d, %s, %s, %d, %s, 1)",
					$post_id,
					$event_type,
					$visitor_hash,
					$user_id,
					$event_date
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$table} (post_id, event_type, visitor_hash, user_id, event_date, count) VALUES (%d, %s, %s, %d, %s, 1)
					 ON DUPLICATE KEY UPDATE count = count + 1",
					$post_id,
					$event_type,
					$visitor_hash,
					$user_id,
					$event_date
				)
			);
		}
	}

	/**
	 * Returns total unique views for a job listing.
	 *
	 * @param int $job_id Job post ID.
	 * @return int
	 */
	public static function get_job_views( int $job_id ): int {
		global $wpdb;
		$table = $wpdb->prefix . 'pdt_analytics';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(count), 0) FROM {$table} WHERE post_id = %d AND event_type = 'view'",
				$job_id
			)
		);

		return absint( $total );
	}

	/**
	 * Returns total unique views across multiple job IDs (for employer dashboard KPI).
	 *
	 * @param array<int, int> $job_ids Array of job post IDs.
	 * @return int
	 */
	public static function get_total_views_for_jobs( array $job_ids ): int {
		global $wpdb;

		$clean_ids = array_values( array_unique( array_filter( array_map( 'absint', $job_ids ) ) ) );
		if ( empty( $clean_ids ) ) {
			return 0;
		}

		$table        = $wpdb->prefix . 'pdt_analytics';
		$placeholders = implode( ',', array_fill( 0, count( $clean_ids ), '%d' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(count), 0) FROM {$table} WHERE event_type = 'view' AND post_id IN ({$placeholders})",
				...$clean_ids
			)
		);

		return absint( $total );
	}

	/**
	 * Builds an anonymized daily visitor hash (no raw IP stored).
	 *
	 * @param int $user_id Current user ID.
	 * @return string
	 */
	private static function get_visitor_hash( int $user_id ): string {
		if ( $user_id > 0 ) {
			return hash( 'sha256', 'user_' . $user_id . '_' . wp_salt( 'auth' ) );
		}

		$ip         = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		return hash( 'sha256', $ip . '|' . $user_agent . '|' . wp_salt( 'auth' ) );
	}
}
