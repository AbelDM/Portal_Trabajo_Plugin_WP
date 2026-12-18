<?php
/**
 * Overridable template: Single Convocatoria View — LinkedIn Jobs Inspired Layout.
 *
 * - Clean LinkedIn-style top header with Convocante logo, title, tags, modality, open/expired badge, publication date
 * - Optional attached convocatoria image
 * - Unified scannable "Acerca de la convocatoria" body with hairline dividers
 * - Single deadline displayed ONLY inside the "Postulación y enlaces" sidebar
 * - Supports 2 application modes: internal web form, email/subject info only, or both
 * - Bottom "Acerca del convocante" card with uploaded logo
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
use PortalDeTrabajo\Modules\Jobs\Module;
use PortalDeTrabajo\Plugin;

defined( 'ABSPATH' ) || exit;

$job_id       = $job->ID;
$permalink    = (string) get_permalink( $job_id );
$title        = get_the_title( $job );
$is_open      = Module::is_convocatoria_open( $job );
$modality     = (string) ( $meta['modality'] ?? 'onsite' );
$code         = (string) ( $meta['code'] ?? '' );
$position     = (string) ( $meta['position_name'] ?? '' );
$location     = (string) ( $meta['location'] ?? '' );
$duration     = (string) ( $meta['duration'] ?? '' );
$deadline_raw = (string) ( $meta['deadline'] ?? '' );
$deadline_fmt = '' !== $deadline_raw && strtotime( $deadline_raw ) ? date_i18n( get_option( 'date_format' ), (int) strtotime( $deadline_raw ) ) : '';
$salary_text  = Module::format_salary( $meta );

$tags       = get_the_terms( $job_id, 'pdt_job_tag' );
$types      = get_the_terms( $job_id, 'pdt_job_type' );
$categories = get_the_terms( $job_id, 'pdt_job_category' );

// Optional convocatoria image (metabox image or featured image).
$attached_img_id = (int) ( $meta['convocatoria_image_id'] ?? 0 );
$banner_id       = $attached_img_id > 0 ? $attached_img_id : (int) get_post_thumbnail_id( $job_id );
$banner_url      = $banner_id > 0 ? (string) wp_get_attachment_image_url( $banner_id, 'large' ) : '';
$banner_full_url = $banner_id > 0 ? (string) wp_get_attachment_image_url( $banner_id, 'full' ) : '';

// Convocante logo.
$conv_logo_id  = (int) ( $meta['convocante_logo_id'] ?? 0 );
$conv_logo_url = $conv_logo_id > 0 ? (string) wp_get_attachment_image_url( $conv_logo_id, 'thumbnail' ) : '';

$color_scheme = (string) Plugin::instance()->get_option( 'color_scheme', 'light' );
$scheme_class = 'dark' === $color_scheme ? 'pdt-theme-dark' : 'pdt-theme-light';

$documents     = is_array( $meta['documents'] ?? null ) ? $meta['documents'] : array();
$extra_links   = is_array( $meta['extra_links'] ?? null ) ? $meta['extra_links'] : array();
$custom_fields = is_array( $meta['custom_fields'] ?? null ) ? $meta['custom_fields'] : array();

$apply_method = (string) ( $meta['application_method'] ?? 'form' );
$app_email    = (string) ( $meta['application_email'] ?? '' );
$app_phone    = (string) ( $meta['application_phone'] ?? '' );
$app_subject  = (string) ( $meta['application_subject'] ?? '' );
$tdr_url      = (string) ( $meta['tdr_url'] ?? '' );
$linkedin     = (string) ( $meta['linkedin_url'] ?? '' );

$convocante_name = (string) ( $meta['company_name'] ?? get_bloginfo( 'name' ) );
$convocante_web  = (string) ( $meta['company_website'] ?? '' );
$convocante_info = (string) ( $meta['convocante_info'] ?? '' );

$share_wa = 'https://wa.me/?text=' . rawurlencode( $title . ' — ' . $permalink );
$share_li = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $permalink );
?>
<div class="pdt-wrap pdt-single-job <?php echo esc_attr( $scheme_class ); ?> <?php echo ! $is_open ? 'is-expired-view' : ''; ?>">
	<!-- Top Back Bar -->
	<div class="pdt-single-topbar">
		<a href="<?php echo esc_url( (string) get_post_type_archive_link( 'pdt_job' ) ); ?>" class="pdt-back-link">
			<?php Icons::render( 'arrow-left', array( 'size' => 16 ) ); ?>
			<span><?php esc_html_e( 'Volver a convocatorias', 'portal-de-trabajo' ); ?></span>
		</a>
		<div class="pdt-single-job__header-actions">
			<?php do_action( 'pdt_job_card_actions', $job_id, 'pdt_job' ); ?>
		</div>
	</div>

	<?php if ( ! $is_open ) : ?>
		<div class="pdt-expired-banner">
			<?php Icons::render( 'alert-triangle', array( 'size' => 18 ) ); ?>
			<span><strong><?php esc_html_e( 'Convocatoria vencida / cerrada:', 'portal-de-trabajo' ); ?></strong> <?php esc_html_e( 'El plazo de postulación ha finalizado y ya no se reciben nuevas candidaturas.', 'portal-de-trabajo' ); ?></span>
		</div>
	<?php endif; ?>

	<!-- 1. LinkedIn-style Header Card -->
	<header class="pdt-card-surface pdt-li-header">
		<div class="pdt-li-header__org">
			<div class="pdt-job-card__logo">
				<?php if ( '' !== $conv_logo_url ) : ?>
					<img src="<?php echo esc_url( $conv_logo_url ); ?>" alt="<?php echo esc_attr( $convocante_name ); ?>" />
				<?php else : ?>
					<span class="pdt-logo-fallback" aria-hidden="true"><?php echo esc_html( Module::get_company_initials( $convocante_name ) ); ?></span>
				<?php endif; ?>
			</div>
			<div class="pdt-li-header__org-text">
				<span class="pdt-li-org-name"><?php echo esc_html( $convocante_name ); ?></span>
				<span class="pdt-li-submeta">
					<?php if ( '' !== $location ) : ?>
						<?php echo esc_html( $location ); ?> &middot;
					<?php endif; ?>
					<?php
					printf(
						/* translators: 1: Date, 2: Relative time. */
						esc_html__( 'Publicado el %1$s (hace %2$s)', 'portal-de-trabajo' ),
						esc_html( get_the_date( '', $job ) ),
						esc_html( human_time_diff( (int) get_post_time( 'U', true, $job ), current_time( 'timestamp', true ) ) )
					);
					?>
				</span>
			</div>
		</div>

		<h2 class="pdt-single-title"><?php echo esc_html( $title ); ?></h2>

		<div class="pdt-li-pills">
			<span class="pdt-badge <?php echo $is_open ? 'pdt-badge--success' : 'pdt-badge--expired'; ?>">
				<?php Icons::render( $is_open ? 'check-circle' : 'x-circle', array( 'size' => 13 ) ); ?>
				<?php echo $is_open ? esc_html__( 'Solicitud Abierta', 'portal-de-trabajo' ) : esc_html__( 'Convocatoria Vencida', 'portal-de-trabajo' ); ?>
			</span>

			<span class="pdt-badge pdt-badge--modality pdt-badge--<?php echo esc_attr( $modality ); ?>">
				<?php Icons::render( 'briefcase', array( 'size' => 12 ) ); ?>
				<?php echo esc_html( Module::get_modality_label( $modality ) ); ?>
			</span>

			<?php if ( '' !== $code ) : ?>
				<span class="pdt-badge pdt-badge--category"><?php echo esc_html( $code ); ?></span>
			<?php endif; ?>

			<?php if ( ! is_wp_error( $types ) && ! empty( $types ) ) : ?>
				<?php foreach ( $types as $t ) : ?>
					<span class="pdt-badge pdt-badge--soft"><?php echo esc_html( $t->name ); ?></span>
				<?php endforeach; ?>
			<?php endif; ?>

			<?php if ( ! is_wp_error( $categories ) && ! empty( $categories ) ) : ?>
				<?php foreach ( $categories as $c ) : ?>
					<span class="pdt-badge pdt-badge--category"><?php echo esc_html( $c->name ); ?></span>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<?php if ( ! is_wp_error( $tags ) && ! empty( $tags ) ) : ?>
			<div class="pdt-single-hero__tags">
				<?php foreach ( $tags as $tag ) : ?>
					<span class="pdt-tag-pill">#<?php echo esc_html( $tag->name ); ?></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</header>

	<!-- 2. Optional Attached Image -->
	<?php if ( '' !== $banner_url ) : ?>
		<figure class="pdt-single-banner">
			<a href="<?php echo esc_url( $banner_full_url ); ?>" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'Ver imagen completa', 'portal-de-trabajo' ); ?>">
				<img src="<?php echo esc_url( $banner_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" />
			</a>
		</figure>
	<?php endif; ?>

	<!-- 3. Main 2-Column LinkedIn-style Body & Sidebar -->
	<div class="pdt-single-layout">
		<div class="pdt-single-main">
			<article class="pdt-card-surface pdt-li-body">
				<!-- Structured Quick Highlights (without duplicating Deadline) -->
				<section class="pdt-li-section">
					<h3 class="pdt-li-section__title"><?php esc_html_e( 'Acerca de la convocatoria', 'portal-de-trabajo' ); ?></h3>
					<div class="pdt-specs-grid">
						<div class="pdt-spec-item">
							<span class="pdt-spec-label"><?php esc_html_e( 'Puesto o servicio', 'portal-de-trabajo' ); ?></span>
							<strong><?php echo esc_html( '' !== $position ? $position : $title ); ?></strong>
						</div>
						<div class="pdt-spec-item">
							<span class="pdt-spec-label"><?php esc_html_e( 'Modalidad', 'portal-de-trabajo' ); ?></span>
							<strong><?php echo esc_html( Module::get_modality_label( $modality ) ); ?></strong>
						</div>
						<?php if ( '' !== $location ) : ?>
							<div class="pdt-spec-item">
								<span class="pdt-spec-label"><?php esc_html_e( 'Localización', 'portal-de-trabajo' ); ?></span>
								<strong><?php echo esc_html( $location ); ?></strong>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $duration ) : ?>
							<div class="pdt-spec-item">
								<span class="pdt-spec-label"><?php esc_html_e( 'Duración', 'portal-de-trabajo' ); ?></span>
								<strong><?php echo esc_html( $duration ); ?></strong>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $salary_text ) : ?>
							<div class="pdt-spec-item">
								<span class="pdt-spec-label"><?php esc_html_e( 'Remuneración / Honorarios', 'portal-de-trabajo' ); ?></span>
								<strong class="pdt-meta-item--salary"><?php echo esc_html( $salary_text ); ?></strong>
							</div>
						<?php endif; ?>
						<?php foreach ( $custom_fields as $cf ) : ?>
							<div class="pdt-spec-item">
								<span class="pdt-spec-label"><?php echo esc_html( (string) ( $cf['label'] ?? '' ) ); ?></span>
								<strong><?php echo esc_html( (string) ( $cf['value'] ?? '' ) ); ?></strong>
							</div>
						<?php endforeach; ?>
					</div>
				</section>

				<?php if ( '' !== trim( wp_strip_all_tags( $content ) ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Descripción del puesto / servicio', 'portal-de-trabajo' ); ?></h3>
						<div class="pdt-single-job__content"><?php echo wp_kses_post( $content ); ?></div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $meta['required_profile'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Perfil requerido', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['required_profile'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $meta['requirements'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Requisitos', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['requirements'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $meta['documents_to_submit'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Documentos a presentar', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['documents_to_submit'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $documents ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Documentos descargables (TDR, Bases y Anexos)', 'portal-de-trabajo' ); ?></h3>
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
										<span class="pdt-doc-item__icon"><?php Icons::render( 'file-text', array( 'size' => 17 ) ); ?></span>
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

				<?php if ( ! empty( $meta['additional_message'] ) ) : ?>
					<section class="pdt-li-section">
						<div class="pdt-alert pdt-alert--info" style="margin:0;">
							<?php Icons::render( 'info', array( 'size' => 18 ) ); ?>
							<div>
								<strong><?php esc_html_e( 'Mensaje adicional:', 'portal-de-trabajo' ); ?></strong>
								<?php echo wp_kses_post( wpautop( (string) $meta['additional_message'] ) ); ?>
							</div>
						</div>
					</section>
				<?php endif; ?>
			</article>

			<!-- 5. Bottom LinkedIn-style "Acerca del convocante" Card with Logo -->
			<section class="pdt-card-surface pdt-convocante-card">
				<h3 class="pdt-li-section__title" style="margin-bottom:14px;"><?php esc_html_e( 'Acerca del convocante', 'portal-de-trabajo' ); ?></h3>
				<div class="pdt-convocante-card__head">
					<div class="pdt-job-card__logo pdt-job-card__logo--lg">
						<?php if ( '' !== $conv_logo_url ) : ?>
							<img src="<?php echo esc_url( $conv_logo_url ); ?>" alt="<?php echo esc_attr( $convocante_name ); ?>" />
						<?php else : ?>
							<span class="pdt-logo-fallback" aria-hidden="true"><?php echo esc_html( Module::get_company_initials( $convocante_name ) ); ?></span>
						<?php endif; ?>
					</div>
					<div>
						<h4 class="pdt-convocante-card__name"><?php echo esc_html( $convocante_name ); ?></h4>
						<?php if ( '' !== $convocante_web ) : ?>
							<a href="<?php echo esc_url( $convocante_web ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-convocante-card__web">
								<?php Icons::render( 'globe', array( 'size' => 14 ) ); ?>
								<span><?php echo esc_html( $convocante_web ); ?></span>
							</a>
						<?php endif; ?>
					</div>
				</div>
				<?php if ( '' !== trim( $convocante_info ) ) : ?>
					<div class="pdt-convocante-card__desc">
						<?php echo wp_kses_post( wpautop( $convocante_info ) ); ?>
					</div>
				<?php endif; ?>
			</section>
		</div>

		<!-- 4. Sticky Sidebar: THE ONLY Deadline + 2 Application Modes + TDR/LinkedIn + Share -->
		<aside class="pdt-single-sidebar">
			<div class="pdt-card-surface pdt-summary-card">
				<h3 class="pdt-summary-card__title"><?php esc_html_e( 'Postulación y enlaces', 'portal-de-trabajo' ); ?></h3>

				<?php if ( '' !== $deadline_fmt ) : ?>
					<div class="pdt-deadline-pill <?php echo ! $is_open ? 'is-expired' : ''; ?>">
						<?php Icons::render( 'calendar', array( 'size' => 15 ) ); ?>
						<span>
							<?php echo $is_open ? esc_html__( 'Fecha límite:', 'portal-de-trabajo' ) : esc_html__( 'Cerró el:', 'portal-de-trabajo' ); ?>
							<strong><?php echo esc_html( $deadline_fmt ); ?></strong>
						</span>
					</div>
				<?php endif; ?>

				<div class="pdt-sidebar-actions" id="pdt-apply">
					<?php if ( ! $is_open ) : ?>
						<div class="pdt-alert pdt-alert--danger" style="margin:0;">
							<?php Icons::render( 'x-circle', array( 'size' => 16 ) ); ?>
							<span><?php esc_html_e( 'Convocatoria cerrada.', 'portal-de-trabajo' ); ?></span>
						</div>
					<?php else : ?>
						<?php if ( in_array( $apply_method, array( 'form', 'both' ), true ) && has_action( 'pdt_single_job_application_section' ) ) : ?>
							<?php do_action( 'pdt_single_job_application_section', $job, $meta ); ?>
						<?php endif; ?>

						<?php if ( in_array( $apply_method, array( 'email_info', 'both' ), true ) || ! has_action( 'pdt_single_job_application_section' ) ) : ?>
							<?php if ( '' !== $app_email || '' !== $app_subject || '' !== $app_phone ) : ?>
								<div class="pdt-email-apply-box">
									<div class="pdt-email-apply-box__head">
										<?php Icons::render( 'mail', array( 'size' => 15 ) ); ?>
										<strong><?php esc_html_e( 'Postular por correo', 'portal-de-trabajo' ); ?></strong>
									</div>
									<?php if ( '' !== $app_email ) : ?>
										<div class="pdt-email-apply-row">
											<span class="pdt-spec-label"><?php esc_html_e( 'Correo a postular', 'portal-de-trabajo' ); ?></span>
											<div class="pdt-copy-inline">
												<a href="mailto:<?php echo esc_attr( $app_email ); ?><?php echo '' !== $app_subject ? '?subject=' . rawurlencode( $app_subject ) : ''; ?>"><?php echo esc_html( $app_email ); ?></a>
												<button type="button" class="pdt-icon-btn" data-pdt-copy-link="<?php echo esc_attr( $app_email ); ?>" title="<?php esc_attr_e( 'Copiar correo', 'portal-de-trabajo' ); ?>">
													<?php Icons::render( 'copy', array( 'size' => 13 ) ); ?>
												</button>
											</div>
										</div>
									<?php endif; ?>
									<?php if ( '' !== $app_subject ) : ?>
										<div class="pdt-email-apply-row">
											<span class="pdt-spec-label"><?php esc_html_e( 'Asunto del correo', 'portal-de-trabajo' ); ?></span>
											<div class="pdt-copy-inline">
												<code><?php echo esc_html( $app_subject ); ?></code>
												<button type="button" class="pdt-icon-btn" data-pdt-copy-link="<?php echo esc_attr( $app_subject ); ?>" title="<?php esc_attr_e( 'Copiar asunto', 'portal-de-trabajo' ); ?>">
													<?php Icons::render( 'copy', array( 'size' => 13 ) ); ?>
												</button>
											</div>
										</div>
									<?php endif; ?>
									<?php if ( '' !== $app_phone ) : ?>
										<div class="pdt-email-apply-row">
											<span class="pdt-spec-label"><?php esc_html_e( 'Teléfono', 'portal-de-trabajo' ); ?></span>
											<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $app_phone ) ); ?>"><?php echo esc_html( $app_phone ); ?></a>
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( '' !== $tdr_url ) : ?>
						<a href="<?php echo esc_url( $tdr_url ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-btn pdt-btn--secondary pdt-btn--full">
							<?php Icons::render( 'file-text', array( 'size' => 16 ) ); ?>
							<span><?php esc_html_e( 'Ver TDR', 'portal-de-trabajo' ); ?></span>
						</a>
					<?php endif; ?>

					<?php if ( '' !== $linkedin ) : ?>
						<a href="<?php echo esc_url( $linkedin ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-btn pdt-btn--secondary pdt-btn--full">
							<?php Icons::render( 'external-link', array( 'size' => 16 ) ); ?>
							<span><?php esc_html_e( 'Ver en LinkedIn', 'portal-de-trabajo' ); ?></span>
						</a>
					<?php endif; ?>

					<?php foreach ( $extra_links as $lnk ) : ?>
						<a href="<?php echo esc_url( (string) $lnk['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-btn pdt-btn--secondary pdt-btn--full">
							<?php Icons::render( 'external-link', array( 'size' => 15 ) ); ?>
							<span><?php echo esc_html( (string) $lnk['label'] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>

				<!-- Share Buttons -->
				<div class="pdt-share-box">
					<span class="pdt-share-box__label"><?php esc_html_e( 'Compartir convocatoria:', 'portal-de-trabajo' ); ?></span>
					<div class="pdt-share-box__btns">
						<button type="button" class="pdt-btn pdt-btn--ghost pdt-btn--xs" data-pdt-copy-link="<?php echo esc_url( $permalink ); ?>">
							<?php Icons::render( 'copy', array( 'size' => 14 ) ); ?>
							<span><?php esc_html_e( 'Copiar link', 'portal-de-trabajo' ); ?></span>
						</button>
						<a href="<?php echo esc_url( $share_wa ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-btn pdt-btn--ghost pdt-btn--xs">
							<?php Icons::render( 'share', array( 'size' => 14 ) ); ?>
							<span>WhatsApp</span>
						</a>
						<a href="<?php echo esc_url( $share_li ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-btn pdt-btn--ghost pdt-btn--xs">
							<?php Icons::render( 'external-link', array( 'size' => 14 ) ); ?>
							<span>LinkedIn</span>
						</a>
					</div>
				</div>
			</div>
		</aside>
	</div>
</div>
