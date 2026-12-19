<?php
/**
 * Overridable template: Employer Applications Pipeline ([pdt_job_applications]).
 *
 * Theme override path: your-theme/portal-de-trabajo/applications/employer-applications.php
 *
 * @var array<int, \WP_Post>  $applications
 * @var array<int, \WP_Post>  $employer_jobs
 * @var int                   $selected_job
 * @var array<string, string> $statuses
 * @var string                $export_url
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;

defined( 'ABSPATH' ) || exit;
?>
<div class="pdt-wrap pdt-applications-board" data-pdt-applications-board>
	<div class="pdt-toolbar">
		<form method="get" class="pdt-inline-filter">
			<select name="job_id" class="pdt-select" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Filtrar por oferta', 'portal-de-trabajo' ); ?>">
				<option value="0"><?php esc_html_e( 'Todas mis ofertas', 'portal-de-trabajo' ); ?></option>
				<?php foreach ( $employer_jobs as $j ) : ?>
					<option value="<?php echo esc_attr( (string) $j->ID ); ?>" <?php selected( $selected_job, $j->ID ); ?>>
						<?php echo esc_html( $j->post_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</form>

		<a href="<?php echo esc_url( $export_url ); ?>" class="pdt-btn pdt-btn--secondary pdt-btn--sm">
			<?php Icons::render( 'download', array( 'size' => 15 ) ); ?>
			<span><?php esc_html_e( 'Exportar a CSV', 'portal-de-trabajo' ); ?></span>
		</a>
	</div>

	<?php if ( empty( $applications ) ) : ?>
		<div class="pdt-empty-state">
			<?php echo wp_kses( Icons::get_illustration( 'no-applications' ), Icons::get_allowed_svg_html() ); ?>
			<h3><?php esc_html_e( 'Aún no hay postulaciones recibidas', 'portal-de-trabajo' ); ?></h3>
			<p><?php esc_html_e( 'Cuando los candidatos se postulen a tus ofertas, aparecerán aquí para evaluarlos y descargar sus CVs.', 'portal-de-trabajo' ); ?></p>
		</div>
	<?php else : ?>
		<div class="pdt-app-cards">
			<?php foreach ( $applications as $app ) : ?>
				<?php
				$email     = (string) get_post_meta( $app->ID, '_pdt_candidate_email', true );
				$rating    = (int) get_post_meta( $app->ID, '_pdt_rating', true );
				$notes     = (string) get_post_meta( $app->ID, '_pdt_private_notes', true );
				$cv_file   = (string) get_post_meta( $app->ID, '_pdt_cv_file', true );
				$cv_link   = (string) get_post_meta( $app->ID, '_pdt_cv_link', true );
				$resume_id = (int) get_post_meta( $app->ID, '_pdt_resume_id', true );
				$dl_url    = '' !== $cv_file
					? wp_nonce_url( admin_url( 'admin-ajax.php?action=pdt_download_cv&app_id=' . $app->ID ), 'pdt_download_cv', 'nonce' )
					: '';
				?>
				<article class="pdt-app-card" data-app-card="<?php echo esc_attr( (string) $app->ID ); ?>">
					<div class="pdt-app-card__head">
						<div>
							<h4><?php echo esc_html( $app->post_title ); ?></h4>
							<p class="pdt-app-card__sub">
								<span><?php echo esc_html( $email ); ?></span> &middot;
								<strong><?php echo esc_html( get_the_title( $app->post_parent ) ); ?></strong> &middot;
								<time><?php echo esc_html( get_the_date( '', $app ) ); ?></time>
							</p>
						</div>

						<div class="pdt-app-card__controls">
							<select class="pdt-select pdt-select--sm" data-pdt-app-status data-app-id="<?php echo esc_attr( (string) $app->ID ); ?>">
								<?php foreach ( $statuses as $st_key => $st_label ) : ?>
									<option value="<?php echo esc_attr( $st_key ); ?>" <?php selected( $app->post_status, $st_key ); ?>>
										<?php echo esc_html( $st_label ); ?>
									</option>
								<?php endforeach; ?>
							</select>

							<div class="pdt-star-rating" data-pdt-app-rating data-app-id="<?php echo esc_attr( (string) $app->ID ); ?>" aria-label="<?php esc_attr_e( 'Calificación', 'portal-de-trabajo' ); ?>">
								<?php for ( $star = 1; $star <= 5; $star++ ) : ?>
									<button type="button" class="pdt-star-btn <?php echo $star <= $rating ? 'is-active' : ''; ?>" data-star="<?php echo esc_attr( (string) $star ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '%d estrellas', 'portal-de-trabajo' ), $star ) ); ?>">
										<?php Icons::render( $star <= $rating ? 'star-filled' : 'star', array( 'size' => 16 ) ); ?>
									</button>
								<?php endfor; ?>
							</div>
						</div>
					</div>

					<?php if ( '' !== trim( $app->post_content ) ) : ?>
						<div class="pdt-app-card__message">
							<?php echo wp_kses_post( wpautop( $app->post_content ) ); ?>
						</div>
					<?php endif; ?>

					<div class="pdt-app-card__footer">
						<div class="pdt-app-card__attachments">
							<?php if ( '' !== $dl_url ) : ?>
								<a href="<?php echo esc_url( $dl_url ); ?>" class="pdt-btn pdt-btn--secondary pdt-btn--xs">
									<?php Icons::render( 'download', array( 'size' => 14 ) ); ?>
									<span><?php esc_html_e( 'Descargar CV', 'portal-de-trabajo' ); ?></span>
								</a>
							<?php endif; ?>
							<?php if ( '' !== $cv_link ) : ?>
								<a href="<?php echo esc_url( $cv_link ); ?>" class="pdt-btn pdt-btn--secondary pdt-btn--xs" target="_blank" rel="noopener noreferrer">
									<?php Icons::render( 'link', array( 'size' => 14 ) ); ?>
									<span><?php esc_html_e( 'Enlace CV', 'portal-de-trabajo' ); ?></span>
								</a>
							<?php endif; ?>
							<?php if ( $resume_id > 0 ) : ?>
								<a href="<?php echo esc_url( (string) get_permalink( $resume_id ) ); ?>" class="pdt-btn pdt-btn--ghost pdt-btn--xs" target="_blank" rel="noopener noreferrer">
									<?php Icons::render( 'file-text', array( 'size' => 14 ) ); ?>
									<span><?php esc_html_e( 'Ver CV del portal', 'portal-de-trabajo' ); ?></span>
								</a>
							<?php endif; ?>
						</div>

						<div class="pdt-app-card__notes">
							<input
								type="text"
								class="pdt-input-inline"
								data-pdt-app-notes-input="<?php echo esc_attr( (string) $app->ID ); ?>"
								value="<?php echo esc_attr( $notes ); ?>"
								placeholder="<?php esc_attr_e( 'Añadir nota privada sobre este candidato...', 'portal-de-trabajo' ); ?>"
							/>
							<button type="button" class="pdt-btn pdt-btn--ghost pdt-btn--xs" data-pdt-save-app-notes data-app-id="<?php echo esc_attr( (string) $app->ID ); ?>">
								<?php esc_html_e( 'Guardar nota', 'portal-de-trabajo' ); ?>
							</button>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
