<?php
/**
 * Admin Settings page with tabbed navigation, module toggle switches,
 * Usage & Benefits guide, and Author section (Abel Daza).
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Admin;

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Installer;
use PortalDeTrabajo\Plugin;
use PortalDeTrabajo\Updater;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings
 */
final class Settings {

	/**
	 * Admin page slug.
	 */
	public const PAGE_SLUG = 'pdt-settings';

	/**
	 * Initializes admin hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'register_menu' ), 30 );
		add_action( 'admin_init', array( self::class, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_admin_assets' ) );
	}

	/**
	 * Registers submenus under Portal de trabajo.
	 *
	 * @return void
	 */
	public static function register_menu(): void {
		add_submenu_page(
			'edit.php?post_type=pdt_job',
			__( 'Ajustes — Portal de trabajo', 'portal-de-trabajo' ),
			__( 'Ajustes', 'portal-de-trabajo' ),
			'manage_options',
			self::PAGE_SLUG,
			array( self::class, 'render_page' )
		);

		add_submenu_page(
			'edit.php?post_type=pdt_job',
			__( 'Guía de uso y Beneficios', 'portal-de-trabajo' ),
			__( 'Guía y Beneficios', 'portal-de-trabajo' ),
			'manage_options',
			'pdt-guide',
			static function (): void {
				self::render_page( 'guide' );
			}
		);

		add_submenu_page(
			'edit.php?post_type=pdt_job',
			__( 'Acerca del Autor — Abel Daza', 'portal-de-trabajo' ),
			__( 'Acerca del Autor', 'portal-de-trabajo' ),
			'manage_options',
			'pdt-author',
			static function (): void {
				self::render_page( 'author' );
			}
		);
	}

	/**
	 * Registers the main option and sanitization callback.
	 *
	 * @return void
	 */
	public static function register_settings(): void {
		register_setting(
			'pdt_settings_group',
			Plugin::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize_settings' ),
				'default'           => Installer::get_default_settings(),
			)
		);
	}

	/**
	 * Enqueues admin CSS and JS on Portal de trabajo screens.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_admin_assets( string $hook_suffix ): void {
		$screen = get_current_screen();
		$is_pdt = str_contains( $hook_suffix, 'pdt-' )
			|| ( $screen && in_array( $screen->post_type, array( 'pdt_job', 'pdt_resume', 'pdt_application', 'pdt_alert' ), true ) );

		if ( ! $is_pdt ) {
			return;
		}

		if ( file_exists( PDT_PATH . 'assets/css/pdt-admin.css' ) ) {
			wp_enqueue_style(
				'pdt-admin',
				PDT_URL . 'assets/css/pdt-admin.css',
				array(),
				PDT_VERSION
			);
		}

		if ( file_exists( PDT_PATH . 'assets/js/pdt-admin.js' ) ) {
			wp_enqueue_script(
				'pdt-admin',
				PDT_URL . 'assets/js/pdt-admin.js',
				array(),
				PDT_VERSION,
				true
			);
		}
	}

	/**
	 * Sanitizes submitted settings while preserving values from tabs not currently submitted.
	 *
	 * @param mixed $raw_input Submitted form input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( mixed $raw_input ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return Plugin::instance()->get_settings();
		}

		$input    = is_array( $raw_input ) ? $raw_input : array();
		$existing = Plugin::instance()->get_settings( true );
		$defaults = Installer::get_default_settings();
		$merged   = array_merge( $defaults, $existing );
		$tab      = isset( $input['_active_tab'] ) ? sanitize_key( (string) $input['_active_tab'] ) : 'modules';

		if ( 'modules' === $tab ) {
			$module_keys = array( 'applications', 'resumes', 'monetization', 'alerts', 'bookmarks', 'deadline', 'embed' );
			$submitted   = isset( $input['modules'] ) && is_array( $input['modules'] ) ? $input['modules'] : array();
			foreach ( $module_keys as $key ) {
				$merged['modules'][ $key ] = ! empty( $submitted[ $key ] );
			}
		}

		if ( 'styles' === $tab ) {
			$allowed_fonts = array( 'inherit', 'system-ui, -apple-system, sans-serif', '"Inter", sans-serif', '"Roboto", sans-serif', '"Poppins", sans-serif', '"Lato", sans-serif', '"Open Sans", sans-serif', '"Montserrat", sans-serif' );
			$allowed_weights = array( '300', '400', '500', '600', '700', '800' );

			$merged['adapt_theme_colors']    = ! empty( $input['adapt_theme_colors'] );
			$merged['brand_color']           = sanitize_hex_color( (string) ( $input['brand_color'] ?? $defaults['brand_color'] ) ) ?: $defaults['brand_color'];
			$merged['brand_accent']          = sanitize_hex_color( (string) ( $input['brand_accent'] ?? $defaults['brand_accent'] ) ) ?: $defaults['brand_accent'];
			$merged['color_scheme']          = in_array( $input['color_scheme'] ?? 'light', array( 'auto', 'light', 'dark' ), true ) ? (string) $input['color_scheme'] : 'light';

			$merged['style_font_family']     = in_array( $input['style_font_family'] ?? 'inherit', $allowed_fonts, true ) ? (string) $input['style_font_family'] : 'inherit';
			$merged['style_font_size']       = (string) max( 12, min( 22, absint( $input['style_font_size'] ?? 15 ) ) );
			$merged['style_heading_size']    = (string) max( 18, min( 42, absint( $input['style_heading_size'] ?? 26 ) ) );
			$merged['style_font_weight']     = in_array( $input['style_font_weight'] ?? '400', $allowed_weights, true ) ? (string) $input['style_font_weight'] : '400';
			$merged['style_heading_weight']  = in_array( $input['style_heading_weight'] ?? '700', $allowed_weights, true ) ? (string) $input['style_heading_weight'] : '700';
			$merged['style_heading_color']   = '' !== trim( (string) ( $input['style_heading_color'] ?? '' ) ) ? ( sanitize_hex_color( (string) $input['style_heading_color'] ) ?: '' ) : '';
			$merged['style_text_color']      = '' !== trim( (string) ( $input['style_text_color'] ?? '' ) ) ? ( sanitize_hex_color( (string) $input['style_text_color'] ) ?: '' ) : '';
			$merged['style_muted_color']     = '' !== trim( (string) ( $input['style_muted_color'] ?? '' ) ) ? ( sanitize_hex_color( (string) $input['style_muted_color'] ) ?: '' ) : '';

			$merged['style_btn_font_family'] = in_array( $input['style_btn_font_family'] ?? 'inherit', $allowed_fonts, true ) ? (string) $input['style_btn_font_family'] : 'inherit';
			$merged['style_btn_font_size']   = (string) max( 11, min( 20, absint( $input['style_btn_font_size'] ?? 14 ) ) );
			$merged['style_btn_font_weight'] = in_array( $input['style_btn_font_weight'] ?? '600', $allowed_weights, true ) ? (string) $input['style_btn_font_weight'] : '600';
			$merged['style_btn_radius']      = (string) max( 0, min( 999, absint( $input['style_btn_radius'] ?? 10 ) ) );
			$merged['style_btn_bg']          = '' !== trim( (string) ( $input['style_btn_bg'] ?? '' ) ) ? ( sanitize_hex_color( (string) $input['style_btn_bg'] ) ?: '' ) : '';
			$merged['style_btn_text']        = sanitize_hex_color( (string) ( $input['style_btn_text'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
			$merged['style_btn_hover_bg']    = '' !== trim( (string) ( $input['style_btn_hover_bg'] ?? '' ) ) ? ( sanitize_hex_color( (string) $input['style_btn_hover_bg'] ) ?: '' ) : '';
			$merged['style_btn_hover_text']  = sanitize_hex_color( (string) ( $input['style_btn_hover_text'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';

			$raw_cont_bg                     = trim( (string) ( $input['style_container_bg'] ?? 'transparent' ) );
			$merged['style_container_bg']    = 'transparent' === strtolower( $raw_cont_bg ) ? 'transparent' : ( sanitize_hex_color( $raw_cont_bg ) ?: 'transparent' );
			$merged['style_card_bg']         = sanitize_hex_color( (string) ( $input['style_card_bg'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
			$merged['style_card_border']     = sanitize_hex_color( (string) ( $input['style_card_border'] ?? '#E2E8F0' ) ) ?: '#E2E8F0';
			$merged['style_card_hover_bg']   = sanitize_hex_color( (string) ( $input['style_card_hover_bg'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
			$merged['style_card_hover_border']= '' !== trim( (string) ( $input['style_card_hover_border'] ?? '' ) ) ? ( sanitize_hex_color( (string) $input['style_card_hover_border'] ) ?: '' ) : '';
			$merged['style_card_radius']     = (string) max( 0, min( 32, absint( $input['style_card_radius'] ?? 14 ) ) );
		}

		if ( 'general' === $tab ) {
			$merged['adapt_theme_colors']       = ! empty( $input['adapt_theme_colors'] );
			$merged['brand_color']              = sanitize_hex_color( (string) ( $input['brand_color'] ?? $defaults['brand_color'] ) ) ?: $defaults['brand_color'];
			$merged['brand_accent']             = sanitize_hex_color( (string) ( $input['brand_accent'] ?? $defaults['brand_accent'] ) ) ?: $defaults['brand_accent'];
			$merged['color_scheme']             = in_array( $input['color_scheme'] ?? 'auto', array( 'auto', 'light', 'dark' ), true ) ? (string) $input['color_scheme'] : 'auto';
			$merged['default_view_mode']        = in_array( $input['default_view_mode'] ?? 'list', array( 'list', 'grid' ), true ) ? (string) $input['default_view_mode'] : 'list';
			$merged['jobs_per_page']            = max( 1, min( 60, absint( $input['jobs_per_page'] ?? 12 ) ) );
			$merged['job_duration_days']        = max( 1, min( 365, absint( $input['job_duration_days'] ?? 30 ) ) );
			$merged['job_moderation_required']  = ! empty( $input['job_moderation_required'] );
			$merged['job_allow_edit_published'] = ! empty( $input['job_allow_edit_published'] );
			$merged['job_logo_max_size_mb']     = max( 1, min( 20, absint( $input['job_logo_max_size_mb'] ?? 2 ) ) );
			$merged['job_enable_salary_fields'] = ! empty( $input['job_enable_salary_fields'] );
			$merged['job_default_currency']     = strtoupper( sanitize_text_field( (string) ( $input['job_default_currency'] ?? 'USD' ) ) );
			$merged['job_enable_json_ld']       = ! empty( $input['job_enable_json_ld'] );
			$merged['job_rss_enabled']          = ! empty( $input['job_rss_enabled'] );
			$merged['captcha_provider']         = in_array( $input['captcha_provider'] ?? 'none', array( 'none', 'recaptcha_v3', 'turnstile' ), true ) ? (string) $input['captcha_provider'] : 'none';
			$merged['captcha_site_key']         = sanitize_text_field( (string) ( $input['captcha_site_key'] ?? '' ) );
			$merged['captcha_secret_key']       = sanitize_text_field( (string) ( $input['captcha_secret_key'] ?? '' ) );
		}

		if ( 'applications_resumes' === $tab ) {
			$merged['app_max_cv_size_mb']         = max( 1, min( 25, absint( $input['app_max_cv_size_mb'] ?? 5 ) ) );
			$raw_exts                             = sanitize_text_field( (string) ( $input['app_allowed_cv_extensions'] ?? 'pdf,doc,docx' ) );
			$exts                                 = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', strtolower( $raw_exts ) ) ) ) );
			$merged['app_allowed_cv_extensions']  = ! empty( $exts ) ? array_values( $exts ) : array( 'pdf', 'doc', 'docx' );
			$merged['app_require_login']          = ! empty( $input['app_require_login'] );
			$merged['app_allow_saved_resume']     = ! empty( $input['app_allow_saved_resume'] );
			$merged['resume_duration_days']       = max( 1, min( 730, absint( $input['resume_duration_days'] ?? 90 ) ) );
			$merged['resume_moderation_required'] = ! empty( $input['resume_moderation_required'] );
			$merged['resume_moderate_edits']      = ! empty( $input['resume_moderate_edits'] );
			$merged['resume_privacy_contact']     = in_array( $input['resume_privacy_contact'] ?? 'employers', array( 'public', 'logged_in', 'employers' ), true ) ? (string) $input['resume_privacy_contact'] : 'employers';
		}

		if ( 'monetization_alerts' === $tab ) {
			$merged['payment_mode']               = in_array( $input['payment_mode'] ?? 'free', array( 'free', 'woocommerce', 'direct' ), true ) ? (string) $input['payment_mode'] : 'free';
			$merged['stripe_publishable_key']     = sanitize_text_field( (string) ( $input['stripe_publishable_key'] ?? '' ) );
			$merged['stripe_secret_key']          = sanitize_text_field( (string) ( $input['stripe_secret_key'] ?? '' ) );
			$merged['paypal_client_id']           = sanitize_text_field( (string) ( $input['paypal_client_id'] ?? '' ) );
			$merged['paypal_sandbox']             = ! empty( $input['paypal_sandbox'] );
			$merged['alerts_allow_guests']        = ! empty( $input['alerts_allow_guests'] );
			$merged['alerts_moderate_new']        = ! empty( $input['alerts_moderate_new'] );
			$merged['deadline_closing_soon_days'] = max( 1, min( 30, absint( $input['deadline_closing_soon_days'] ?? 5 ) ) );
			$merged['deadline_block_expired']     = ! empty( $input['deadline_block_expired'] );
		}

		if ( 'updates' === $tab ) {
			$url                                = esc_url_raw( trim( (string) ( $input['updater_info_url'] ?? Updater::DEFAULT_INFO_URL ) ) );
			$merged['updater_info_url']         = '' !== $url ? $url : Updater::DEFAULT_INFO_URL;
			$merged['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] );
			delete_transient( 'pdt_github_update_info' );
		}

		return $merged;
	}

	/**
	 * Renders the tabbed settings page.
	 *
	 * @param string|null $forced_tab Optional forced active tab.
	 * @return void
	 */
	public static function render_page( ?string $forced_tab = null ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes para acceder a esta página.', 'portal-de-trabajo' ) );
		}

		$tabs = array(
			'modules'              => array(
				'label' => __( 'Módulos', 'portal-de-trabajo' ),
				'icon'  => 'layers',
			),
			'styles'               => array(
				'label' => __( 'Diseño y Estilos', 'portal-de-trabajo' ),
				'icon'  => 'sun',
			),
			'general'              => array(
				'label' => __( 'Convocatorias', 'portal-de-trabajo' ),
				'icon'  => 'sliders',
			),
			'applications_resumes' => array(
				'label' => __( 'Postulaciones y CVs', 'portal-de-trabajo' ),
				'icon'  => 'file-text',
			),
			'monetization_alerts'  => array(
				'label' => __( 'Pagos, Alertas y Fechas', 'portal-de-trabajo' ),
				'icon'  => 'dollar',
			),
			'updates'              => array(
				'label' => __( 'Actualizaciones', 'portal-de-trabajo' ),
				'icon'  => 'refresh',
			),
			'guide'                => array(
				'label' => __( 'Guía y Beneficios', 'portal-de-trabajo' ),
				'icon'  => 'sparkles',
			),
			'author'               => array(
				'label' => __( 'Acerca del Autor', 'portal-de-trabajo' ),
				'icon'  => 'user',
			),
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab navigation.
		$requested_tab = $forced_tab ?? ( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'modules' );
		$active_tab    = array_key_exists( $requested_tab, $tabs ) ? $requested_tab : 'modules';
		$settings      = Plugin::instance()->get_settings( true );
		$base_url      = admin_url( 'edit.php?post_type=pdt_job&page=' . self::PAGE_SLUG );
		?>
		<div class="wrap pdt-admin-wrap">
			<div class="pdt-admin-header">
				<div class="pdt-admin-header__brand">
					<span class="pdt-admin-logo"><?php Icons::render( 'briefcase', array( 'size' => 24 ) ); ?></span>
					<div>
						<h1><?php esc_html_e( 'Portal de trabajo', 'portal-de-trabajo' ); ?></h1>
						<p><?php esc_html_e( 'Plataforma modular de empleos, talento y reclutamiento para WordPress', 'portal-de-trabajo' ); ?></p>
					</div>
				</div>
				<div class="pdt-admin-header__meta">
					<span class="pdt-admin-badge">v<?php echo esc_html( PDT_VERSION ); ?></span>
					<a class="button" href="<?php echo esc_url( add_query_arg( 'tab', 'guide', $base_url ) ); ?>">
						<?php esc_html_e( 'Guía de uso', 'portal-de-trabajo' ); ?>
					</a>
					<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'tab', 'author', $base_url ) ); ?>">
						<?php esc_html_e( 'Soporte / Autor', 'portal-de-trabajo' ); ?>
					</a>
				</div>
			</div>

			<nav class="pdt-admin-tabs" aria-label="<?php esc_attr_e( 'Pestañas de configuración', 'portal-de-trabajo' ); ?>">
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<a
						href="<?php echo esc_url( add_query_arg( 'tab', $slug, $base_url ) ); ?>"
						class="pdt-admin-tab <?php echo $active_tab === $slug ? 'is-active' : ''; ?>"
					>
						<?php Icons::render( $tab['icon'], array( 'size' => 16 ) ); ?>
						<span><?php echo esc_html( $tab['label'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="pdt-admin-body">
				<?php
				if ( 'guide' === $active_tab ) {
					self::render_guide_tab();
				} elseif ( 'author' === $active_tab ) {
					self::render_author_tab();
				} else {
					settings_errors();
					?>
					<form method="post" action="options.php" class="pdt-admin-form">
						<?php settings_fields( 'pdt_settings_group' ); ?>
						<input type="hidden" name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[_active_tab]" value="<?php echo esc_attr( $active_tab ); ?>" />
						<?php
						match ( $active_tab ) {
							'styles'               => self::render_styles_tab( $settings ),
							'general'              => self::render_general_tab( $settings ),
							'applications_resumes' => self::render_applications_resumes_tab( $settings ),
							'monetization_alerts'  => self::render_monetization_alerts_tab( $settings ),
							'updates'              => self::render_updates_tab( $settings ),
							default                => self::render_modules_tab( $settings ),
						};
						?>
						<div class="pdt-admin-footer-actions">
							<?php submit_button( __( 'Guardar cambios', 'portal-de-trabajo' ), 'primary large', 'submit', false ); ?>
						</div>
					</form>
					<?php
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the Modules toggle-switches tab.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_modules_tab( array $settings ): void {
		$modules_catalog = array(
			'applications' => array(
				'title' => __( 'Postulaciones Internas', 'portal-de-trabajo' ),
				'desc'  => __( 'Formulario en modal o integrado, subida drag & drop de CV, editor de campos en backend, calificación por estrellas y exportación a CSV.', 'portal-de-trabajo' ),
				'icon'  => 'inbox',
			),
			'resumes'      => array(
				'title' => __( 'Currículums (Resume Manager)', 'portal-de-trabajo' ),
				'desc'  => __( 'Directorio de candidatos AJAX, envío de CV con bloques repetibles de experiencia/educación, moderación de ediciones y privacidad.', 'portal-de-trabajo' ),
				'icon'  => 'graduation-cap',
			),
			'monetization' => array(
				'title' => __( 'Monetización y Paquetes', 'portal-de-trabajo' ),
				'desc'  => __( 'Paquetes de pago para empleadores con integración opcional de WooCommerce o modo directo listo para Stripe Checkout y PayPal.', 'portal-de-trabajo' ),
				'icon'  => 'dollar',
			),
			'alerts'       => array(
				'title' => __( 'Alertas de Empleo', 'portal-de-trabajo' ),
				'desc'  => __( 'Modal en la página de búsqueda para usuarios registrados e invitados (correo verificado) con envíos automáticos por WP-Cron.', 'portal-de-trabajo' ),
				'icon'  => 'bell',
			),
			'bookmarks'    => array(
				'title' => __( 'Favoritos y Notas Privadas', 'portal-de-trabajo' ),
				'desc'  => __( 'Guarda ofertas y currículums en un clic con notas personales y miniaturas de empresa o candidato.', 'portal-de-trabajo' ),
				'icon'  => 'bookmark',
			),
			'deadline'     => array(
				'title' => __( 'Fechas Límite de Postulación', 'portal-de-trabajo' ),
				'desc'  => __( 'Bloqueo automático al vencer y etiquetas dinámicas visuales ("Cierra en X días" / "Cerrada").', 'portal-de-trabajo' ),
				'icon'  => 'calendar',
			),
			'embed'        => array(
				'title' => __( 'Widget Embebible', 'portal-de-trabajo' ),
				'desc'  => __( 'Generador en vivo [pdt_widget_generator] que produce un iframe/script responsivo para incrustar ofertas en sitios externos.', 'portal-de-trabajo' ),
				'icon'  => 'code',
			),
		);

		$enabled = isset( $settings['modules'] ) && is_array( $settings['modules'] ) ? $settings['modules'] : array();
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Módulos del Portal', 'portal-de-trabajo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Activa o desactiva cada módulo según las necesidades de tu sitio. El núcleo de Ofertas de Empleo está siempre activo.', 'portal-de-trabajo' ); ?></p>

			<div class="pdt-modules-grid">
				<?php foreach ( $modules_catalog as $key => $info ) : ?>
					<?php $is_on = ! empty( $enabled[ $key ] ); ?>
					<div class="pdt-module-card <?php echo $is_on ? 'is-enabled' : ''; ?>">
						<div class="pdt-module-card__head">
							<span class="pdt-module-card__icon"><?php Icons::render( $info['icon'], array( 'size' => 20 ) ); ?></span>
							<label class="pdt-switch">
								<input
									type="checkbox"
									name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[modules][<?php echo esc_attr( $key ); ?>]"
									value="1"
									<?php checked( $is_on ); ?>
								/>
								<span class="pdt-switch__slider"></span>
							</label>
						</div>
						<h3><?php echo esc_html( $info['title'] ); ?></h3>
						<p><?php echo esc_html( $info['desc'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the Full Visual Styles & Design Customization tab (Fonts, Buttons, Backgrounds, Hover).
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_styles_tab( array $settings ): void {
		$opt   = Plugin::OPTION_NAME;
		$fonts = array(
			'inherit'                              => __( 'Heredar del tema actual (Recomendado)', 'portal-de-trabajo' ),
			'system-ui, -apple-system, sans-serif' => 'System UI / Sans-Serif',
			'"Inter", sans-serif'                  => 'Inter',
			'"Roboto", sans-serif'                 => 'Roboto',
			'"Poppins", sans-serif'                => 'Poppins',
			'"Lato", sans-serif'                   => 'Lato',
			'"Open Sans", sans-serif'              => 'Open Sans',
			'"Montserrat", sans-serif'             => 'Montserrat',
		);
		$weights = array(
			'300' => '300 (Light)',
			'400' => '400 (Regular)',
			'500' => '500 (Medium)',
			'600' => '600 (SemiBold)',
			'700' => '700 (Bold)',
			'800' => '800 (ExtraBold)',
		);
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( '1. Adaptación al Tema y Colores Principales', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Adaptación automática', 'portal-de-trabajo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[adapt_theme_colors]" value="1" <?php checked( ! empty( $settings['adapt_theme_colors'] ) ); ?> />
							<strong><?php esc_html_e( 'Adaptar automáticamente al color principal del tema activo de WordPress', 'portal-de-trabajo' ); ?></strong>
						</label>
						<p class="description"><?php esc_html_e( 'Si tu tema no define color primario o prefieres elegir uno exacto, desmarca esta opción y define tus colores abajo.', 'portal-de-trabajo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_st_brand"><?php esc_html_e( 'Color principal / acento', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<input id="pdt_st_brand" type="color" name="<?php echo esc_attr( $opt ); ?>[brand_color]" value="<?php echo esc_attr( (string) $settings['brand_color'] ); ?>" />
						<input type="color" name="<?php echo esc_attr( $opt ); ?>[brand_accent]" value="<?php echo esc_attr( (string) $settings['brand_accent'] ); ?>" style="margin-left:8px;" />
						<span class="description"><?php esc_html_e( 'Izquierda: color principal. Derecha: color secundario/acento.', 'portal-de-trabajo' ); ?></span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_st_scheme"><?php esc_html_e( 'Esquema de color', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<select id="pdt_st_scheme" name="<?php echo esc_attr( $opt ); ?>[color_scheme]">
							<option value="light" <?php selected( $settings['color_scheme'], 'light' ); ?>><?php esc_html_e( 'Claro (Recomendado para temas claros)', 'portal-de-trabajo' ); ?></option>
							<option value="auto" <?php selected( $settings['color_scheme'], 'auto' ); ?>><?php esc_html_e( 'Automático (según dispositivo)', 'portal-de-trabajo' ); ?></option>
							<option value="dark" <?php selected( $settings['color_scheme'], 'dark' ); ?>><?php esc_html_e( 'Oscuro', 'portal-de-trabajo' ); ?></option>
						</select>
					</td>
				</tr>
			</table>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( '2. Fuentes y Tipografía', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_st_font"><?php esc_html_e( 'Familia tipográfica', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<select id="pdt_st_font" name="<?php echo esc_attr( $opt ); ?>[style_font_family]">
							<?php foreach ( $fonts as $val => $lbl ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $settings['style_font_family'], $val ); ?>><?php echo esc_html( $lbl ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tamaño de fuente (px)', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Texto base:', 'portal-de-trabajo' ); ?> <input type="number" min="12" max="22" name="<?php echo esc_attr( $opt ); ?>[style_font_size]" value="<?php echo esc_attr( (string) $settings['style_font_size'] ); ?>" class="small-text" /> px</label>
						&nbsp;&nbsp;
						<label><?php esc_html_e( 'Títulos:', 'portal-de-trabajo' ); ?> <input type="number" min="18" max="42" name="<?php echo esc_attr( $opt ); ?>[style_heading_size]" value="<?php echo esc_attr( (string) $settings['style_heading_size'] ); ?>" class="small-text" /> px</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Grosor de fuente', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Texto:', 'portal-de-trabajo' ); ?>
							<select name="<?php echo esc_attr( $opt ); ?>[style_font_weight]">
								<?php foreach ( $weights as $w => $lbl ) : ?>
									<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) $settings['style_font_weight'], $w ); ?>><?php echo esc_html( $lbl ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						&nbsp;&nbsp;
						<label><?php esc_html_e( 'Títulos:', 'portal-de-trabajo' ); ?>
							<select name="<?php echo esc_attr( $opt ); ?>[style_heading_weight]">
								<?php foreach ( $weights as $w => $lbl ) : ?>
									<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) $settings['style_heading_weight'], $w ); ?>><?php echo esc_html( $lbl ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colores de texto (opcional, vacío = heredar)', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Títulos:', 'portal-de-trabajo' ); ?> <input type="text" name="<?php echo esc_attr( $opt ); ?>[style_heading_color]" value="<?php echo esc_attr( (string) $settings['style_heading_color'] ); ?>" class="small-text" placeholder="#0F172A" /></label>
						&nbsp;
						<label><?php esc_html_e( 'Texto:', 'portal-de-trabajo' ); ?> <input type="text" name="<?php echo esc_attr( $opt ); ?>[style_text_color]" value="<?php echo esc_attr( (string) $settings['style_text_color'] ); ?>" class="small-text" placeholder="#1E293B" /></label>
						&nbsp;
						<label><?php esc_html_e( 'Secundario:', 'portal-de-trabajo' ); ?> <input type="text" name="<?php echo esc_attr( $opt ); ?>[style_muted_color]" value="<?php echo esc_attr( (string) $settings['style_muted_color'] ); ?>" class="small-text" placeholder="#64748B" /></label>
					</td>
				</tr>
			</table>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( '3. Botones (Fuente, Tamaño, Colores y Hover)', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_st_btn_font"><?php esc_html_e( 'Fuente del botón', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<select id="pdt_st_btn_font" name="<?php echo esc_attr( $opt ); ?>[style_btn_font_family]">
							<?php foreach ( $fonts as $val => $lbl ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $settings['style_btn_font_family'], $val ); ?>><?php echo esc_html( $lbl ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tamaño, grosor y bordes', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Tamaño:', 'portal-de-trabajo' ); ?> <input type="number" min="11" max="20" name="<?php echo esc_attr( $opt ); ?>[style_btn_font_size]" value="<?php echo esc_attr( (string) $settings['style_btn_font_size'] ); ?>" class="small-text" /> px</label>
						&nbsp;
						<label><?php esc_html_e( 'Grosor:', 'portal-de-trabajo' ); ?>
							<select name="<?php echo esc_attr( $opt ); ?>[style_btn_font_weight]">
								<?php foreach ( $weights as $w => $lbl ) : ?>
									<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) $settings['style_btn_font_weight'], $w ); ?>><?php echo esc_html( $lbl ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						&nbsp;
						<label><?php esc_html_e( 'Radio (px):', 'portal-de-trabajo' ); ?> <input type="number" min="0" max="999" name="<?php echo esc_attr( $opt ); ?>[style_btn_radius]" value="<?php echo esc_attr( (string) $settings['style_btn_radius'] ); ?>" class="small-text" /> px</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colores del botón (Normal)', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Fondo (vacío = color tema):', 'portal-de-trabajo' ); ?> <input type="text" name="<?php echo esc_attr( $opt ); ?>[style_btn_bg]" value="<?php echo esc_attr( (string) $settings['style_btn_bg'] ); ?>" class="small-text" placeholder="#2563EB" /></label>
						&nbsp;&nbsp;
						<label><?php esc_html_e( 'Texto:', 'portal-de-trabajo' ); ?> <input type="color" name="<?php echo esc_attr( $opt ); ?>[style_btn_text]" value="<?php echo esc_attr( (string) $settings['style_btn_text'] ); ?>" /></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Colores del botón (Hover)', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Fondo Hover:', 'portal-de-trabajo' ); ?> <input type="text" name="<?php echo esc_attr( $opt ); ?>[style_btn_hover_bg]" value="<?php echo esc_attr( (string) $settings['style_btn_hover_bg'] ); ?>" class="small-text" placeholder="#1D4ED8" /></label>
						&nbsp;&nbsp;
						<label><?php esc_html_e( 'Texto Hover:', 'portal-de-trabajo' ); ?> <input type="color" name="<?php echo esc_attr( $opt ); ?>[style_btn_hover_text]" value="<?php echo esc_attr( (string) $settings['style_btn_hover_text'] ); ?>" /></label>
					</td>
				</tr>
			</table>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( '4. Fondos, Tarjetas y Efecto Hover', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_st_cont_bg"><?php esc_html_e( 'Fondo del contenedor general', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<input id="pdt_st_cont_bg" type="text" name="<?php echo esc_attr( $opt ); ?>[style_container_bg]" value="<?php echo esc_attr( (string) $settings['style_container_bg'] ); ?>" class="regular-text" placeholder="transparent" />
						<p class="description"><?php esc_html_e( 'Usa "transparent" para adaptarse al fondo del tema o un color hexadecimal (ej. #F8FAFC).', 'portal-de-trabajo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tarjetas (Normal)', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Fondo:', 'portal-de-trabajo' ); ?> <input type="color" name="<?php echo esc_attr( $opt ); ?>[style_card_bg]" value="<?php echo esc_attr( (string) $settings['style_card_bg'] ); ?>" /></label>
						&nbsp;&nbsp;
						<label><?php esc_html_e( 'Borde:', 'portal-de-trabajo' ); ?> <input type="color" name="<?php echo esc_attr( $opt ); ?>[style_card_border]" value="<?php echo esc_attr( (string) $settings['style_card_border'] ); ?>" /></label>
						&nbsp;&nbsp;
						<label><?php esc_html_e( 'Radio:', 'portal-de-trabajo' ); ?> <input type="number" min="0" max="32" name="<?php echo esc_attr( $opt ); ?>[style_card_radius]" value="<?php echo esc_attr( (string) $settings['style_card_radius'] ); ?>" class="small-text" /> px</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tarjetas (Hover)', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><?php esc_html_e( 'Fondo Hover:', 'portal-de-trabajo' ); ?> <input type="color" name="<?php echo esc_attr( $opt ); ?>[style_card_hover_bg]" value="<?php echo esc_attr( (string) $settings['style_card_hover_bg'] ); ?>" /></label>
						&nbsp;&nbsp;
						<label><?php esc_html_e( 'Borde Hover (vacío = color tema):', 'portal-de-trabajo' ); ?> <input type="text" name="<?php echo esc_attr( $opt ); ?>[style_card_hover_border]" value="<?php echo esc_attr( (string) $settings['style_card_hover_border'] ); ?>" class="small-text" placeholder="#2563EB" /></label>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Renders General, Design Tokens, and Jobs Core settings tab.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_general_tab( array $settings ): void {
		$opt = Plugin::OPTION_NAME;
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Diseño y Adaptación al Tema', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Colores del tema activo', 'portal-de-trabajo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[adapt_theme_colors]" value="1" <?php checked( ! empty( $settings['adapt_theme_colors'] ) ); ?> />
							<strong><?php esc_html_e( 'Adaptar automáticamente los colores y tipografía al tema activo de WordPress (Recomendado)', 'portal-de-trabajo' ); ?></strong>
						</label>
						<p class="description"><?php esc_html_e( 'Hereda automáticamente la paleta global de tu tema (Gutenberg/theme.json, Astra, Kadence, Elementor, GeneratePress, etc.). Desmarca esta casilla solo si deseas forzar colores manuales abajo.', 'portal-de-trabajo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_brand_color"><?php esc_html_e( 'Color principal manual (si se desactiva adaptación)', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<input id="pdt_brand_color" type="color" name="<?php echo esc_attr( $opt ); ?>[brand_color]" value="<?php echo esc_attr( (string) $settings['brand_color'] ); ?>" />
						<span class="description"><?php esc_html_e( 'Se aplica automáticamente a botones, chips activos y acentos mediante variables CSS.', 'portal-de-trabajo' ); ?></span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_brand_accent"><?php esc_html_e( 'Color de acento', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<input id="pdt_brand_accent" type="color" name="<?php echo esc_attr( $opt ); ?>[brand_accent]" value="<?php echo esc_attr( (string) $settings['brand_accent'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_color_scheme"><?php esc_html_e( 'Tema visual (Claro / Oscuro)', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<select id="pdt_color_scheme" name="<?php echo esc_attr( $opt ); ?>[color_scheme]">
							<option value="auto" <?php selected( $settings['color_scheme'], 'auto' ); ?>><?php esc_html_e( 'Automático (según sistema del visitante)', 'portal-de-trabajo' ); ?></option>
							<option value="light" <?php selected( $settings['color_scheme'], 'light' ); ?>><?php esc_html_e( 'Siempre Claro', 'portal-de-trabajo' ); ?></option>
							<option value="dark" <?php selected( $settings['color_scheme'], 'dark' ); ?>><?php esc_html_e( 'Siempre Oscuro', 'portal-de-trabajo' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_default_view_mode"><?php esc_html_e( 'Vista por defecto de ofertas', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<select id="pdt_default_view_mode" name="<?php echo esc_attr( $opt ); ?>[default_view_mode]">
							<option value="list" <?php selected( $settings['default_view_mode'], 'list' ); ?>><?php esc_html_e( 'Lista detallada', 'portal-de-trabajo' ); ?></option>
							<option value="grid" <?php selected( $settings['default_view_mode'], 'grid' ); ?>><?php esc_html_e( 'Cuadrícula moderna', 'portal-de-trabajo' ); ?></option>
						</select>
					</td>
				</tr>
			</table>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Configuración de Ofertas de Empleo', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_jobs_per_page"><?php esc_html_e( 'Ofertas por página', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_jobs_per_page" type="number" min="1" max="60" name="<?php echo esc_attr( $opt ); ?>[jobs_per_page]" value="<?php echo esc_attr( (string) $settings['jobs_per_page'] ); ?>" class="small-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_job_duration_days"><?php esc_html_e( 'Duración por defecto (días)', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_job_duration_days" type="number" min="1" max="365" name="<?php echo esc_attr( $opt ); ?>[job_duration_days]" value="<?php echo esc_attr( (string) $settings['job_duration_days'] ); ?>" class="small-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_job_logo_max_size_mb"><?php esc_html_e( 'Tamaño máximo de logotipo (MB)', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<input id="pdt_job_logo_max_size_mb" type="number" min="1" max="20" name="<?php echo esc_attr( $opt ); ?>[job_logo_max_size_mb]" value="<?php echo esc_attr( (string) $settings['job_logo_max_size_mb'] ); ?>" class="small-text" />
						<p class="description"><?php esc_html_e( 'Se recomienda logotipo cuadrado (ej. 400×400 px en PNG, JPG o WebP).', 'portal-de-trabajo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Moderación y edición', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[job_moderation_required]" value="1" <?php checked( ! empty( $settings['job_moderation_required'] ) ); ?> /> <?php esc_html_e( 'Requerir aprobación manual antes de publicar nuevas ofertas', 'portal-de-trabajo' ); ?></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[job_allow_edit_published]" value="1" <?php checked( ! empty( $settings['job_allow_edit_published'] ) ); ?> /> <?php esc_html_e( 'Permitir a empleadores editar ofertas publicadas desde su panel', 'portal-de-trabajo' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Campos extra y SEO', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[job_enable_salary_fields]" value="1" <?php checked( ! empty( $settings['job_enable_salary_fields'] ) ); ?> /> <?php esc_html_e( 'Mostrar campos de salario, moneda y periodo salarial', 'portal-de-trabajo' ); ?></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[job_enable_json_ld]" value="1" <?php checked( ! empty( $settings['job_enable_json_ld'] ) ); ?> /> <?php esc_html_e( 'Inyectar JSON-LD (Schema.org JobPosting) para Google Jobs', 'portal-de-trabajo' ); ?></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[job_rss_enabled]" value="1" <?php checked( ! empty( $settings['job_rss_enabled'] ) ); ?> /> <?php esc_html_e( 'Habilitar enlace RSS dinámico en el buscador', 'portal-de-trabajo' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_job_default_currency"><?php esc_html_e( 'Moneda por defecto (ISO 4217)', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_job_default_currency" type="text" maxlength="5" name="<?php echo esc_attr( $opt ); ?>[job_default_currency]" value="<?php echo esc_attr( (string) $settings['job_default_currency'] ); ?>" class="small-text" placeholder="USD" /></td>
				</tr>
			</table>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Protección Anti-Spam (reCAPTCHA v3 / Cloudflare Turnstile)', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_captcha_provider"><?php esc_html_e( 'Proveedor', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<select id="pdt_captcha_provider" name="<?php echo esc_attr( $opt ); ?>[captcha_provider]">
							<option value="none" <?php selected( $settings['captcha_provider'], 'none' ); ?>><?php esc_html_e( 'Desactivado', 'portal-de-trabajo' ); ?></option>
							<option value="recaptcha_v3" <?php selected( $settings['captcha_provider'], 'recaptcha_v3' ); ?>><?php esc_html_e( 'Google reCAPTCHA v3', 'portal-de-trabajo' ); ?></option>
							<option value="turnstile" <?php selected( $settings['captcha_provider'], 'turnstile' ); ?>><?php esc_html_e( 'Cloudflare Turnstile', 'portal-de-trabajo' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_captcha_site_key"><?php esc_html_e( 'Site Key', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_captcha_site_key" type="text" name="<?php echo esc_attr( $opt ); ?>[captcha_site_key]" value="<?php echo esc_attr( (string) $settings['captcha_site_key'] ); ?>" class="regular-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_captcha_secret_key"><?php esc_html_e( 'Secret Key', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_captcha_secret_key" type="password" name="<?php echo esc_attr( $opt ); ?>[captcha_secret_key]" value="<?php echo esc_attr( (string) $settings['captcha_secret_key'] ); ?>" class="regular-text" autocomplete="off" /></td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Renders Applications & Resumes settings tab.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_applications_resumes_tab( array $settings ): void {
		$opt  = Plugin::OPTION_NAME;
		$exts = is_array( $settings['app_allowed_cv_extensions'] ) ? implode( ',', $settings['app_allowed_cv_extensions'] ) : 'pdf,doc,docx';
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Postulaciones Internas', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_app_max_cv_size_mb"><?php esc_html_e( 'Tamaño máximo de CV (MB)', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_app_max_cv_size_mb" type="number" min="1" max="25" name="<?php echo esc_attr( $opt ); ?>[app_max_cv_size_mb]" value="<?php echo esc_attr( (string) $settings['app_max_cv_size_mb'] ); ?>" class="small-text" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_app_exts"><?php esc_html_e( 'Extensiones permitidas', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<input id="pdt_app_exts" type="text" name="<?php echo esc_attr( $opt ); ?>[app_allowed_cv_extensions]" value="<?php echo esc_attr( $exts ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Separadas por comas, ej.: pdf,doc,docx. Todos los CVs se almacenan en una carpeta protegida contra acceso directo.', 'portal-de-trabajo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Opciones de postulación', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[app_require_login]" value="1" <?php checked( ! empty( $settings['app_require_login'] ) ); ?> /> <?php esc_html_e( 'Requerir cuenta iniciada para postularse', 'portal-de-trabajo' ); ?></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[app_allow_saved_resume]" value="1" <?php checked( ! empty( $settings['app_allow_saved_resume'] ) ); ?> /> <?php esc_html_e( 'Permitir seleccionar un currículum guardado del perfil del candidato', 'portal-de-trabajo' ); ?></label>
					</td>
				</tr>
			</table>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Currículums (Resume Manager)', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_resume_duration"><?php esc_html_e( 'Vigencia del CV (días)', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_resume_duration" type="number" min="1" max="730" name="<?php echo esc_attr( $opt ); ?>[resume_duration_days]" value="<?php echo esc_attr( (string) $settings['resume_duration_days'] ); ?>" class="small-text" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Moderación de CVs', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[resume_moderation_required]" value="1" <?php checked( ! empty( $settings['resume_moderation_required'] ) ); ?> /> <?php esc_html_e( 'Aprobar nuevos currículums antes de mostrarlos en el directorio', 'portal-de-trabajo' ); ?></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[resume_moderate_edits]" value="1" <?php checked( ! empty( $settings['resume_moderate_edits'] ) ); ?> /> <?php esc_html_e( 'Moderar ediciones en currículums ya publicados o pendientes', 'portal-de-trabajo' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_resume_privacy"><?php esc_html_e( 'Privacidad de contacto y descarga de CV', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<select id="pdt_resume_privacy" name="<?php echo esc_attr( $opt ); ?>[resume_privacy_contact]">
							<option value="employers" <?php selected( $settings['resume_privacy_contact'], 'employers' ); ?>><?php esc_html_e( 'Solo empleadores y administradores', 'portal-de-trabajo' ); ?></option>
							<option value="logged_in" <?php selected( $settings['resume_privacy_contact'], 'logged_in' ); ?>><?php esc_html_e( 'Usuarios registrados', 'portal-de-trabajo' ); ?></option>
							<option value="public" <?php selected( $settings['resume_privacy_contact'], 'public' ); ?>><?php esc_html_e( 'Público', 'portal-de-trabajo' ); ?></option>
						</select>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Renders Monetization, Alerts, and Deadlines settings tab.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_monetization_alerts_tab( array $settings ): void {
		$opt = Plugin::OPTION_NAME;
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Monetización (Paid Listings)', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_payment_mode"><?php esc_html_e( 'Modo de cobro', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<select id="pdt_payment_mode" name="<?php echo esc_attr( $opt ); ?>[payment_mode]">
							<option value="free" <?php selected( $settings['payment_mode'], 'free' ); ?>><?php esc_html_e( 'Gratuito (sin cobro por publicación)', 'portal-de-trabajo' ); ?></option>
							<option value="woocommerce" <?php selected( $settings['payment_mode'], 'woocommerce' ); ?>><?php esc_html_e( 'WooCommerce (Productos Paquete de Empleos / CVs)', 'portal-de-trabajo' ); ?></option>
							<option value="direct" <?php selected( $settings['payment_mode'], 'direct' ); ?>><?php esc_html_e( 'Directo sin WooCommerce (Stripe Checkout / PayPal)', 'portal-de-trabajo' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_stripe_pk"><?php esc_html_e( 'Stripe Publishable Key', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_stripe_pk" type="text" name="<?php echo esc_attr( $opt ); ?>[stripe_publishable_key]" value="<?php echo esc_attr( (string) $settings['stripe_publishable_key'] ); ?>" class="regular-text" placeholder="pk_live_..." /></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_stripe_sk"><?php esc_html_e( 'Stripe Secret Key', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_stripe_sk" type="password" name="<?php echo esc_attr( $opt ); ?>[stripe_secret_key]" value="<?php echo esc_attr( (string) $settings['stripe_secret_key'] ); ?>" class="regular-text" autocomplete="off" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_paypal_cid"><?php esc_html_e( 'PayPal Client ID', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<input id="pdt_paypal_cid" type="text" name="<?php echo esc_attr( $opt ); ?>[paypal_client_id]" value="<?php echo esc_attr( (string) $settings['paypal_client_id'] ); ?>" class="regular-text" /><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[paypal_sandbox]" value="1" <?php checked( ! empty( $settings['paypal_sandbox'] ) ); ?> /> <?php esc_html_e( 'Usar entorno Sandbox de PayPal', 'portal-de-trabajo' ); ?></label>
					</td>
				</tr>
			</table>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Alertas de Empleo y Fechas Límite', 'portal-de-trabajo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Alertas de empleo', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[alerts_allow_guests]" value="1" <?php checked( ! empty( $settings['alerts_allow_guests'] ) ); ?> /> <?php esc_html_e( 'Permitir alertas a visitantes sin cuenta mediante verificación de correo', 'portal-de-trabajo' ); ?></label><br />
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[alerts_moderate_new]" value="1" <?php checked( ! empty( $settings['alerts_moderate_new'] ) ); ?> /> <?php esc_html_e( 'Requerir moderación administrativa de nuevas alertas', 'portal-de-trabajo' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pdt_deadline_soon"><?php esc_html_e( 'Aviso "Cierra pronto" (días)', 'portal-de-trabajo' ); ?></label></th>
					<td><input id="pdt_deadline_soon" type="number" min="1" max="30" name="<?php echo esc_attr( $opt ); ?>[deadline_closing_soon_days]" value="<?php echo esc_attr( (string) $settings['deadline_closing_soon_days'] ); ?>" class="small-text" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Bloqueo al vencer', 'portal-de-trabajo' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[deadline_block_expired]" value="1" <?php checked( ! empty( $settings['deadline_block_expired'] ) ); ?> /> <?php esc_html_e( 'Bloquear automáticamente nuevas postulaciones cuando venza la fecha límite', 'portal-de-trabajo' ); ?></label>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Renders GitHub Auto-Updater & Uninstall settings tab.
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_updates_tab( array $settings ): void {
		$opt       = Plugin::OPTION_NAME;
		$check_url = wp_nonce_url( admin_url( 'plugins.php?pdt_force_update_check=1' ), 'pdt_force_update_check' );
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Actualizaciones Automáticas desde GitHub', 'portal-de-trabajo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Conecta el plugin con tu repositorio de manifiestos de actualización para recibir alertas e instalar nuevas versiones en un clic desde WordPress.', 'portal-de-trabajo' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="pdt_updater_url"><?php esc_html_e( 'URL del archivo info.json', 'portal-de-trabajo' ); ?></label></th>
					<td>
						<input id="pdt_updater_url" type="url" name="<?php echo esc_attr( $opt ); ?>[updater_info_url]" value="<?php echo esc_attr( (string) $settings['updater_info_url'] ); ?>" class="large-text code" />
						<p class="description">
							<?php
							printf(
								/* translators: %s: Default GitHub info.json URL. */
								esc_html__( 'Por defecto: %s', 'portal-de-trabajo' ),
								'<code>' . esc_html( Updater::DEFAULT_INFO_URL ) . '</code>'
							);
							?>
						</p>
						<p>
							<a href="<?php echo esc_url( $check_url ); ?>" class="button button-secondary">
								<?php esc_html_e( 'Comprobar actualizaciones ahora', 'portal-de-trabajo' ); ?>
							</a>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Desinstalación limpia', 'portal-de-trabajo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_data_on_uninstall'] ) ); ?> />
							<?php esc_html_e( 'Eliminar tablas personalizadas, opciones y roles al desinstalar el plugin por completo', 'portal-de-trabajo' ); ?>
						</label>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Renders the Usage Guide & Benefits tab.
	 *
	 * @return void
	 */
	private static function render_guide_tab(): void {
		$shortcodes = array(
			array(
				'code' => '[pdt_jobs]',
				'desc' => __( 'Listado y buscador principal de convocatorias publicadas desde la web (slug /convocatorias/), con filtros mejorados, chips de modalidad, vista Lista/Cuadrícula y paginación AJAX.', 'portal-de-trabajo' ),
			),
			array(
				'code' => '[pdt_submit_job]',
				'desc' => __( 'Formulario interno por pasos (restringido exclusivamente a administradores y editores de la web; no disponible para empresas o personas externas).', 'portal-de-trabajo' ),
			),
			array(
				'code' => '[pdt_job_dashboard]',
				'desc' => __( 'Panel interno de gestión de convocatorias para el equipo administrador de la web (KPIs, renovar, duplicar, cerrar, eliminar).', 'portal-de-trabajo' ),
			),
			array(
				'code' => '[pdt_submit_resume]',
				'desc' => __( 'Formulario de currículum para candidatos con bloques repetibles de Educación, Experiencia y Enlaces.', 'portal-de-trabajo' ),
			),
			array(
				'code' => '[pdt_resumes]',
				'desc' => __( 'Directorio de talento y currículums con búsqueda y filtros AJAX.', 'portal-de-trabajo' ),
			),
			array(
				'code' => '[pdt_candidate_dashboard]',
				'desc' => __( 'Panel del candidato para gestionar sus currículums, postulaciones y controles de privacidad.', 'portal-de-trabajo' ),
			),
			array(
				'code' => '[pdt_my_bookmarks]',
				'desc' => __( 'Favoritos guardados por el usuario (ofertas y CVs) con pestañas, notas privadas y miniaturas de empresa/candidato.', 'portal-de-trabajo' ),
			),
			array(
				'code' => '[pdt_widget_generator]',
				'desc' => __( 'Generador visual con vista previa en vivo para incrustar ofertas en sitios externos mediante iframe o script.', 'portal-de-trabajo' ),
			),
		);

		$benefits = array(
			array(
				'icon'  => 'sparkles',
				'title' => __( 'Todo en uno sin dependencias', 'portal-de-trabajo' ),
				'desc'  => __( 'Sustituye múltiples add-ons de pago en una sola arquitectura limpia, sin Composer obligatorio en producción ni plugins extra.', 'portal-de-trabajo' ),
			),
			array(
				'icon'  => 'shield',
				'title' => __( 'Seguridad empresarial', 'portal-de-trabajo' ),
				'desc'  => __( 'Nonces en toda petición AJAX/REST, verificación de capacidades, validación de propiedad de logos y carpeta de CVs protegida contra acceso directo.', 'portal-de-trabajo' ),
			),
			array(
				'icon'  => 'globe',
				'title' => __( 'SEO listo para Google Jobs', 'portal-de-trabajo' ),
				'desc'  => __( 'Generación automática de datos estructurados JSON-LD (JobPosting) en cada oferta para indexación enriquecida en buscadores.', 'portal-de-trabajo' ),
			),
			array(
				'icon'  => 'sun',
				'title' => __( 'Diseño SaaS Claro y Oscuro', 'portal-de-trabajo' ),
				'desc'  => __( 'Interfaz inspirada en Linear y Notion, 100% responsiva (mobile-first), con variables CSS personalizables y micro-interacciones fluidas.', 'portal-de-trabajo' ),
			),
			array(
				'icon'  => 'layers',
				'title' => __( '100% Modular y Sobrescribible', 'portal-de-trabajo' ),
				'desc'  => __( 'Activa solo lo que necesitas y personaliza cualquier vista copiando plantillas a tu-tema/portal-de-trabajo/.', 'portal-de-trabajo' ),
			),
			array(
				'icon'  => 'dollar',
				'title' => __( 'Monetización flexible', 'portal-de-trabajo' ),
				'desc'  => __( 'Cobra por paquetes destacados y duración mediante WooCommerce o de forma directa con Stripe Checkout y PayPal.', 'portal-de-trabajo' ),
			),
		);
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( '¿Por qué usar Portal de trabajo? — Beneficios clave', 'portal-de-trabajo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Diseñado para agencias, empresas y portales de empleo que buscan velocidad, conversión y control total sobre sus datos.', 'portal-de-trabajo' ); ?></p>
			<div class="pdt-benefits-grid">
				<?php foreach ( $benefits as $item ) : ?>
					<div class="pdt-benefit-card">
						<span class="pdt-benefit-card__icon"><?php Icons::render( $item['icon'], array( 'size' => 20 ) ); ?></span>
						<h3><?php echo esc_html( $item['title'] ); ?></h3>
						<p><?php echo esc_html( $item['desc'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Guía de inicio rápido (4 pasos)', 'portal-de-trabajo' ); ?></h2>
			<ol class="pdt-guide-steps">
				<li><strong><?php esc_html_e( 'Activa tus módulos:', 'portal-de-trabajo' ); ?></strong> <?php esc_html_e( 'En la pestaña "Módulos", enciende las funciones que utilizarás (Postulaciones, CVs, Alertas, Monetización, etc.).', 'portal-de-trabajo' ); ?></li>
				<li><strong><?php esc_html_e( 'Define tu identidad visual:', 'portal-de-trabajo' ); ?></strong> <?php esc_html_e( 'En "Apariencia y Empleos", elige tu color de marca, modo Claro/Oscuro y reglas de publicación.', 'portal-de-trabajo' ); ?></li>
				<li><strong><?php esc_html_e( 'Crea tus páginas con shortcodes:', 'portal-de-trabajo' ); ?></strong> <?php esc_html_e( 'Inserta los shortcodes de la tabla inferior en páginas de WordPress (compatible con Gutenberg, Elementor y WPBakery).', 'portal-de-trabajo' ); ?></li>
				<li><strong><?php esc_html_e( 'Personaliza plantillas si lo deseas:', 'portal-de-trabajo' ); ?></strong> <?php esc_html_e( 'Copia cualquier archivo de templates/ dentro de wp-content/themes/tu-tema/portal-de-trabajo/ para adaptar el HTML sin perder cambios al actualizar.', 'portal-de-trabajo' ); ?></li>
			</ol>
		</div>

		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Referencia de Shortcodes', 'portal-de-trabajo' ); ?></h2>
			<table class="widefat striped pdt-shortcodes-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Shortcode', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Descripción y uso', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Acción', 'portal-de-trabajo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $shortcodes as $sc ) : ?>
						<tr>
							<td><code><?php echo esc_html( $sc['code'] ); ?></code></td>
							<td><?php echo esc_html( $sc['desc'] ); ?></td>
							<td>
								<button type="button" class="button button-small pdt-copy-btn" data-copy="<?php echo esc_attr( $sc['code'] ); ?>">
									<?php esc_html_e( 'Copiar', 'portal-de-trabajo' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Renders the About the Author tab (Abel Daza).
	 *
	 * @return void
	 */
	private static function render_author_tab(): void {
		?>
		<div class="pdt-admin-card pdt-author-card">
			<div class="pdt-author-hero">
				<div class="pdt-author-avatar" aria-hidden="true">AD</div>
				<div class="pdt-author-info">
					<span class="pdt-admin-badge"><?php esc_html_e( 'Creador y Arquitecto del Plugin', 'portal-de-trabajo' ); ?></span>
					<h2>Abel Daza</h2>
					<p><?php esc_html_e( 'Desarrollador Full-Stack & Especialista en WordPress, plugins a medida, rendimiento web y soluciones SaaS.', 'portal-de-trabajo' ); ?></p>
					<div class="pdt-author-actions">
						<a href="https://wa.me/51994447715" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero">
							<?php Icons::render( 'phone', array( 'size' => 16 ) ); ?>
							<span>WhatsApp: +51 994447715</span>
						</a>
						<a href="tel:+51994447715" class="button button-secondary button-hero">
							<?php Icons::render( 'phone', array( 'size' => 16 ) ); ?>
							<span><?php esc_html_e( 'Llamar: +51 994447715', 'portal-de-trabajo' ); ?></span>
						</a>
						<a href="https://github.com/AbelDM/Portal_Trabajo_Plugin_WP" target="_blank" rel="noopener noreferrer" class="button button-secondary button-hero">
							<?php Icons::render( 'code', array( 'size' => 16 ) ); ?>
							<span>GitHub del Proyecto</span>
						</a>
					</div>
				</div>
			</div>

			<div class="pdt-author-meta-grid">
				<div class="pdt-author-meta-box">
					<h3><?php esc_html_e( 'Contacto directo y soporte', 'portal-de-trabajo' ); ?></h3>
					<ul>
						<li><strong><?php esc_html_e( 'Autor:', 'portal-de-trabajo' ); ?></strong> Abel Daza</li>
						<li><strong><?php esc_html_e( 'Teléfono / WhatsApp:', 'portal-de-trabajo' ); ?></strong> <a href="tel:+51994447715">+51 994447715</a></li>
						<li><strong><?php esc_html_e( 'Repositorio principal:', 'portal-de-trabajo' ); ?></strong> <a href="https://github.com/AbelDM/Portal_Trabajo_Plugin_WP" target="_blank" rel="noopener noreferrer">github.com/AbelDM/Portal_Trabajo_Plugin_WP</a></li>
						<li><strong><?php esc_html_e( 'Canal de actualizaciones:', 'portal-de-trabajo' ); ?></strong> <a href="https://github.com/AbelDM/wp-plugins-updates" target="_blank" rel="noopener noreferrer">github.com/AbelDM/wp-plugins-updates</a></li>
					</ul>
				</div>
				<div class="pdt-author-meta-box">
					<h3><?php esc_html_e( 'Servicios y personalización', 'portal-de-trabajo' ); ?></h3>
					<p><?php esc_html_e( '¿Necesitas integraciones a medida (pasarelas locales, ERP/CRM, diseño corporativo exclusivo o migración desde WP Job Manager)? Escribe directamente por WhatsApp para cotizar tu proyecto.', 'portal-de-trabajo' ); ?></p>
					<p><strong><?php esc_html_e( 'Versión instalada:', 'portal-de-trabajo' ); ?></strong> <code><?php echo esc_html( PDT_VERSION ); ?></code></p>
				</div>
			</div>
		</div>
		<?php
	}
}
