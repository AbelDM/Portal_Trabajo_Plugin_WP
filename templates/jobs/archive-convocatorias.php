<?php
/**
 * Overridable Archive Template for /convocatorias/ (pdt_job archive & taxonomies).
 *
 * Intentionally omits extra title/subtitle above the filters so the active theme's
 * page title and layout are respected cleanly.
 *
 * Theme override path: your-theme/portal-de-trabajo/jobs/archive-convocatorias.php
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();

$shortcode_atts = '';
if ( is_tax( 'pdt_job_category' ) ) {
	$term = get_queried_object();
	if ( $term instanceof \WP_Term ) {
		$shortcode_atts = sprintf( ' category="%s"', esc_attr( $term->slug ) );
	}
} elseif ( is_tax( 'pdt_job_type' ) ) {
	$term = get_queried_object();
	if ( $term instanceof \WP_Term ) {
		$shortcode_atts = sprintf( ' job_type="%s"', esc_attr( $term->slug ) );
	}
}
?>
<main id="primary" class="site-main pdt-archive-page">
	<div class="pdt-archive-container">
		<?php echo do_shortcode( '[pdt_jobs' . $shortcode_atts . ']' ); ?>
	</div>
</main>
<?php
get_footer();
