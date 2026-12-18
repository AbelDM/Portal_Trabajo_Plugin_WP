<?php
/**
 * Overridable template: My Bookmarks ([pdt_my_bookmarks]).
 *
 * Displays tabbed favorite jobs and resumes with company logos / candidate photos
 * and private editable notes.
 *
 * Theme override path: your-theme/portal-de-trabajo/bookmarks/my-bookmarks.php
 *
 * @var array<int, array{post: \WP_Post, note: string}> $job_bookmarks
 * @var array<int, array{post: \WP_Post, note: string}> $resume_bookmarks
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Jobs\Module as Jobs_Module;

defined( 'ABSPATH' ) || exit;
?>
<div class="pdt-wrap pdt-bookmarks-wrap" data-pdt-bookmarks-tabs>
	<div class="pdt-tabs-nav" role="tablist">
		<button type="button" class="pdt-tab-btn is-active" data-tab-target="jobs" role="tab" aria-selected="true">
			<?php Icons::render( 'briefcase', array( 'size' => 16 ) ); ?>
			<span><?php esc_html_e( 'Ofertas guardadas', 'portal-de-trabajo' ); ?></span>
			<span class="pdt-tab-count"><?php echo esc_html( (string) count( $job_bookmarks ) ); ?></span>
		</button>
		<button type="button" class="pdt-tab-btn" data-tab-target="resumes" role="tab" aria-selected="false">
			<?php Icons::render( 'users', array( 'size' => 16 ) ); ?>
			<span><?php esc_html_e( 'Currículums guardados', 'portal-de-trabajo' ); ?></span>
			<span class="pdt-tab-count"><?php echo esc_html( (string) count( $resume_bookmarks ) ); ?></span>
		</button>
	</div>

	<!-- Saved Jobs Tab -->
	<div class="pdt-tab-panel is-active" data-tab-panel="jobs">
		<?php if ( empty( $job_bookmarks ) ) : ?>
			<div class="pdt-empty-state">
				<?php echo wp_kses( Icons::get_illustration( 'no-bookmarks' ), Icons::get_allowed_svg_html() ); ?>
				<h3><?php esc_html_e( 'No tienes ofertas guardadas aún', 'portal-de-trabajo' ); ?></h3>
				<p><?php esc_html_e( 'Haz clic en el icono de marcador en cualquier oferta para guardarla con tus notas personales.', 'portal-de-trabajo' ); ?></p>
			</div>
		<?php else : ?>
			<div class="pdt-bookmarks-list">
				<?php foreach ( $job_bookmarks as $entry ) : ?>
					<?php
					$post         = $entry['post'];
					$meta         = Jobs_Module::get_job_meta( $post->ID );
					$logo_url     = get_the_post_thumbnail_url( $post->ID, 'thumbnail' );
					$company_name = (string) ( $meta['company_name'] ?? '' );
					$initials     = Jobs_Module::get_company_initials( '' !== $company_name ? $company_name : $post->post_title );
					?>
					<article class="pdt-bookmark-item" data-bookmark-row="<?php echo esc_attr( (string) $post->ID ); ?>">
						<div class="pdt-job-card__logo">
							<?php if ( is_string( $logo_url ) && '' !== $logo_url ) : ?>
								<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $company_name ); ?>" loading="lazy" />
							<?php else : ?>
								<span class="pdt-logo-fallback" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
							<?php endif; ?>
						</div>
						<div class="pdt-bookmark-item__body">
							<div class="pdt-bookmark-item__head">
								<div>
									<h4><a href="<?php echo esc_url( (string) get_permalink( $post->ID ) ); ?>"><?php echo esc_html( $post->post_title ); ?></a></h4>
									<span class="pdt-job-card__company"><?php echo esc_html( $company_name ); ?></span>
								</div>
								<button type="button" class="pdt-icon-btn pdt-icon-btn--danger" data-pdt-bookmark data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>" data-post-type="pdt_job" data-remove-row="1" title="<?php esc_attr_e( 'Quitar favorito', 'portal-de-trabajo' ); ?>">
									<?php Icons::render( 'trash', array( 'size' => 15 ) ); ?>
								</button>
							</div>
							<div class="pdt-bookmark-note-form">
								<input type="text" class="pdt-input-inline" data-pdt-bm-note-input="<?php echo esc_attr( (string) $post->ID ); ?>" value="<?php echo esc_attr( $entry['note'] ); ?>" placeholder="<?php esc_attr_e( 'Añadir nota privada...', 'portal-de-trabajo' ); ?>" />
								<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-save-bm-note data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>">
									<?php esc_html_e( 'Guardar nota', 'portal-de-trabajo' ); ?>
								</button>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<!-- Saved Resumes Tab -->
	<div class="pdt-tab-panel" data-tab-panel="resumes">
		<?php if ( empty( $resume_bookmarks ) ) : ?>
			<div class="pdt-empty-state">
				<?php echo wp_kses( Icons::get_illustration( 'no-bookmarks' ), Icons::get_allowed_svg_html() ); ?>
				<h3><?php esc_html_e( 'No tienes currículums guardados', 'portal-de-trabajo' ); ?></h3>
				<p><?php esc_html_e( 'Guarda perfiles destacados del directorio de talento para revisarlos más tarde.', 'portal-de-trabajo' ); ?></p>
			</div>
		<?php else : ?>
			<div class="pdt-bookmarks-list">
				<?php foreach ( $resume_bookmarks as $entry ) : ?>
					<?php
					$post      = $entry['post'];
					$photo_url = get_the_post_thumbnail_url( $post->ID, 'thumbnail' );
					$title     = (string) get_post_meta( $post->ID, '_pdt_candidate_title', true );
					$initials  = Jobs_Module::get_company_initials( $post->post_title );
					?>
					<article class="pdt-bookmark-item" data-bookmark-row="<?php echo esc_attr( (string) $post->ID ); ?>">
						<div class="pdt-job-card__logo pdt-avatar--round">
							<?php if ( is_string( $photo_url ) && '' !== $photo_url ) : ?>
								<img src="<?php echo esc_url( $photo_url ); ?>" alt="<?php echo esc_attr( $post->post_title ); ?>" loading="lazy" />
							<?php else : ?>
								<span class="pdt-logo-fallback" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
							<?php endif; ?>
						</div>
						<div class="pdt-bookmark-item__body">
							<div class="pdt-bookmark-item__head">
								<div>
									<h4><a href="<?php echo esc_url( (string) get_permalink( $post->ID ) ); ?>"><?php echo esc_html( $post->post_title ); ?></a></h4>
									<span class="pdt-job-card__company"><?php echo esc_html( $title ); ?></span>
								</div>
								<button type="button" class="pdt-icon-btn pdt-icon-btn--danger" data-pdt-bookmark data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>" data-post-type="pdt_resume" data-remove-row="1" title="<?php esc_attr_e( 'Quitar favorito', 'portal-de-trabajo' ); ?>">
									<?php Icons::render( 'trash', array( 'size' => 15 ) ); ?>
								</button>
							</div>
							<div class="pdt-bookmark-note-form">
								<input type="text" class="pdt-input-inline" data-pdt-bm-note-input="<?php echo esc_attr( (string) $post->ID ); ?>" value="<?php echo esc_attr( $entry['note'] ); ?>" placeholder="<?php esc_attr_e( 'Añadir nota privada sobre este candidato...', 'portal-de-trabajo' ); ?>" />
								<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--xs" data-pdt-save-bm-note data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>">
									<?php esc_html_e( 'Guardar nota', 'portal-de-trabajo' ); ?>
								</button>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
