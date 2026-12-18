<?php
/**
 * Overridable template: Job Alert Creation Modal (Registered Users & Guests).
 *
 * Theme override path: your-theme/portal-de-trabajo/alerts/alert-modal.php
 *
 * @var bool   $is_logged_in
 * @var string $user_email
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;

defined( 'ABSPATH' ) || exit;
?>
<div class="pdt-modal" id="pdt-alert-modal" role="dialog" aria-modal="true" aria-labelledby="pdt-alert-modal-title" hidden>
	<div class="pdt-modal__backdrop" data-pdt-close-modal></div>
	<div class="pdt-modal__dialog pdt-modal__dialog--sm">
		<div class="pdt-modal__header">
			<div>
				<h3 id="pdt-alert-modal-title"><?php Icons::render( 'bell', array( 'size' => 18 ) ); ?> <?php esc_html_e( 'Crear alerta de empleo', 'portal-de-trabajo' ); ?></h3>
				<p class="pdt-modal__subtitle"><?php esc_html_e( 'Recibe automáticamente nuevas vacantes en tu correo.', 'portal-de-trabajo' ); ?></p>
			</div>
			<button type="button" class="pdt-icon-btn" data-pdt-close-modal aria-label="<?php esc_attr_e( 'Cerrar', 'portal-de-trabajo' ); ?>">
				<?php Icons::render( 'x', array( 'size' => 18 ) ); ?>
			</button>
		</div>

		<form class="pdt-form pdt-modal__body" data-pdt-alert-form>
			<div class="pdt-field">
				<label for="pdt_alert_name"><?php esc_html_e( 'Nombre de la alerta', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_alert_name" type="text" name="alert_name" placeholder="<?php esc_attr_e( 'Ej. Empleos Remotos de PHP', 'portal-de-trabajo' ); ?>" required />
			</div>

			<?php if ( ! $is_logged_in ) : ?>
				<div class="pdt-field">
					<label for="pdt_alert_guest_email"><?php esc_html_e( 'Tu correo electrónico *', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_alert_guest_email" type="email" name="guest_email" placeholder="nombre@correo.com" required />
					<p class="pdt-field-hint"><?php esc_html_e( 'Te enviaremos un enlace rápido para verificar tu correo y activar la alerta.', 'portal-de-trabajo' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="pdt-field-row">
				<div class="pdt-field">
					<label for="pdt_alert_keywords"><?php esc_html_e( 'Palabras clave', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_alert_keywords" type="text" name="keywords" placeholder="<?php esc_attr_e( 'Cargo o tecnología', 'portal-de-trabajo' ); ?>" />
				</div>
				<div class="pdt-field">
					<label for="pdt_alert_location"><?php esc_html_e( 'Ubicación', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_alert_location" type="text" name="location" placeholder="<?php esc_attr_e( 'Ciudad o país', 'portal-de-trabajo' ); ?>" />
				</div>
			</div>

			<input type="hidden" name="modality" value="" />
			<input type="hidden" name="category" value="" />

			<div class="pdt-field">
				<label for="pdt_alert_freq"><?php esc_html_e( 'Frecuencia de envío', 'portal-de-trabajo' ); ?></label>
				<select id="pdt_alert_freq" name="frequency">
					<option value="daily"><?php esc_html_e( 'Diaria', 'portal-de-trabajo' ); ?></option>
					<option value="weekly" selected><?php esc_html_e( 'Semanal', 'portal-de-trabajo' ); ?></option>
					<option value="biweekly"><?php esc_html_e( 'Quincenal', 'portal-de-trabajo' ); ?></option>
					<option value="monthly"><?php esc_html_e( 'Mensual', 'portal-de-trabajo' ); ?></option>
				</select>
			</div>

			<div class="pdt-modal__footer">
				<button type="button" class="pdt-btn pdt-btn--ghost" data-pdt-close-modal><?php esc_html_e( 'Cancelar', 'portal-de-trabajo' ); ?></button>
				<button type="submit" class="pdt-btn pdt-btn--primary">
					<?php Icons::render( 'bell', array( 'size' => 15 ) ); ?>
					<span><?php esc_html_e( 'Activar alerta', 'portal-de-trabajo' ); ?></span>
				</button>
			</div>
		</form>
	</div>
</div>
