<?php
/**
 * Backend Application Form Editor & HTML Email Templates manager.
 *
 * Allows administrators to add, edit, reorder, or delete application form fields
 * and customize HTML notification emails sent to employers and candidates.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Applications;

use PortalDeTrabajo\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Class Form_Editor
 */
final class Form_Editor {

	/**
	 * Option name for custom form fields.
	 */
	public const FIELDS_OPTION = 'pdt_application_form_fields';

	/**
	 * Option name for email templates.
	 */
	public const EMAILS_OPTION = 'pdt_application_email_templates';

	/**
	 * Initializes backend menu and save handler.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'register_menu' ), 35 );
		add_action( 'admin_post_pdt_save_application_editor', array( self::class, 'handle_save' ) );
	}

	/**
	 * Registers the Form Editor submenu under Portal de trabajo.
	 *
	 * @return void
	 */
	public static function register_menu(): void {
		add_submenu_page(
			'edit.php?post_type=pdt_job',
			__( 'Editor de Postulaciones', 'portal-de-trabajo' ),
			__( 'Editor Postulaciones', 'portal-de-trabajo' ),
			'manage_options',
			'pdt-application-editor',
			array( self::class, 'render_page' )
		);
	}

	/**
	 * Returns default application form fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_default_fields(): array {
		return array(
			array(
				'key'         => 'candidate_name',
				'label'       => __( 'Nombre completo', 'portal-de-trabajo' ),
				'type'        => 'text',
				'placeholder' => __( 'Ej. María González', 'portal-de-trabajo' ),
				'required'    => true,
				'core'        => true,
				'options'     => '',
			),
			array(
				'key'         => 'candidate_email',
				'label'       => __( 'Correo electrónico', 'portal-de-trabajo' ),
				'type'        => 'email',
				'placeholder' => 'correo@ejemplo.com',
				'required'    => true,
				'core'        => true,
				'options'     => '',
			),
			array(
				'key'         => 'candidate_phone',
				'label'       => __( 'Teléfono / WhatsApp', 'portal-de-trabajo' ),
				'type'        => 'tel',
				'placeholder' => '+51 999 999 999',
				'required'    => false,
				'core'        => false,
				'options'     => '',
			),
			array(
				'key'         => 'linkedin_url',
				'label'       => __( 'Perfil de LinkedIn o Portafolio', 'portal-de-trabajo' ),
				'type'        => 'url',
				'placeholder' => 'https://linkedin.com/in/...',
				'required'    => false,
				'core'        => false,
				'options'     => '',
			),
			array(
				'key'         => 'cover_letter',
				'label'       => __( 'Mensaje o carta de presentación', 'portal-de-trabajo' ),
				'type'        => 'textarea',
				'placeholder' => __( 'Cuéntanos brevemente por qué eres ideal para este puesto...', 'portal-de-trabajo' ),
				'required'    => true,
				'core'        => false,
				'options'     => '',
			),
		);
	}

	/**
	 * Retrieves saved form fields merged safely with defaults.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$saved = get_option( self::FIELDS_OPTION, array() );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return self::get_default_fields();
		}

		return array_values( $saved );
	}

	/**
	 * Returns default HTML email templates for employer and candidate notifications.
	 *
	 * @return array<string, string>
	 */
	public static function get_default_email_templates(): array {
		return array(
			'employer_subject'  => __( 'Nueva postulación para "{job_title}" — {candidate_name}', 'portal-de-trabajo' ),
			'employer_body'     => "<h2 style=\"margin:0 0 12px;color:#111827;\">Nueva postulación recibida</h2>\n<p>Hola,</p>\n<p><strong>{candidate_name}</strong> ({candidate_email}) se ha postulado a tu oferta <strong>{job_title}</strong>.</p>\n<p><strong>Mensaje:</strong><br>{cover_letter}</p>\n<p><a href=\"{application_url}\" style=\"display:inline-block;padding:10px 18px;background:#4F46E5;color:#ffffff;text-decoration:none;border-radius:8px;\">Ver postulación en el panel</a></p>",
			'candidate_subject' => __( 'Recibimos tu postulación a "{job_title}" en {company_name}', 'portal-de-trabajo' ),
			'candidate_body'    => "<h2 style=\"margin:0 0 12px;color:#111827;\">¡Gracias por postular, {candidate_name}!</h2>\n<p>Confirmamos que recibimos tu postulación para el puesto <strong>{job_title}</strong> en <strong>{company_name}</strong>.</p>\n<p>El equipo de selección revisará tu perfil y se pondrá en contacto contigo si avanzas a la siguiente etapa.</p>\n<p style=\"color:#6B7280;font-size:13px;\">Enviado desde {site_name}</p>",
		);
	}

	/**
	 * Retrieves saved email templates.
	 *
	 * @return array<string, string>
	 */
	public static function get_email_templates(): array {
		$saved = get_option( self::EMAILS_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array_merge( self::get_default_email_templates(), $saved );
	}

	/**
	 * Handles saving form fields and email templates from wp-admin.
	 *
	 * @return void
	 */
	public static function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'portal-de-trabajo' ) );
		}

		check_admin_referer( 'pdt_save_application_editor', 'pdt_editor_nonce' );

		$raw_fields = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean      = array();
		$allowed    = array( 'text', 'email', 'tel', 'url', 'textarea', 'select' );

		foreach ( $raw_fields as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$label = sanitize_text_field( (string) ( $item['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}

			$key  = sanitize_key( (string) ( $item['key'] ?? '' ) );
			if ( '' === $key ) {
				$key = sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
			}
			$type = in_array( $item['type'] ?? 'text', $allowed, true ) ? (string) $item['type'] : 'text';

			$clean[] = array(
				'key'         => $key,
				'label'       => $label,
				'type'        => $type,
				'placeholder' => sanitize_text_field( (string) ( $item['placeholder'] ?? '' ) ),
				'required'    => ! empty( $item['required'] ),
				'core'        => in_array( $key, array( 'candidate_name', 'candidate_email' ), true ),
				'options'     => sanitize_text_field( (string) ( $item['options'] ?? '' ) ),
			);
		}

		if ( ! empty( $clean ) ) {
			update_option( self::FIELDS_OPTION, $clean, false );
		}

		$emails = array(
			'employer_subject'  => sanitize_text_field( wp_unslash( (string) ( $_POST['employer_subject'] ?? '' ) ) ),
			'employer_body'     => wp_kses_post( wp_unslash( (string) ( $_POST['employer_body'] ?? '' ) ) ),
			'candidate_subject' => sanitize_text_field( wp_unslash( (string) ( $_POST['candidate_subject'] ?? '' ) ) ),
			'candidate_body'    => wp_kses_post( wp_unslash( (string) ( $_POST['candidate_body'] ?? '' ) ) ),
		);
		update_option( self::EMAILS_OPTION, $emails, false );

		wp_safe_redirect( admin_url( 'edit.php?post_type=pdt_job&page=pdt-application-editor&saved=1' ) );
		exit;
	}

	/**
	 * Renders the Form Editor & Email Templates admin screen.
	 *
	 * @return void
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'portal-de-trabajo' ) );
		}

		$fields = self::get_fields();
		$emails = self::get_email_templates();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved = ! empty( $_GET['saved'] );
		?>
		<div class="wrap pdt-admin-wrap">
			<div class="pdt-admin-header">
				<div class="pdt-admin-header__brand">
					<span class="pdt-admin-logo"><?php Icons::render( 'inbox', array( 'size' => 22 ) ); ?></span>
					<div>
						<h1><?php esc_html_e( 'Editor de Formulario de Postulación y Correos', 'portal-de-trabajo' ); ?></h1>
						<p><?php esc_html_e( 'Añade, edita, reordena o elimina campos del formulario de postulación y personaliza los correos HTML.', 'portal-de-trabajo' ); ?></p>
					</div>
				</div>
			</div>

			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Cambios guardados correctamente.', 'portal-de-trabajo' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pdt-admin-form">
				<input type="hidden" name="action" value="pdt_save_application_editor" />
				<?php wp_nonce_field( 'pdt_save_application_editor', 'pdt_editor_nonce' ); ?>

				<div class="pdt-admin-card">
					<div class="pdt-card-head-flex">
						<div>
							<h2><?php esc_html_e( 'Campos del formulario', 'portal-de-trabajo' ); ?></h2>
							<p class="description"><?php esc_html_e( 'Usa los botones de flecha para reordenar los campos. El campo de subida de CV / selección de CV guardado se muestra automáticamente al final.', 'portal-de-trabajo' ); ?></p>
						</div>
						<button type="button" class="button button-secondary" data-pdt-add-field>
							+ <?php esc_html_e( 'Añadir campo', 'portal-de-trabajo' ); ?>
						</button>
					</div>

					<table class="widefat striped pdt-editor-table" data-pdt-fields-table>
						<thead>
							<tr>
								<th style="width:70px;"><?php esc_html_e( 'Orden', 'portal-de-trabajo' ); ?></th>
								<th><?php esc_html_e( 'Etiqueta', 'portal-de-trabajo' ); ?></th>
								<th><?php esc_html_e( 'Clave (slug)', 'portal-de-trabajo' ); ?></th>
								<th><?php esc_html_e( 'Tipo', 'portal-de-trabajo' ); ?></th>
								<th><?php esc_html_e( 'Placeholder / Opciones (select: sep. por comas)', 'portal-de-trabajo' ); ?></th>
								<th style="width:90px;"><?php esc_html_e( 'Obligatorio', 'portal-de-trabajo' ); ?></th>
								<th style="width:70px;"></th>
							</tr>
						</thead>
						<tbody data-pdt-fields-body>
							<?php foreach ( $fields as $idx => $field ) : ?>
								<?php $is_core = ! empty( $field['core'] ); ?>
								<tr data-field-row>
									<td>
										<button type="button" class="button button-small" data-move-up title="<?php esc_attr_e( 'Subir', 'portal-de-trabajo' ); ?>">&uarr;</button>
										<button type="button" class="button button-small" data-move-down title="<?php esc_attr_e( 'Bajar', 'portal-de-trabajo' ); ?>">&darr;</button>
									</td>
									<td>
										<input type="text" name="fields[<?php echo esc_attr( (string) $idx ); ?>][label]" value="<?php echo esc_attr( (string) $field['label'] ); ?>" class="regular-text" required />
									</td>
									<td>
										<input type="text" name="fields[<?php echo esc_attr( (string) $idx ); ?>][key]" value="<?php echo esc_attr( (string) $field['key'] ); ?>" class="small-text code" <?php echo $is_core ? 'readonly' : ''; ?> />
									</td>
									<td>
										<select name="fields[<?php echo esc_attr( (string) $idx ); ?>][type]">
											<option value="text" <?php selected( $field['type'], 'text' ); ?>><?php esc_html_e( 'Texto', 'portal-de-trabajo' ); ?></option>
											<option value="email" <?php selected( $field['type'], 'email' ); ?>><?php esc_html_e( 'Correo', 'portal-de-trabajo' ); ?></option>
											<option value="tel" <?php selected( $field['type'], 'tel' ); ?>><?php esc_html_e( 'Teléfono', 'portal-de-trabajo' ); ?></option>
											<option value="url" <?php selected( $field['type'], 'url' ); ?>><?php esc_html_e( 'URL', 'portal-de-trabajo' ); ?></option>
											<option value="textarea" <?php selected( $field['type'], 'textarea' ); ?>><?php esc_html_e( 'Área de texto', 'portal-de-trabajo' ); ?></option>
											<option value="select" <?php selected( $field['type'], 'select' ); ?>><?php esc_html_e( 'Lista desplegable', 'portal-de-trabajo' ); ?></option>
										</select>
									</td>
									<td>
										<input type="text" name="fields[<?php echo esc_attr( (string) $idx ); ?>][placeholder]" value="<?php echo esc_attr( (string) ( $field['placeholder'] ?? '' ) ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Placeholder', 'portal-de-trabajo' ); ?>" />
										<input type="text" name="fields[<?php echo esc_attr( (string) $idx ); ?>][options]" value="<?php echo esc_attr( (string) ( $field['options'] ?? '' ) ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Opciones (solo select): Op1, Op2', 'portal-de-trabajo' ); ?>" style="margin-top:4px;" />
									</td>
									<td style="text-align:center;">
										<input type="checkbox" name="fields[<?php echo esc_attr( (string) $idx ); ?>][required]" value="1" <?php checked( ! empty( $field['required'] ) ); ?> <?php echo $is_core ? 'onclick="return false;"' : ''; ?> />
									</td>
									<td>
										<?php if ( ! $is_core ) : ?>
											<button type="button" class="button button-link-delete" data-remove-row><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
										<?php else : ?>
											<span class="description"><?php esc_html_e( 'Base', 'portal-de-trabajo' ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="pdt-admin-card">
					<h2><?php esc_html_e( 'Plantillas de Correos HTML', 'portal-de-trabajo' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Variables disponibles:', 'portal-de-trabajo' ); ?>
						<code>{job_title}</code>, <code>{company_name}</code>, <code>{candidate_name}</code>, <code>{candidate_email}</code>, <code>{cover_letter}</code>, <code>{application_url}</code>, <code>{site_name}</code>
					</p>

					<h3><?php esc_html_e( 'Correo para el Empleador', 'portal-de-trabajo' ); ?></h3>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="pdt_emp_subj"><?php esc_html_e( 'Asunto', 'portal-de-trabajo' ); ?></label></th>
							<td><input id="pdt_emp_subj" type="text" name="employer_subject" value="<?php echo esc_attr( $emails['employer_subject'] ); ?>" class="large-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="pdt_emp_body"><?php esc_html_e( 'Cuerpo HTML', 'portal-de-trabajo' ); ?></label></th>
							<td><textarea id="pdt_emp_body" name="employer_body" rows="6" class="large-text code"><?php echo esc_textarea( $emails['employer_body'] ); ?></textarea></td>
						</tr>
					</table>

					<h3><?php esc_html_e( 'Correo de confirmación para el Candidato', 'portal-de-trabajo' ); ?></h3>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="pdt_cand_subj"><?php esc_html_e( 'Asunto', 'portal-de-trabajo' ); ?></label></th>
							<td><input id="pdt_cand_subj" type="text" name="candidate_subject" value="<?php echo esc_attr( $emails['candidate_subject'] ); ?>" class="large-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="pdt_cand_body"><?php esc_html_e( 'Cuerpo HTML', 'portal-de-trabajo' ); ?></label></th>
							<td><textarea id="pdt_cand_body" name="candidate_body" rows="6" class="large-text code"><?php echo esc_textarea( $emails['candidate_body'] ); ?></textarea></td>
						</tr>
					</table>
				</div>

				<div class="pdt-admin-footer-actions">
					<?php submit_button( __( 'Guardar formulario y correos', 'portal-de-trabajo' ), 'primary large', 'submit', false ); ?>
				</div>
			</form>
		</div>
		<?php
	}
}
