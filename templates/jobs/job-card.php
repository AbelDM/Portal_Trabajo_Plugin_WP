<?php
/**
 * Overridable template: Convocatoria Card.
 *
 * - Prominent Job Type badge
 * - "Destacada" badge in the top-right corner
 * - View counter (eye icon + count)
 * - Uppercase "VER CONVOCATORIA" button
 * - Proportional adaptive logo (no bookmarks button)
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
use PortalDeTrabajo\Modules\Jobs\Analytics;
use PortalDeTrabajo\Modules\Jobs\Module;
use PortalDeTrabajo\Plugin;

defined( 'ABSPATH' ) || exit;

$job_id             = $job->ID;
$company_name       = (string) ( $meta['company_name'] ?? get_bloginfo( 'name' ) );
$position           = (string) ( $meta['position_name'] ?? '' );
$location           = (string) ( $meta['location'] ?? '' );
$vacancies          = trim( (string) ( $meta['vacancies'] ?? '' ) );
$modality           = (string) ( $meta['modality'] ?? 'onsite' );
$featured           = ! empty( $meta['featured'] );
$is_open            = Module::is_convocatoria_open( $job );
$views              = Analytics::get_job_views( $job_id );
$show_vacancies     = (bool) Plugin::instance()->get_option( 'show_vacancies', true );
$view_more_btn_text = trim( (string) Plugin::instance()->get_option( 'view_more_btn_text', 'VER MÁS' ) );
if ( '' === $view_more_btn_text ) {
	$view_more_btn_text = __( 'VER MÁS', 'portal-de-trabajo' );
}

$logo_url = '';
if ( ! empty( $meta['convocante_logo_id'] ) ) {
	$logo_url = (string) wp_get_attachment_image_url( (int) $meta['convocante_logo_id'], 'medium' );
} elseif ( ! empty( $meta['convocatoria_image_id'] ) ) {
	$logo_url = (string) wp_get_attachment_image_url( (int) $meta['convocatoria_image_id'], 'medium' );
} else {
	$logo_url = (string) get_the_post_thumbnail_url( $job_id, 'medium' );
}

$initials   = Module::get_company_initials( $company_name );
$categories = get_the_terms( $job_id, 'pdt_job_category' );
$job_types  = get_the_terms( $job_id, 'pdt_job_type' );
$permalink  = ! empty( $is_preview ) ? '#' : (string) get_permalink( $job_id );
?>
<article class="pdt-job-card <?php echo $featured ? 'is-featured' : ''; ?> <?php echo ! $is_open ? 'is-expired' : ''; ?>" data-job-id="<?php echo esc_attr( (string) $job_id ); ?>">
	<?php if ( $featured ) : ?>
		<span class="pdt-badge pdt-badge--featured pdt-badge--featured-corner">
			<?php Icons::render( 'flame', array( 'size' => 12 ) ); ?>
			<?php esc_html_e( 'Se requiere urgente', 'portal-de-trabajo' ); ?>
		</span>
	<?php endif; ?>

	<div class="pdt-convocante-logo-box pdt-convocante-logo-box--list">
		<?php if ( '' !== $logo_url ) : ?>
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
		</div>

		<div class="pdt-job-card__meta">
			<?php if ( ! is_wp_error( $job_types ) && ! empty( $job_types ) ) : ?>
				<?php foreach ( array_slice( $job_types, 0, 2 ) as $term ) : ?>
					<span class="pdt-badge pdt-badge--job-type"><?php echo esc_html( $term->name ); ?></span>
				<?php endforeach; ?>
			<?php endif; ?>

			<span class="pdt-badge <?php echo $is_open ? 'pdt-badge--success' : 'pdt-badge--expired'; ?>">
				<?php Icons::render( $is_open ? 'check-circle' : 'x-circle', array( 'size' => 12 ) ); ?>
				<?php echo $is_open ? esc_html__( 'Convocatoria Abierta', 'portal-de-trabajo' ) : esc_html__( 'Convocatoria Vencida', 'portal-de-trabajo' ); ?>
			</span>

			<span class="pdt-badge pdt-badge--modality pdt-badge--<?php echo esc_attr( $modality ); ?>">
				<?php echo esc_html( Module::get_modality_label( $modality ) ); ?>
			</span>

			<?php if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) : ?>
				<span class="pdt-badge pdt-badge--category"><?php echo esc_html( $categories[0]->name ); ?></span>
			<?php endif; ?>

			<?php if ( '' !== $location ) : ?>
				<span class="pdt-meta-item">
					<?php Icons::render( 'map-pin', array( 'size' => 14 ) ); ?>
					<?php echo esc_html( $location ); ?>
				</span>
			<?php endif; ?>

			<?php if ( $show_vacancies && '' !== $vacancies ) : ?>
				<span class="pdt-meta-item">
					<?php Icons::render( 'users', array( 'size' => 14 ) ); ?>
					<?php
					echo esc_html(
						is_numeric( $vacancies )
							/* translators: %s: Number of vacancies. */
							? sprintf( _n( '%s vacante', '%s vacantes', (int) $vacancies, 'portal-de-trabajo' ), $vacancies )
							: $vacancies
					);
					?>
				</span>
			<?php endif; ?>

			<?php if ( ! empty( $meta['deadline'] ) ) : ?>
				<span class="pdt-badge pdt-badge--deadline <?php echo ! $is_open ? 'is-expired' : ''; ?>">
					<?php Icons::render( 'calendar', array( 'size' => 13 ) ); ?>
					<?php
					$dl_label = date_i18n( get_option( 'date_format' ), strtotime( (string) $meta['deadline'] ) ?: time() );
					if ( ! empty( $meta['deadline_time'] ) ) {
						$dl_label .= ' ' . (string) $meta['deadline_time'];
					}
					echo esc_html( sprintf( __( 'Cierre: %s', 'portal-de-trabajo' ), $dl_label ) );
					?>
				</span>
			<?php endif; ?>
		</div>
	</div>

	<div class="pdt-job-card__actions">
		<div class="pdt-card-stats-row">
			<span class="pdt-job-card__date">
				<?php
				printf(
					/* translators: %s: Publication date. */
					esc_html__( 'Publicado el %s', 'portal-de-trabajo' ),
					esc_html( get_the_date( '', $job ) )
				);
				?>
			</span>
			<span class="pdt-views-pill" title="<?php esc_attr_e( 'Veces vista', 'portal-de-trabajo' ); ?>">
				<?php Icons::render( 'eye', array( 'size' => 14 ) ); ?>
				<span><?php echo esc_html( number_format_i18n( $views ) ); ?></span>
			</span>
		</div>

		<?php if ( empty( $is_preview ) ) : ?>
			<div class="pdt-job-card__btns">
				<a href="<?php echo esc_url( $permalink ); ?>" class="pdt-btn pdt-btn--primary pdt-btn--sm pdt-btn--view-more">
					<span><?php echo esc_html( $view_more_btn_text ); ?></span>
					<?php Icons::render( 'arrow-right', array( 'size' => 14 ) ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</article>
