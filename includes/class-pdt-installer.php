<?php
/**
 * Plugin installer, activator, deactivator, and database schema manager.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo;

defined( 'ABSPATH' ) || exit;

/**
 * Class Installer
 */
final class Installer {

	/**
	 * Runs on plugin activation.
	 *
	 * @return void
	 */
	public static function activate(): void {
		self::check_requirements();
		self::create_tables();
		self::create_roles_and_caps();
		self::init_default_options();
		self::create_protected_cv_directory();

		// Register CPTs and taxonomies so default terms and rewrite rules are created immediately.
		Post_Types::register_post_types();
		Post_Types::register_post_statuses();
		Post_Types::register_taxonomies();

		self::insert_default_terms();
		self::schedule_cron_events();

		update_option( 'pdt_db_version', PDT_DB_VERSION );
		if ( ! get_option( 'pdt_installed_at' ) ) {
			update_option( 'pdt_installed_at', current_time( 'mysql', true ) );
		}

		flush_rewrite_rules();
	}

	/**
	 * Runs on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'pdt_daily_maintenance' );
		wp_clear_scheduled_hook( 'pdt_process_job_alerts' );
		delete_transient( 'pdt_github_update_info' );

		flush_rewrite_rules();
	}

	/**
	 * Verifies WordPress and PHP version requirements on activation.
	 *
	 * @return void
	 */
	private static function check_requirements(): void {
		global $wp_version;

		if ( version_compare( PHP_VERSION, PDT_MIN_PHP, '<' ) ) {
			deactivate_plugins( PDT_BASENAME );
			wp_die(
				esc_html(
					sprintf(
						/* translators: 1: Required PHP version, 2: Current PHP version. */
						__( 'Portal de trabajo requiere PHP %1$s o superior. Tu servidor usa PHP %2$s.', 'portal-de-trabajo' ),
						PDT_MIN_PHP,
						PHP_VERSION
					)
				),
				esc_html__( 'Requisitos no cumplidos', 'portal-de-trabajo' ),
				array( 'back_link' => true )
			);
		}

		if ( version_compare( (string) $wp_version, PDT_MIN_WP, '<' ) ) {
			deactivate_plugins( PDT_BASENAME );
			wp_die(
				esc_html(
					sprintf(
						/* translators: 1: Required WordPress version, 2: Current WordPress version. */
						__( 'Portal de trabajo requiere WordPress %1$s o superior. Tu sitio usa WordPress %2$s.', 'portal-de-trabajo' ),
						PDT_MIN_WP,
						(string) $wp_version
					)
				),
				esc_html__( 'Requisitos no cumplidos', 'portal-de-trabajo' ),
				array( 'back_link' => true )
			);
		}
	}

	/**
	 * Creates or upgrades custom database tables using dbDelta.
	 *
	 * Tables:
	 * - {$wpdb->prefix}pdt_bookmarks     : Saved jobs/resumes + private notes per user.
	 * - {$wpdb->prefix}pdt_analytics     : Search impressions and unique views per job.
	 * - {$wpdb->prefix}pdt_user_packages : Active credits and packages per employer/candidate.
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$table_bookmarks = $wpdb->prefix . 'pdt_bookmarks';
		$table_analytics = $wpdb->prefix . 'pdt_analytics';
		$table_packages  = $wpdb->prefix . 'pdt_user_packages';

		$sql_bookmarks = "CREATE TABLE {$table_bookmarks} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			post_id bigint(20) unsigned NOT NULL,
			post_type varchar(32) NOT NULL DEFAULT 'pdt_job',
			bookmark_note longtext NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY user_post (user_id, post_id),
			KEY user_type (user_id, post_type),
			KEY post_id (post_id)
		) {$charset_collate};";

		$sql_analytics = "CREATE TABLE {$table_analytics} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned NOT NULL,
			event_type varchar(20) NOT NULL DEFAULT 'view',
			visitor_hash varchar(64) NOT NULL DEFAULT '',
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			event_date date NOT NULL,
			count int(10) unsigned NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY unique_event (post_id, event_type, visitor_hash, event_date),
			KEY post_event_date (post_id, event_type, event_date),
			KEY event_type_date (event_type, event_date)
		) {$charset_collate};";

		$sql_packages = "CREATE TABLE {$table_packages} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			product_id bigint(20) unsigned NOT NULL DEFAULT 0,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			package_type varchar(32) NOT NULL DEFAULT 'job_listing',
			package_name varchar(191) NOT NULL DEFAULT '',
			package_limit int(10) unsigned NOT NULL DEFAULT 0,
			package_count int(10) unsigned NOT NULL DEFAULT 0,
			package_duration int(10) unsigned NOT NULL DEFAULT 30,
			package_featured tinyint(1) NOT NULL DEFAULT 0,
			payment_gateway varchar(50) NOT NULL DEFAULT 'manual',
			status varchar(20) NOT NULL DEFAULT 'active',
			expires_at datetime NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_type_status (user_id, package_type, status),
			KEY order_id (order_id),
			KEY product_id (product_id)
		) {$charset_collate};";

		dbDelta( $sql_bookmarks );
		dbDelta( $sql_analytics );
		dbDelta( $sql_packages );
	}

	/**
	 * Creates custom plugin roles and assigns management capabilities to administrators.
	 *
	 * @return void
	 */
	private static function create_roles_and_caps(): void {
		if ( ! get_role( 'pdt_employer' ) ) {
			add_role(
				'pdt_employer',
				__( 'Empleador', 'portal-de-trabajo' ),
				array(
					'read'               => true,
					'upload_files'       => true,
					'pdt_submit_jobs'    => true,
					'pdt_manage_jobs'    => true,
					'pdt_view_resumes'   => true,
				)
			);
		}

		if ( ! get_role( 'pdt_candidate' ) ) {
			add_role(
				'pdt_candidate',
				__( 'Candidato', 'portal-de-trabajo' ),
				array(
					'read'                => true,
					'pdt_submit_resumes'  => true,
					'pdt_apply_jobs'      => true,
				)
			);
		}

		$admin_role = get_role( 'administrator' );
		if ( $admin_role instanceof \WP_Role ) {
			$admin_caps = array(
				'pdt_manage_settings',
				'pdt_manage_jobs',
				'pdt_submit_jobs',
				'pdt_manage_resumes',
				'pdt_submit_resumes',
				'pdt_view_resumes',
				'pdt_manage_applications',
				'pdt_apply_jobs',
				'pdt_manage_alerts',
				'pdt_manage_packages',
			);

			foreach ( $admin_caps as $cap ) {
				$admin_role->add_cap( $cap );
			}
		}
	}

	/**
	 * Returns default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings(): array {
		return array(
			// Enabled modules (toggle switches in admin).
			'modules'                    => array(
				'applications' => true,
				'resumes'      => true,
				'alerts'       => true,
				'deadline'     => true,
				'embed'        => true,
			),
			// Global Convocante Info.
			'convocante_name'            => get_bloginfo( 'name' ),
			'convocante_website'         => home_url( '/' ),
			'convocante_info'            => '',
			'convocante_logo_id'         => 0,
			// Appearance & Full Style Customization.
			'adapt_theme_colors'         => true,
			'brand_color'                => '#2563EB',
			'brand_accent'               => '#0EA5E9',
			'color_scheme'               => 'light', // light, auto, dark.
			'default_view_mode'          => 'list', // list, grid.
			'jobs_columns'               => 1, // 1, 2, 3, or 4 columns.
			// Typography settings.
			'style_font_family'          => 'inherit',
			'style_font_size'            => '15',
			'style_heading_size'         => '26',
			'style_font_weight'          => '400',
			'style_heading_weight'       => '700',
			'style_heading_color'        => '',
			'style_text_color'           => '',
			'style_muted_color'          => '',
			// Button settings.
			'style_btn_font_family'      => 'inherit',
			'style_btn_font_size'        => '14',
			'style_btn_font_weight'      => '600',
			'style_btn_radius'           => '10',
			'style_btn_bg'               => '',
			'style_btn_text'             => '#FFFFFF',
			'style_btn_hover_bg'         => '',
			'style_btn_hover_text'       => '#FFFFFF',
			// Custom CTA buttons & editable labels (v2.7.0).
			'view_more_btn_text'         => 'VER MÁS',
			'style_view_more_font_family'=> 'inherit',
			'style_view_more_font_size'  => '13',
			'style_view_more_font_weight'=> '700',
			'style_view_more_color'      => '',
			'style_view_more_bg'         => '',
			'apply_btn_text'             => 'POSTULAR A ESTA OFERTA',
			'style_apply_font_family'    => 'inherit',
			'style_apply_font_size'      => '15',
			'style_apply_font_weight'    => '700',
			'docs_section_title'         => 'Documentos importantes',
			'show_vacancies'             => true,
			'terms_url'                  => 'https://wp.me/P3UF9p-3U0',
			'terms_label'                => 'Términos y Condiciones de Empleo',
			// Backgrounds & Cards Hover.
			'style_container_bg'         => 'transparent',
			'style_card_bg'              => '#FFFFFF',
			'style_card_border'          => '#E2E8F0',
			'style_card_hover_bg'        => '#FFFFFF',
			'style_card_hover_border'    => '',
			'style_card_radius'          => '14',
			// Jobs Core.
			'jobs_per_page'              => 12,
			'job_duration_days'          => 30,
			'job_moderation_required'    => true,
			'job_allow_edit_published'   => true,
			'job_logo_max_size_mb'       => 2,
			'job_enable_salary_fields'   => true,
			'job_default_currency'       => 'USD',
			'job_enable_json_ld'         => true,
			'job_rss_enabled'            => true,
			// Security / Anti-spam.
			'captcha_provider'           => 'none', // none, recaptcha_v3, turnstile.
			'captcha_site_key'           => '',
			'captcha_secret_key'         => '',
			// Applications.
			'app_max_cv_size_mb'         => 5,
			'app_allowed_cv_extensions'  => array( 'pdf', 'doc', 'docx' ),
			'app_require_login'          => false,
			'app_allow_saved_resume'     => true,
			// Resumes.
			'resume_duration_days'       => 90,
			'resume_moderation_required' => true,
			'resume_moderate_edits'      => true,
			'resume_privacy_contact'     => 'employers', // public, logged_in, employers.
			// Alerts & Deadlines.
			'alerts_allow_guests'        => true,
			'alerts_moderate_new'        => false,
			'deadline_closing_soon_days' => 5,
			'deadline_block_expired'     => true,
			// GitHub Auto-Updater.
			'updater_info_url'           => Updater::DEFAULT_INFO_URL,
			// Uninstall behavior.
			'delete_data_on_uninstall'   => false,
		);
	}

	/**
	 * Initializes default plugin options without overwriting existing user values.
	 *
	 * @return void
	 */
	private static function init_default_options(): void {
		$existing = get_option( Plugin::OPTION_NAME );
		if ( false === $existing ) {
			add_option( Plugin::OPTION_NAME, self::get_default_settings(), '', false );
		}
	}

	/**
	 * Creates the protected directory for uploaded CVs and writes server access rules.
	 *
	 * Prevents direct HTTP downloads of candidate resumes on Apache, Nginx (via docs/index), and IIS.
	 *
	 * @return void
	 */
	public static function create_protected_cv_directory(): void {
		$cv_dir = Plugin::get_cv_upload_dir();

		if ( ! file_exists( $cv_dir ) ) {
			wp_mkdir_p( $cv_dir );
		}

		if ( ! is_dir( $cv_dir ) || ! wp_is_writable( $cv_dir ) ) {
			return;
		}

		// Protect parent folder as well.
		$parent_dir = dirname( $cv_dir );
		$index_php  = "<?php\n// Silence is golden.\n";

		if ( ! file_exists( $parent_dir . '/index.php' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $parent_dir . '/index.php', $index_php );
		}

		if ( ! file_exists( $cv_dir . '/index.php' ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $cv_dir . '/index.php', $index_php );
		}

		// Apache .htaccess (compatible with Apache 2.2 and 2.4+).
		$htaccess_path = $cv_dir . '/.htaccess';
		if ( ! file_exists( $htaccess_path ) ) {
			$htaccess_rules = implode(
				"\n",
				array(
					'# Portal de trabajo - Proteccion de CVs contra acceso directo',
					'Options -Indexes',
					'<IfModule mod_authz_core.c>',
					'    Require all denied',
					'</IfModule>',
					'<IfModule !mod_authz_core.c>',
					'    Order deny,allow',
					'    Deny from all',
					'</IfModule>',
					'',
				)
			);
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $htaccess_path, $htaccess_rules );
		}

		// IIS web.config protection.
		$web_config_path = $cv_dir . '/web.config';
		if ( ! file_exists( $web_config_path ) ) {
			$web_config = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<configuration>
  <system.webServer>
    <authorization>
      <deny users="*" />
    </authorization>
  </system.webServer>
</configuration>
XML;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $web_config_path, $web_config );
		}
	}

	/**
	 * Ensures the 6 standard Job Types exist (Consultoría, Part Time, Temporal,
	 * Tiempo Completo, Voluntariado, Práctica Profesional) without overwriting custom ones.
	 *
	 * @return void
	 */
	public static function ensure_default_job_types(): void {
		$default_types = array(
			'consultoria'          => array(
				'name'  => __( 'Consultoría', 'portal-de-trabajo' ),
				'color' => '#0EA5E9',
			),
			'part-time'            => array(
				'name'  => __( 'Part Time', 'portal-de-trabajo' ),
				'color' => '#8B5CF6',
			),
			'temporal'             => array(
				'name'  => __( 'Temporal', 'portal-de-trabajo' ),
				'color' => '#F59E0B',
			),
			'tiempo-completo'      => array(
				'name'  => __( 'Tiempo Completo', 'portal-de-trabajo' ),
				'color' => '#2563EB',
			),
			'voluntariado'         => array(
				'name'  => __( 'Voluntariado', 'portal-de-trabajo' ),
				'color' => '#10B981',
			),
			'practica-profesional' => array(
				'name'  => __( 'Práctica Profesional', 'portal-de-trabajo' ),
				'color' => '#EC4899',
			),
		);

		foreach ( $default_types as $slug => $data ) {
			if ( ! term_exists( $slug, 'pdt_job_type' ) && ! term_exists( $data['name'], 'pdt_job_type' ) ) {
				$inserted = wp_insert_term( $data['name'], 'pdt_job_type', array( 'slug' => $slug ) );
				if ( ! is_wp_error( $inserted ) && isset( $inserted['term_id'] ) ) {
					update_term_meta( (int) $inserted['term_id'], '_pdt_term_color', $data['color'] );
				}
			}
		}
	}

	/**
	 * Inserts initial job types and categories on first install.
	 *
	 * @return void
	 */
	private static function insert_default_terms(): void {
		self::ensure_default_job_types();

		if ( get_option( 'pdt_default_terms_inserted' ) ) {
			return;
		}

		$default_categories = array(
			'tecnologia'  => __( 'Tecnología y Desarrollo', 'portal-de-trabajo' ),
			'diseno'      => __( 'Diseño y Producto', 'portal-de-trabajo' ),
			'marketing'   => __( 'Marketing y Crecimiento', 'portal-de-trabajo' ),
			'ventas'      => __( 'Ventas y Negocios', 'portal-de-trabajo' ),
			'operaciones' => __( 'Operaciones y Soporte', 'portal-de-trabajo' ),
			'finanzas'    => __( 'Finanzas y Administración', 'portal-de-trabajo' ),
		);

		foreach ( $default_categories as $slug => $name ) {
			if ( ! term_exists( $slug, 'pdt_job_category' ) ) {
				wp_insert_term( $name, 'pdt_job_category', array( 'slug' => $slug ) );
			}
		}

		update_option( 'pdt_default_terms_inserted', 1, false );
	}

	/**
	 * Schedules recurring WP-Cron jobs.
	 *
	 * @return void
	 */
	private static function schedule_cron_events(): void {
		if ( ! wp_next_scheduled( 'pdt_daily_maintenance' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'pdt_daily_maintenance' );
		}

		if ( ! wp_next_scheduled( 'pdt_process_job_alerts' ) ) {
			wp_schedule_event( time() + ( 2 * HOUR_IN_SECONDS ), 'hourly', 'pdt_process_job_alerts' );
		}
	}
}
