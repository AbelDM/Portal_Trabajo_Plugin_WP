<?php
/**
 * Overridable template: Submit / Edit Resume Form ([pdt_submit_resume]).
 *
 * Theme override path: your-theme/portal-de-trabajo/resumes/resume-submit.php
 *
 * @var array<string, mixed> $resume
 * @var array<int, \WP_Term> $categories
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;

defined( 'ABSPATH' ) || exit;

$education  = ! empty( $resume['education'] ) ? $resume['education'] : array( array( 'institution' => '', 'qualification' => '', 'dates' => '', 'notes' => '' ) );
$experience = ! empty( $resume['experience'] ) ? $resume['experience'] : array( array( 'employer' => '', 'job_title' => '', 'dates' => '', 'notes' => '' ) );
$links      = ! empty( $resume['links'] ) ? $resume['links'] : array( array( 'name' => '', 'url' => '' ) );
?>
<div class="pdt-wrap pdt-resume-form-wrap">
	<form class="pdt-form pdt-card-surface" data-pdt-resume-form enctype="multipart/form-data">
		<input type="hidden" name="resume_id" value="<?php echo esc_attr( (string) $resume['id'] ); ?>" />

		<h3 class="pdt-section-title"><?php esc_html_e( 'Información profesional', 'portal-de-trabajo' ); ?></h3>
		<div class="pdt-field-row">
			<div class="pdt-field">
				<label for="pdt_res_name"><?php esc_html_e( 'Nombre completo *', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_res_name" type="text" name="candidate_name" value="<?php echo esc_attr( (string) $resume['name'] ); ?>" required />
			</div>
			<div class="pdt-field">
				<label for="pdt_res_title"><?php esc_html_e( 'Titular profesional *', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_res_title" type="text" name="candidate_title" value="<?php echo esc_attr( (string) $resume['candidate_title'] ); ?>" required placeholder="<?php esc_attr_e( 'Ej. Diseñadora UX/UI Senior', 'portal-de-trabajo' ); ?>" />
			</div>
		</div>

		<div class="pdt-field-row">
			<div class="pdt-field">
				<label for="pdt_res_email"><?php esc_html_e( 'Correo de contacto *', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_res_email" type="email" name="candidate_email" value="<?php echo esc_attr( (string) $resume['email'] ); ?>" required />
			</div>
			<div class="pdt-field">
				<label for="pdt_res_phone"><?php esc_html_e( 'Teléfono / WhatsApp', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_res_phone" type="tel" name="candidate_phone" value="<?php echo esc_attr( (string) $resume['phone'] ); ?>" />
			</div>
		</div>

		<div class="pdt-field-row">
			<div class="pdt-field">
				<label for="pdt_res_loc"><?php esc_html_e( 'Ubicación', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_res_loc" type="text" name="candidate_location" value="<?php echo esc_attr( (string) $resume['location'] ); ?>" placeholder="<?php esc_attr_e( 'Ej. Lima, Perú', 'portal-de-trabajo' ); ?>" />
			</div>
			<div class="pdt-field">
				<label for="pdt_res_cat"><?php esc_html_e( 'Categoría', 'portal-de-trabajo' ); ?></label>
				<select id="pdt_res_cat" name="resume_category">
					<option value=""><?php esc_html_e( 'Selecciona una categoría', 'portal-de-trabajo' ); ?></option>
					<?php foreach ( $categories as $cat ) : ?>
						<option value="<?php echo esc_attr( (string) $cat->term_id ); ?>" <?php selected( (int) $resume['category'], (int) $cat->term_id ); ?>>
							<?php echo esc_html( $cat->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>

		<div class="pdt-field">
			<label for="pdt_res_skills"><?php esc_html_e( 'Habilidades (separadas por comas)', 'portal-de-trabajo' ); ?></label>
			<input id="pdt_res_skills" type="text" name="candidate_skills" value="<?php echo esc_attr( (string) $resume['skills'] ); ?>" placeholder="Figma, React, WordPress, SEO" />
		</div>

		<div class="pdt-field">
			<label for="pdt_res_bio"><?php esc_html_e( 'Resumen profesional', 'portal-de-trabajo' ); ?></label>
			<textarea id="pdt_res_bio" name="candidate_bio" rows="5"><?php echo esc_textarea( (string) $resume['bio'] ); ?></textarea>
		</div>

		<!-- Repeatable Experience -->
		<div class="pdt-repeater" data-pdt-repeater="experience">
			<div class="pdt-repeater__head">
				<h3 class="pdt-section-title"><?php Icons::render( 'briefcase', array( 'size' => 18 ) ); ?> <?php esc_html_e( 'Experiencia laboral', 'portal-de-trabajo' ); ?></h3>
				<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-add-repeater="experience">
					<?php Icons::render( 'plus', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Añadir experiencia', 'portal-de-trabajo' ); ?>
				</button>
			</div>
			<div class="pdt-repeater__list" data-pdt-repeater-list="experience">
				<?php foreach ( $experience as $i => $exp ) : ?>
					<div class="pdt-repeater__item" data-repeater-item>
						<div class="pdt-field-row">
							<input type="text" name="experience[<?php echo esc_attr( (string) $i ); ?>][employer]" value="<?php echo esc_attr( (string) ( $exp['employer'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Empresa', 'portal-de-trabajo' ); ?>" />
							<input type="text" name="experience[<?php echo esc_attr( (string) $i ); ?>][job_title]" value="<?php echo esc_attr( (string) ( $exp['job_title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Cargo', 'portal-de-trabajo' ); ?>" />
							<input type="text" name="experience[<?php echo esc_attr( (string) $i ); ?>][dates]" value="<?php echo esc_attr( (string) ( $exp['dates'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Ej. 2022 - Actualidad', 'portal-de-trabajo' ); ?>" />
						</div>
						<textarea name="experience[<?php echo esc_attr( (string) $i ); ?>][notes]" rows="2" placeholder="<?php esc_attr_e( 'Logros y responsabilidades principales...', 'portal-de-trabajo' ); ?>"><?php echo esc_textarea( (string) ( $exp['notes'] ?? '' ) ); ?></textarea>
						<button type="button" class="pdt-btn pdt-btn--ghost pdt-btn--xs" data-pdt-remove-repeater><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Repeatable Education -->
		<div class="pdt-repeater" data-pdt-repeater="education">
			<div class="pdt-repeater__head">
				<h3 class="pdt-section-title"><?php Icons::render( 'graduation-cap', array( 'size' => 18 ) ); ?> <?php esc_html_e( 'Educación', 'portal-de-trabajo' ); ?></h3>
				<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-add-repeater="education">
					<?php Icons::render( 'plus', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Añadir estudio', 'portal-de-trabajo' ); ?>
				</button>
			</div>
			<div class="pdt-repeater__list" data-pdt-repeater-list="education">
				<?php foreach ( $education as $i => $edu ) : ?>
					<div class="pdt-repeater__item" data-repeater-item>
						<div class="pdt-field-row">
							<input type="text" name="education[<?php echo esc_attr( (string) $i ); ?>][institution]" value="<?php echo esc_attr( (string) ( $edu['institution'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Universidad / Institución', 'portal-de-trabajo' ); ?>" />
							<input type="text" name="education[<?php echo esc_attr( (string) $i ); ?>][qualification]" value="<?php echo esc_attr( (string) ( $edu['qualification'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Título / Carrera', 'portal-de-trabajo' ); ?>" />
							<input type="text" name="education[<?php echo esc_attr( (string) $i ); ?>][dates]" value="<?php echo esc_attr( (string) ( $edu['dates'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Ej. 2018 - 2022', 'portal-de-trabajo' ); ?>" />
						</div>
						<button type="button" class="pdt-btn pdt-btn--ghost pdt-btn--xs" data-pdt-remove-repeater><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- Repeatable Links -->
		<div class="pdt-repeater" data-pdt-repeater="links">
			<div class="pdt-repeater__head">
				<h3 class="pdt-section-title"><?php Icons::render( 'globe', array( 'size' => 18 ) ); ?> <?php esc_html_e( 'Enlaces / Portafolio', 'portal-de-trabajo' ); ?></h3>
				<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-add-repeater="links">
					<?php Icons::render( 'plus', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Añadir enlace', 'portal-de-trabajo' ); ?>
				</button>
			</div>
			<div class="pdt-repeater__list" data-pdt-repeater-list="links">
				<?php foreach ( $links as $i => $lnk ) : ?>
					<div class="pdt-repeater__item" data-repeater-item>
						<div class="pdt-field-row">
							<input type="text" name="links[<?php echo esc_attr( (string) $i ); ?>][name]" value="<?php echo esc_attr( (string) ( $lnk['name'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Ej. LinkedIn / GitHub', 'portal-de-trabajo' ); ?>" />
							<input type="url" name="links[<?php echo esc_attr( (string) $i ); ?>][url]" value="<?php echo esc_attr( (string) ( $lnk['url'] ?? '' ) ); ?>" placeholder="https://" />
						</div>
						<button type="button" class="pdt-btn pdt-btn--ghost pdt-btn--xs" data-pdt-remove-repeater><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<h3 class="pdt-section-title"><?php esc_html_e( 'Archivos y Privacidad', 'portal-de-trabajo' ); ?></h3>
		<div class="pdt-field-row">
			<div class="pdt-field">
				<label for="pdt_res_photo"><?php esc_html_e( 'Foto del candidato (PNG/JPG/WebP)', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_res_photo" type="file" name="candidate_photo" accept="image/png,image/jpeg,image/webp" />
			</div>
			<div class="pdt-field">
				<label for="pdt_res_cv"><?php esc_html_e( 'Archivo CV (PDF/DOC/DOCX — protegido)', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_res_cv" type="file" name="resume_cv" accept=".pdf,.doc,.docx" />
			</div>
		</div>

		<div class="pdt-field">
			<label for="pdt_res_privacy"><?php esc_html_e( '¿Quién puede ver tus datos de contacto y descargar tu CV?', 'portal-de-trabajo' ); ?></label>
			<select id="pdt_res_privacy" name="resume_privacy">
				<option value="employers" <?php selected( $resume['privacy'], 'employers' ); ?>><?php esc_html_e( 'Solo empleadores y administradores (Recomendado)', 'portal-de-trabajo' ); ?></option>
				<option value="logged_in" <?php selected( $resume['privacy'], 'logged_in' ); ?>><?php esc_html_e( 'Usuarios registrados en el portal', 'portal-de-trabajo' ); ?></option>
				<option value="public" <?php selected( $resume['privacy'], 'public' ); ?>><?php esc_html_e( 'Público (cualquier visitante)', 'portal-de-trabajo' ); ?></option>
			</select>
		</div>

		<div class="pdt-wizard__actions">
			<button type="submit" class="pdt-btn pdt-btn--primary pdt-btn--lg">
				<?php Icons::render( 'check-circle', array( 'size' => 18 ) ); ?>
				<span><?php esc_html_e( 'Guardar currículum', 'portal-de-trabajo' ); ?></span>
			</button>
		</div>
	</form>
</div>
