<?php
/**
 * Overridable template: Single Job View.
 *
 * Theme override path: your-theme/portal-de-trabajo/jobs/single-job.php
 *
 * @var \WP_Post             $job
 * @var string               $content
 * @var array<string, mixed> $meta
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Jobs\Analytics;
use PortalDeTrabajo\Modules\Jobs\Module;

defined( 'ABSPATH' ) || exit;

$job_id       = $job->ID;
$company_name = (string) ( $meta['company_name'] ?? '' );
$company_web  = (string) ( $meta['company_website'] ?? '' );
$location     = (string) ( $meta['location'] ?? '' );
$modality     = (string) ( $meta['modality'] ?? 'onsite' );
$salary_text  = Module::format_salary( $meta );
$logo_url     = get_the_post_thumbnail_url( $job_id, 'medium' );
$initials     = Module::get_company_initials( $company_name );
$views        = Analytics::get_job_views( $job_id );
$tags         = get_the_terms( $job_id, 'pdt_job_tag' );
$types        = get_the_terms( $job_id, 'pdt_job_type' );
?>
<div class="pdt-wrap pdt-single-job">
	<header class="pdt-single-job__header">
		<div class="pdt-single-job__identity">
			<div class="pdt-job-card__logo pdt-job-card__logo--lg">
				<?php if ( is_string( $logo_url ) && '' !== $logo_url ) : ?>
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $company_name ); ?>" />
				<?php else : ?>
					<span class="pdt-logo-fallback" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
				<?php endif; ?>
			</div>

			<div>
				<?php if ( '' !== $company_name ) : ?>
					<div class="pdt-single-job__company">
						<?php if ( '' !== $company_web ) : ?>
							<a href="<?php echo esc_url( $company_web ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo esc_html( $company_name ); ?>
								<?php Icons::render( 'external-link', array( 'size' => 14 ) ); ?>
							</a>
						<?php else : ?>
							<span><?php echo esc_html( $company_name ); ?></span>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="pdt-single-job__chips">
					<?php if ( '' !== $location ) : ?>
						<span class="pdt-badge pdt-badge--soft">
							<?php Icons::render( 'map-pin', array( 'size' => 13 ) ); ?>
							<?php echo esc_html( $location ); ?>
						</span>
					<?php endif; ?>

					<span class="pdt-badge pdt-badge--modality pdt-badge--<?php echo esc_attr( $modality ); ?>">
						<?php echo esc_html( Module::get_modality_label( $modality ) ); ?>
					</span>

					<?php if ( ! is_wp_error( $types ) && ! empty( $types ) ) : ?>
						<?php foreach ( $types as $term ) : ?>
							<span class="pdt-badge pdt-badge--category"><?php echo esc_html( $term->name ); ?></span>
						<?php endforeach; ?>
					<?php endif; ?>

					<?php if ( '' !== $salary_text ) : ?>
						<span class="pdt-badge pdt-badge--success">
							<?php Icons::render( 'dollar', array( 'size' => 13 ) ); ?>
							<?php echo esc_html( $salary_text ); ?>
						</span>
					<?php endif; ?>

					<span class="pdt-badge pdt-badge--muted">
						<?php Icons::render( 'eye', array( 'size' => 13 ) ); ?>
						<?php
						printf(
							/* translators: %d: Number of views. */
							esc_html( _n( '%d vista', '%d vistas', $views, 'portal-de-trabajo' ) ),
							esc_html( (string) $views )
						);
						?>
					</span>
				</div>
			</div>
		</div>

		<div class="pdt-single-job__header-actions">
			<?php do_action( 'pdt_job_card_actions', $job_id, 'pdt_job' ); ?>
			<button type="button" class="pdt-icon-btn" data-pdt-copy-link="<?php echo esc_url( (string) get_permalink( $job_id ) ); ?>" title="<?php esc_attr_e( 'Copiar enlace', 'portal-de-trabajo' ); ?>">
				<?php Icons::render( 'share', array( 'size' => 16 ) ); ?>
			</button>
		</div>
	</header>

	<?php if ( 'filled' === $job->post_status ) : ?>
		<div class="pdt-alert pdt-alert--info">
			<?php Icons::render( 'info', array( 'size' => 18 ) ); ?>
			<span><?php esc_html_e( 'Esta vacante ya ha sido cubierta y no admite nuevas postulaciones.', 'portal-de-trabajo' ); ?></span>
		</div>
	<?php endif; ?>

	<div class="pdt-single-job__content">
		<?php echo wp_kses_post( $content ); ?>
	</div>

	<?php if ( ! is_wp_error( $tags ) && ! empty( $tags ) ) : ?>
		<div class="pdt-single-job__tags">
			<span class="pdt-tags-label"><?php esc_html_e( 'Habilidades / Tecnologías:', 'portal-de-trabajo' ); ?></span>
			<?php foreach ( $tags as $tag ) : ?>
				<span class="pdt-tag-pill"><?php echo esc_html( $tag->name ); ?></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<section class="pdt-single-job__apply-box" id="pdt-apply">
		<?php
		/**
		 * Hook for internal Applications module (Phase 3) and Deadline checks (Phase 4).
		 *
		 * @param \WP_Post             $job  Job post object.
		 * @param array<string, mixed> $meta Normalized job metadata.
		 */
		if ( has_action( 'pdt_single_job_application_section' ) ) {
			do_action( 'pdt_single_job_application_section', $job, $meta );
		} elseif ( 'filled' !== $job->post_status && ! empty( $meta['application_contact'] ) ) {
			$contact = (string) $meta['application_contact'];
			if ( is_email( $contact ) ) {
				printf(
					'<a class="pdt-btn pdt-btn--primary pdt-btn--lg" href="mailto:%1$s?subject=%2$s">%3$s</a>',
					esc_attr( $contact ),
					rawurlencode( sprintf( __( 'Postulación: %s', 'portal-de-trabajo' ), get_the_title( $job ) ) ),
					esc_html__( 'Postular por correo electrónico', 'portal-de-trabajo' )
				);
			} else {
				printf(
					'<a class="pdt-btn pdt-btn--primary pdt-btn--lg" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
					esc_url( $contact ),
					esc_html__( 'Postular en sitio externo', 'portal-de-trabajo' )
				);
			}
		}
		?>
	</section>
</div>
