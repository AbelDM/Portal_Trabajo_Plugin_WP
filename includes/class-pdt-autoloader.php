<?php
/**
 * Native PSR-4 Autoloader for Portal de trabajo.
 *
 * Maps the PortalDeTrabajo\ namespace directly to plugin files without
 * requiring Composer in production deployments.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo;

defined( 'ABSPATH' ) || exit;

/**
 * Class Autoloader
 */
final class Autoloader {

	/**
	 * Root namespace prefix.
	 */
	private const NAMESPACE_PREFIX = 'PortalDeTrabajo\\';

	/**
	 * Whether the autoloader has been registered.
	 *
	 * @var bool
	 */
	private static bool $registered = false;

	/**
	 * Registers the autoloader with SPL.
	 *
	 * @return void
	 */
	public static function register(): void {
		if ( self::$registered ) {
			return;
		}

		spl_autoload_register( array( self::class, 'autoload' ) );
		self::$registered = true;
	}

	/**
	 * Autoloads a class, interface, or trait in the PortalDeTrabajo namespace.
	 *
	 * Supports WordPress file naming conventions (class-pdt-*.php, interface-pdt-*.php,
	 * trait-pdt-*.php) as well as standard PSR-4 direct filenames as a fallback.
	 *
	 * @param string $class_name Fully-qualified class name.
	 * @return void
	 */
	public static function autoload( string $class_name ): void {
		$prefix_length = strlen( self::NAMESPACE_PREFIX );

		if ( strncmp( self::NAMESPACE_PREFIX, $class_name, $prefix_length ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class_name, $prefix_length );
		if ( '' === $relative_class ) {
			return;
		}

		$base_dir = PDT_PATH . 'includes' . DIRECTORY_SEPARATOR;
		$parts    = explode( '\\', $relative_class );
		$raw_name = array_pop( $parts );

		// Build WordPress-style lowercase hyphenated subdirectory path.
		$wp_sub_path = '';
		if ( ! empty( $parts ) ) {
			$wp_dirs     = array_map( array( self::class, 'normalize_segment' ), $parts );
			$wp_sub_path = implode( DIRECTORY_SEPARATOR, $wp_dirs ) . DIRECTORY_SEPARATOR;
		}

		$file_slug  = self::normalize_segment( $raw_name );
		$candidates = array(
			$base_dir . $wp_sub_path . 'class-pdt-' . $file_slug . '.php',
			$base_dir . $wp_sub_path . 'interface-pdt-' . $file_slug . '.php',
			$base_dir . $wp_sub_path . 'trait-pdt-' . $file_slug . '.php',
			$base_dir . $wp_sub_path . 'class-' . $file_slug . '.php',
			// Standard PSR-4 fallback.
			$base_dir . str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php',
		);

		foreach ( $candidates as $file ) {
			if ( is_readable( $file ) ) {
				require_once $file;
				return;
			}
		}
	}

	/**
	 * Converts a PascalCase / Snake_Case namespace segment to lowercase-hyphenated form.
	 *
	 * Examples:
	 *  - Post_Types  -> post-types
	 *  - FormEditor  -> form-editor
	 *  - JSON_LD     -> json-ld
	 *
	 * @param string $segment Raw namespace or class segment.
	 * @return string
	 */
	private static function normalize_segment( string $segment ): string {
		// Insert hyphens between camelCase / PascalCase boundaries without splitting acronyms unnecessarily.
		$segment = (string) preg_replace( '/([a-z0-9])([A-Z])/', '$1-$2', $segment );
		$segment = str_replace( '_', '-', $segment );
		$segment = (string) preg_replace( '/-+/', '-', $segment );

		return strtolower( trim( $segment, '-' ) );
	}
}
