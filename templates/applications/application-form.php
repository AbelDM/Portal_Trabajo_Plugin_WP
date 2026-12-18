<?php
/**
 * Overridable template: Internal Job Application Modal & Form.
 *
 * Theme override path: your-theme/portal-de-trabajo/applications/application-form.php
 *
 * @var \WP_Post                           $job
 * @var array<string, mixed>               $meta
 * @var array<int, array<string, mixed>>   $fields
 * @var array<int, \WP_Post>               $saved_resumes
 * @var array<string, mixed>               $settings
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;

defined( 'ABSPATH' ) || exit;

$current_user = is_user_logged_in() ? wp_get_current_user() : null;
$max_cv_mb    = max( 1, (int) ( $settings['app_max_cv_size_mb'] ?? 5 ) );
$allowed_exts = is_array( $settings['app_allowed_cv_extensions'] ?? null ) ? $settings['app_allowed_cv_extensions'] : array( 'pdf', 'doc', 'docx' );
$accept_attr  = implode( ',', array_map( static fn( string $ext ): string => '.' . $ext, $allowed_exts ) );
?>
<div class="pdt-apply-trigger-wrap">
	<button type="button" class="pdt-btn pdt-btn--primary pdt-btn--lg" data-pdt-open-modal="pdt-apply-modal">
		<?php Icons::render( 'send', array( 'size' => 18 ) ); ?>
		<span><?php esc_html_e( 'Postular a esta oferta', 'portal-de-trabajo' ); ?></span>
	</button>
</div>

<div class="pdt-modal" id="pdt-apply-modal" role="dialog" aria-modal="true" aria-labelledby="pdt-apply-modal-title" hidden>
	<div class="pdt-modal__backdrop" data-pdt-close-modal></div>
	<div class="pdt-modal__dialog">
		<div class="pdt-modal__header">
			<div>
				<h3 id="pdt-apply-modal-title"><?php esc_html_e( 'Postular a', 'portal-de-trabajo' ); ?> <?php echo esc_html( get_the_title( $job ) ); ?></h3>
				<?php if ( ! empty( $meta['company_name'] ) ) : ?>
					<p class="pdt-modal__subtitle"><?php echo esc_html( (string) $meta['company_name'] ); ?></p>
				<?php endif; ?>
			</div>
			<button type="button" class="pdt-icon-btn" data-pdt-close-modal aria-label="<?php esc_attr_e( 'Cerrar', 'portal-de-trabajo' ); ?>">
				<?php Icons::render( 'x', array( 'size' => 18 ) ); ?>
			</button>
		</div>

		<form class="pdt-form pdt-modal__body" data-pdt-application-form enctype="multipart/form-data">
			<input type="hidden" name="job_id" value="<?php echo esc_attr( (string) $job->ID ); ?>" />

			<?php foreach ( $fields as $field ) : ?>
				<?php
				$key         = (string) $field['key'];
				$type        = (string) $field['type'];
				$label       = (string) $field['label'];
				$placeholder = (string) ( $field['placeholder'] ?? '' );
				$required    = ! empty( $field['required'] );
				$input_id    = 'pdt_app_field_' . sanitize_html_class( $key );
				$input_name  = 'pdt_field_' . $key;
				$prefill     = '';
				if ( $current_user instanceof \WP_User ) {
					if ( 'candidate_name' === $key ) {
						$prefill = $current_user->display_name;
					} elseif ( 'candidate_email' === $key ) {
						$prefill = $current_user->user_email;
					}
				}
				?>
				<div class="pdt-field">
					<label for="<?php echo esc_attr( $input_id ); ?>">
						<?php echo esc_html( $label ); ?>
						<?php if ( $required ) : ?>
							<span class="pdt-req">*</span>
						<?php endif; ?>
					</label>

					<?php if ( 'textarea' === $type ) : ?>
						<textarea
							id="<?php echo esc_attr( $input_id ); ?>"
							name="<?php echo esc_attr( $input_name ); ?>"
							rows="4"
							placeholder="<?php echo esc_attr( $placeholder ); ?>"
							<?php echo $required ? 'required' : ''; ?>
						></textarea>
					<?php elseif ( 'select' === $type ) : ?>
						<?php $opts = array_filter( array_map( 'trim', explode( ',', (string) ( $field['options'] ?? '' ) ) ) ); ?>
						<select id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( $input_name ); ?>" <?php echo $required ? 'required' : ''; ?>>
							<option value=""><?php esc_html_e( 'Selecciona una opción', 'portal-de-trabajo' ); ?></option>
							<?php foreach ( $opts as $opt ) : ?>
								<option value="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $opt ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input
							id="<?php echo esc_attr( $input_id ); ?>"
							type="<?php echo esc_attr( $type ); ?>"
							name="<?php echo esc_attr( $input_name ); ?>"
							value="<?php echo esc_attr( $prefill ); ?>"
							placeholder="<?php echo esc_attr( $placeholder ); ?>"
							<?php echo $required ? 'required' : ''; ?>
						/>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

			<?php if ( ! empty( $saved_resumes ) ) : ?>
				<div class="pdt-field">
					<label for="pdt_saved_resume"><?php esc_html_e( 'Usar un currículum guardado', 'portal-de-trabajo' ); ?></label>
					<select id="pdt_saved_resume" name="saved_resume_id">
						<option value="0"><?php esc_html_e( '— Subir un archivo nuevo abajo —', 'portal-de-trabajo' ); ?></option>
						<?php foreach ( $saved_resumes as $res ) : ?>
							<option value="<?php echo esc_attr( (string) $res->ID ); ?>">
								<?php echo esc_html( $res->post_title ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<div class="pdt-field">
				<label for="pdt_app_cv_file"><?php esc_html_e( 'Adjuntar CV (arrastra y suelta o haz clic)', 'portal-de-trabajo' ); ?></label>
				<div class="pdt-dropzone" data-pdt-file-dropzone>
					<?php Icons::render( 'upload', array( 'size' => 24 ) ); ?>
					<p class="pdt-dropzone__label" data-pdt-file-label>
						<?php esc_html_e( 'Arrastra tu archivo aquí o haz clic para seleccionar', 'portal-de-trabajo' ); ?>
					</p>
					<span class="pdt-field-hint">
						<?php
						printf(
							/* translators: 1: Extensions, 2: Max MB. */
							esc_html__( 'Formatos: %1$s — Máximo %2$d MB', 'portal-de-trabajo' ),
							esc_html( strtoupper( implode( ', ', $allowed_exts ) ) ),
							esc_html( (string) $max_cv_mb )
						);
						?>
					</span>
					<input id="pdt_app_cv_file" type="file" name="application_cv" accept="<?php echo esc_attr( $accept_attr ); ?>" />
				</div>
			</div>

			<div class="pdt-modal__footer">
				<button type="button" class="pdt-btn pdt-btn--ghost" data-pdt-close-modal><?php esc_html_e( 'Cancelar', 'portal-de-trabajo' ); ?></button>
				<button type="submit" class="pdt-btn pdt-btn--primary">
					<?php Icons::render( 'send', array( 'size' => 16 ) ); ?>
					<span><?php esc_html_e( 'Enviar postulación', 'portal-de-trabajo' ); ?></span>
				</button>
			</div>
		</form>
	</div>
</div>
