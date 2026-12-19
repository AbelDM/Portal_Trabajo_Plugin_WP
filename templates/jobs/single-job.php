<?php
/**
 * Overridable template: Single Convocatoria View.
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
use PortalDeTrabajo\Plugin;

defined( 'ABSPATH' ) || exit;

$job_id        = $job->ID;
$permalink     = (string) get_permalink( $job_id );
$title         = get_the_title( $job );
$is_open       = Module::is_convocatoria_open( $job );
$featured      = ! empty( $meta['featured'] );
$modality      = (string) ( $meta['modality'] ?? 'onsite' );
$position      = (string) ( $meta['position_name'] ?? '' );
$location      = (string) ( $meta['location'] ?? '' );
$duration      = (string) ( $meta['duration'] ?? '' );
$vacancies     = trim( (string) ( $meta['vacancies'] ?? '' ) );
$custom_warn   = trim( (string) ( $meta['custom_warning'] ?? '' ) );
$share_count   = absint( $meta['share_count'] ?? 0 );
$deadline_raw  = (string) ( $meta['deadline'] ?? '' );
$deadline_time = trim( (string) ( $meta['deadline_time'] ?? '' ) );
$deadline_fmt  = '' !== $deadline_raw && strtotime( $deadline_raw ) ? date_i18n( get_option( 'date_format' ), (int) strtotime( $deadline_raw ) ) : '';
if ( '' !== $deadline_fmt && '' !== $deadline_time ) {
	$deadline_fmt .= ' · ' . $deadline_time;
}
$salary_text = Module::format_salary( $meta );
$views       = Analytics::get_job_views( $job_id );

$tags       = get_the_terms( $job_id, 'pdt_job_tag' );
$types      = get_the_terms( $job_id, 'pdt_job_type' );
$categories = get_the_terms( $job_id, 'pdt_job_category' );

// Optional convocatoria image / poster (shown below Postulación y enlaces as clickable thumbnail).
$attached_img_id = (int) ( $meta['convocatoria_image_id'] ?? 0 );
$banner_id       = $attached_img_id > 0 ? $attached_img_id : (int) get_post_thumbnail_id( $job_id );
$banner_thumb    = $banner_id > 0 ? (string) wp_get_attachment_image_url( $banner_id, 'medium_large' ) : '';
$banner_full_url = $banner_id > 0 ? (string) wp_get_attachment_image_url( $banner_id, 'full' ) : '';

// Convocante logo from Global Settings (uncropped natural ratio).
$conv_logo_id  = (int) ( $meta['convocante_logo_id'] ?? 0 );
$conv_logo_url = $conv_logo_id > 0 ? (string) wp_get_attachment_image_url( $conv_logo_id, 'medium' ) : '';

$color_scheme       = (string) Plugin::instance()->get_option( 'color_scheme', 'light' );
$scheme_class       = 'dark' === $color_scheme ? 'pdt-theme-dark' : 'pdt-theme-light';
$show_vacancies     = (bool) Plugin::instance()->get_option( 'show_vacancies', true );
$docs_section_title = trim( (string) Plugin::instance()->get_option( 'docs_section_title', __( 'Documentos importantes', 'portal-de-trabajo' ) ) );
if ( '' === $docs_section_title ) {
	$docs_section_title = __( 'Documentos importantes', 'portal-de-trabajo' );
}
$terms_url   = trim( (string) Plugin::instance()->get_option( 'terms_url', 'https://wp.me/P3UF9p-3U0' ) );
$terms_label = trim( (string) Plugin::instance()->get_option( 'terms_label', __( 'Términos y Condiciones de Empleo', 'portal-de-trabajo' ) ) );

$documents     = is_array( $meta['documents'] ?? null ) ? $meta['documents'] : array();
$extra_links   = is_array( $meta['extra_links'] ?? null ) ? $meta['extra_links'] : array();
$custom_fields = is_array( $meta['custom_fields'] ?? null ) ? $meta['custom_fields'] : array();

$apply_method = (string) ( $meta['application_method'] ?? 'form' );
$app_email    = (string) ( $meta['application_email'] ?? '' );
$app_cc_email = (string) ( $meta['application_cc_email'] ?? '' );
$app_phone    = (string) ( $meta['application_phone'] ?? '' );
$app_subject  = (string) ( $meta['application_subject'] ?? '' );
$linkedin     = (string) ( $meta['linkedin_url'] ?? '' );

// Build mailto query with optional CC and subject.
$mailto_params = array();
if ( '' !== $app_cc_email ) {
	$mailto_params['cc'] = $app_cc_email;
}
if ( '' !== $app_subject ) {
	$mailto_params['subject'] = $app_subject;
}
$mailto_href = 'mailto:' . rawurlencode( $app_email ) . ( ! empty( $mailto_params ) ? '?' . http_build_query( $mailto_params, '', '&', PHP_QUERY_RFC3986 ) : '' );

$convocante_name = (string) ( $meta['company_name'] ?? get_bloginfo( 'name' ) );
$convocante_web  = (string) ( $meta['company_website'] ?? '' );
$convocante_info = (string) ( $meta['convocante_info'] ?? '' );

$back_url   = home_url( '/convocatorias/' );
$share_wa   = 'https://wa.me/?text=' . rawurlencode( $title . ' — ' . $permalink );
$share_fb   = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $permalink );
$share_x    = 'https://twitter.com/intent/tweet?text=' . rawurlencode( $title ) . '&url=' . rawurlencode( $permalink );
$share_li   = 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $permalink );
$share_mail = 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $title . "\n" . $permalink );
?>
<div class="pdt-wrap pdt-single-job <?php echo esc_attr( $scheme_class ); ?> <?php echo ! $is_open ? 'is-expired-view' : ''; ?>">
	<!-- Top Back, Print, Share & Views Counter Bar -->
	<div class="pdt-single-topbar">
		<a href="<?php echo esc_url( $back_url ); ?>" class="pdt-back-link">
			<?php Icons::render( 'arrow-left', array( 'size' => 16 ) ); ?>
			<span><?php esc_html_e( 'Volver a convocatorias', 'portal-de-trabajo' ); ?></span>
		</a>
		<div class="pdt-single-topbar__actions">
			<span class="pdt-views-pill pdt-views-pill--lg" title="<?php esc_attr_e( 'Veces vista', 'portal-de-trabajo' ); ?>">
				<?php Icons::render( 'eye', array( 'size' => 15 ) ); ?>
				<span>
					<?php
					printf(
						/* translators: %s: Formatted views count. */
						esc_html( _n( '%s vista', '%s vistas', $views, 'portal-de-trabajo' ) ),
						esc_html( number_format_i18n( $views ) )
					);
					?>
				</span>
			</span>

			<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs pdt-print-btn" data-pdt-print>
				<?php Icons::render( 'printer', array( 'size' => 14 ) ); ?>
				<span><?php esc_html_e( 'Imprimir', 'portal-de-trabajo' ); ?></span>
			</button>

			<div class="pdt-share-dropdown" data-pdt-share-dropdown data-job-id="<?php echo esc_attr( (string) $job_id ); ?>">
				<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs pdt-share-trigger" data-pdt-share-toggle aria-expanded="false">
					<?php Icons::render( 'share', array( 'size' => 14 ) ); ?>
					<span><?php esc_html_e( 'Compartir', 'portal-de-trabajo' ); ?></span>
					<span class="pdt-share-count-badge" data-pdt-share-count><?php echo esc_html( number_format_i18n( $share_count ) ); ?></span>
				</button>
				<div class="pdt-share-menu" data-pdt-share-menu hidden>
					<a href="<?php echo esc_url( $share_wa ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-share-menu__item" data-pdt-share-action>WhatsApp</a>
					<a href="<?php echo esc_url( $share_fb ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-share-menu__item" data-pdt-share-action>Facebook</a>
					<a href="<?php echo esc_url( $share_li ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-share-menu__item" data-pdt-share-action>LinkedIn</a>
					<a href="<?php echo esc_url( $share_x ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-share-menu__item" data-pdt-share-action>X (Twitter)</a>
					<button type="button" class="pdt-share-menu__item" data-pdt-share-instagram="<?php echo esc_url( $permalink ); ?>" data-pdt-share-action>Instagram</button>
					<a href="<?php echo esc_url( $share_mail ); ?>" class="pdt-share-menu__item" data-pdt-share-action><?php esc_html_e( 'Correo electrónico', 'portal-de-trabajo' ); ?></a>
					<button type="button" class="pdt-share-menu__item" data-pdt-copy-link="<?php echo esc_url( $permalink ); ?>" data-pdt-share-action><?php esc_html_e( 'Copiar enlace', 'portal-de-trabajo' ); ?></button>
				</div>
			</div>
		</div>
	</div>

	<?php if ( ! $is_open ) : ?>
		<div class="pdt-expired-banner">
			<?php Icons::render( 'alert-triangle', array( 'size' => 18 ) ); ?>
			<span><strong><?php esc_html_e( 'Convocatoria vencida / cerrada:', 'portal-de-trabajo' ); ?></strong> <?php esc_html_e( 'El plazo de postulación ha finalizado y ya no se reciben nuevas candidaturas.', 'portal-de-trabajo' ); ?></span>
		</div>
	<?php endif; ?>

	<?php if ( '' !== wp_strip_all_tags( $custom_warn ) ) : ?>
		<div class="pdt-custom-warning-box" role="note">
			<span class="pdt-custom-warning-box__icon"><?php Icons::render( 'alert-triangle', array( 'size' => 19 ) ); ?></span>
			<div class="pdt-custom-warning-box__body">
				<?php echo wp_kses_post( wpautop( $custom_warn ) ); ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- 1. LinkedIn-style Header Card -->
	<header class="pdt-card-surface pdt-li-header">
		<?php if ( $featured ) : ?>
			<span class="pdt-badge pdt-badge--featured pdt-badge--featured-corner">
				<?php Icons::render( 'sparkles', array( 'size' => 12 ) ); ?>
				<?php esc_html_e( 'Destacada', 'portal-de-trabajo' ); ?>
			</span>
		<?php endif; ?>

		<div class="pdt-li-header__org">
			<div class="pdt-convocante-logo-box pdt-convocante-logo-box--sm">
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
			<?php if ( ! is_wp_error( $types ) && ! empty( $types ) ) : ?>
				<?php foreach ( $types as $t ) : ?>
					<span class="pdt-badge pdt-badge--job-type"><?php echo esc_html( $t->name ); ?></span>
				<?php endforeach; ?>
			<?php endif; ?>

			<span class="pdt-badge <?php echo $is_open ? 'pdt-badge--success' : 'pdt-badge--expired'; ?>">
				<?php Icons::render( $is_open ? 'check-circle' : 'x-circle', array( 'size' => 13 ) ); ?>
				<?php echo $is_open ? esc_html__( 'Solicitud Abierta', 'portal-de-trabajo' ) : esc_html__( 'Convocatoria Vencida', 'portal-de-trabajo' ); ?>
			</span>

			<span class="pdt-badge pdt-badge--modality pdt-badge--<?php echo esc_attr( $modality ); ?>">
				<?php Icons::render( 'briefcase', array( 'size' => 12 ) ); ?>
				<?php echo esc_html( Module::get_modality_label( $modality ) ); ?>
			</span>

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

	<!-- 2. Main 2-Column Layout -->
	<div class="pdt-single-layout">
		<div class="pdt-single-main">
			<article class="pdt-card-surface pdt-li-body">
				<!-- Acerca de la convocatoria (Full width Puesto o servicio) -->
				<section class="pdt-li-section">
					<h3 class="pdt-li-section__title"><?php esc_html_e( 'Acerca de la convocatoria', 'portal-de-trabajo' ); ?></h3>
					<div class="pdt-position-full">
						<span class="pdt-spec-label"><?php esc_html_e( 'Puesto o servicio', 'portal-de-trabajo' ); ?></span>
						<div class="pdt-position-full__value"><?php echo esc_html( '' !== $position ? $position : $title ); ?></div>
					</div>
					<?php if ( '' !== $salary_text ) : ?>
						<div class="pdt-position-full" style="margin-top:10px;">
							<span class="pdt-spec-label"><?php esc_html_e( 'Remuneración / Honorarios', 'portal-de-trabajo' ); ?></span>
							<strong class="pdt-meta-item--salary"><?php echo esc_html( $salary_text ); ?></strong>
						</div>
					<?php endif; ?>
				</section>

				<!-- Descripción del puesto / servicio -->
				<?php if ( '' !== trim( wp_strip_all_tags( $content ) ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Descripción del puesto / servicio', 'portal-de-trabajo' ); ?></h3>
						<div class="pdt-single-job__content"><?php echo wp_kses_post( $content ); ?></div>
					</section>
				<?php endif; ?>

				<!-- Objetivo y alcance -->
				<?php if ( ! empty( $meta['objective_scope'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Objetivo y alcance', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['objective_scope'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<!-- Perfil requerido -->
				<?php if ( ! empty( $meta['required_profile'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Perfil requerido', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['required_profile'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<!-- Funciones principales -->
				<?php if ( ! empty( $meta['main_functions'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Funciones principales', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['main_functions'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<!-- Con experiencia en -->
				<?php if ( ! empty( $meta['experience_in'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Con experiencia en', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['experience_in'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<!-- Conocimiento y capacidad técnica en -->
				<?php if ( ! empty( $meta['technical_knowledge'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Conocimiento y capacidad técnica en', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['technical_knowledge'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<!-- Condiciones del servicio -->
				<?php if ( ! empty( $meta['service_conditions'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Condiciones del servicio', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['service_conditions'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<!-- Documentos a presentar -->
				<?php if ( ! empty( $meta['documents_to_submit'] ) ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php esc_html_e( 'Documentos a presentar', 'portal-de-trabajo' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) $meta['documents_to_submit'] ) ); ?></div>
					</section>
				<?php endif; ?>

				<!-- Manual Custom Fields (rich text) -->
				<?php foreach ( $custom_fields as $cf ) : ?>
					<section class="pdt-li-section">
						<h3 class="pdt-li-section__title"><?php echo esc_html( (string) ( $cf['label'] ?? '' ) ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( (string) ( $cf['value'] ?? '' ) ) ); ?></div>
					</section>
				<?php endforeach; ?>
			</article>

			<!-- Acerca del convocante (from Global Settings) -->
			<section class="pdt-card-surface pdt-convocante-card">
				<h3 class="pdt-li-section__title" style="margin-bottom:14px;"><?php esc_html_e( 'Acerca del convocante', 'portal-de-trabajo' ); ?></h3>
				<div class="pdt-convocante-card__head">
					<div class="pdt-convocante-logo-box pdt-convocante-logo-box--lg">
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

		<!-- 3. Right Sticky Sidebar -->
		<aside class="pdt-single-sidebar">
			<!-- A. Modalidad / Duración / Localización -->
			<div class="pdt-card-surface pdt-sidebar-meta-card">
				<dl class="pdt-summary-list">
					<div class="pdt-summary-row">
						<dt><?php Icons::render( 'briefcase', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Modalidad', 'portal-de-trabajo' ); ?></dt>
						<dd><?php echo esc_html( Module::get_modality_label( $modality ) ); ?></dd>
					</div>
					<?php if ( '' !== $duration ) : ?>
						<div class="pdt-summary-row">
							<dt><?php Icons::render( 'clock', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Duración', 'portal-de-trabajo' ); ?></dt>
							<dd><?php echo esc_html( $duration ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( $show_vacancies && '' !== $vacancies ) : ?>
						<div class="pdt-summary-row">
							<dt><?php Icons::render( 'users', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Vacantes', 'portal-de-trabajo' ); ?></dt>
							<dd><?php echo esc_html( $vacancies ); ?></dd>
						</div>
					<?php endif; ?>
					<?php if ( '' !== $location ) : ?>
						<div class="pdt-summary-row">
							<dt><?php Icons::render( 'map-pin', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Localización', 'portal-de-trabajo' ); ?></dt>
							<dd><?php echo esc_html( $location ); ?></dd>
						</div>
					<?php endif; ?>
				</dl>
			</div>

			<!-- B. Documentos importantes (ABOVE Postulación y enlaces) -->
			<?php if ( ! empty( $documents ) ) : ?>
				<div class="pdt-card-surface pdt-sidebar-docs-card">
					<h3 class="pdt-summary-card__title"><?php Icons::render( 'download', array( 'size' => 16 ) ); ?> <?php echo esc_html( $docs_section_title ); ?></h3>
					<div class="pdt-docs-list">
						<?php foreach ( $documents as $doc ) : ?>
							<?php
							$doc_url   = esc_url( (string) ( $doc['url'] ?? '' ) );
							$doc_title = (string) ( $doc['title'] ?? __( 'Documento adjunto', 'portal-de-trabajo' ) );
							if ( '' === $doc_url ) {
								continue;
							}
							?>
							<a href="<?php echo $doc_url; ?>" target="_blank" rel="noopener noreferrer" class="pdt-sidebar-doc-link">
								<span class="pdt-doc-item__icon"><?php Icons::render( 'file-text', array( 'size' => 16 ) ); ?></span>
								<span class="pdt-sidebar-doc-link__title"><?php echo esc_html( $doc_title ); ?></span>
								<?php Icons::render( 'download', array( 'size' => 14 ) ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<!-- C. Postulación y enlaces -->
			<div class="pdt-card-surface pdt-summary-card">
				<h3 class="pdt-summary-card__title"><?php esc_html_e( 'Postulación y enlaces', 'portal-de-trabajo' ); ?></h3>

				<?php if ( '' !== $deadline_fmt ) : ?>
					<div class="pdt-deadline-highlight <?php echo ! $is_open ? 'is-expired' : ''; ?>">
						<span class="pdt-deadline-highlight__icon"><?php Icons::render( 'calendar', array( 'size' => 20 ) ); ?></span>
						<div>
							<span class="pdt-deadline-highlight__label">
								<?php echo $is_open ? esc_html__( 'Fecha límite de postulación', 'portal-de-trabajo' ) : esc_html__( 'Convocatoria cerrada el', 'portal-de-trabajo' ); ?>
							</span>
							<strong class="pdt-deadline-highlight__date"><?php echo esc_html( $deadline_fmt ); ?></strong>
						</div>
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
							<?php if ( '' !== $app_email || '' !== $app_cc_email || '' !== $app_subject || '' !== $app_phone ) : ?>
								<div class="pdt-email-apply-box">
									<div class="pdt-email-apply-box__head">
										<?php Icons::render( 'mail', array( 'size' => 16 ) ); ?>
										<strong><?php esc_html_e( 'Postular por correo', 'portal-de-trabajo' ); ?></strong>
									</div>
									<?php if ( '' !== $app_email ) : ?>
										<div class="pdt-email-prominent">
											<span class="pdt-spec-label"><?php esc_html_e( 'Correo a postular', 'portal-de-trabajo' ); ?></span>
											<a class="pdt-email-prominent__link" href="<?php echo esc_url( $mailto_href ); ?>">
												<?php echo esc_html( $app_email ); ?>
											</a>
											<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-copy-link="<?php echo esc_attr( $app_email ); ?>">
												<?php Icons::render( 'copy', array( 'size' => 13 ) ); ?>
												<span><?php esc_html_e( 'Copiar correo', 'portal-de-trabajo' ); ?></span>
											</button>
										</div>
									<?php endif; ?>
									<?php if ( '' !== $app_cc_email ) : ?>
										<div class="pdt-email-prominent">
											<span class="pdt-spec-label"><?php esc_html_e( 'Con copia al correo (CC)', 'portal-de-trabajo' ); ?></span>
											<a class="pdt-email-prominent__link" href="mailto:<?php echo esc_attr( $app_cc_email ); ?>">
												<?php echo esc_html( $app_cc_email ); ?>
											</a>
											<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-copy-link="<?php echo esc_attr( $app_cc_email ); ?>">
												<?php Icons::render( 'copy', array( 'size' => 13 ) ); ?>
												<span><?php esc_html_e( 'Copiar CC', 'portal-de-trabajo' ); ?></span>
											</button>
										</div>
									<?php endif; ?>
									<?php if ( '' !== $app_subject ) : ?>
										<div class="pdt-email-apply-row pdt-subject-highlight">
											<span class="pdt-subject-highlight__label"><?php esc_html_e( 'Asunto del correo:', 'portal-de-trabajo' ); ?></span>
											<div class="pdt-subject-highlight__value"><?php echo esc_html( $app_subject ); ?></div>
											<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-copy-link="<?php echo esc_attr( $app_subject ); ?>">
												<?php Icons::render( 'copy', array( 'size' => 13 ) ); ?>
												<span><?php esc_html_e( 'Copiar asunto', 'portal-de-trabajo' ); ?></span>
											</button>
										</div>
									<?php endif; ?>
									<?php if ( '' !== $app_phone ) : ?>
										<div class="pdt-email-apply-row">
											<span class="pdt-spec-label"><?php esc_html_e( 'Teléfono', 'portal-de-trabajo' ); ?></span>
											<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $app_phone ) ); ?>" style="font-weight:600;"><?php echo esc_html( $app_phone ); ?></a>
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						<?php endif; ?>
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

				<!-- Share Dropdown with Counter & Print -->
				<div class="pdt-share-box">
					<div class="pdt-share-box__bar">
						<div class="pdt-share-dropdown pdt-share-dropdown--full" data-pdt-share-dropdown data-job-id="<?php echo esc_attr( (string) $job_id ); ?>">
							<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--sm pdt-btn--full pdt-share-trigger" data-pdt-share-toggle aria-expanded="false">
								<?php Icons::render( 'share', array( 'size' => 15 ) ); ?>
								<span><?php esc_html_e( 'Compartir convocatoria', 'portal-de-trabajo' ); ?></span>
								<span class="pdt-share-count-badge" data-pdt-share-count><?php echo esc_html( number_format_i18n( $share_count ) ); ?></span>
							</button>
							<div class="pdt-share-menu pdt-share-menu--up" data-pdt-share-menu hidden>
								<a href="<?php echo esc_url( $share_wa ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-share-menu__item" data-pdt-share-action>WhatsApp</a>
								<a href="<?php echo esc_url( $share_fb ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-share-menu__item" data-pdt-share-action>Facebook</a>
								<a href="<?php echo esc_url( $share_li ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-share-menu__item" data-pdt-share-action>LinkedIn</a>
								<a href="<?php echo esc_url( $share_x ); ?>" target="_blank" rel="noopener noreferrer" class="pdt-share-menu__item" data-pdt-share-action>X (Twitter)</a>
								<button type="button" class="pdt-share-menu__item" data-pdt-share-instagram="<?php echo esc_url( $permalink ); ?>" data-pdt-share-action>Instagram</button>
								<a href="<?php echo esc_url( $share_mail ); ?>" class="pdt-share-menu__item" data-pdt-share-action><?php esc_html_e( 'Correo electrónico', 'portal-de-trabajo' ); ?></a>
								<button type="button" class="pdt-share-menu__item" data-pdt-copy-link="<?php echo esc_url( $permalink ); ?>" data-pdt-share-action><?php esc_html_e( 'Copiar enlace', 'portal-de-trabajo' ); ?></button>
							</div>
						</div>
					</div>
				</div>

				<?php if ( '' !== $terms_url ) : ?>
					<p class="pdt-terms-note">
						<?php Icons::render( 'info', array( 'size' => 13 ) ); ?>
						<a href="<?php echo esc_url( $terms_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $terms_label ); ?></a>
					</p>
				<?php endif; ?>
			</div>

			<!-- D. Imagen / Afiche de la convocatoria (BELOW Postulación y enlaces) -->
			<?php if ( '' !== $banner_thumb ) : ?>
				<div class="pdt-card-surface pdt-poster-card">
					<button type="button" class="pdt-poster-thumb-btn" data-pdt-open-modal="pdt-poster-lightbox" aria-label="<?php esc_attr_e( 'Ampliar imagen de la convocatoria', 'portal-de-trabajo' ); ?>">
						<img src="<?php echo esc_url( $banner_thumb ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
						<span class="pdt-poster-thumb-btn__hint">
							<?php Icons::render( 'eye', array( 'size' => 14 ) ); ?>
							<span><?php esc_html_e( 'Clic para ver en grande', 'portal-de-trabajo' ); ?></span>
						</span>
					</button>
				</div>

				<div class="pdt-modal pdt-lightbox-modal" id="pdt-poster-lightbox" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $title ); ?>" hidden>
					<div class="pdt-modal__backdrop" data-pdt-close-modal></div>
					<div class="pdt-lightbox-dialog">
						<button type="button" class="pdt-icon-btn pdt-lightbox-close" data-pdt-close-modal aria-label="<?php esc_attr_e( 'Cerrar imagen', 'portal-de-trabajo' ); ?>">
							<?php Icons::render( 'x', array( 'size' => 20 ) ); ?>
						</button>
						<img src="<?php echo esc_url( $banner_full_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" />
					</div>
				</div>
			<?php endif; ?>
		</aside>
	</div>
</div>
