<?php
/**
 * Overridable template: Multi-step Job Submission Wizard ([pdt_submit_job]).
 *
 * Theme override path: your-theme/portal-de-trabajo/jobs/job-submit-wizard.php
 *
 * @var array<string, mixed> $job_data
 * @var array<int, \WP_Term> $categories
 * @var array<int, \WP_Term> $job_types
 * @var array<string, mixed> $settings
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;

defined( 'ABSPATH' ) || exit;

$max_logo_mb = max( 1, (int) ( $settings['job_logo_max_size_mb'] ?? 2 ) );
?>
<div class="pdt-wrap pdt-wizard" data-pdt-job-wizard>
	<div class="pdt-wizard__progress" role="tablist">
		<div class="pdt-wizard__step is-active" data-step-indicator="1">
			<span class="pdt-wizard__step-num">1</span>
			<span><?php esc_html_e( 'Detalles de la oferta', 'portal-de-trabajo' ); ?></span>
		</div>
		<div class="pdt-wizard__step" data-step-indicator="2">
			<span class="pdt-wizard__step-num">2</span>
			<span><?php esc_html_e( 'Empresa y logotipo', 'portal-de-trabajo' ); ?></span>
		</div>
		<div class="pdt-wizard__step" data-step-indicator="3">
			<span class="pdt-wizard__step-num">3</span>
			<span><?php esc_html_e( 'Vista previa y publicar', 'portal-de-trabajo' ); ?></span>
		</div>
	</div>

	<form class="pdt-form" data-pdt-wizard-form novalidate>
		<input type="hidden" name="job_id" value="<?php echo esc_attr( (string) $job_data['id'] ); ?>" />
		<input type="hidden" name="logo_id" value="<?php echo esc_attr( (string) $job_data['logo_id'] ); ?>" />
		<input type="hidden" name="captcha_token" value="" />

		<!-- STEP 1: Job Info -->
		<div class="pdt-wizard__panel is-active" data-step-panel="1">
			<div class="pdt-field">
				<label for="pdt_wiz_title"><?php esc_html_e( 'Título del puesto *', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_wiz_title" type="text" name="job_title" value="<?php echo esc_attr( (string) $job_data['title'] ); ?>" required placeholder="<?php esc_attr_e( 'Ej. Desarrollador Full-Stack Senior (React / PHP)', 'portal-de-trabajo' ); ?>" />
			</div>

			<div class="pdt-field-row">
				<div class="pdt-field">
					<label for="pdt_wiz_location"><?php esc_html_e( 'Ubicación', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_wiz_location" type="text" name="job_location" value="<?php echo esc_attr( (string) $job_data['location'] ); ?>" placeholder="<?php esc_attr_e( 'Ej. Lima, Perú / Remoto LATAM', 'portal-de-trabajo' ); ?>" />
				</div>
				<div class="pdt-field">
					<label for="pdt_wiz_modality"><?php esc_html_e( 'Modalidad', 'portal-de-trabajo' ); ?></label>
					<select id="pdt_wiz_modality" name="job_modality">
						<option value="remote" <?php selected( $job_data['modality'], 'remote' ); ?>><?php esc_html_e( 'Remoto', 'portal-de-trabajo' ); ?></option>
						<option value="hybrid" <?php selected( $job_data['modality'], 'hybrid' ); ?>><?php esc_html_e( 'Híbrido', 'portal-de-trabajo' ); ?></option>
						<option value="onsite" <?php selected( $job_data['modality'], 'onsite' ); ?>><?php esc_html_e( 'Presencial', 'portal-de-trabajo' ); ?></option>
					</select>
				</div>
			</div>

			<div class="pdt-field-row">
				<div class="pdt-field">
					<label for="pdt_wiz_cat"><?php esc_html_e( 'Categoría', 'portal-de-trabajo' ); ?></label>
					<select id="pdt_wiz_cat" name="job_category">
						<option value=""><?php esc_html_e( 'Selecciona una categoría', 'portal-de-trabajo' ); ?></option>
						<?php foreach ( $categories as $cat ) : ?>
							<option value="<?php echo esc_attr( (string) $cat->term_id ); ?>" <?php selected( (int) $job_data['category'], (int) $cat->term_id ); ?>>
								<?php echo esc_html( $cat->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="pdt-field">
					<label for="pdt_wiz_type"><?php esc_html_e( 'Tipo de jornada', 'portal-de-trabajo' ); ?></label>
					<select id="pdt_wiz_type" name="job_type">
						<option value=""><?php esc_html_e( 'Selecciona tipo de jornada', 'portal-de-trabajo' ); ?></option>
						<?php foreach ( $job_types as $type ) : ?>
							<option value="<?php echo esc_attr( (string) $type->term_id ); ?>" <?php selected( (int) $job_data['job_type'], (int) $type->term_id ); ?>>
								<?php echo esc_html( $type->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div class="pdt-field">
				<label for="pdt_wiz_desc"><?php esc_html_e( 'Descripción del puesto *', 'portal-de-trabajo' ); ?></label>
				<textarea id="pdt_wiz_desc" name="job_description" rows="7" required placeholder="<?php esc_attr_e( 'Responsabilidades, requisitos, beneficios y cultura del equipo...', 'portal-de-trabajo' ); ?>"><?php echo esc_textarea( (string) $job_data['description'] ); ?></textarea>
			</div>

			<div class="pdt-field">
				<label for="pdt_wiz_tags"><?php esc_html_e( 'Etiquetas / Habilidades (separadas por comas)', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_wiz_tags" type="text" name="job_tags" value="<?php echo esc_attr( (string) $job_data['tags'] ); ?>" placeholder="PHP, WordPress, React, SQL" />
			</div>

			<div class="pdt-wizard__actions">
				<button type="button" class="pdt-btn pdt-btn--secondary" data-pdt-save-draft>
					<?php esc_html_e( 'Guardar borrador', 'portal-de-trabajo' ); ?>
				</button>
				<button type="button" class="pdt-btn pdt-btn--primary" data-pdt-next-step="2">
					<?php esc_html_e( 'Siguiente: Empresa', 'portal-de-trabajo' ); ?>
					<?php Icons::render( 'arrow-right', array( 'size' => 16 ) ); ?>
				</button>
			</div>
		</div>

		<!-- STEP 2: Company, Salary & Logo -->
		<div class="pdt-wizard__panel" data-step-panel="2">
			<div class="pdt-field-row">
				<div class="pdt-field">
					<label for="pdt_wiz_company"><?php esc_html_e( 'Nombre de la empresa *', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_wiz_company" type="text" name="company_name" value="<?php echo esc_attr( (string) $job_data['company_name'] ); ?>" required />
				</div>
				<div class="pdt-field">
					<label for="pdt_wiz_website"><?php esc_html_e( 'Sitio web de la empresa', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_wiz_website" type="url" name="company_website" value="<?php echo esc_attr( (string) $job_data['company_website'] ); ?>" placeholder="https://" />
				</div>
			</div>

			<div class="pdt-field-row">
				<div class="pdt-field">
					<label for="pdt_wiz_contact"><?php esc_html_e( 'Correo o URL de postulación', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_wiz_contact" type="text" name="application_contact" value="<?php echo esc_attr( (string) $job_data['application_contact'] ); ?>" />
				</div>
				<div class="pdt-field">
					<label for="pdt_wiz_deadline"><?php esc_html_e( 'Fecha límite de postulación', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_wiz_deadline" type="date" name="application_deadline" value="<?php echo esc_attr( (string) $job_data['deadline'] ); ?>" />
				</div>
			</div>

			<?php if ( ! empty( $settings['job_enable_salary_fields'] ) ) : ?>
				<div class="pdt-field-row pdt-field-row--4">
					<div class="pdt-field">
						<label for="pdt_wiz_smin"><?php esc_html_e( 'Salario mín.', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_wiz_smin" type="number" step="0.01" name="salary_min" value="<?php echo esc_attr( (string) $job_data['salary_min'] ); ?>" />
					</div>
					<div class="pdt-field">
						<label for="pdt_wiz_smax"><?php esc_html_e( 'Salario máx.', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_wiz_smax" type="number" step="0.01" name="salary_max" value="<?php echo esc_attr( (string) $job_data['salary_max'] ); ?>" />
					</div>
					<div class="pdt-field">
						<label for="pdt_wiz_curr"><?php esc_html_e( 'Moneda', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_wiz_curr" type="text" maxlength="5" name="salary_currency" value="<?php echo esc_attr( (string) $job_data['salary_currency'] ); ?>" />
					</div>
					<div class="pdt-field">
						<label for="pdt_wiz_unit"><?php esc_html_e( 'Periodo', 'portal-de-trabajo' ); ?></label>
						<select id="pdt_wiz_unit" name="salary_unit">
							<option value="MONTH" <?php selected( $job_data['salary_unit'], 'MONTH' ); ?>><?php esc_html_e( 'Mensual', 'portal-de-trabajo' ); ?></option>
							<option value="YEAR" <?php selected( $job_data['salary_unit'], 'YEAR' ); ?>><?php esc_html_e( 'Anual', 'portal-de-trabajo' ); ?></option>
							<option value="HOUR" <?php selected( $job_data['salary_unit'], 'HOUR' ); ?>><?php esc_html_e( 'Por hora', 'portal-de-trabajo' ); ?></option>
						</select>
					</div>
				</div>
			<?php endif; ?>

			<div class="pdt-field">
				<label><?php esc_html_e( 'Logotipo de la empresa', 'portal-de-trabajo' ); ?></label>
				<div class="pdt-upload-dropzone" data-pdt-logo-dropzone>
					<div class="pdt-upload-preview" data-pdt-logo-preview>
						<?php if ( ! empty( $job_data['logo_url'] ) ) : ?>
							<img src="<?php echo esc_url( (string) $job_data['logo_url'] ); ?>" alt="" />
						<?php else : ?>
							<?php Icons::render( 'upload', array( 'size' => 24 ) ); ?>
						<?php endif; ?>
					</div>
					<div>
						<label class="pdt-btn pdt-btn--secondary pdt-btn--sm">
							<?php esc_html_e( 'Seleccionar logotipo', 'portal-de-trabajo' ); ?>
							<input type="file" accept="image/png,image/jpeg,image/webp" data-pdt-logo-input hidden />
						</label>
						<p class="pdt-field-hint">
							<?php
							printf(
								/* translators: %d: Max logo size in MB. */
								esc_html__( 'Sugerencia: formato cuadrado (400×400 px). PNG, JPG o WebP. Máx. %d MB.', 'portal-de-trabajo' ),
								esc_html( (string) $max_logo_mb )
							);
							?>
						</p>
					</div>
				</div>
			</div>

			<div class="pdt-wizard__actions">
				<button type="button" class="pdt-btn pdt-btn--ghost" data-pdt-prev-step="1">
					<?php Icons::render( 'arrow-left', array( 'size' => 16 ) ); ?>
					<?php esc_html_e( 'Anterior', 'portal-de-trabajo' ); ?>
				</button>
				<button type="button" class="pdt-btn pdt-btn--primary" data-pdt-preview-step>
					<?php Icons::render( 'eye', array( 'size' => 16 ) ); ?>
					<?php esc_html_e( 'Vista Previa', 'portal-de-trabajo' ); ?>
				</button>
			</div>
		</div>

		<!-- STEP 3: Live Preview & Publish -->
		<div class="pdt-wizard__panel" data-step-panel="3">
			<div class="pdt-preview-banner">
				<strong><?php esc_html_e( 'Vista previa en vivo', 'portal-de-trabajo' ); ?></strong>
				<span><?php esc_html_e( 'Así verán los candidatos tu oferta en el portal.', 'portal-de-trabajo' ); ?></span>
			</div>

			<div class="pdt-preview-stage" data-pdt-preview-stage></div>

			<div class="pdt-wizard__actions">
				<button type="button" class="pdt-btn pdt-btn--ghost" data-pdt-prev-step="2">
					<?php Icons::render( 'arrow-left', array( 'size' => 16 ) ); ?>
					<?php esc_html_e( 'Editar detalles', 'portal-de-trabajo' ); ?>
				</button>
				<button type="button" class="pdt-btn pdt-btn--primary pdt-btn--lg" data-pdt-publish-job>
					<?php Icons::render( 'check-circle', array( 'size' => 18 ) ); ?>
					<?php esc_html_e( 'Publicar oferta', 'portal-de-trabajo' ); ?>
				</button>
			</div>
		</div>
	</form>
</div>
