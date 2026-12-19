<?php
/**
 * Overridable template: Convocatoria Card.
 *
 * Clearly shows: Open/Closed status, publication date, Presencial/Virtual/Híbrido,
 * Job Type, Category, and quick action to view details.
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

defined( 'ABSPATH' ) || exit;

$job_id       = $job->ID;
$company_name = (string) ( $meta['company_name'] ?? get_bloginfo( 'name' ) );
$position     = (string) ( $meta['position_name'] ?? '' );
$code         = (string) ( $meta['code'] ?? '' );
$location     = (string) ( $meta['location'] ?? '' );
$modality     = (string) ( $meta['modality'] ?? 'onsite' );
$featured     = ! empty( $meta['featured'] );
$is_open      = Module::is_convocatoria_open( $job );
$logo_url     = '';
if ( ! empty( $meta['convocante_logo_id'] ) ) {
	$logo_url = (string) wp_get_attachment_image_url( (int) $meta['convocante_logo_id'], 'medium' );
} elseif ( ! empty( $meta['convocatoria_image_id'] ) ) {
	$logo_url = (string) wp_get_attachment_image_url( (int) $meta['convocatoria_image_id'], 'medium' );
} else {
	$logo_url = (string) get_the_post_thumbnail_url( $job_id, 'medium' );
}
$initials     = Module::get_company_initials( $company_name );
$categories   = get_the_terms( $job_id, 'pdt_job_category' );
$job_types    = get_the_terms( $job_id, 'pdt_job_type' );
$permalink    = ! empty( $is_preview ) ? '#' : (string) get_permalink( $job_id );
?>
<article class="pdt-job-card <?php echo $featured ? 'is-featured' : ''; ?> <?php echo ! $is_open ? 'is-expired' : ''; ?>" data-job-id="<?php echo esc_attr( (string) $job_id ); ?>">
	<div class="pdt-convocante-logo-box pdt-convocante-logo-box--list">
		<?php if ( is_string( $logo_url ) && '' !== $logo_url ) : ?>
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_the_title( $job ) ); ?>" loading="lazy" />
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
				<span class="pdt-job-card__company">
					<?php Icons::render( 'building', array( 'size' => 14 ) ); ?>
					<?php
					$sub_parts = array_filter( array( $position, $company_name ) );
					echo esc_html( implode( ' · ', array_unique( $sub_parts ) ) );
					?>
				</span>
			</div>

			<div class="pdt-job-card__top-badges">
				<span class="pdt-badge <?php echo $is_open ? 'pdt-badge--success' : 'pdt-badge--expired'; ?>">
					<?php Icons::render( $is_open ? 'check-circle' : 'x-circle', array( 'size' => 12 ) ); ?>
					<?php echo $is_open ? esc_html__( 'Solicitud Abierta', 'portal-de-trabajo' ) : esc_html__( 'Convocatoria Vencida', 'portal-de-trabajo' ); ?>
				</span>

				<?php if ( $featured ) : ?>
					<span class="pdt-badge pdt-badge--featured">
						<?php Icons::render( 'sparkles', array( 'size' => 12 ) ); ?>
						<?php esc_html_e( 'Destacada', 'portal-de-trabajo' ); ?>
					</span>
				<?php endif; ?>
			</div>
		</div>

		<div class="pdt-job-card__meta">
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

			<?php if ( '' !== $location ) : ?>
				<span class="pdt-meta-item">
					<?php Icons::render( 'map-pin', array( 'size' => 14 ) ); ?>
					<?php echo esc_html( $location ); ?>
				</span>
			<?php endif; ?>

			<?php if ( ! empty( $meta['deadline'] ) ) : ?>
				<span class="pdt-meta-item">
					<?php Icons::render( 'calendar', array( 'size' => 14 ) ); ?>
					<?php echo esc_html( sprintf( __( 'Cierre: %s', 'portal-de-trabajo' ), date_i18n( get_option( 'date_format' ), strtotime( (string) $meta['deadline'] ) ?: time() ) ) ); ?>
				</span>
			<?php endif; ?>
		</div>
	</div>

	<div class="pdt-job-card__actions">
		<span class="pdt-job-card__date">
			<?php
			printf(
				/* translators: 1: Publication date, 2: Human time diff. */
				esc_html__( 'Publicado el %1$s', 'portal-de-trabajo' ),
				esc_html( get_the_date( '', $job ) )
			);
			?>
		</span>

		<?php if ( empty( $is_preview ) ) : ?>
			<div class="pdt-job-card__btns">
				<?php do_action( 'pdt_job_card_actions', $job_id, 'pdt_job' ); ?>
				<a href="<?php echo esc_url( $permalink ); ?>" class="pdt-btn pdt-btn--primary pdt-btn--sm">
					<span><?php esc_html_e( 'Ver convocatoria', 'portal-de-trabajo' ); ?></span>
					<?php Icons::render( 'arrow-right', array( 'size' => 14 ) ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</article>
