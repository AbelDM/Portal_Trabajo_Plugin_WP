<?php
/**
 * Plugin Name:       Portal de trabajo
 * Plugin URI:        https://github.com/AbelDM/Portal_Trabajo_Plugin_WP
 * Description:       Portal de convocatorias laborales y generales para WordPress (inspirado en WP Job Manager): categorías, tipos editables, postulaciones con dashboard de candidaturas, gestor de currículums, TDR/enlaces, campos manuales y personalización total de fuentes, botones, fondos y hover.
 * Version:           2.11.1
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Author:            Abel Daza
 * Author URI:        https://github.com/AbelDM
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       portal-de-trabajo
 * Domain Path:       /languages
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

// Plugin constants.
define( 'PDT_VERSION', '2.11.1' );
define( 'PDT_DB_VERSION', '1.0.0' );
define( 'PDT_MIN_PHP', '8.2' );
define( 'PDT_MIN_WP', '6.6' );
define( 'PDT_FILE', __FILE__ );
define( 'PDT_PATH', plugin_dir_path( __FILE__ ) );
define( 'PDT_URL', plugin_dir_url( __FILE__ ) );
define( 'PDT_BASENAME', plugin_basename( __FILE__ ) );

// Verify minimum PHP version before loading PHP 8.2+ classes.
if ( version_compare( PHP_VERSION, PDT_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: Required PHP version, 2: Current PHP version. */
						__( 'Portal de trabajo requiere PHP %1$s o superior. Tu servidor ejecuta PHP %2$s.', 'portal-de-trabajo' ),
						PDT_MIN_PHP,
						PHP_VERSION
					)
				)
			);
		}
	);
	return;
}

// Register native PSR-4 autoloader (zero Composer dependencies required in production).
require_once PDT_PATH . 'includes/class-pdt-autoloader.php';
PortalDeTrabajo\Autoloader::register();

// Activation and deactivation lifecycle hooks.
register_activation_hook( PDT_FILE, array( PortalDeTrabajo\Installer::class, 'activate' ) );
register_deactivation_hook( PDT_FILE, array( PortalDeTrabajo\Installer::class, 'deactivate' ) );

/**
 * Returns the main plugin instance.
 *
 * @return PortalDeTrabajo\Plugin
 */
function pdt(): PortalDeTrabajo\Plugin {
	return PortalDeTrabajo\Plugin::instance();
}

// Boot the plugin once all plugins are loaded.
add_action( 'plugins_loaded', 'pdt', 10 );
