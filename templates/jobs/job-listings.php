<?php
/**
 * Overridable template: Convocatorias Directory & Enhanced Initial Filter ([pdt_jobs]).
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

$view_mode     = in_array( $atts['view'] ?? 'list', array( 'list', 'grid' ), true ) ? (string) $atts['view'] : 'list';
$show_filters  = 'false' !== (string) ( $atts['show_filters'] ?? 'true' );
$show_rss      = 'false' !== (string) ( $atts['show_rss'] ?? 'true' );
$scheme_class  = 'dark' === $color_scheme ? 'pdt-theme-dark' : ( 'auto' === $color_scheme ? 'pdt-theme-auto' : 'pdt-theme-light' );
$status_filter = (string) ( $filters['status_filter'] ?? 'open' );
?>
<div
	class="pdt-wrap pdt-jobs-directory <?php echo esc_attr( $scheme_class ); ?>"
	data-pdt-jobs
	data-author="<?php echo esc_attr( (string) $filters['author'] ); ?>"
	data-per-page="<?php echo esc_attr( (string) $filters['per_page'] ); ?>"
	data-view="<?php echo esc_attr( $view_mode ); ?>"
>
	<?php if ( $show_filters ) : ?>
		<form class="pdt-filter-box" data-pdt-search-form>
			<!-- Primary Search Row -->
			<div class="pdt-filter-box__main">
				<div class="pdt-search-field pdt-search-field--grow">
					<?php Icons::render( 'search', array( 'size' => 18 ) ); ?>
					<input
						type="search"
						name="keywords"
						value="<?php echo esc_attr( (string) $filters['keywords'] ); ?>"
						placeholder="<?php esc_attr_e( 'Buscar convocatoria por puesto, área o código...', 'portal-de-trabajo' ); ?>"
						aria-label="<?php esc_attr_e( 'Buscar convocatorias', 'portal-de-trabajo' ); ?>"
					/>
				</div>

				<div class="pdt-search-divider" aria-hidden="true"></div>

				<div class="pdt-search-field pdt-search-field--loc">
					<?php Icons::render( 'map-pin', array( 'size' => 18 ) ); ?>
					<input
						type="text"
						name="location"
						value="<?php echo esc_attr( (string) $filters['location'] ); ?>"
						placeholder="<?php esc_attr_e( 'Sede o ciudad', 'portal-de-trabajo' ); ?>"
						aria-label="<?php esc_attr_e( 'Filtrar por sede o ubicación', 'portal-de-trabajo' ); ?>"
					/>
				</div>

				<div class="pdt-filter-box__btns">
					<button type="submit" class="pdt-btn pdt-btn--primary">
						<?php Icons::render( 'search', array( 'size' => 15 ) ); ?>
						<span><?php esc_html_e( 'Buscar', 'portal-de-trabajo' ); ?></span>
					</button>
					<button type="button" class="pdt-btn pdt-btn--secondary pdt-mobile-filter-toggle" data-pdt-open-drawer aria-label="<?php esc_attr_e( 'Abrir filtros', 'portal-de-trabajo' ); ?>">
						<?php Icons::render( 'sliders', array( 'size' => 17 ) ); ?>
						<span><?php esc_html_e( 'Filtros', 'portal-de-trabajo' ); ?></span>
					</button>
				</div>
			</div>

			<!-- Secondary Structured Filters (Chips + Selects + Status) -->
			<div class="pdt-filter-drawer" data-pdt-drawer>
				<div class="pdt-filter-drawer__header">
					<strong><?php esc_html_e( 'Filtrar convocatorias', 'portal-de-trabajo' ); ?></strong>
					<button type="button" class="pdt-icon-btn" data-pdt-close-drawer aria-label="<?php esc_attr_e( 'Cerrar filtros', 'portal-de-trabajo' ); ?>">
						<?php Icons::render( 'x', array( 'size' => 18 ) ); ?>
					</button>
				</div>

				<div class="pdt-filter-box__sub">
					<div class="pdt-chips-group" role="group" aria-label="<?php esc_attr_e( 'Modalidad de trabajo', 'portal-de-trabajo' ); ?>">
						<?php
						$modalities = array(
							''       => __( 'Todas las modalidades', 'portal-de-trabajo' ),
							'onsite' => __( 'Presencial', 'portal-de-trabajo' ),
							'hybrid' => __( 'Híbrido', 'portal-de-trabajo' ),
							'remote' => __( 'Remoto', 'portal-de-trabajo' ),
						);
						foreach ( $modalities as $mod_slug => $mod_label ) :
							?>
							<button
								type="button"
								class="pdt-chip <?php echo (string) $filters['modality'] === $mod_slug ? 'is-active' : ''; ?>"
								data-filter-modality="<?php echo esc_attr( $mod_slug ); ?>"
							>
								<?php echo esc_html( $mod_label ); ?>
							</button>
						<?php endforeach; ?>
						<input type="hidden" name="modality" value="<?php echo esc_attr( (string) $filters['modality'] ); ?>" />
					</div>

					<div class="pdt-selects-group">
						<?php if ( ! empty( $categories ) ) : ?>
							<select name="category" class="pdt-select" aria-label="<?php esc_attr_e( 'Categoría / Área', 'portal-de-trabajo' ); ?>">
								<option value=""><?php esc_html_e( 'Todas las áreas', 'portal-de-trabajo' ); ?></option>
								<?php foreach ( $categories as $cat ) : ?>
									<option value="<?php echo esc_attr( $cat->slug ); ?>" <?php selected( $filters['category'], $cat->slug ); ?>>
										<?php echo esc_html( $cat->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>

						<?php if ( ! empty( $job_types ) ) : ?>
							<select name="job_type" class="pdt-select" aria-label="<?php esc_attr_e( 'Tipo de contrato', 'portal-de-trabajo' ); ?>">
								<option value=""><?php esc_html_e( 'Todos los tipos', 'portal-de-trabajo' ); ?></option>
								<?php foreach ( $job_types as $type ) : ?>
									<option value="<?php echo esc_attr( $type->slug ); ?>" <?php selected( $filters['job_type'], $type->slug ); ?>>
										<?php echo esc_html( $type->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>

						<select name="status_filter" class="pdt-select" aria-label="<?php esc_attr_e( 'Estado de convocatoria', 'portal-de-trabajo' ); ?>">
							<option value="open" <?php selected( $status_filter, 'open' ); ?>><?php esc_html_e( 'Solo vigentes', 'portal-de-trabajo' ); ?></option>
							<option value="all" <?php selected( $status_filter, 'all' ); ?>><?php esc_html_e( 'Vigentes y cerradas', 'portal-de-trabajo' ); ?></option>
						</select>

						<button type="button" class="pdt-btn pdt-btn--ghost pdt-btn--sm pdt-reset-filters-btn" title="<?php esc_attr_e( 'Limpiar filtros', 'portal-de-trabajo' ); ?>">
							<?php Icons::render( 'refresh', array( 'size' => 14 ) ); ?>
							<span><?php esc_html_e( 'Limpiar', 'portal-de-trabajo' ); ?></span>
						</button>
					</div>
				</div>
			</div>
		</form>
	<?php endif; ?>

	<div class="pdt-toolbar">
		<div class="pdt-toolbar__count">
			<strong data-pdt-found-count><?php echo esc_html( (string) $query->found_posts ); ?></strong>
			<span><?php echo esc_html( _n( 'convocatoria encontrada', 'convocatorias encontradas', (int) $query->found_posts, 'portal-de-trabajo' ) ); ?></span>
		</div>

		<div class="pdt-toolbar__actions">
			<?php do_action( 'pdt_jobs_toolbar_actions' ); ?>

			<?php if ( $show_rss ) : ?>
				<a href="<?php echo esc_url( $rss_url ); ?>" class="pdt-icon-btn" data-pdt-rss-link target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'Suscribirse por RSS', 'portal-de-trabajo' ); ?>">
					<?php Icons::render( 'rss', array( 'size' => 16 ) ); ?>
				</a>
			<?php endif; ?>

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
				<p><?php esc_html_e( 'Prueba con otros criterios de búsqueda o vuelve pronto para ver nuevas convocatorias.', 'portal-de-trabajo' ); ?></p>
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
