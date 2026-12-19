<?php
/**
 * Core plugin orchestrator (Singleton).
 *
 * Initializes foundational components and conditionally boots enabled modules.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo;

defined( 'ABSPATH' ) || exit;

/**
 * Class Plugin
 */
final class Plugin {

	/**
	 * Option name for plugin settings.
	 */
	public const OPTION_NAME = 'pdt_settings';

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Cached settings array.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $settings = null;

	/**
	 * Active module instances keyed by module slug.
	 *
	 * @var array<string, object>
	 */
	private array $modules = array();

	/**
	 * Returns the singleton instance.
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
		$this->init_hooks();
		$this->boot_foundation();
		$this->boot_modules();
	}

	/**
	 * Prevent cloning.
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing.
	 *
	 * @throws \RuntimeException Always thrown.
	 */
	public function __wakeup(): void {
		throw new \RuntimeException( 'Cannot unserialize singleton.' );
	}

	/**
	 * Registers core WordPress lifecycle hooks.
	 *
	 * @return void
	 */
	private function init_hooks(): void {
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );
		add_action( 'init', array( $this, 'maybe_upgrade' ), 99 );
		add_filter( 'cron_schedules', array( $this, 'register_cron_schedules' ) );
		add_filter( 'plugin_action_links_' . PDT_BASENAME, array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Runs lightweight upgrade routines (e.g., flushing rewrite rules for /convocatorias/) on version bump.
	 *
	 * @return void
	 */
	public function maybe_upgrade(): void {
		$stored_version = (string) get_option( 'pdt_plugin_version', '' );
		if ( PDT_VERSION !== $stored_version ) {
			Installer::ensure_default_job_types();

			// Migrate legacy settings: 'auto' dark-mode -> 'light', remove monetization, fix old 'usuario' GitHub updater URL.
			$saved = get_option( self::OPTION_NAME, array() );
			if ( is_array( $saved ) ) {
				if ( isset( $saved['color_scheme'] ) && 'auto' === $saved['color_scheme'] ) {
					$saved['color_scheme'] = 'light';
				}
				if ( isset( $saved['modules']['monetization'] ) ) {
					unset( $saved['modules']['monetization'] );
				}
				if ( empty( $saved['updater_info_url'] ) || str_contains( (string) $saved['updater_info_url'], '/usuario/' ) ) {
					$saved['updater_info_url'] = Updater::DEFAULT_INFO_URL;
				}
				update_option( self::OPTION_NAME, $saved, false );
				$this->settings = null;
			}
			delete_transient( 'pdt_github_update_info' );

			flush_rewrite_rules( false );
			update_option( 'pdt_plugin_version', PDT_VERSION, false );
		}
	}

	/**
	 * Loads plugin translations.
	 *
	 * @return void
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			'portal-de-trabajo',
			false,
			dirname( PDT_BASENAME ) . '/languages'
		);
	}

	/**
	 * Registers custom WP-Cron intervals for Job Alerts (biweekly & monthly).
	 *
	 * @param array<string, array<string, int|string>> $schedules Existing cron schedules.
	 * @return array<string, array<string, int|string>>
	 */
	public function register_cron_schedules( array $schedules ): array {
		if ( ! isset( $schedules['pdt_biweekly'] ) ) {
			$schedules['pdt_biweekly'] = array(
				'interval' => 14 * DAY_IN_SECONDS,
				'display'  => __( 'Cada dos semanas (Quincenal)', 'portal-de-trabajo' ),
			);
		}

		if ( ! isset( $schedules['pdt_monthly'] ) ) {
			$schedules['pdt_monthly'] = array(
				'interval' => 30 * DAY_IN_SECONDS,
				'display'  => __( 'Una vez al mes (Mensual)', 'portal-de-trabajo' ),
			);
		}

		return $schedules;
	}

	/**
	 * Adds quick links on the WordPress Plugins screen.
	 *
	 * @param array<int|string, string> $links Existing action links.
	 * @return array<int|string, string>
	 */
	public function plugin_action_links( array $links ): array {
		$settings_url = admin_url( 'edit.php?post_type=pdt_job&page=pdt-settings' );
		$check_url    = wp_nonce_url( admin_url( 'plugins.php?pdt_force_update_check=1' ), 'pdt_force_update_check' );

		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( $settings_url ),
				esc_html__( 'Ajustes', 'portal-de-trabajo' )
			),
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( $check_url ),
				esc_html__( 'Buscar actualizaciones', 'portal-de-trabajo' )
			)
		);

		return $links;
	}

	/**
	 * Boots foundational components (CPTs, Taxonomies, GitHub Updater, Admin Settings).
	 *
	 * @return void
	 */
	private function boot_foundation(): void {
		Post_Types::init();

		if ( is_admin() || wp_doing_cron() ) {
			Updater::init();
		}

		if ( is_admin() && class_exists( Admin\Settings::class ) ) {
			Admin\Settings::init();
		}
	}

	/**
	 * Conditionally boots functional modules based on user settings.
	 *
	 * Modules are loaded automatically as their classes become available across phases.
	 *
	 * @return void
	 */
	private function boot_modules(): void {
		$module_map = array(
			'jobs'         => Modules\Jobs\Module::class,
			'applications' => Modules\Applications\Module::class,
			'resumes'      => Modules\Resumes\Module::class,
			'alerts'       => Modules\Alerts\Module::class,
			'bookmarks'    => Modules\Bookmarks\Module::class,
			'deadline'     => Modules\Deadline\Module::class,
			'embed'        => Modules\Embed\Module::class,
		);

		foreach ( $module_map as $slug => $class_name ) {
			if ( 'jobs' !== $slug && ! $this->is_module_enabled( $slug ) ) {
				continue;
			}

			if ( class_exists( $class_name ) && method_exists( $class_name, 'instance' ) ) {
				$this->modules[ $slug ] = $class_name::instance();
			}
		}

		/**
		 * Fires after all enabled Portal de trabajo modules have booted.
		 *
		 * @param self $plugin Main plugin instance.
		 */
		do_action( 'pdt_loaded', $this );
	}

	/**
	 * Retrieves all plugin settings merged with defaults.
	 *
	 * @param bool $force_refresh Whether to bypass the in-memory cache.
	 * @return array<string, mixed>
	 */
	public function get_settings( bool $force_refresh = false ): array {
		if ( null === $this->settings || $force_refresh ) {
			$saved          = get_option( self::OPTION_NAME, array() );
			$saved          = is_array( $saved ) ? $saved : array();
			$this->settings = array_merge( Installer::get_default_settings(), $saved );
		}

		return $this->settings;
	}

	/**
	 * Retrieves a single plugin setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value if key does not exist.
	 * @return mixed
	 */
	public function get_option( string $key, mixed $default = null ): mixed {
		$settings = $this->get_settings();
		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
	}

	/**
	 * Checks whether a specific module is enabled in plugin settings.
	 *
	 * @param string $module Module slug (applications, resumes, monetization, alerts, bookmarks, deadline, embed).
	 * @return bool
	 */
	public function is_module_enabled( string $module ): bool {
		$modules = $this->get_option( 'modules', array() );
		if ( ! is_array( $modules ) ) {
			return true;
		}

		return ! empty( $modules[ $module ] );
	}

	/**
	 * Returns a booted module instance by slug.
	 *
	 * @param string $slug Module slug.
	 * @return object|null
	 */
	public function get_module( string $slug ): ?object {
		return $this->modules[ $slug ] ?? null;
	}

	/**
	 * Returns the protected CV upload directory path.
	 *
	 * @return string
	 */
	public static function get_cv_upload_dir(): string {
		$upload_dir = wp_upload_dir();
		return trailingslashit( $upload_dir['basedir'] ) . 'portal-de-trabajo/cvs';
	}
}
