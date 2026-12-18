<?php
/**
 * Overridable Archive Template for /convocatorias/ (pdt_job archive & taxonomies).
 *
 * Theme override path: your-theme/portal-de-trabajo/jobs/archive-convocatorias.php
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();

$archive_title = is_tax()
	? single_term_title( '', false )
	: __( 'Convocatorias', 'portal-de-trabajo' );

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
		<header class="pdt-archive-header">
			<h1 class="pdt-archive-title"><?php echo esc_html( (string) $archive_title ); ?></h1>
			<p class="pdt-archive-subtitle"><?php esc_html_e( 'Consulta las convocatorias vigentes, bases, TDR y documentos oficiales publicados.', 'portal-de-trabajo' ); ?></p>
		</header>

		<?php echo do_shortcode( '[pdt_jobs' . $shortcode_atts . ']' ); ?>
	</div>
</main>
<?php
get_footer();
