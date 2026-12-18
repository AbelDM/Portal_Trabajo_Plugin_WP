<?php
/**
 * Overridable template loader for Portal de trabajo.
 *
 * Allows themes to override plugin templates by placing files inside:
 *   your-theme/portal-de-trabajo/{template-name}.php
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo;

defined( 'ABSPATH' ) || exit;

/**
 * Class Template_Loader
 */
final class Template_Loader {

	/**
	 * Theme override directory name.
	 */
	public const THEME_DIR = 'portal-de-trabajo';

	/**
	 * Locates a template file checking child theme, parent theme, and plugin defaults.
	 *
	 * @param string $template_name Relative template path (e.g., 'jobs/job-card.php').
	 * @return string Absolute path to the located template, or empty string if not found.
	 */
	public static function locate( string $template_name ): string {
		$template_name = ltrim( str_replace( '\\', '/', $template_name ), '/' );

		// Prevent directory traversal.
		if ( str_contains( $template_name, '..' ) ) {
			return '';
		}

		$theme_paths = array(
			trailingslashit( self::THEME_DIR ) . $template_name,
		);

		$template = locate_template( $theme_paths );

		if ( '' === $template ) {
			$plugin_template = PDT_PATH . 'templates/' . $template_name;
			if ( is_readable( $plugin_template ) ) {
				$template = $plugin_template;
			}
		}

		/**
		 * Filters the located template path.
		 *
		 * @param string $template      Absolute file path.
		 * @param string $template_name Requested relative template name.
		 */
		$filtered = (string) apply_filters( 'pdt_locate_template', $template, $template_name );

		return is_readable( $filtered ) ? $filtered : '';
	}

	/**
	 * Includes a template file and passes variables via $args.
	 *
	 * @param string               $template_name Relative template path.
	 * @param array<string, mixed> $args          Data passed to the template.
	 * @return void
	 */
	public static function get_template( string $template_name, array $args = array() ): void {
		$template_file = self::locate( $template_name );

		if ( '' === $template_file ) {
			return;
		}

		/**
		 * Fires before a Portal de trabajo template is rendered.
		 *
		 * @param string               $template_name Relative template name.
		 * @param string               $template_file Absolute template path.
		 * @param array<string, mixed> $args          Template arguments.
		 */
		do_action( 'pdt_before_template_part', $template_name, $template_file, $args );

		// Expose $args directly and safely extract non-conflicting keys for convenience.
		if ( ! empty( $args ) ) {
			// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Controlled template scope.
			extract( $args, EXTR_SKIP );
		}

		include $template_file;

		/**
		 * Fires after a Portal de trabajo template is rendered.
		 *
		 * @param string               $template_name Relative template name.
		 * @param string               $template_file Absolute template path.
		 * @param array<string, mixed> $args          Template arguments.
		 */
		do_action( 'pdt_after_template_part', $template_name, $template_file, $args );
	}

	/**
	 * Returns rendered template output as a string.
	 *
	 * @param string               $template_name Relative template path.
	 * @param array<string, mixed> $args          Data passed to the template.
	 * @return string
	 */
	public static function get_template_html( string $template_name, array $args = array() ): string {
		ob_start();
		self::get_template( $template_name, $args );
		return (string) ob_get_clean();
	}
}
