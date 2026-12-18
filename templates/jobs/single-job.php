<?php
/**
 * Overridable template: Single Convocatoria View (Enhanced 2-Column Editorial Layout + Attached Image).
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
use PortalDeTrabajo\Modules\Deadline\Module as Deadline_Module;
use PortalDeTrabajo\Modules\Jobs\Analytics;
use PortalDeTrabajo\Modules\Jobs\Module;
use PortalDeTrabajo\Plugin;

defined( 'ABSPATH' ) || exit;

$job_id       = $job->ID;
$area_name    = (string) ( $meta['company_name'] ?? get_bloginfo( 'name' ) );
$code         = (string) ( $meta['code'] ?? '' );
$location     = (string) ( $meta['location'] ?? '' );
$modality     = (string) ( $meta['modality'] ?? 'onsite' );
$salary_text  = Module::format_salary( $meta );
$views        = Analytics::get_job_views( $job_id );
$tags         = get_the_terms( $job_id, 'pdt_job_tag' );
$types        = get_the_terms( $job_id, 'pdt_job_type' );
$categories   = get_the_terms( $job_id, 'pdt_job_category' );

// Attached convocatoria image (metabox image takes priority, fallback to featured image).
$attached_img_id  = (int) ( $meta['convocatoria_image_id'] ?? 0 );
$banner_id        = $attached_img_id > 0 ? $attached_img_id : (int) get_post_thumbnail_id( $job_id );
$banner_url       = $banner_id > 0 ? (string) wp_get_attachment_image_url( $banner_id, 'large' ) : '';
$banner_full_url  = $banner_id > 0 ? (string) wp_get_attachment_image_url( $banner_id, 'full' ) : '';
$banner_alt       = $banner_id > 0 ? (string) ( get_post_meta( $banner_id, '_wp_attachment_image_alt', true ) ?: get_the_title( $job ) ) : '';

$deadline_info = class_exists( Deadline_Module::class ) && Plugin::instance()->is_module_enabled( 'deadline' )
	? Deadline_Module::get_deadline_status( $job_id )
	: array( 'has_deadline' => false, 'is_expired' => false, 'is_soon' => false, 'label' => '', 'date' => '' );

$color_scheme = (string) Plugin::instance()->get_option( 'color_scheme', 'light' );
$scheme_class = 'dark' === $color_scheme ? 'pdt-theme-dark' : ( 'auto' === $color_scheme ? 'pdt-theme-auto' : 'pdt-theme-light' );
?>
<div class="pdt-wrap pdt-single-job <?php echo esc_attr( $scheme_class ); ?>">
	<!-- Top Back & Share Bar -->
	<div class="pdt-single-topbar">
		<a href="<?php echo esc_url( (string) get_post_type_archive_link( 'pdt_job' ) ); ?>" class="pdt-back-link">
			<?php Icons::render( 'arrow-left', array( 'size' => 16 ) ); ?>
			<span><?php esc_html_e( 'Volver a convocatorias', 'portal-de-trabajo' ); ?></span>
		</a>
		<div class="pdt-single-job__header-actions">
			<?php do_action( 'pdt_job_card_actions', $job_id, 'pdt_job' ); ?>
			<button type="button" class="pdt-icon-btn" data-pdt-copy-link="<?php echo esc_url( (string) get_permalink( $job_id ) ); ?>" title="<?php esc_attr_e( 'Copiar enlace', 'portal-de-trabajo' ); ?>">
				<?php Icons::render( 'share', array( 'size' => 16 ) ); ?>
			</button>
		</div>
	</div>

	<!-- Hero Header Card -->
	<header class="pdt-single-hero">
		<div class="pdt-single-hero__badges">
			<?php if ( '' !== $code ) : ?>
				<span class="pdt-badge pdt-badge--category"><?php echo esc_html( $code ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $meta['featured'] ) ) : ?>
				<span class="pdt-badge pdt-badge--featured">
					<?php Icons::render( 'sparkles', array( 'size' => 12 ) ); ?>
					<?php esc_html_e( 'Destacada', 'portal-de-trabajo' ); ?>
				</span>
			<?php endif; ?>
			<span class="pdt-badge pdt-badge--modality pdt-badge--<?php echo esc_attr( $modality ); ?>">
				<?php echo esc_html( Module::get_modality_label( $modality ) ); ?>
			</span>
			<?php if ( 'filled' === $job->post_status ) : ?>
				<span class="pdt-badge pdt-badge--muted"><?php esc_html_e( 'Convocatoria cerrada', 'portal-de-trabajo' ); ?></span>
			<?php elseif ( ! empty( $deadline_info['has_deadline'] ) ) : ?>
				<span class="pdt-badge <?php echo ! empty( $deadline_info['is_expired'] ) ? 'pdt-badge--danger' : ( ! empty( $deadline_info['is_soon'] ) ? 'pdt-badge--warning' : 'pdt-badge--soft' ); ?>">
					<?php Icons::render( 'clock', array( 'size' => 12 ) ); ?>
					<?php echo esc_html( (string) $deadline_info['label'] ); ?>
				</span>
			<?php endif; ?>
		</div>

		<div class="pdt-single-hero__meta">
			<?php if ( '' !== $area_name ) : ?>
				<span class="pdt-meta-item">
					<?php Icons::render( 'building', array( 'size' => 15 ) ); ?>
					<strong><?php echo esc_html( $area_name ); ?></strong>
				</span>
			<?php endif; ?>
			<?php if ( '' !== $location ) : ?>
				<span class="pdt-meta-item">
					<?php Icons::render( 'map-pin', array( 'size' => 15 ) ); ?>
					<?php echo esc_html( $location ); ?>
				</span>
			<?php endif; ?>
			<span class="pdt-meta-item">
				<?php Icons::render( 'calendar', array( 'size' => 15 ) ); ?>
				<?php echo esc_html( sprintf( __( 'Publicado el %s', 'portal-de-trabajo' ), get_the_date( '', $job ) ) ); ?>
			</span>
			<span class="pdt-meta-item">
				<?php Icons::render( 'eye', array( 'size' => 15 ) ); ?>
				<?php
				printf(
					/* translators: %d: Number of views. */
					esc_html( _n( '%d vista', '%d vistas', $views, 'portal-de-trabajo' ) ),
					esc_html( (string) $views )
				);
				?>
			</span>
		</div>
	</header>

	<?php if ( 'filled' === $job->post_status ) : ?>
		<div class="pdt-alert pdt-alert--info">
			<?php Icons::render( 'info', array( 'size' => 18 ) ); ?>
			<span><?php esc_html_e( 'Esta convocatoria ya fue cubierta y no admite nuevas postulaciones.', 'portal-de-trabajo' ); ?></span>
		</div>
	<?php endif; ?>

	<!-- 2-Column Content & Sticky Sidebar -->
	<div class="pdt-single-layout">
		<div class="pdt-single-main">
			<?php if ( '' !== $banner_url ) : ?>
				<figure class="pdt-single-banner">
					<a href="<?php echo esc_url( $banner_full_url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'Abrir imagen completa', 'portal-de-trabajo' ); ?>">
						<img src="<?php echo esc_url( $banner_url ); ?>" alt="<?php echo esc_attr( $banner_alt ); ?>" />
					</a>
				</figure>
			<?php endif; ?>

			<div class="pdt-card-surface pdt-single-job__content">
				<?php echo wp_kses_post( $content ); ?>

				<?php if ( ! is_wp_error( $tags ) && ! empty( $tags ) ) : ?>
					<div class="pdt-single-job__tags">
						<span class="pdt-tags-label"><?php esc_html_e( 'Requisitos / Habilidades:', 'portal-de-trabajo' ); ?></span>
						<?php foreach ( $tags as $tag ) : ?>
							<span class="pdt-tag-pill"><?php echo esc_html( $tag->name ); ?></span>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php
			$documents = is_array( $meta['documents'] ?? null ) ? $meta['documents'] : array();
			if ( ! empty( $documents ) ) :
				?>
				<section class="pdt-card-surface pdt-docs-card">
					<h3 class="pdt-docs-card__title">
						<?php Icons::render( 'file-text', array( 'size' => 18 ) ); ?>
						<span><?php esc_html_e( 'Documentos de la convocatoria (TDR, Bases y Anexos)', 'portal-de-trabajo' ); ?></span>
					</h3>
					<div class="pdt-docs-list">
						<?php foreach ( $documents as $doc ) : ?>
							<?php
							$doc_url   = esc_url( (string) ( $doc['url'] ?? '' ) );
							$doc_title = (string) ( $doc['title'] ?? __( 'Documento adjunto', 'portal-de-trabajo' ) );
							if ( '' === $doc_url ) {
								continue;
							}
							?>
							<div class="pdt-doc-item">
								<div class="pdt-doc-item__info">
									<span class="pdt-doc-item__icon"><?php Icons::render( 'file-text', array( 'size' => 18 ) ); ?></span>
									<strong><?php echo esc_html( $doc_title ); ?></strong>
								</div>
								<a href="<?php echo $doc_url; ?>" target="_blank" rel="noopener noreferrer" class="pdt-btn pdt-btn--secondary pdt-btn--sm">
									<?php Icons::render( 'download', array( 'size' => 14 ) ); ?>
									<span><?php esc_html_e( 'Descargar', 'portal-de-trabajo' ); ?></span>
								</a>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>
		</div>

		<aside class="pdt-single-sidebar">
			<div class="pdt-card-surface pdt-summary-card">
				<h3 class="pdt-summary-card__title"><?php esc_html_e( 'Resumen de la convocatoria', 'portal-de-trabajo' ); ?></h3>
				<dl class="pdt-summary-list">
					<?php if ( '' !== $code ) : ?>
						<div class="pdt-summary-row">
							<dt><?php esc_html_e( 'Código', 'portal-de-trabajo' ); ?></dt>
							<dd><strong><?php echo esc_html( $code ); ?></strong></dd>
						</div>
					<?php endif; ?>
					<?php if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) : ?>
						<div class="pdt-summary-row">
							<dt><?php esc_html_e( 'Área', 'portal-de-trabajo' ); ?></dt>
							<dd><?php echo esc_html( $categories[0]->name ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( ! is_wp_error( $types ) && ! empty( $types ) ) : ?>
						<div class="pdt-summary-row">
							<dt><?php esc_html_e( 'Contrato', 'portal-de-trabajo' ); ?></dt>
							<dd><?php echo esc_html( $types[0]->name ); ?></dd>
						</div>
					<?php endif; ?>
					<div class="pdt-summary-row">
						<dt><?php esc_html_e( 'Modalidad', 'portal-de-trabajo' ); ?></dt>
						<dd><?php echo esc_html( Module::get_modality_label( $modality ) ); ?></dd>
					</div>
					<?php if ( '' !== $location ) : ?>
						<div class="pdt-summary-row">
							<dt><?php esc_html_e( 'Sede', 'portal-de-trabajo' ); ?></dt>
							<dd><?php echo esc_html( $location ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( '' !== $salary_text ) : ?>
						<div class="pdt-summary-row">
							<dt><?php esc_html_e( 'Remuneración', 'portal-de-trabajo' ); ?></dt>
							<dd class="pdt-meta-item--salary"><?php echo esc_html( $salary_text ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $deadline_info['date'] ) ) : ?>
						<div class="pdt-summary-row">
							<dt><?php esc_html_e( 'Cierre', 'portal-de-trabajo' ); ?></dt>
							<dd><?php echo esc_html( (string) $deadline_info['date'] ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>

				<div class="pdt-summary-card__cta" id="pdt-apply">
					<?php
					if ( has_action( 'pdt_single_job_application_section' ) ) {
						do_action( 'pdt_single_job_application_section', $job, $meta );
					} elseif ( 'filled' !== $job->post_status && ! empty( $meta['application_contact'] ) ) {
						$contact = (string) $meta['application_contact'];
						if ( is_email( $contact ) ) {
							printf(
								'<a class="pdt-btn pdt-btn--primary pdt-btn--lg pdt-btn--full" href="mailto:%1$s?subject=%2$s">%3$s</a>',
								esc_attr( $contact ),
								rawurlencode( sprintf( __( 'Postulación: %s', 'portal-de-trabajo' ), get_the_title( $job ) ) ),
								esc_html__( 'Postular por correo', 'portal-de-trabajo' )
							);
						} else {
							printf(
								'<a class="pdt-btn pdt-btn--primary pdt-btn--lg pdt-btn--full" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
								esc_url( $contact ),
								esc_html__( 'Postular ahora', 'portal-de-trabajo' )
							);
						}
					}
					?>
				</div>
			</div>
		</aside>
	</div>
</div>
