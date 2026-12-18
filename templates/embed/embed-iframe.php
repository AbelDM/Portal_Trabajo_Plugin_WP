<?php
/**
 * Overridable template: Standalone Embeddable Iframe View.
 *
 * Theme override path: your-theme/portal-de-trabajo/embed/embed-iframe.php
 *
 * @var \WP_Query $query
 * @var string    $theme
 * @var string    $color
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Modules\Jobs\Module as Jobs_Module;

defined( 'ABSPATH' ) || exit;

$is_dark = 'dark' === $theme;
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
	<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<title><?php echo esc_html( get_bloginfo( 'name' ) . ' — ' . __( 'Ofertas de empleo', 'portal-de-trabajo' ) ); ?></title>
	<style>
		:root {
			--pdt-brand: <?php echo esc_html( $color ); ?>;
			--bg: <?php echo $is_dark ? '#0F172A' : '#FFFFFF'; ?>;
			--card: <?php echo $is_dark ? '#1E293B' : '#F8FAFC'; ?>;
			--border: <?php echo $is_dark ? '#334155' : '#E2E8F0'; ?>;
			--text: <?php echo $is_dark ? '#F8FAFC' : '#0F172A'; ?>;
			--muted: <?php echo $is_dark ? '#94A3B8' : '#64748B'; ?>;
		}
		* { box-sizing: border-box; }
		body { margin: 0; padding: 16px; background: var(--bg); color: var(--text); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
		.hdr { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
		.hdr h1 { font-size: 16px; margin: 0; }
		.hdr a { font-size: 12px; color: var(--pdt-brand); text-decoration: none; font-weight: 600; }
		.list { display: flex; flex-direction: column; gap: 10px; }
		.item { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 14px; background: var(--card); border: 1px solid var(--border); border-radius: 12px; text-decoration: none; color: inherit; transition: border-color .2s, transform .2s; }
		.item:hover { border-color: var(--pdt-brand); transform: translateY(-1px); }
		.title { font-weight: 600; font-size: 14px; margin: 0 0 3px; }
		.meta { font-size: 12px; color: var(--muted); }
		.pill { font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 999px; background: var(--pdt-brand); color: #fff; white-space: nowrap; }
	</style>
</head>
<body>
	<div class="hdr">
		<h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ver portal', 'portal-de-trabajo' ); ?> &rarr;</a>
	</div>
	<div class="list">
		<?php if ( $query->have_posts() ) : ?>
			<?php while ( $query->have_posts() ) : ?>
				<?php
				$query->the_post();
				$meta = Jobs_Module::get_job_meta( (int) get_the_ID() );
				?>
				<a class="item" href="<?php echo esc_url( (string) get_permalink() ); ?>" target="_blank" rel="noopener noreferrer">
					<div>
						<div class="title"><?php echo esc_html( get_the_title() ); ?></div>
						<div class="meta">
							<?php echo esc_html( '' !== $meta['company_name'] ? $meta['company_name'] : get_bloginfo( 'name' ) ); ?>
							<?php if ( '' !== $meta['location'] ) : ?>
								&middot; <?php echo esc_html( (string) $meta['location'] ); ?>
							<?php endif; ?>
						</div>
					</div>
					<span class="pill"><?php echo esc_html( Jobs_Module::get_modality_label( (string) $meta['modality'] ) ); ?></span>
				</a>
			<?php endwhile; ?>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<p class="meta"><?php esc_html_e( 'No hay ofertas activas en este momento.', 'portal-de-trabajo' ); ?></p>
		<?php endif; ?>
	</div>
</body>
</html>
