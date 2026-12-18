<?php
/**
 * Overridable template: Resumes Directory ([pdt_resumes]).
 *
 * Theme override path: your-theme/portal-de-trabajo/resumes/resume-listings.php
 *
 * @var \WP_Query            $query
 * @var array<int, \WP_Term> $categories
 * @var int                  $per_page
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Resumes\Module;
use PortalDeTrabajo\Template_Loader;

defined( 'ABSPATH' ) || exit;
?>
<div class="pdt-wrap pdt-resumes-directory" data-pdt-resumes data-per-page="<?php echo esc_attr( (string) $per_page ); ?>">
	<form class="pdt-hero-search" data-pdt-resume-search-form>
		<div class="pdt-hero-search__capsule">
			<div class="pdt-search-field">
				<?php Icons::render( 'search', array( 'size' => 18 ) ); ?>
				<input type="search" name="keywords" placeholder="<?php esc_attr_e( 'Perfil, habilidades o nombre...', 'portal-de-trabajo' ); ?>" />
			</div>
			<div class="pdt-search-divider" aria-hidden="true"></div>
			<div class="pdt-search-field">
				<?php Icons::render( 'map-pin', array( 'size' => 18 ) ); ?>
				<input type="text" name="location" placeholder="<?php esc_attr_e( 'Ciudad o país', 'portal-de-trabajo' ); ?>" />
			</div>
			<?php if ( ! empty( $categories ) ) : ?>
				<select name="category" class="pdt-select">
					<option value=""><?php esc_html_e( 'Todas las categorías', 'portal-de-trabajo' ); ?></option>
					<?php foreach ( $categories as $cat ) : ?>
						<option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<button type="submit" class="pdt-btn pdt-btn--primary"><?php esc_html_e( 'Buscar talento', 'portal-de-trabajo' ); ?></button>
		</div>
	</form>

	<div class="pdt-resumes-grid" data-pdt-resumes-results>
		<?php if ( ! empty( $query->posts ) ) : ?>
			<?php foreach ( $query->posts as $resume_post ) : ?>
				<?php
				if ( ! $resume_post instanceof \WP_Post ) {
					continue;
				}
				Template_Loader::get_template(
					'resumes/resume-card.php',
					array(
						'resume' => $resume_post,
						'meta'   => Module::get_resume_meta( $resume_post->ID ),
					)
				);
				?>
			<?php endforeach; ?>
		<?php else : ?>
			<div class="pdt-empty-state">
				<?php echo wp_kses( Icons::get_illustration( 'no-resumes' ), Icons::get_allowed_svg_html() ); ?>
				<h3><?php esc_html_e( 'Aún no hay currículums publicados', 'portal-de-trabajo' ); ?></h3>
				<p><?php esc_html_e( 'Vuelve pronto para descubrir nuevos perfiles profesionales.', 'portal-de-trabajo' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</div>
