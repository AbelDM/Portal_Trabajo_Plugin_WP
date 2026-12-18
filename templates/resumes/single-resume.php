<?php
/**
 * Overridable template: Single Resume View.
 *
 * Theme override path: your-theme/portal-de-trabajo/resumes/single-resume.php
 *
 * @var \WP_Post             $resume
 * @var string               $content
 * @var array<string, mixed> $meta
 * @var bool                 $can_view_contact
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Jobs\Module as Jobs_Module;

defined( 'ABSPATH' ) || exit;

$photo_url = get_the_post_thumbnail_url( $resume->ID, 'medium' );
$initials  = Jobs_Module::get_company_initials( $resume->post_title );
$skills    = array_filter( array_map( 'trim', explode( ',', (string) ( $meta['skills'] ?? '' ) ) ) );
$dl_url    = ! empty( $meta['cv_file'] )
	? wp_nonce_url( admin_url( 'admin-ajax.php?action=pdt_download_resume_cv&resume_id=' . $resume->ID ), 'pdt_download_resume_cv', 'nonce' )
	: '';
?>
<div class="pdt-wrap pdt-single-resume">
	<header class="pdt-single-job__header">
		<div class="pdt-single-job__identity">
			<div class="pdt-job-card__logo pdt-job-card__logo--lg pdt-avatar--round">
				<?php if ( is_string( $photo_url ) && '' !== $photo_url ) : ?>
					<img src="<?php echo esc_url( $photo_url ); ?>" alt="<?php echo esc_attr( $resume->post_title ); ?>" />
				<?php else : ?>
					<span class="pdt-logo-fallback" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
				<?php endif; ?>
			</div>
			<div>
				<p class="pdt-single-job__company"><?php echo esc_html( (string) ( $meta['candidate_title'] ?? '' ) ); ?></p>
				<?php if ( ! empty( $meta['location'] ) ) : ?>
					<span class="pdt-badge pdt-badge--soft">
						<?php Icons::render( 'map-pin', array( 'size' => 13 ) ); ?>
						<?php echo esc_html( (string) $meta['location'] ); ?>
					</span>
				<?php endif; ?>
			</div>
		</div>
		<div class="pdt-single-job__header-actions">
			<?php do_action( 'pdt_job_card_actions', $resume->ID, 'pdt_resume' ); ?>
		</div>
	</header>

	<div class="pdt-single-job__content">
		<?php echo wp_kses_post( $content ); ?>
	</div>

	<?php if ( ! empty( $skills ) ) : ?>
		<div class="pdt-single-job__tags">
			<span class="pdt-tags-label"><?php esc_html_e( 'Habilidades:', 'portal-de-trabajo' ); ?></span>
			<?php foreach ( $skills as $skill ) : ?>
				<span class="pdt-tag-pill"><?php echo esc_html( $skill ); ?></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $meta['experience'] ) ) : ?>
		<section class="pdt-timeline-section">
			<h3><?php Icons::render( 'briefcase', array( 'size' => 18 ) ); ?> <?php esc_html_e( 'Experiencia laboral', 'portal-de-trabajo' ); ?></h3>
			<div class="pdt-timeline">
				<?php foreach ( $meta['experience'] as $exp ) : ?>
					<div class="pdt-timeline__item">
						<strong><?php echo esc_html( (string) ( $exp['job_title'] ?? '' ) ); ?></strong>
						<span><?php echo esc_html( (string) ( $exp['employer'] ?? '' ) ); ?></span>
						<?php if ( ! empty( $exp['dates'] ) ) : ?>
							<small><?php echo esc_html( (string) $exp['dates'] ); ?></small>
						<?php endif; ?>
						<?php if ( ! empty( $exp['notes'] ) ) : ?>
							<p><?php echo esc_html( (string) $exp['notes'] ); ?></p>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $meta['education'] ) ) : ?>
		<section class="pdt-timeline-section">
			<h3><?php Icons::render( 'graduation-cap', array( 'size' => 18 ) ); ?> <?php esc_html_e( 'Educación', 'portal-de-trabajo' ); ?></h3>
			<div class="pdt-timeline">
				<?php foreach ( $meta['education'] as $edu ) : ?>
					<div class="pdt-timeline__item">
						<strong><?php echo esc_html( (string) ( $edu['qualification'] ?? '' ) ); ?></strong>
						<span><?php echo esc_html( (string) ( $edu['institution'] ?? '' ) ); ?></span>
						<?php if ( ! empty( $edu['dates'] ) ) : ?>
							<small><?php echo esc_html( (string) $edu['dates'] ); ?></small>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="pdt-single-job__apply-box">
		<?php if ( $can_view_contact ) : ?>
			<div class="pdt-contact-box">
				<h4><?php esc_html_e( 'Contacto y descarga de CV', 'portal-de-trabajo' ); ?></h4>
				<div class="pdt-contact-box__items">
					<?php if ( ! empty( $meta['email'] ) ) : ?>
						<a class="pdt-btn pdt-btn--primary" href="mailto:<?php echo esc_attr( (string) $meta['email'] ); ?>">
							<?php Icons::render( 'mail', array( 'size' => 16 ) ); ?>
							<span><?php echo esc_html( (string) $meta['email'] ); ?></span>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $meta['phone'] ) ) : ?>
						<a class="pdt-btn pdt-btn--secondary" href="tel:<?php echo esc_attr( (string) $meta['phone'] ); ?>">
							<?php Icons::render( 'phone', array( 'size' => 16 ) ); ?>
							<span><?php echo esc_html( (string) $meta['phone'] ); ?></span>
						</a>
					<?php endif; ?>
					<?php if ( '' !== $dl_url ) : ?>
						<a class="pdt-btn pdt-btn--secondary" href="<?php echo esc_url( $dl_url ); ?>">
							<?php Icons::render( 'download', array( 'size' => 16 ) ); ?>
							<span><?php esc_html_e( 'Descargar CV (PDF/DOC)', 'portal-de-trabajo' ); ?></span>
						</a>
					<?php endif; ?>
				</div>
			</div>
		<?php else : ?>
			<div class="pdt-alert pdt-alert--info">
				<?php Icons::render( 'lock', array( 'size' => 18 ) ); ?>
				<span><?php esc_html_e( 'Los datos de contacto y la descarga del CV están protegidos por la configuración de privacidad del candidato.', 'portal-de-trabajo' ); ?></span>
			</div>
		<?php endif; ?>
	</section>
</div>
