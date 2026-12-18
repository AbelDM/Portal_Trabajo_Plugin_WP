<?php
/**
 * Embeddable Job Widget Module.
 *
 * Provides [pdt_widget_generator] with live preview generating a lightweight,
 * responsive <iframe> or <script> snippet for embedding job listings on external sites.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Embed;

use PortalDeTrabajo\Modules\Jobs\Module as Jobs_Module;
use PortalDeTrabajo\Plugin;
use PortalDeTrabajo\Template_Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Class Module
 */
final class Module {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Returns singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_shortcode( 'pdt_widget_generator', array( $this, 'render_widget_generator' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render_embed_endpoint' ) );
	}

	/**
	 * Renders [pdt_widget_generator] with live preview and copyable embed snippets.
	 *
	 * @return string
	 */
	public function render_widget_generator(): string {
		$categories = get_terms( array( 'taxonomy' => 'pdt_job_category', 'hide_empty' => false ) );
		$brand      = (string) Plugin::instance()->get_option( 'brand_color', '#4F46E5' );

		return Template_Loader::get_template_html(
			'embed/widget-generator.php',
			array(
				'categories'   => is_wp_error( $categories ) ? array() : $categories,
				'embed_base'   => add_query_arg( 'pdt_embed_widget', '1', home_url( '/' ) ),
				'script_base'  => add_query_arg( 'pdt_embed_script', '1', home_url( '/' ) ),
				'brand_color'  => $brand,
			)
		);
	}

	/**
	 * Handles public embed endpoints (?pdt_embed_widget=1 and ?pdt_embed_script=1).
	 *
	 * @return void
	 */
	public function maybe_render_embed_endpoint(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public embed widget parameters.
		if ( isset( $_GET['pdt_embed_script'] ) ) {
			$this->output_embed_loader_script();
			exit;
		}

		if ( ! isset( $_GET['pdt_embed_widget'] ) ) {
			return;
		}

		$limit    = isset( $_GET['limit'] ) ? max( 1, min( 25, absint( $_GET['limit'] ) ) ) : 5;
		$category = isset( $_GET['category'] ) ? sanitize_title( wp_unslash( (string) $_GET['category'] ) ) : '';
		$modality = isset( $_GET['modality'] ) ? sanitize_key( wp_unslash( (string) $_GET['modality'] ) ) : '';
		$theme    = isset( $_GET['theme'] ) && 'dark' === $_GET['theme'] ? 'dark' : 'light';
		$color    = isset( $_GET['color'] ) ? ( sanitize_hex_color( '#' . ltrim( sanitize_text_field( wp_unslash( (string) $_GET['color'] ) ), '#' ) ) ?: '#4F46E5' ) : (string) Plugin::instance()->get_option( 'brand_color', '#4F46E5' );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$query = new \WP_Query(
			Jobs_Module::build_query_args(
				array(
					'per_page' => $limit,
					'category' => $category,
					'modality' => $modality,
					'paged'    => 1,
				)
			)
		);

		// Allow cross-origin iframe embedding.
		header_remove( 'X-Frame-Options' );
		header( 'Content-Type: text/html; charset=utf-8' );

		Template_Loader::get_template(
			'embed/embed-iframe.php',
			array(
				'query' => $query,
				'theme' => $theme,
				'color' => $color,
			)
		);
		exit;
	}

	/**
	 * Outputs a tiny standalone JavaScript loader that mounts a responsive iframe.
	 *
	 * @return void
	 */
	private function output_embed_loader_script(): void {
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );

		$embed_url = esc_url_raw( add_query_arg( 'pdt_embed_widget', '1', home_url( '/' ) ) );
		?>
(function(){
  var s = document.currentScript;
  if(!s) return;
  var params = new URLSearchParams();
  ['limit','category','modality','theme','color'].forEach(function(k){
    var v = s.getAttribute('data-' + k);
    if(v) params.set(k, v);
  });
  var iframe = document.createElement('iframe');
  iframe.src = <?php echo wp_json_encode( $embed_url ); ?> + (params.toString() ? '&' + params.toString() : '');
  iframe.style.width = '100%';
  iframe.style.minHeight = '420px';
  iframe.style.border = '0';
  iframe.style.borderRadius = '14px';
  iframe.loading = 'lazy';
  iframe.setAttribute('title', 'Ofertas de empleo');
  s.parentNode.insertBefore(iframe, s);
})();
		<?php
	}
}
