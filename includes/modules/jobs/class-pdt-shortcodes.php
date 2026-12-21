<?php
/**
 * Jobs Core Shortcodes: [pdt_jobs], [pdt_submit_job], [pdt_job_dashboard].
 *
 * Compatible with Gutenberg, Elementor, WPBakery, and classic themes.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Jobs;

use PortalDeTrabajo\Plugin;
use PortalDeTrabajo\Template_Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Class Shortcodes
 */
final class Shortcodes {

	/**
	 * Registers shortcodes.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_shortcode( 'pdt_jobs', array( self::class, 'render_jobs' ) );
		add_shortcode( 'pdt_submit_job', array( self::class, 'render_submit_job' ) );
		add_shortcode( 'pdt_job_dashboard', array( self::class, 'render_job_dashboard' ) );
	}

	/**
	 * Renders [pdt_jobs] searchable directory with floating hero bar, chips, view toggle, and AJAX pagination.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_jobs( array|string $atts = array() ): string {
		$settings      = Plugin::instance()->get_settings();
		$raw_atts      = is_array( $atts ) ? $atts : array();
		$explicit_view = isset( $raw_atts['view'] ) && '' !== (string) $raw_atts['view'];
		$atts          = shortcode_atts(
			array(
				'per_page'     => (int) ( $settings['jobs_per_page'] ?? 12 ),
				'author'       => '',
				'category'     => '',
				'job_type'     => '',
				'modality'     => '',
				'view'         => (string) ( $settings['default_view_mode'] ?? 'list' ),
				'columns'      => (int) ( $settings['jobs_columns'] ?? 1 ),
				'show_filters' => 'true',
				'show_rss'     => ! empty( $settings['job_rss_enabled'] ) ? 'true' : 'false',
			),
			$raw_atts,
			'pdt_jobs'
		);

		$atts['columns'] = max( 1, min( 4, absint( $atts['columns'] ) ) );
		if ( ! $explicit_view && $atts['columns'] >= 2 ) {
			$atts['view'] = 'grid';
		}

		// Hydrate initial filters from URL parameters (History API sync).
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public search query parameters.
		$keywords = isset( $_GET['pdt_q'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['pdt_q'] ) ) : '';
		$location = isset( $_GET['pdt_loc'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['pdt_loc'] ) ) : '';
		$modality = isset( $_GET['pdt_modality'] ) ? sanitize_key( wp_unslash( (string) $_GET['pdt_modality'] ) ) : sanitize_key( (string) $atts['modality'] );
		$category = isset( $_GET['pdt_cat'] ) ? sanitize_title( wp_unslash( (string) $_GET['pdt_cat'] ) ) : sanitize_title( (string) $atts['category'] );
		$job_type      = isset( $_GET['pdt_type'] ) ? sanitize_title( wp_unslash( (string) $_GET['pdt_type'] ) ) : sanitize_title( (string) $atts['job_type'] );
		$status_filter = isset( $_GET['pdt_status'] ) && 'all' === $_GET['pdt_status'] ? 'all' : 'open';
		$paged         = isset( $_GET['pdt_page'] ) ? max( 1, absint( $_GET['pdt_page'] ) ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$filters = array(
			'per_page'      => absint( $atts['per_page'] ),
			'author'        => '' !== $atts['author'] ? absint( $atts['author'] ) : 0,
			'keywords'      => $keywords,
			'location'      => $location,
			'modality'      => $modality,
			'category'      => $category,
			'job_type'      => $job_type,
			'status_filter' => $status_filter,
			'paged'         => $paged,
		);

		$query = new \WP_Query( Module::build_query_args( $filters ) );

		if ( $query->have_posts() ) {
			$ids = wp_list_pluck( $query->posts, 'ID' );
			Analytics::record_impressions( array_map( 'intval', $ids ) );
		}

		$categories = get_terms(
			array(
				'taxonomy'   => 'pdt_job_category',
				'hide_empty' => false,
			)
		);
		$job_types  = get_terms(
			array(
				'taxonomy'   => 'pdt_job_type',
				'hide_empty' => false,
			)
		);

		$rss_url = add_query_arg(
			array_filter(
				array(
					'feed'     => 'pdt_jobs',
					'q'        => $keywords,
					'modality' => $modality,
					'category' => $category,
				)
			),
			home_url( '/' )
		);

		return Template_Loader::get_template_html(
			'jobs/job-listings.php',
			array(
				'query'        => $query,
				'filters'      => $filters,
				'atts'         => $atts,
				'categories'   => is_wp_error( $categories ) ? array() : $categories,
				'job_types'    => is_wp_error( $job_types ) ? array() : $job_types,
				'rss_url'      => $rss_url,
				'color_scheme' => (string) ( $settings['color_scheme'] ?? 'auto' ),
			)
		);
	}

	/**
	 * Renders [pdt_submit_job] multi-step job submission wizard with live preview.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_submit_job( array|string $atts = array() ): string {
		if ( ! is_user_logged_in() || ( ! current_user_can( 'edit_others_posts' ) && ! current_user_can( 'manage_options' ) ) ) {
			return sprintf(
				'<div class="pdt-wrap pdt-auth-notice"><p>%s</p></div>',
				esc_html__( 'Las convocatorias son publicadas exclusivamente por el equipo administrador de esta web.', 'portal-de-trabajo' )
			);
		}

		$settings = Plugin::instance()->get_settings();
		$edit_id  = 0;
		$job_data = array(
			'id'                  => 0,
			'title'               => '',
			'description'         => '',
			'company_name'        => '',
			'company_website'     => '',
			'location'            => '',
			'modality'            => 'remote',
			'application_contact' => wp_get_current_user()->user_email,
			'salary_min'          => '',
			'salary_max'          => '',
			'salary_currency'     => (string) ( $settings['job_default_currency'] ?? 'USD' ),
			'salary_unit'         => 'MONTH',
			'deadline'            => '',
			'category'            => 0,
			'job_type'            => 0,
			'tags'                => '',
			'logo_id'             => 0,
			'logo_url'            => '',
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Ownership checked strictly below.
		if ( isset( $_GET['edit_job'] ) ) {
			$candidate_id = absint( $_GET['edit_job'] );
			$post         = get_post( $candidate_id );
			if (
				$post instanceof \WP_Post
				&& 'pdt_job' === $post->post_type
				&& ( (int) $post->post_author === get_current_user_id() || current_user_can( 'edit_others_posts' ) )
			) {
				$edit_id = $post->ID;
				$meta    = Module::get_job_meta( $edit_id );
				$cats    = wp_get_post_terms( $edit_id, 'pdt_job_category', array( 'fields' => 'ids' ) );
				$types   = wp_get_post_terms( $edit_id, 'pdt_job_type', array( 'fields' => 'ids' ) );
				$tags    = wp_get_post_terms( $edit_id, 'pdt_job_tag', array( 'fields' => 'names' ) );
				$logo_id = (int) get_post_thumbnail_id( $edit_id );

				$job_data = array_merge(
					$job_data,
					$meta,
					array(
						'id'          => $edit_id,
						'title'       => $post->post_title,
						'description' => $post->post_content,
						'category'    => ! is_wp_error( $cats ) && ! empty( $cats ) ? (int) $cats[0] : 0,
						'job_type'    => ! is_wp_error( $types ) && ! empty( $types ) ? (int) $types[0] : 0,
						'tags'        => ! is_wp_error( $tags ) && ! empty( $tags ) ? implode( ', ', $tags ) : '',
						'logo_id'     => $logo_id,
						'logo_url'    => $logo_id > 0 ? (string) wp_get_attachment_image_url( $logo_id, 'thumbnail' ) : '',
					)
				);
			}
		}

		$categories = get_terms( array( 'taxonomy' => 'pdt_job_category', 'hide_empty' => false ) );
		$job_types  = get_terms( array( 'taxonomy' => 'pdt_job_type', 'hide_empty' => false ) );

		return Template_Loader::get_template_html(
			'jobs/job-submit-wizard.php',
			array(
				'job_data'   => $job_data,
				'categories' => is_wp_error( $categories ) ? array() : $categories,
				'job_types'  => is_wp_error( $job_types ) ? array() : $job_types,
				'settings'   => $settings,
			)
		);
	}

	/**
	 * Renders [pdt_job_dashboard] employer dashboard with KPI cards and quick actions.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_job_dashboard( array|string $atts = array() ): string {
		if ( ! is_user_logged_in() || ( ! current_user_can( 'edit_others_posts' ) && ! current_user_can( 'manage_options' ) ) ) {
			return sprintf(
				'<div class="pdt-wrap pdt-auth-notice"><p>%s</p></div>',
				esc_html__( 'El panel de gestión de convocatorias es de acceso exclusivo para el equipo administrador de esta web.', 'portal-de-trabajo' )
			);
		}

		$atts = shortcode_atts(
			array(
				'submit_url' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'pdt_job_dashboard'
		);

		$user_id = get_current_user_id();
		$jobs    = get_posts(
			array(
				'post_type'      => 'pdt_job',
				'author'         => $user_id,
				'post_status'    => array( 'publish', 'pending', 'draft', 'expired', 'filled', 'pending_payment' ),
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$job_ids      = array();
		$active_count = 0;
		foreach ( $jobs as $job ) {
			$job_ids[] = $job->ID;
			if ( 'publish' === $job->post_status ) {
				++$active_count;
			}
		}

		$total_views = Analytics::get_total_views_for_jobs( $job_ids );

		// Count new applications across employer's jobs.
		$new_applications = 0;
		if ( ! empty( $job_ids ) ) {
			$apps = get_posts(
				array(
					'post_type'       => 'pdt_application',
					'post_status'     => array( 'pdt_new', 'publish' ),
					'post_parent__in' => $job_ids,
					'posts_per_page'  => -1,
					'fields'          => 'ids',
				)
			);
			$new_applications = count( $apps );
		}

		return Template_Loader::get_template_html(
			'jobs/job-dashboard.php',
			array(
				'jobs'             => $jobs,
				'active_count'     => $active_count,
				'total_views'      => $total_views,
				'new_applications' => $new_applications,
				'submit_url'       => esc_url_raw( (string) $atts['submit_url'] ),
			)
		);
	}
}
