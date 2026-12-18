<?php
/**
 * Overridable template: Convocatorias Directory with Simple, Minimalist & Compact Filter ([pdt_jobs]).
 *
 * Theme override path: your-theme/portal-de-trabajo/jobs/job-listings.php
 *
 * @var \WP_Query             $query
 * @var array<string, mixed>  $filters
 * @var array<string, mixed>  $atts
 * @var array<int, \WP_Term>  $categories
 * @var array<int, \WP_Term>  $job_types
 * @var string                $rss_url
 * @var string                $color_scheme
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Jobs\Ajax;
use PortalDeTrabajo\Modules\Jobs\Module;
use PortalDeTrabajo\Template_Loader;

defined( 'ABSPATH' ) || exit;

$view_mode    = in_array( $atts['view'] ?? 'list', array( 'list', 'grid' ), true ) ? (string) $atts['view'] : 'list';
$show_filters = 'false' !== (string) ( $atts['show_filters'] ?? 'true' );
$scheme_class = 'dark' === $color_scheme ? 'pdt-theme-dark' : ( 'auto' === $color_scheme ? 'pdt-theme-auto' : 'pdt-theme-light' );
?>
<div
	class="pdt-wrap pdt-jobs-directory <?php echo esc_attr( $scheme_class ); ?>"
	data-pdt-jobs
	data-author="<?php echo esc_attr( (string) $filters['author'] ); ?>"
	data-per-page="<?php echo esc_attr( (string) $filters['per_page'] ); ?>"
	data-view="<?php echo esc_attr( $view_mode ); ?>"
>
	<?php if ( $show_filters ) : ?>
		<form class="pdt-compact-search" data-pdt-search-form>
			<div class="pdt-compact-search__bar">
				<div class="pdt-search-field pdt-search-field--grow">
					<?php Icons::render( 'search', array( 'size' => 17 ) ); ?>
					<input
						type="search"
						name="keywords"
						value="<?php echo esc_attr( (string) $filters['keywords'] ); ?>"
						placeholder="<?php esc_attr_e( 'Buscar por nombre o puesto...', 'portal-de-trabajo' ); ?>"
						aria-label="<?php esc_attr_e( 'Buscar por nombre o puesto', 'portal-de-trabajo' ); ?>"
					/>
				</div>

				<select name="modality" class="pdt-compact-select" aria-label="<?php esc_attr_e( 'Modalidad', 'portal-de-trabajo' ); ?>">
					<option value=""><?php esc_html_e( 'Modalidad', 'portal-de-trabajo' ); ?></option>
					<option value="onsite" <?php selected( $filters['modality'], 'onsite' ); ?>><?php esc_html_e( 'Presencial', 'portal-de-trabajo' ); ?></option>
					<option value="remote" <?php selected( $filters['modality'], 'remote' ); ?>><?php esc_html_e( 'Virtual', 'portal-de-trabajo' ); ?></option>
					<option value="hybrid" <?php selected( $filters['modality'], 'hybrid' ); ?>><?php esc_html_e( 'Híbrido', 'portal-de-trabajo' ); ?></option>
				</select>

				<?php if ( ! empty( $job_types ) ) : ?>
					<select name="job_type" class="pdt-compact-select" aria-label="<?php esc_attr_e( 'Tipo', 'portal-de-trabajo' ); ?>">
						<option value=""><?php esc_html_e( 'Tipo', 'portal-de-trabajo' ); ?></option>
						<?php foreach ( $job_types as $type ) : ?>
							<option value="<?php echo esc_attr( $type->slug ); ?>" <?php selected( $filters['job_type'], $type->slug ); ?>>
								<?php echo esc_html( $type->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>

				<?php if ( ! empty( $categories ) ) : ?>
					<select name="category" class="pdt-compact-select" aria-label="<?php esc_attr_e( 'Categoría', 'portal-de-trabajo' ); ?>">
						<option value=""><?php esc_html_e( 'Categoría', 'portal-de-trabajo' ); ?></option>
						<?php foreach ( $categories as $cat ) : ?>
							<option value="<?php echo esc_attr( $cat->slug ); ?>" <?php selected( $filters['category'], $cat->slug ); ?>>
								<?php echo esc_html( $cat->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>

				<input type="hidden" name="status_filter" value="all" />

				<button type="submit" class="pdt-btn pdt-btn--primary">
					<?php Icons::render( 'search', array( 'size' => 15 ) ); ?>
					<span><?php esc_html_e( 'Buscar', 'portal-de-trabajo' ); ?></span>
				</button>
			</div>
		</form>
	<?php endif; ?>

	<div class="pdt-toolbar">
		<div class="pdt-toolbar__count">
			<strong data-pdt-found-count><?php echo esc_html( (string) $query->found_posts ); ?></strong>
			<span><?php echo esc_html( _n( 'convocatoria publicada', 'convocatorias publicadas', (int) $query->found_posts, 'portal-de-trabajo' ) ); ?></span>
		</div>

		<div class="pdt-toolbar__actions">
			<?php do_action( 'pdt_jobs_toolbar_actions' ); ?>

			<div class="pdt-view-switcher" role="group" aria-label="<?php esc_attr_e( 'Cambiar vista', 'portal-de-trabajo' ); ?>">
				<button type="button" class="pdt-icon-btn <?php echo 'list' === $view_mode ? 'is-active' : ''; ?>" data-pdt-view="list" aria-label="<?php esc_attr_e( 'Vista de lista', 'portal-de-trabajo' ); ?>">
					<?php Icons::render( 'list', array( 'size' => 16 ) ); ?>
				</button>
				<button type="button" class="pdt-icon-btn <?php echo 'grid' === $view_mode ? 'is-active' : ''; ?>" data-pdt-view="grid" aria-label="<?php esc_attr_e( 'Vista de cuadrícula', 'portal-de-trabajo' ); ?>">
					<?php Icons::render( 'grid', array( 'size' => 16 ) ); ?>
				</button>
			</div>
		</div>
	</div>

	<div class="pdt-jobs-list pdt-view--<?php echo esc_attr( $view_mode ); ?>" data-pdt-results>
		<?php if ( $query->have_posts() ) : ?>
			<?php while ( $query->have_posts() ) : ?>
				<?php
				$query->the_post();
				$post = get_post();
				Template_Loader::get_template(
					'jobs/job-card.php',
					array(
						'job'  => $post,
						'meta' => Module::get_job_meta( $post->ID ),
						'view' => $view_mode,
					)
				);
				?>
			<?php endwhile; ?>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<div class="pdt-empty-state">
				<?php echo wp_kses( Icons::get_illustration( 'no-jobs' ), Icons::get_allowed_svg_html() ); ?>
				<h3><?php esc_html_e( 'No encontramos convocatorias disponibles', 'portal-de-trabajo' ); ?></h3>
				<p><?php esc_html_e( 'Prueba buscando con otro nombre o puesto, o vuelve pronto.', 'portal-de-trabajo' ); ?></p>
			</div>
		<?php endif; ?>
	</div>

	<div data-pdt-pagination>
		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Safely built in Ajax::render_pagination_html().
		echo Ajax::render_pagination_html( (int) $filters['paged'], (int) $query->max_num_pages );
		?>
	</div>
</div>
