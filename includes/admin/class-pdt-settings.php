<?php
/**
 * Unified Single-Page Admin Settings for Portal de trabajo.
 *
 * Consolidates General, Diseño y Estilos, Módulos, Postulaciones y CVs,
 * Guía y Beneficios, and Acerca del Autor (Abel Daza) into one compact page
 * with atomic single-submit saving (no separate Updates tab).
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Admin;

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Installer;
use PortalDeTrabajo\Plugin;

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
		add_action( 'admin_post_pdt_save_settings', array( self::class, 'handle_save_settings' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_admin_assets' ) );
	}

	/**
	 * Registers the unified Ajustes submenu under Convocatorias.
	 *
	 * @return void
	 */
	public static function register_menu(): void {
		add_submenu_page(
			'edit.php?post_type=pdt_job',
			__( 'Configuración — Portal de trabajo', 'portal-de-trabajo' ),
			__( 'Ajustes', 'portal-de-trabajo' ),
			'manage_options',
			self::PAGE_SLUG,
			array( self::class, 'render_page' )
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

		if ( str_contains( $hook_suffix, 'pdt-settings' ) ) {
			wp_enqueue_media();
		}

		if ( file_exists( PDT_PATH . 'assets/css/pdt-admin.css' ) ) {
			wp_enqueue_style( 'pdt-admin', PDT_URL . 'assets/css/pdt-admin.css', array(), PDT_VERSION );
		}

		if ( file_exists( PDT_PATH . 'assets/js/pdt-admin.js' ) ) {
			wp_enqueue_script( 'pdt-admin', PDT_URL . 'assets/js/pdt-admin.js', array(), PDT_VERSION, true );
		}
	}

	/**
	 * Saves all settings atomically from the single unified settings page.
	 *
	 * @return void
	 */
	public static function handle_save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes para guardar estos ajustes.', 'portal-de-trabajo' ) );
		}

		check_admin_referer( 'pdt_save_settings', 'pdt_settings_nonce' );

		$raw_input = isset( $_POST['pdt'] ) && is_array( $_POST['pdt'] ) ? wp_unslash( $_POST['pdt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$defaults  = Installer::get_default_settings();
		$existing  = Plugin::instance()->get_settings( true );
		$merged    = array_merge( $defaults, $existing );

		if ( ! empty( $_POST['pdt_reset_styles'] ) ) {
			foreach ( $defaults as $k => $v ) {
				if ( str_starts_with( $k, 'style_' ) || in_array( $k, array( 'adapt_theme_colors', 'brand_color', 'brand_accent', 'color_scheme' ), true ) ) {
					$merged[ $k ] = $v;
				}
			}
			update_option( Plugin::OPTION_NAME, $merged, false );
			wp_safe_redirect( admin_url( 'edit.php?post_type=pdt_job&page=' . self::PAGE_SLUG . '&saved=1' ) );
			exit;
		}

		// 1. General & Global Convocante.
		$merged['convocante_name']            = sanitize_text_field( (string) ( $raw_input['convocante_name'] ?? get_bloginfo( 'name' ) ) );
		$merged['convocante_website']         = esc_url_raw( (string) ( $raw_input['convocante_website'] ?? '' ) );
		$merged['convocante_info']            = wp_kses_post( (string) ( $raw_input['convocante_info'] ?? '' ) );
		$merged['convocante_logo_id']         = absint( $raw_input['convocante_logo_id'] ?? 0 );
		$merged['default_view_mode']          = in_array( $raw_input['default_view_mode'] ?? 'list', array( 'list', 'grid' ), true ) ? (string) $raw_input['default_view_mode'] : 'list';
		$merged['jobs_columns']               = max( 1, min( 4, absint( $raw_input['jobs_columns'] ?? 1 ) ) );
		$merged['jobs_per_page']              = max( 1, min( 60, absint( $raw_input['jobs_per_page'] ?? 12 ) ) );
		$merged['job_duration_days']          = max( 1, min( 365, absint( $raw_input['job_duration_days'] ?? 30 ) ) );
		$merged['job_default_currency']       = strtoupper( sanitize_text_field( (string) ( $raw_input['job_default_currency'] ?? 'PEN' ) ) );
		$merged['job_enable_salary_fields']   = ! empty( $raw_input['job_enable_salary_fields'] );
		$merged['show_vacancies']             = ! empty( $raw_input['show_vacancies'] );
		$merged['docs_section_title']         = sanitize_text_field( (string) ( $raw_input['docs_section_title'] ?? 'Documentos importantes' ) ) ?: 'Documentos importantes';
		$merged['terms_url']                  = esc_url_raw( trim( (string) ( $raw_input['terms_url'] ?? '' ) ) );
		$merged['terms_label']                = sanitize_text_field( (string) ( $raw_input['terms_label'] ?? 'Términos y Condiciones de Empleo' ) ) ?: 'Términos y Condiciones de Empleo';
		$merged['job_enable_json_ld']         = ! empty( $raw_input['job_enable_json_ld'] );
		$merged['job_rss_enabled']            = ! empty( $raw_input['job_rss_enabled'] );
		$merged['deadline_closing_soon_days'] = max( 1, min( 30, absint( $raw_input['deadline_closing_soon_days'] ?? 5 ) ) );
		$merged['deadline_block_expired']     = ! empty( $raw_input['deadline_block_expired'] );
		$merged['alerts_allow_guests']        = ! empty( $raw_input['alerts_allow_guests'] );
		$merged['alerts_moderate_new']        = ! empty( $raw_input['alerts_moderate_new'] );
		$merged['captcha_provider']           = in_array( $raw_input['captcha_provider'] ?? 'none', array( 'none', 'recaptcha_v3', 'turnstile' ), true ) ? (string) $raw_input['captcha_provider'] : 'none';
		$merged['captcha_site_key']           = sanitize_text_field( (string) ( $raw_input['captcha_site_key'] ?? '' ) );
		$merged['captcha_secret_key']         = sanitize_text_field( (string) ( $raw_input['captcha_secret_key'] ?? '' ) );
		$merged['delete_data_on_uninstall']   = ! empty( $raw_input['delete_data_on_uninstall'] );

		// 2. Diseño y Estilos.
		$allowed_fonts   = array( 'inherit', 'system-ui, -apple-system, sans-serif', '"Inter", sans-serif', '"Roboto", sans-serif', '"Poppins", sans-serif', '"Lato", sans-serif', '"Open Sans", sans-serif', '"Montserrat", sans-serif' );
		$allowed_weights = array( '300', '400', '500', '600', '700', '800' );

		$merged['adapt_theme_colors']      = ! empty( $raw_input['adapt_theme_colors'] );
		$merged['brand_color']             = sanitize_hex_color( (string) ( $raw_input['brand_color'] ?? $defaults['brand_color'] ) ) ?: $defaults['brand_color'];
		$merged['brand_accent']            = sanitize_hex_color( (string) ( $raw_input['brand_accent'] ?? $defaults['brand_accent'] ) ) ?: $defaults['brand_accent'];
		$merged['color_scheme']            = in_array( $raw_input['color_scheme'] ?? 'light', array( 'light', 'dark' ), true ) ? (string) $raw_input['color_scheme'] : 'light';
		$merged['style_font_family']       = in_array( $raw_input['style_font_family'] ?? 'inherit', $allowed_fonts, true ) ? (string) $raw_input['style_font_family'] : 'inherit';
		$merged['style_font_size']         = (string) max( 12, min( 22, absint( $raw_input['style_font_size'] ?? 15 ) ) );
		$merged['style_heading_size']      = (string) max( 18, min( 42, absint( $raw_input['style_heading_size'] ?? 26 ) ) );
		$merged['style_font_weight']       = in_array( $raw_input['style_font_weight'] ?? '400', $allowed_weights, true ) ? (string) $raw_input['style_font_weight'] : '400';
		$merged['style_heading_weight']    = in_array( $raw_input['style_heading_weight'] ?? '700', $allowed_weights, true ) ? (string) $raw_input['style_heading_weight'] : '700';
		$merged['style_heading_color']     = self::sanitize_optional_hex( (string) ( $raw_input['style_heading_color'] ?? '' ) );
		$merged['style_text_color']        = self::sanitize_optional_hex( (string) ( $raw_input['style_text_color'] ?? '' ) );
		$merged['style_btn_font_family']   = in_array( $raw_input['style_btn_font_family'] ?? 'inherit', $allowed_fonts, true ) ? (string) $raw_input['style_btn_font_family'] : 'inherit';
		$merged['style_btn_font_size']     = (string) max( 11, min( 20, absint( $raw_input['style_btn_font_size'] ?? 14 ) ) );
		$merged['style_btn_font_weight']   = in_array( $raw_input['style_btn_font_weight'] ?? '600', $allowed_weights, true ) ? (string) $raw_input['style_btn_font_weight'] : '600';
		$merged['style_btn_radius']        = (string) max( 0, min( 999, absint( $raw_input['style_btn_radius'] ?? 10 ) ) );
		$merged['style_btn_bg']            = self::sanitize_optional_hex( (string) ( $raw_input['style_btn_bg'] ?? '' ) );
		$merged['style_btn_text']          = sanitize_hex_color( (string) ( $raw_input['style_btn_text'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
		$merged['style_btn_hover_bg']      = self::sanitize_optional_hex( (string) ( $raw_input['style_btn_hover_bg'] ?? '' ) );
		$merged['style_btn_hover_text']    = sanitize_hex_color( (string) ( $raw_input['style_btn_hover_text'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
		$merged['view_more_btn_text']      = sanitize_text_field( (string) ( $raw_input['view_more_btn_text'] ?? 'VER MÁS' ) ) ?: 'VER MÁS';
		$merged['style_view_more_font_family'] = in_array( $raw_input['style_view_more_font_family'] ?? 'inherit', $allowed_fonts, true ) ? (string) $raw_input['style_view_more_font_family'] : 'inherit';
		$merged['style_view_more_font_size']   = (string) max( 10, min( 22, absint( $raw_input['style_view_more_font_size'] ?? 13 ) ) );
		$merged['style_view_more_font_weight'] = in_array( $raw_input['style_view_more_font_weight'] ?? '700', $allowed_weights, true ) ? (string) $raw_input['style_view_more_font_weight'] : '700';
		$merged['style_view_more_color']       = self::sanitize_optional_hex( (string) ( $raw_input['style_view_more_color'] ?? '' ) );
		$merged['style_view_more_bg']          = self::sanitize_optional_hex( (string) ( $raw_input['style_view_more_bg'] ?? '' ) );
		$merged['apply_btn_text']              = sanitize_text_field( (string) ( $raw_input['apply_btn_text'] ?? 'POSTULAR A ESTA OFERTA' ) ) ?: 'POSTULAR A ESTA OFERTA';
		$merged['style_apply_font_family']     = in_array( $raw_input['style_apply_font_family'] ?? 'inherit', $allowed_fonts, true ) ? (string) $raw_input['style_apply_font_family'] : 'inherit';
		$merged['style_apply_font_size']       = (string) max( 11, min( 24, absint( $raw_input['style_apply_font_size'] ?? 15 ) ) );
		$merged['style_apply_font_weight']     = in_array( $raw_input['style_apply_font_weight'] ?? '700', $allowed_weights, true ) ? (string) $raw_input['style_apply_font_weight'] : '700';
		$raw_cont_bg                       = trim( (string) ( $raw_input['style_container_bg'] ?? 'transparent' ) );
		$merged['style_container_bg']      = ( '' === $raw_cont_bg || 'transparent' === strtolower( $raw_cont_bg ) ) ? 'transparent' : ( sanitize_hex_color( $raw_cont_bg ) ?: 'transparent' );
		$merged['style_card_bg']           = sanitize_hex_color( (string) ( $raw_input['style_card_bg'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
		$merged['style_card_border']       = sanitize_hex_color( (string) ( $raw_input['style_card_border'] ?? '#E2E8F0' ) ) ?: '#E2E8F0';
		$merged['style_card_hover_bg']     = sanitize_hex_color( (string) ( $raw_input['style_card_hover_bg'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
		$merged['style_card_hover_border'] = self::sanitize_optional_hex( (string) ( $raw_input['style_card_hover_border'] ?? '' ) );
		$merged['style_card_radius']       = (string) max( 0, min( 32, absint( $raw_input['style_card_radius'] ?? 14 ) ) );

		// 3. Módulos.
		$module_keys       = array( 'applications', 'resumes', 'alerts', 'deadline', 'embed' );
		$submitted_mods    = isset( $raw_input['modules'] ) && is_array( $raw_input['modules'] ) ? $raw_input['modules'] : array();
		$merged['modules'] = array();
		foreach ( $module_keys as $key ) {
			$merged['modules'][ $key ] = ! empty( $submitted_mods[ $key ] );
		}

		// 4. Postulaciones y CVs.
		$merged['app_max_cv_size_mb']         = max( 1, min( 25, absint( $raw_input['app_max_cv_size_mb'] ?? 5 ) ) );
		$raw_exts                             = sanitize_text_field( (string) ( $raw_input['app_allowed_cv_extensions'] ?? 'pdf,doc,docx' ) );
		$exts                                 = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', strtolower( $raw_exts ) ) ) ) );
		$merged['app_allowed_cv_extensions']  = ! empty( $exts ) ? array_values( $exts ) : array( 'pdf', 'doc', 'docx' );
		$merged['app_require_login']          = ! empty( $raw_input['app_require_login'] );
		$merged['app_allow_saved_resume']     = ! empty( $raw_input['app_allow_saved_resume'] );
		$merged['resume_duration_days']       = max( 1, min( 730, absint( $raw_input['resume_duration_days'] ?? 90 ) ) );
		$merged['resume_moderation_required'] = ! empty( $raw_input['resume_moderation_required'] );
		$merged['resume_moderate_edits']      = ! empty( $raw_input['resume_moderate_edits'] );
		$merged['resume_privacy_contact']     = in_array( $raw_input['resume_privacy_contact'] ?? 'employers', array( 'public', 'logged_in', 'employers' ), true ) ? (string) $raw_input['resume_privacy_contact'] : 'employers';

		update_option( Plugin::OPTION_NAME, $merged, false );

		wp_safe_redirect( admin_url( 'edit.php?post_type=pdt_job&page=' . self::PAGE_SLUG . '&saved=1' ) );
		exit;
	}

	/**
	 * Sanitizes an optional hex color string.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private static function sanitize_optional_hex( string $value ): string {
		$value = trim( $value );
		return '' === $value ? '' : ( sanitize_hex_color( $value ) ?: '' );
	}

	/**
	 * Renders the unified single-page settings screen.
	 *
	 * @return void
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes para acceder a esta página.', 'portal-de-trabajo' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect notice.
		$saved_notice = ! empty( $_GET['saved'] );
		$s            = Plugin::instance()->get_settings( true );
		$enabled_mods = isset( $s['modules'] ) && is_array( $s['modules'] ) ? $s['modules'] : array();
		$exts         = is_array( $s['app_allowed_cv_extensions'] ) ? implode( ',', $s['app_allowed_cv_extensions'] ) : 'pdf,doc,docx';

		$fonts = array(
			'inherit'                              => __( 'Heredar del tema actual', 'portal-de-trabajo' ),
			'system-ui, -apple-system, sans-serif' => 'System UI',
			'"Inter", sans-serif'                  => 'Inter',
			'"Roboto", sans-serif'                 => 'Roboto',
			'"Poppins", sans-serif'                => 'Poppins',
			'"Lato", sans-serif'                   => 'Lato',
			'"Open Sans", sans-serif'              => 'Open Sans',
			'"Montserrat", sans-serif'             => 'Montserrat',
		);
		$weights = array( '300', '400', '500', '600', '700', '800' );

		$modules_catalog = array(
			'applications' => array( 'title' => __( 'Postulaciones y Dashboard', 'portal-de-trabajo' ), 'desc' => __( 'Formulario web, subida de CV, dashboard de candidaturas y CSV.', 'portal-de-trabajo' ), 'icon' => 'inbox' ),
			'resumes'      => array( 'title' => __( 'Gestor de Currículums', 'portal-de-trabajo' ), 'desc' => __( 'Gestión de CVs enviados por postulantes y privacidad.', 'portal-de-trabajo' ), 'icon' => 'graduation-cap' ),
			'alerts'       => array( 'title' => __( 'Alertas de Convocatorias', 'portal-de-trabajo' ), 'desc' => __( 'Suscripción por correo con envíos automáticos WP-Cron.', 'portal-de-trabajo' ), 'icon' => 'bell' ),
			'deadline'     => array( 'title' => __( 'Fechas Límite', 'portal-de-trabajo' ), 'desc' => __( 'Cierre automático al vencer y estado Abierta / Vencida.', 'portal-de-trabajo' ), 'icon' => 'calendar' ),
			'embed'        => array( 'title' => __( 'Widget Embebible', 'portal-de-trabajo' ), 'desc' => __( 'Generador [pdt_widget_generator] para sitios externos.', 'portal-de-trabajo' ), 'icon' => 'code' ),
		);

		$shortcodes = array(
			array( 'code' => '[pdt_jobs]', 'desc' => __( 'Listado de convocatorias con filtro horizontal. Opcional: [pdt_jobs columns="2"] (1 a 4 columnas).', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_job_applications]', 'desc' => __( 'Dashboard frontend de candidaturas con calificación, notas y exportación CSV.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_submit_resume]', 'desc' => __( 'Formulario de envío de currículum para postulantes.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_resumes]', 'desc' => __( 'Directorio AJAX de currículums.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_widget_generator]', 'desc' => __( 'Generador de widget embebible para webs externas.', 'portal-de-trabajo' ) ),
		);
		?>
		<div class="wrap pdt-admin-wrap">
			<div class="pdt-admin-header pdt-admin-header--compact">
				<div class="pdt-admin-header__brand">
					<span class="pdt-admin-logo"><?php Icons::render( 'briefcase', array( 'size' => 20 ) ); ?></span>
					<div>
						<h1><?php esc_html_e( 'Configuración — Portal de trabajo', 'portal-de-trabajo' ); ?> <span class="pdt-admin-badge">v<?php echo esc_html( PDT_VERSION ); ?></span></h1>
						<p><?php esc_html_e( 'Todos los ajustes, estilos, módulos, guía y soporte en una sola página.', 'portal-de-trabajo' ); ?></p>
					</div>
				</div>
				<div class="pdt-admin-header__meta">
					<a class="button" href="<?php echo esc_url( (string) get_post_type_archive_link( 'pdt_job' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Ver /convocatorias/', 'portal-de-trabajo' ); ?>
					</a>
				</div>
			</div>

			<?php if ( $saved_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Configuración guardada correctamente.', 'portal-de-trabajo' ); ?></strong></p></div>
			<?php endif; ?>

			<!-- Quick Jump Anchor Bar -->
			<nav class="pdt-admin-tabs" aria-label="<?php esc_attr_e( 'Secciones de configuración', 'portal-de-trabajo' ); ?>">
				<a href="#pdt-sec-general" class="pdt-admin-tab"><?php Icons::render( 'sliders', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'General', 'portal-de-trabajo' ); ?></a>
				<a href="#pdt-sec-styles" class="pdt-admin-tab"><?php Icons::render( 'sun', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Diseño y Estilos', 'portal-de-trabajo' ); ?></a>
				<a href="#pdt-sec-modules" class="pdt-admin-tab"><?php Icons::render( 'layers', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Módulos', 'portal-de-trabajo' ); ?></a>
				<a href="#pdt-sec-apps" class="pdt-admin-tab"><?php Icons::render( 'file-text', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Postulaciones y CVs', 'portal-de-trabajo' ); ?></a>
				<a href="#pdt-sec-guide" class="pdt-admin-tab"><?php Icons::render( 'sparkles', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Guía y Beneficios', 'portal-de-trabajo' ); ?></a>
				<a href="#pdt-sec-author" class="pdt-admin-tab"><?php Icons::render( 'user', array( 'size' => 14 ) ); ?> <?php esc_html_e( 'Autor', 'portal-de-trabajo' ); ?></a>
			</nav>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pdt-admin-form">
				<input type="hidden" name="action" value="pdt_save_settings" />
				<?php wp_nonce_field( 'pdt_save_settings', 'pdt_settings_nonce' ); ?>

				<!-- SECTION 0: Información del Convocante (Global) -->
				<?php
				$g_logo_id  = absint( $s['convocante_logo_id'] ?? 0 );
				$g_logo_url = $g_logo_id > 0 ? (string) wp_get_attachment_image_url( $g_logo_id, 'medium' ) : '';
				?>
				<div id="pdt-sec-convocante" class="pdt-admin-card" style="margin-bottom:16px;">
					<h2><?php esc_html_e( 'Información del Convocante (Global para todas las convocatorias)', 'portal-de-trabajo' ); ?></h2>
					<div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px;padding:12px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;">
						<input type="hidden" id="pdt_global_conv_logo_id" name="pdt[convocante_logo_id]" value="<?php echo esc_attr( (string) $g_logo_id ); ?>" />
						<div id="pdt_global_conv_logo_preview">
							<?php if ( '' !== $g_logo_url ) : ?>
								<img src="<?php echo esc_url( $g_logo_url ); ?>" alt="" style="max-width:160px;max-height:70px;width:auto;height:auto;object-fit:contain;border-radius:8px;border:1px solid #CBD5E1;background:#FFF;padding:4px;display:block;" />
							<?php endif; ?>
						</div>
						<div>
							<strong style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Logo del convocante', 'portal-de-trabajo' ); ?></strong>
							<button type="button" class="button button-secondary" data-pdt-media-upload="#pdt_global_conv_logo_id" data-pdt-media-preview="#pdt_global_conv_logo_preview"><?php esc_html_e( 'Subir / Cambiar logo', 'portal-de-trabajo' ); ?></button>
							<button type="button" class="button button-link-delete" data-pdt-media-remove="#pdt_global_conv_logo_id" data-pdt-media-preview="#pdt_global_conv_logo_preview" <?php echo '' === $g_logo_url ? 'style="display:none;"' : ''; ?>><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
						</div>
					</div>
					<div class="pdt-compact-fields" style="margin-bottom:12px;">
						<div class="pdt-cf-row">
							<label><?php esc_html_e( 'Nombre de la entidad / convocante', 'portal-de-trabajo' ); ?></label>
							<input type="text" name="pdt[convocante_name]" value="<?php echo esc_attr( (string) ( $s['convocante_name'] ?? get_bloginfo( 'name' ) ) ); ?>" />
						</div>
						<div class="pdt-cf-row">
							<label><?php esc_html_e( 'Sitio web del convocante', 'portal-de-trabajo' ); ?></label>
							<input type="url" name="pdt[convocante_website]" value="<?php echo esc_attr( (string) ( $s['convocante_website'] ?? '' ) ); ?>" placeholder="https://" />
						</div>
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Descripción del convocante', 'portal-de-trabajo' ); ?></label>
						<textarea name="pdt[convocante_info]" rows="3" style="width:100%;border-radius:7px;border:1px solid #CBD5E1;padding:8px;"><?php echo esc_textarea( (string) ( $s['convocante_info'] ?? '' ) ); ?></textarea>
					</div>
				</div>

				<!-- SECTION 1: General -->
				<div id="pdt-sec-general" class="pdt-compact-settings-grid" style="margin-bottom:16px;">
					<div class="pdt-admin-card">
						<h2><?php esc_html_e( '1. General y Convocatorias', 'portal-de-trabajo' ); ?></h2>
						<div class="pdt-compact-fields">
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Vista predeterminada', 'portal-de-trabajo' ); ?></label>
								<select name="pdt[default_view_mode]">
									<option value="list" <?php selected( $s['default_view_mode'], 'list' ); ?>><?php esc_html_e( 'Lista', 'portal-de-trabajo' ); ?></option>
									<option value="grid" <?php selected( $s['default_view_mode'], 'grid' ); ?>><?php esc_html_e( 'Cuadrícula', 'portal-de-trabajo' ); ?></option>
								</select>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Columnas en el listado', 'portal-de-trabajo' ); ?></label>
								<select name="pdt[jobs_columns]">
									<option value="1" <?php selected( (int) ( $s['jobs_columns'] ?? 1 ), 1 ); ?>><?php esc_html_e( '1 columna', 'portal-de-trabajo' ); ?></option>
									<option value="2" <?php selected( (int) ( $s['jobs_columns'] ?? 1 ), 2 ); ?>><?php esc_html_e( '2 columnas', 'portal-de-trabajo' ); ?></option>
									<option value="3" <?php selected( (int) ( $s['jobs_columns'] ?? 1 ), 3 ); ?>><?php esc_html_e( '3 columnas', 'portal-de-trabajo' ); ?></option>
									<option value="4" <?php selected( (int) ( $s['jobs_columns'] ?? 1 ), 4 ); ?>><?php esc_html_e( '4 columnas', 'portal-de-trabajo' ); ?></option>
								</select>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Convocatorias por página', 'portal-de-trabajo' ); ?></label>
								<input type="number" min="1" max="60" name="pdt[jobs_per_page]" value="<?php echo esc_attr( (string) $s['jobs_per_page'] ); ?>" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Vigencia por defecto (días)', 'portal-de-trabajo' ); ?></label>
								<input type="number" min="1" max="365" name="pdt[job_duration_days]" value="<?php echo esc_attr( (string) $s['job_duration_days'] ); ?>" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Moneda (ISO)', 'portal-de-trabajo' ); ?></label>
								<input type="text" maxlength="5" name="pdt[job_default_currency]" value="<?php echo esc_attr( (string) $s['job_default_currency'] ); ?>" placeholder="PEN / USD" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Título de Documentos', 'portal-de-trabajo' ); ?></label>
								<input type="text" name="pdt[docs_section_title]" value="<?php echo esc_attr( (string) ( $s['docs_section_title'] ?? 'Documentos importantes' ) ); ?>" placeholder="Documentos importantes" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Texto de Términos y Condiciones', 'portal-de-trabajo' ); ?></label>
								<input type="text" name="pdt[terms_label]" value="<?php echo esc_attr( (string) ( $s['terms_label'] ?? 'Términos y Condiciones de Empleo' ) ); ?>" />
							</div>
							<div class="pdt-cf-row" style="grid-column:1/-1;">
								<label><?php esc_html_e( 'Enlace de Términos y Condiciones de Empleo', 'portal-de-trabajo' ); ?></label>
								<input type="url" name="pdt[terms_url]" value="<?php echo esc_attr( (string) ( $s['terms_url'] ?? 'https://wp.me/P3UF9p-3U0' ) ); ?>" placeholder="https://..." />
							</div>
						</div>
						<div class="pdt-compact-checks">
							<label><input type="checkbox" name="pdt[show_vacancies]" value="1" <?php checked( ! empty( $s['show_vacancies'] ) ); ?> /> <?php esc_html_e( 'Mostrar vacantes disponibles en las convocatorias', 'portal-de-trabajo' ); ?></label>
							<label><input type="checkbox" name="pdt[job_enable_salary_fields]" value="1" <?php checked( ! empty( $s['job_enable_salary_fields'] ) ); ?> /> <?php esc_html_e( 'Mostrar campo de remuneración/honorarios', 'portal-de-trabajo' ); ?></label>
							<label><input type="checkbox" name="pdt[job_enable_json_ld]" value="1" <?php checked( ! empty( $s['job_enable_json_ld'] ) ); ?> /> <?php esc_html_e( 'Inyectar JSON-LD (Google Jobs SEO)', 'portal-de-trabajo' ); ?></label>
							<label><input type="checkbox" name="pdt[job_rss_enabled]" value="1" <?php checked( ! empty( $s['job_rss_enabled'] ) ); ?> /> <?php esc_html_e( 'Habilitar feed RSS (?feed=pdt_jobs)', 'portal-de-trabajo' ); ?></label>
							<label><input type="checkbox" name="pdt[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $s['delete_data_on_uninstall'] ) ); ?> /> <?php esc_html_e( 'Eliminar datos y tablas al desinstalar el plugin', 'portal-de-trabajo' ); ?></label>
						</div>
					</div>

					<div class="pdt-admin-card">
						<h2><?php esc_html_e( 'Fechas Límite, Alertas y Anti-Spam', 'portal-de-trabajo' ); ?></h2>
						<div class="pdt-compact-fields">
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Aviso "Cierra pronto" (días)', 'portal-de-trabajo' ); ?></label>
								<input type="number" min="1" max="30" name="pdt[deadline_closing_soon_days]" value="<?php echo esc_attr( (string) $s['deadline_closing_soon_days'] ); ?>" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Protección Anti-Spam', 'portal-de-trabajo' ); ?></label>
								<select name="pdt[captcha_provider]">
									<option value="none" <?php selected( $s['captcha_provider'], 'none' ); ?>><?php esc_html_e( 'Desactivado', 'portal-de-trabajo' ); ?></option>
									<option value="recaptcha_v3" <?php selected( $s['captcha_provider'], 'recaptcha_v3' ); ?>>reCAPTCHA v3</option>
									<option value="turnstile" <?php selected( $s['captcha_provider'], 'turnstile' ); ?>>Cloudflare Turnstile</option>
								</select>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Captcha Site Key', 'portal-de-trabajo' ); ?></label>
								<input type="text" name="pdt[captcha_site_key]" value="<?php echo esc_attr( (string) $s['captcha_site_key'] ); ?>" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Captcha Secret Key', 'portal-de-trabajo' ); ?></label>
								<input type="password" name="pdt[captcha_secret_key]" value="<?php echo esc_attr( (string) $s['captcha_secret_key'] ); ?>" autocomplete="off" />
							</div>
						</div>
						<div class="pdt-compact-checks">
							<label><input type="checkbox" name="pdt[deadline_block_expired]" value="1" <?php checked( ! empty( $s['deadline_block_expired'] ) ); ?> /> <?php esc_html_e( 'Cerrar postulaciones automáticamente al vencer', 'portal-de-trabajo' ); ?></label>
							<label><input type="checkbox" name="pdt[alerts_allow_guests]" value="1" <?php checked( ! empty( $s['alerts_allow_guests'] ) ); ?> /> <?php esc_html_e( 'Permitir alertas a visitantes (con correo verificado)', 'portal-de-trabajo' ); ?></label>
							<label><input type="checkbox" name="pdt[alerts_moderate_new]" value="1" <?php checked( ! empty( $s['alerts_moderate_new'] ) ); ?> /> <?php esc_html_e( 'Moderar nuevas alertas antes de activarlas', 'portal-de-trabajo' ); ?></label>
						</div>
					</div>
				</div>

				<!-- SECTION 2: Diseño y Estilos -->
				<div id="pdt-sec-styles" class="pdt-compact-settings-grid" style="margin-bottom:16px;">
					<div class="pdt-admin-card">
						<h2><?php esc_html_e( '2. Diseño, Colores y Fuentes', 'portal-de-trabajo' ); ?></h2>
						<div class="pdt-compact-checks" style="margin-top:0;padding-top:0;border-top:0;margin-bottom:12px;">
							<label><input type="checkbox" name="pdt[adapt_theme_colors]" value="1" <?php checked( ! empty( $s['adapt_theme_colors'] ) ); ?> /> <strong><?php esc_html_e( 'Adaptar automáticamente al color del tema activo', 'portal-de-trabajo' ); ?></strong></label>
						</div>
						<div class="pdt-compact-fields">
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Color principal / acento', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="color" name="pdt[brand_color]" value="<?php echo esc_attr( (string) $s['brand_color'] ); ?>" />
									<input type="color" name="pdt[brand_accent]" value="<?php echo esc_attr( (string) $s['brand_accent'] ); ?>" />
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Esquema / Fondo contenedor', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<select name="pdt[color_scheme]">
										<option value="light" <?php selected( $s['color_scheme'], 'light' ); ?>><?php esc_html_e( 'Claro', 'portal-de-trabajo' ); ?></option>
										<option value="dark" <?php selected( $s['color_scheme'], 'dark' ); ?>><?php esc_html_e( 'Oscuro', 'portal-de-trabajo' ); ?></option>
									</select>
									<input type="text" name="pdt[style_container_bg]" value="<?php echo esc_attr( (string) $s['style_container_bg'] ); ?>" placeholder="transparent" />
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Familia tipográfica', 'portal-de-trabajo' ); ?></label>
								<select name="pdt[style_font_family]">
									<?php foreach ( $fonts as $val => $lbl ) : ?>
										<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['style_font_family'], $val ); ?>><?php echo esc_html( $lbl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Tamaño texto / título (px)', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="number" min="12" max="22" name="pdt[style_font_size]" value="<?php echo esc_attr( (string) $s['style_font_size'] ); ?>" />
									<input type="number" min="18" max="42" name="pdt[style_heading_size]" value="<?php echo esc_attr( (string) $s['style_heading_size'] ); ?>" />
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Grosor texto / título', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<select name="pdt[style_font_weight]">
										<?php foreach ( $weights as $w ) : ?>
											<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) $s['style_font_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
										<?php endforeach; ?>
									</select>
									<select name="pdt[style_heading_weight]">
										<?php foreach ( $weights as $w ) : ?>
											<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) $s['style_heading_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Color títulos / texto', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="color" name="pdt[style_heading_color]" value="<?php echo esc_attr( '' !== $s['style_heading_color'] ? (string) $s['style_heading_color'] : '#0F172A' ); ?>" />
									<input type="color" name="pdt[style_text_color]" value="<?php echo esc_attr( '' !== $s['style_text_color'] ? (string) $s['style_text_color'] : '#1E293B' ); ?>" />
								</div>
							</div>
						</div>
					</div>

					<div class="pdt-admin-card">
						<h2><?php esc_html_e( 'Botones, Tarjetas y Efecto Hover', 'portal-de-trabajo' ); ?></h2>
						<div class="pdt-compact-fields">
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Fuente del botón', 'portal-de-trabajo' ); ?></label>
								<select name="pdt[style_btn_font_family]">
									<?php foreach ( $fonts as $val => $lbl ) : ?>
										<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['style_btn_font_family'], $val ); ?>><?php echo esc_html( $lbl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Tamaño / Radio botón (px)', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="number" min="11" max="20" name="pdt[style_btn_font_size]" value="<?php echo esc_attr( (string) $s['style_btn_font_size'] ); ?>" />
									<input type="number" min="0" max="999" name="pdt[style_btn_radius]" value="<?php echo esc_attr( (string) $s['style_btn_radius'] ); ?>" />
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Botón Fondo / Texto', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="color" name="pdt[style_btn_bg]" value="<?php echo esc_attr( '' !== $s['style_btn_bg'] ? (string) $s['style_btn_bg'] : (string) $s['brand_color'] ); ?>" />
									<input type="color" name="pdt[style_btn_text]" value="<?php echo esc_attr( (string) $s['style_btn_text'] ); ?>" />
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Botón Hover Fondo / Texto', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="color" name="pdt[style_btn_hover_bg]" value="<?php echo esc_attr( '' !== $s['style_btn_hover_bg'] ? (string) $s['style_btn_hover_bg'] : '#1D4ED8' ); ?>" />
									<input type="color" name="pdt[style_btn_hover_text]" value="<?php echo esc_attr( (string) $s['style_btn_hover_text'] ); ?>" />
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Tarjeta Fondo / Borde', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="color" name="pdt[style_card_bg]" value="<?php echo esc_attr( (string) $s['style_card_bg'] ); ?>" />
									<input type="color" name="pdt[style_card_border]" value="<?php echo esc_attr( (string) $s['style_card_border'] ); ?>" />
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Tarjeta Hover / Radio (px)', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="color" name="pdt[style_card_hover_bg]" value="<?php echo esc_attr( (string) $s['style_card_hover_bg'] ); ?>" />
									<input type="color" name="pdt[style_card_hover_border]" value="<?php echo esc_attr( '' !== $s['style_card_hover_border'] ? (string) $s['style_card_hover_border'] : (string) $s['brand_color'] ); ?>" />
									<input type="number" min="0" max="32" name="pdt[style_card_radius]" value="<?php echo esc_attr( (string) $s['style_card_radius'] ); ?>" />
								</div>
							</div>
						</div>

						<hr style="margin:14px 0;border:0;border-top:1px solid #E2E8F0;" />
						<h3 style="margin:0 0 10px;font-size:13.5px;"><?php esc_html_e( 'Botón "VER MÁS" (Listado) y Botón "POSTULAR A ESTA OFERTA"', 'portal-de-trabajo' ); ?></h3>
						<div class="pdt-compact-fields">
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Texto botón listado', 'portal-de-trabajo' ); ?></label>
								<input type="text" name="pdt[view_more_btn_text]" value="<?php echo esc_attr( (string) ( $s['view_more_btn_text'] ?? 'VER MÁS' ) ); ?>" placeholder="VER MÁS" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Fuente botón listado', 'portal-de-trabajo' ); ?></label>
								<select name="pdt[style_view_more_font_family]">
									<?php foreach ( $fonts as $val => $lbl ) : ?>
										<option value="<?php echo esc_attr( $val ); ?>" <?php selected( (string) ( $s['style_view_more_font_family'] ?? 'inherit' ), $val ); ?>><?php echo esc_html( $lbl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Tamaño (px) / Grosor listado', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="number" min="10" max="22" name="pdt[style_view_more_font_size]" value="<?php echo esc_attr( (string) ( $s['style_view_more_font_size'] ?? '13' ) ); ?>" />
									<select name="pdt[style_view_more_font_weight]">
										<?php foreach ( $weights as $w ) : ?>
											<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) ( $s['style_view_more_font_weight'] ?? '700' ), $w ); ?>><?php echo esc_html( $w ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Color texto / Fondo listado', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="color" name="pdt[style_view_more_color]" value="<?php echo esc_attr( ! empty( $s['style_view_more_color'] ) ? (string) $s['style_view_more_color'] : (string) $s['style_btn_text'] ); ?>" />
									<input type="color" name="pdt[style_view_more_bg]" value="<?php echo esc_attr( ! empty( $s['style_view_more_bg'] ) ? (string) $s['style_view_more_bg'] : ( '' !== $s['style_btn_bg'] ? (string) $s['style_btn_bg'] : (string) $s['brand_color'] ) ); ?>" />
								</div>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Texto botón postular', 'portal-de-trabajo' ); ?></label>
								<input type="text" name="pdt[apply_btn_text]" value="<?php echo esc_attr( (string) ( $s['apply_btn_text'] ?? 'POSTULAR A ESTA OFERTA' ) ); ?>" placeholder="POSTULAR A ESTA OFERTA" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Fuente botón postular', 'portal-de-trabajo' ); ?></label>
								<select name="pdt[style_apply_font_family]">
									<?php foreach ( $fonts as $val => $lbl ) : ?>
										<option value="<?php echo esc_attr( $val ); ?>" <?php selected( (string) ( $s['style_apply_font_family'] ?? 'inherit' ), $val ); ?>><?php echo esc_html( $lbl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Tamaño (px) / Grosor postular', 'portal-de-trabajo' ); ?></label>
								<div class="pdt-inline-pair">
									<input type="number" min="11" max="24" name="pdt[style_apply_font_size]" value="<?php echo esc_attr( (string) ( $s['style_apply_font_size'] ?? '15' ) ); ?>" />
									<select name="pdt[style_apply_font_weight]">
										<?php foreach ( $weights as $w ) : ?>
											<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) ( $s['style_apply_font_weight'] ?? '700' ), $w ); ?>><?php echo esc_html( $w ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						</div>
						<p style="margin:12px 0 0;">
							<button type="submit" name="pdt_reset_styles" value="1" class="button button-secondary button-small" onclick="return confirm('¿Restablecer estilos a los valores por defecto?');">
								<?php esc_html_e( 'Restablecer estilos', 'portal-de-trabajo' ); ?>
							</button>
						</p>
					</div>
				</div>

				<!-- SECTION 3: Módulos -->
				<div id="pdt-sec-modules" class="pdt-admin-card" style="margin-bottom:16px;">
					<h2><?php esc_html_e( '3. Módulos Activos', 'portal-de-trabajo' ); ?></h2>
					<div class="pdt-modules-grid">
						<?php foreach ( $modules_catalog as $key => $info ) : ?>
							<?php $is_on = ! empty( $enabled_mods[ $key ] ); ?>
							<div class="pdt-module-card <?php echo $is_on ? 'is-enabled' : ''; ?>">
								<div class="pdt-module-card__head">
									<span class="pdt-module-card__icon"><?php Icons::render( $info['icon'], array( 'size' => 17 ) ); ?></span>
									<label class="pdt-switch">
										<input type="checkbox" name="pdt[modules][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $is_on ); ?> />
										<span class="pdt-switch__slider"></span>
									</label>
								</div>
								<h3><?php echo esc_html( $info['title'] ); ?></h3>
								<p><?php echo esc_html( $info['desc'] ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- SECTION 4: Postulaciones y CVs -->
				<div id="pdt-sec-apps" class="pdt-compact-settings-grid" style="margin-bottom:16px;">
					<div class="pdt-admin-card">
						<h2><?php esc_html_e( '4. Postulaciones', 'portal-de-trabajo' ); ?></h2>
						<div class="pdt-compact-fields">
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Tamaño máx. CV (MB)', 'portal-de-trabajo' ); ?></label>
								<input type="number" min="1" max="25" name="pdt[app_max_cv_size_mb]" value="<?php echo esc_attr( (string) $s['app_max_cv_size_mb'] ); ?>" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Extensiones permitidas', 'portal-de-trabajo' ); ?></label>
								<input type="text" name="pdt[app_allowed_cv_extensions]" value="<?php echo esc_attr( $exts ); ?>" />
							</div>
						</div>
						<div class="pdt-compact-checks">
							<label><input type="checkbox" name="pdt[app_require_login]" value="1" <?php checked( ! empty( $s['app_require_login'] ) ); ?> /> <?php esc_html_e( 'Requerir cuenta iniciada para postular', 'portal-de-trabajo' ); ?></label>
							<label><input type="checkbox" name="pdt[app_allow_saved_resume]" value="1" <?php checked( ! empty( $s['app_allow_saved_resume'] ) ); ?> /> <?php esc_html_e( 'Permitir elegir un CV guardado del perfil', 'portal-de-trabajo' ); ?></label>
						</div>
					</div>

					<div class="pdt-admin-card">
						<h2><?php esc_html_e( 'Gestor de Currículums', 'portal-de-trabajo' ); ?></h2>
						<div class="pdt-compact-fields">
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Vigencia del CV (días)', 'portal-de-trabajo' ); ?></label>
								<input type="number" min="1" max="730" name="pdt[resume_duration_days]" value="<?php echo esc_attr( (string) $s['resume_duration_days'] ); ?>" />
							</div>
							<div class="pdt-cf-row">
								<label><?php esc_html_e( 'Privacidad de contacto/CV', 'portal-de-trabajo' ); ?></label>
								<select name="pdt[resume_privacy_contact]">
									<option value="employers" <?php selected( $s['resume_privacy_contact'], 'employers' ); ?>><?php esc_html_e( 'Solo administradores', 'portal-de-trabajo' ); ?></option>
									<option value="logged_in" <?php selected( $s['resume_privacy_contact'], 'logged_in' ); ?>><?php esc_html_e( 'Usuarios registrados', 'portal-de-trabajo' ); ?></option>
									<option value="public" <?php selected( $s['resume_privacy_contact'], 'public' ); ?>><?php esc_html_e( 'Público', 'portal-de-trabajo' ); ?></option>
								</select>
							</div>
						</div>
						<div class="pdt-compact-checks">
							<label><input type="checkbox" name="pdt[resume_moderation_required]" value="1" <?php checked( ! empty( $s['resume_moderation_required'] ) ); ?> /> <?php esc_html_e( 'Moderar nuevos currículums', 'portal-de-trabajo' ); ?></label>
							<label><input type="checkbox" name="pdt[resume_moderate_edits]" value="1" <?php checked( ! empty( $s['resume_moderate_edits'] ) ); ?> /> <?php esc_html_e( 'Moderar ediciones de currículums', 'portal-de-trabajo' ); ?></label>
						</div>
					</div>
				</div>

				<div class="pdt-admin-footer-actions" style="margin-bottom:24px;">
					<?php submit_button( __( 'Guardar toda la configuración', 'portal-de-trabajo' ), 'primary large', 'submit', false ); ?>
				</div>
			</form>

			<!-- SECTION 5: Guía, Shortcodes & Autor (Abel Daza) -->
			<div id="pdt-sec-guide" class="pdt-admin-card" style="margin-bottom:16px;">
				<h2><?php esc_html_e( '5. Guía de Uso, Beneficios y Shortcodes', 'portal-de-trabajo' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Crea convocatorias desde Convocatorias > Añadir convocatoria con imagen, logo del convocante, secciones enriquecidas, documentos descargables y campos manuales. Se visualizan automáticamente en /convocatorias/ o con [pdt_jobs].', 'portal-de-trabajo' ); ?></p>
				<table class="widefat striped" style="margin-top:12px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Shortcode', 'portal-de-trabajo' ); ?></th>
							<th><?php esc_html_e( 'Uso', 'portal-de-trabajo' ); ?></th>
							<th style="width:90px;"></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $shortcodes as $sc ) : ?>
							<tr>
								<td><code><?php echo esc_html( $sc['code'] ); ?></code></td>
								<td><?php echo esc_html( $sc['desc'] ); ?></td>
								<td><button type="button" class="button button-small pdt-copy-btn" data-copy="<?php echo esc_attr( $sc['code'] ); ?>"><?php esc_html_e( 'Copiar', 'portal-de-trabajo' ); ?></button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div id="pdt-sec-author" class="pdt-admin-card pdt-author-card">
				<div class="pdt-author-hero" style="margin-bottom:0;padding-bottom:0;border-bottom:0;">
					<div class="pdt-author-avatar" aria-hidden="true">AD</div>
					<div class="pdt-author-info">
						<span class="pdt-admin-badge"><?php esc_html_e( 'Autor del Plugin', 'portal-de-trabajo' ); ?></span>
						<h2>Abel Daza</h2>
						<p><?php esc_html_e( 'Desarrollador Full-Stack & Especialista en WordPress, plugins a medida y soluciones web.', 'portal-de-trabajo' ); ?></p>
						<div class="pdt-author-actions">
							<a href="https://wa.me/51994447715" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero">
								<?php Icons::render( 'phone', array( 'size' => 16 ) ); ?>
								<span>WhatsApp: +51 994447715</span>
							</a>
							<a href="tel:+51994447715" class="button button-secondary button-hero">
								<?php Icons::render( 'phone', array( 'size' => 16 ) ); ?>
								<span>+51 994447715</span>
							</a>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
