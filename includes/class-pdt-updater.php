<?php
/**
 * Self-hosted GitHub auto-updater for Portal de trabajo.
 *
 * Reads a remote JSON manifest via wp_remote_get(), caches it in a transient,
 * and integrates with WordPress native plugin update filters.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo;

defined( 'ABSPATH' ) || exit;

/**
 * Class Updater
 */
final class Updater {

	/**
	 * Default remote info.json URL on GitHub.
	 */
	public const DEFAULT_INFO_URL = 'https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/portal-de-trabajo/info.json';

	/**
	 * Transient key for caching remote manifest data.
	 */
	private const TRANSIENT_KEY = 'pdt_github_update_info';

	/**
	 * Cache lifetime in seconds (2 hours for responsive update detection).
	 */
	private const CACHE_TTL = 2 * HOUR_IN_SECONDS;

	/**
	 * Plugin slug.
	 */
	private const PLUGIN_SLUG = 'portal-de-trabajo';

	/**
	 * Registers updater hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'pre_set_site_transient_update_plugins', array( self::class, 'check_for_update' ) );
		add_filter( 'site_transient_update_plugins', array( self::class, 'check_for_update' ) );
		add_filter( 'plugins_api', array( self::class, 'plugin_info' ), 20, 3 );
		add_action( 'upgrader_process_complete', array( self::class, 'purge_cache' ), 10, 2 );
		add_action( 'admin_init', array( self::class, 'handle_manual_check' ) );
		add_action( 'admin_notices', array( self::class, 'render_manual_check_notice' ) );
	}

	/**
	 * Returns the configured remote info.json URL (auto-corrects legacy placeholder URL).
	 *
	 * @return string
	 */
	public static function get_info_url(): string {
		$configured = (string) Plugin::instance()->get_option( 'updater_info_url', self::DEFAULT_INFO_URL );
		$configured = trim( $configured );
		if ( '' === $configured || str_contains( $configured, '/usuario/' ) ) {
			$configured = self::DEFAULT_INFO_URL;
		}

		/**
		 * Filters the remote info.json URL used by the GitHub updater.
		 *
		 * @param string $url Remote manifest URL.
		 */
		$url = (string) apply_filters( 'pdt_updater_info_url', $configured );

		return esc_url_raw( $url );
	}

	/**
	 * Fetches and caches the remote info.json payload.
	 *
	 * @param bool $force_refresh Bypass transient cache if true.
	 * @return object|null Parsed manifest object, or null on failure.
	 */
	public static function fetch_remote_info( bool $force_refresh = false ): ?object {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_object( $cached ) ) {
				return $cached;
			}
			if ( 'error' === $cached ) {
				return null;
			}
		}

		$info_url = self::get_info_url();
		if ( '' === $info_url || ! wp_http_validate_url( $info_url ) ) {
			return null;
		}

		$request_url = $force_refresh ? add_query_arg( 't', (string) time(), $info_url ) : $info_url;

		$response = wp_remote_get(
			$request_url,
			array(
				'timeout'   => 12,
				'sslverify' => true,
				'headers'   => array(
					'Accept'        => 'application/json',
					'Cache-Control' => 'no-cache',
					'User-Agent'    => 'WordPress/PortalDeTrabajo-' . PDT_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			set_transient( self::TRANSIENT_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = (string) wp_remote_retrieve_body( $response );

		if ( 200 !== $status_code || '' === $body ) {
			set_transient( self::TRANSIENT_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$data = json_decode( $body );
		if ( ! is_object( $data ) || empty( $data->version ) ) {
			set_transient( self::TRANSIENT_KEY, 'error', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		set_transient( self::TRANSIENT_KEY, $data, self::CACHE_TTL );

		return $data;
	}

	/**
	 * Injects update information into the WordPress update_plugins transient.
	 *
	 * @param mixed $transient Update plugins transient object.
	 * @return mixed
	 */
	public static function check_for_update( mixed $transient ): mixed {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}

		$remote = self::fetch_remote_info();
		if ( null === $remote || empty( $remote->version ) || empty( $remote->download_url ) ) {
			return $transient;
		}

		$remote_version = sanitize_text_field( (string) $remote->version );
		$requires_php   = isset( $remote->requires_php ) ? sanitize_text_field( (string) $remote->requires_php ) : PDT_MIN_PHP;
		$requires_wp    = isset( $remote->requires ) ? sanitize_text_field( (string) $remote->requires ) : PDT_MIN_WP;

		global $wp_version;

		$is_newer       = version_compare( PDT_VERSION, $remote_version, '<' );
		$php_compatible = version_compare( PHP_VERSION, $requires_php, '>=' );
		$wp_compatible  = version_compare( (string) $wp_version, $requires_wp, '>=' );

		$item = (object) array(
			'id'            => PDT_BASENAME,
			'slug'          => self::PLUGIN_SLUG,
			'plugin'        => PDT_BASENAME,
			'new_version'   => $remote_version,
			'url'           => isset( $remote->homepage ) ? esc_url_raw( (string) $remote->homepage ) : '',
			'package'       => esc_url_raw( (string) $remote->download_url ),
			'icons'         => isset( $remote->icons ) && is_object( $remote->icons ) ? (array) $remote->icons : array(),
			'banners'       => isset( $remote->banners ) && is_object( $remote->banners ) ? (array) $remote->banners : array(),
			'tested'        => isset( $remote->tested ) ? sanitize_text_field( (string) $remote->tested ) : '',
			'requires_php'  => $requires_php,
			'requires'      => $requires_wp,
			'compatibility' => new \stdClass(),
		);

		if ( $is_newer && $php_compatible && $wp_compatible ) {
			$transient->response[ PDT_BASENAME ] = $item;
			unset( $transient->no_update[ PDT_BASENAME ] );
		} else {
			$transient->no_update[ PDT_BASENAME ] = $item;
		}

		return $transient;
	}

	/**
	 * Supplies plugin details for the WordPress "View version details" modal.
	 *
	 * @param false|object|array<string, mixed> $result The result object or array.
	 * @param string                            $action The type of information being requested.
	 * @param object                            $args   Plugin API arguments.
	 * @return false|object|array<string, mixed>
	 */
	public static function plugin_info( mixed $result, string $action, object $args ): mixed {
		if ( 'plugin_information' !== $action ) {
			return $result;
		}

		if ( empty( $args->slug ) || self::PLUGIN_SLUG !== $args->slug ) {
			return $result;
		}

		$remote = self::fetch_remote_info();
		if ( null === $remote ) {
			return $result;
		}

		$sections = array();
		if ( isset( $remote->sections ) && is_object( $remote->sections ) ) {
			foreach ( (array) $remote->sections as $key => $content ) {
				$sections[ sanitize_key( (string) $key ) ] = wp_kses_post( (string) $content );
			}
		}

		return (object) array(
			'name'          => isset( $remote->name ) ? sanitize_text_field( (string) $remote->name ) : __( 'Portal de trabajo', 'portal-de-trabajo' ),
			'slug'          => self::PLUGIN_SLUG,
			'version'       => sanitize_text_field( (string) $remote->version ),
			'author'        => isset( $remote->author ) ? wp_kses_post( (string) $remote->author ) : 'Portal de trabajo',
			'author_profile'=> isset( $remote->author_profile ) ? esc_url_raw( (string) $remote->author_profile ) : '',
			'homepage'      => isset( $remote->homepage ) ? esc_url_raw( (string) $remote->homepage ) : '',
			'requires'      => isset( $remote->requires ) ? sanitize_text_field( (string) $remote->requires ) : PDT_MIN_WP,
			'tested'        => isset( $remote->tested ) ? sanitize_text_field( (string) $remote->tested ) : '',
			'requires_php'  => isset( $remote->requires_php ) ? sanitize_text_field( (string) $remote->requires_php ) : PDT_MIN_PHP,
			'last_updated'  => isset( $remote->last_updated ) ? sanitize_text_field( (string) $remote->last_updated ) : '',
			'download_link' => isset( $remote->download_url ) ? esc_url_raw( (string) $remote->download_url ) : '',
			'trunk'         => isset( $remote->download_url ) ? esc_url_raw( (string) $remote->download_url ) : '',
			'sections'      => $sections,
			'banners'       => isset( $remote->banners ) && is_object( $remote->banners ) ? (array) $remote->banners : array(),
			'icons'         => isset( $remote->icons ) && is_object( $remote->icons ) ? (array) $remote->icons : array(),
		);
	}

	/**
	 * Clears the cached manifest after a plugin upgrade completes.
	 *
	 * @param \WP_Upgrader         $upgrader Upgrader instance.
	 * @param array<string, mixed> $options  Upgrade options.
	 * @return void
	 */
	public static function purge_cache( \WP_Upgrader $upgrader, array $options ): void {
		if (
			isset( $options['action'], $options['type'] )
			&& 'update' === $options['action']
			&& 'plugin' === $options['type']
		) {
			delete_transient( self::TRANSIENT_KEY );
		}
	}

	/**
	 * Allows admins to force a fresh update check via a nonce-protected request.
	 *
	 * @return void
	 */
	public static function handle_manual_check(): void {
		if ( ! isset( $_GET['pdt_force_update_check'] ) ) {
			return;
		}

		if ( ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		check_admin_referer( 'pdt_force_update_check' );

		delete_transient( self::TRANSIENT_KEY );
		delete_site_transient( 'update_plugins' );
		$remote = self::fetch_remote_info( true );
		wp_clean_plugins_cache( true );
		wp_update_plugins();

		$has_update = ( is_object( $remote ) && ! empty( $remote->version ) && version_compare( PDT_VERSION, (string) $remote->version, '<' ) ) ? '1' : '0';
		$remote_ver = ( is_object( $remote ) && ! empty( $remote->version ) ) ? sanitize_text_field( (string) $remote->version ) : PDT_VERSION;

		wp_safe_redirect(
			add_query_arg(
				array(
					'pdt_update_checked' => '1',
					'pdt_has_update'     => $has_update,
					'pdt_remote_ver'     => $remote_ver,
				),
				admin_url( 'plugins.php' )
			)
		);
		exit;
	}

	/**
	 * Shows a clear admin notice after clicking "Buscar actualizaciones" on plugins.php.
	 *
	 * @return void
	 */
	public static function render_manual_check_notice(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only status feedback after redirect.
		if ( empty( $_GET['pdt_update_checked'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		$has_update = ! empty( $_GET['pdt_has_update'] );
		$remote_ver = isset( $_GET['pdt_remote_ver'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['pdt_remote_ver'] ) ) : PDT_VERSION;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( $has_update ) {
			printf(
				'<div class="notice notice-warning is-dismissible"><p><strong>Portal de trabajo:</strong> %s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: Remote version. */
						__( '¡Hay una nueva versión disponible (v%s)! Haz clic en "actualizar ahora" debajo del plugin.', 'portal-de-trabajo' ),
						$remote_ver
					)
				)
			);
		} else {
			printf(
				'<div class="notice notice-success is-dismissible"><p><strong>Portal de trabajo:</strong> %s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: Installed version. */
						__( 'Tu plugin ya está actualizado a la última versión (v%s).', 'portal-de-trabajo' ),
						PDT_VERSION
					)
				)
			);
		}
	}
}
