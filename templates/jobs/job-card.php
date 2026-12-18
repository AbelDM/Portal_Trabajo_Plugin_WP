<?php
/**
 * Overridable template: Job Card.
 *
 * Theme override path: your-theme/portal-de-trabajo/jobs/job-card.php
 *
 * @var \WP_Post             $job
 * @var array<string, mixed> $meta
 * @var string               $view
 * @var bool|null            $is_preview
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Jobs\Module;
use PortalDeTrabajo\Plugin;

defined( 'ABSPATH' ) || exit;

$job_id       = $job->ID;
$company_name = (string) ( $meta['company_name'] ?? '' );
$location     = (string) ( $meta['location'] ?? '' );
$modality     = (string) ( $meta['modality'] ?? 'onsite' );
$featured     = ! empty( $meta['featured'] );
$salary_text  = Module::format_salary( $meta );
$logo_url     = ! empty( $meta['convocatoria_image_id'] )
	? wp_get_attachment_image_url( (int) $meta['convocatoria_image_id'], 'thumbnail' )
	: get_the_post_thumbnail_url( $job_id, 'thumbnail' );
$code         = (string) ( $meta['code'] ?? '' );
$initials     = Module::get_company_initials( $company_name );
$categories   = get_the_terms( $job_id, 'pdt_job_category' );
$job_types    = get_the_terms( $job_id, 'pdt_job_type' );
$permalink    = ! empty( $is_preview ) ? '#' : (string) get_permalink( $job_id );

// Calculate deadline badge (closing soon / closed).
$deadline_badge = '';
$deadline_class = '';
if ( ! empty( $meta['deadline'] ) && Plugin::instance()->is_module_enabled( 'deadline' ) ) {
	$deadline_ts = strtotime( (string) $meta['deadline'] . ' 23:59:59' );
	$now_ts      = current_time( 'timestamp' );
	$soon_days   = max( 1, (int) Plugin::instance()->get_option( 'deadline_closing_soon_days', 5 ) );

	if ( false !== $deadline_ts ) {
		$days_left = (int) ceil( ( $deadline_ts - $now_ts ) / DAY_IN_SECONDS );
		if ( $days_left < 0 ) {
			$deadline_badge = __( 'Cerrada', 'portal-de-trabajo' );
			$deadline_class = 'pdt-badge--danger';
		} elseif ( $days_left <= $soon_days ) {
			$deadline_badge = 0 === $days_left
				? __( 'Cierra hoy', 'portal-de-trabajo' )
				: sprintf(
					/* translators: %d: Days remaining. */
					_n( 'Cierra en %d día', 'Cierra en %d días', $days_left, 'portal-de-trabajo' ),
					$days_left
				);
			$deadline_class = 'pdt-badge--warning';
		}
	}
}
?>
<article class="pdt-job-card <?php echo $featured ? 'is-featured' : ''; ?> <?php echo 'filled' === $job->post_status ? 'is-filled' : ''; ?>" data-job-id="<?php echo esc_attr( (string) $job_id ); ?>">
	<div class="pdt-job-card__logo">
		<?php if ( is_string( $logo_url ) && '' !== $logo_url ) : ?>
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $company_name ); ?>" loading="lazy" />
		<?php else : ?>
			<span class="pdt-logo-fallback" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
		<?php endif; ?>
	</div>

	<div class="pdt-job-card__body">
		<div class="pdt-job-card__top">
			<div class="pdt-job-card__titles">
				<h3 class="pdt-job-card__title">
					<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( get_the_title( $job ) ); ?></a>
				</h3>
				<?php if ( '' !== $code || '' !== $company_name ) : ?>
					<span class="pdt-job-card__company">
						<?php Icons::render( 'building', array( 'size' => 14 ) ); ?>
						<?php echo esc_html( '' !== $code ? $code . ' · ' . $company_name : $company_name ); ?>
					</span>
				<?php endif; ?>
			</div>

			<div class="pdt-job-card__top-badges">
				<?php if ( $featured ) : ?>
					<span class="pdt-badge pdt-badge--featured">
						<?php Icons::render( 'sparkles', array( 'size' => 12 ) ); ?>
						<?php esc_html_e( 'Destacado', 'portal-de-trabajo' ); ?>
					</span>
				<?php endif; ?>

				<?php if ( '' !== $deadline_badge ) : ?>
					<span class="pdt-badge <?php echo esc_attr( $deadline_class ); ?>">
						<?php Icons::render( 'clock', array( 'size' => 12 ) ); ?>
						<?php echo esc_html( $deadline_badge ); ?>
					</span>
				<?php endif; ?>

				<?php if ( 'filled' === $job->post_status ) : ?>
					<span class="pdt-badge pdt-badge--muted"><?php esc_html_e( 'Cubierta', 'portal-de-trabajo' ); ?></span>
				<?php endif; ?>
			</div>
		</div>

		<div class="pdt-job-card__meta">
			<?php if ( '' !== $location ) : ?>
				<span class="pdt-meta-item">
					<?php Icons::render( 'map-pin', array( 'size' => 14 ) ); ?>
					<?php echo esc_html( $location ); ?>
				</span>
			<?php endif; ?>

			<span class="pdt-badge pdt-badge--modality pdt-badge--<?php echo esc_attr( $modality ); ?>">
				<?php echo esc_html( Module::get_modality_label( $modality ) ); ?>
			</span>

			<?php if ( ! is_wp_error( $job_types ) && ! empty( $job_types ) ) : ?>
				<?php foreach ( array_slice( $job_types, 0, 2 ) as $term ) : ?>
					<span class="pdt-badge pdt-badge--soft"><?php echo esc_html( $term->name ); ?></span>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) : ?>
				<span class="pdt-badge pdt-badge--category"><?php echo esc_html( $categories[0]->name ); ?></span>
			<?php endif; ?>

			<?php if ( '' !== $salary_text ) : ?>
				<span class="pdt-meta-item pdt-meta-item--salary">
					<?php Icons::render( 'dollar', array( 'size' => 14 ) ); ?>
					<?php echo esc_html( $salary_text ); ?>
				</span>
			<?php endif; ?>
		</div>
	</div>

	<div class="pdt-job-card__actions">
		<span class="pdt-job-card__date">
			<?php
			printf(
				/* translators: %s: Human time difference. */
				esc_html__( 'Hace %s', 'portal-de-trabajo' ),
				esc_html( human_time_diff( (int) get_post_time( 'U', true, $job ), current_time( 'timestamp', true ) ) )
			);
			?>
		</span>

		<?php if ( empty( $is_preview ) ) : ?>
			<div class="pdt-job-card__btns">
				<?php
				/**
				 * Hook for Bookmarks button and extra card actions.
				 *
				 * @param int    $job_id    Job post ID.
				 * @param string $post_type Post type slug.
				 */
				do_action( 'pdt_job_card_actions', $job_id, 'pdt_job' );
				?>
				<a href="<?php echo esc_url( $permalink ); ?>" class="pdt-btn pdt-btn--ghost pdt-btn--sm">
					<?php esc_html_e( 'Ver convocatoria', 'portal-de-trabajo' ); ?>
					<?php Icons::render( 'arrow-right', array( 'size' => 14 ) ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</article>
