<?php
/**
 * Overridable template: Embeddable Job Widget Generator ([pdt_widget_generator]).
 *
 * Theme override path: your-theme/portal-de-trabajo/embed/widget-generator.php
 *
 * @var array<int, \WP_Term> $categories
 * @var string               $embed_base
 * @var string               $script_base
 * @var string               $brand_color
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;

defined( 'ABSPATH' ) || exit;
?>
<div class="pdt-wrap pdt-embed-generator" data-pdt-widget-generator data-embed-base="<?php echo esc_url( $embed_base ); ?>" data-script-base="<?php echo esc_url( $script_base ); ?>">
	<div class="pdt-embed-grid">
		<div class="pdt-card-surface pdt-form">
			<h3><?php Icons::render( 'code', array( 'size' => 18 ) ); ?> <?php esc_html_e( 'Personaliza tu Widget Embebible', 'portal-de-trabajo' ); ?></h3>
			<p class="pdt-field-hint"><?php esc_html_e( 'Configura los filtros y copia el código para mostrar ofertas actualizadas en cualquier sitio web externo.', 'portal-de-trabajo' ); ?></p>

			<div class="pdt-field">
				<label for="pdt_emb_limit"><?php esc_html_e( 'Cantidad de ofertas', 'portal-de-trabajo' ); ?></label>
				<input id="pdt_emb_limit" type="number" min="1" max="20" value="5" data-embed-opt="limit" />
			</div>

			<div class="pdt-field">
				<label for="pdt_emb_cat"><?php esc_html_e( 'Categoría', 'portal-de-trabajo' ); ?></label>
				<select id="pdt_emb_cat" data-embed-opt="category">
					<option value=""><?php esc_html_e( 'Todas las categorías', 'portal-de-trabajo' ); ?></option>
					<?php foreach ( $categories as $cat ) : ?>
						<option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="pdt-field">
				<label for="pdt_emb_mod"><?php esc_html_e( 'Modalidad', 'portal-de-trabajo' ); ?></label>
				<select id="pdt_emb_mod" data-embed-opt="modality">
					<option value=""><?php esc_html_e( 'Todas', 'portal-de-trabajo' ); ?></option>
					<option value="remote"><?php esc_html_e( 'Remoto', 'portal-de-trabajo' ); ?></option>
					<option value="hybrid"><?php esc_html_e( 'Híbrido', 'portal-de-trabajo' ); ?></option>
					<option value="onsite"><?php esc_html_e( 'Presencial', 'portal-de-trabajo' ); ?></option>
				</select>
			</div>

			<div class="pdt-field-row">
				<div class="pdt-field">
					<label for="pdt_emb_theme"><?php esc_html_e( 'Tema', 'portal-de-trabajo' ); ?></label>
					<select id="pdt_emb_theme" data-embed-opt="theme">
						<option value="light"><?php esc_html_e( 'Claro', 'portal-de-trabajo' ); ?></option>
						<option value="dark"><?php esc_html_e( 'Oscuro', 'portal-de-trabajo' ); ?></option>
					</select>
				</div>
				<div class="pdt-field">
					<label for="pdt_emb_color"><?php esc_html_e( 'Color de acento', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_emb_color" type="color" value="<?php echo esc_attr( $brand_color ); ?>" data-embed-opt="color" />
				</div>
			</div>

			<div class="pdt-field">
				<label><?php esc_html_e( 'Código <iframe> responsivo', 'portal-de-trabajo' ); ?></label>
				<textarea rows="3" readonly class="pdt-code-output" data-embed-iframe-code></textarea>
				<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-copy-target="[data-embed-iframe-code]">
					<?php Icons::render( 'copy', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Copiar iframe', 'portal-de-trabajo' ); ?>
				</button>
			</div>

			<div class="pdt-field">
				<label><?php esc_html_e( 'Código <script> ligero', 'portal-de-trabajo' ); ?></label>
				<textarea rows="2" readonly class="pdt-code-output" data-embed-script-code></textarea>
				<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-copy-target="[data-embed-script-code]">
					<?php Icons::render( 'copy', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Copiar script', 'portal-de-trabajo' ); ?>
				</button>
			</div>
		</div>

		<div class="pdt-embed-preview-col">
			<div class="pdt-preview-banner">
				<strong><?php esc_html_e( 'Vista previa en vivo', 'portal-de-trabajo' ); ?></strong>
			</div>
			<iframe
				src="<?php echo esc_url( add_query_arg( array( 'limit' => 5, 'theme' => 'light', 'color' => ltrim( $brand_color, '#' ) ), $embed_base ) ); ?>"
				class="pdt-embed-live-frame"
				data-embed-live-frame
				title="<?php esc_attr_e( 'Vista previa del widget de ofertas', 'portal-de-trabajo' ); ?>"
			></iframe>
		</div>
	</div>
</div>
