<?php
/**
 * Compact, reliable Admin Settings page for Portal de trabajo.
 *
 * Uses a dedicated admin_post_pdt_save_settings handler so every tab saves cleanly
 * without overwriting settings from other tabs. Includes Full Style Customization,
 * Modules (without monetization/payments), Usage Guide, and Author section (Abel Daza).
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
		add_action( 'admin_post_pdt_save_settings', array( self::class, 'handle_save_settings' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_admin_assets' ) );
	}

	/**
	 * Registers submenus under Convocatorias.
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
			wp_enqueue_style( 'pdt-admin', PDT_URL . 'assets/css/pdt-admin.css', array(), PDT_VERSION );
		}

		if ( file_exists( PDT_PATH . 'assets/js/pdt-admin.js' ) ) {
			wp_enqueue_script( 'pdt-admin', PDT_URL . 'assets/js/pdt-admin.js', array(), PDT_VERSION, true );
		}
	}

	/**
	 * Handles saving settings cleanly per active tab via admin-post.php.
	 *
	 * @return void
	 */
	public static function handle_save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes para guardar estos ajustes.', 'portal-de-trabajo' ) );
		}

		check_admin_referer( 'pdt_save_settings', 'pdt_settings_nonce' );

		$raw_input = isset( $_POST['pdt'] ) && is_array( $_POST['pdt'] ) ? wp_unslash( $_POST['pdt'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$tab       = isset( $_POST['pdt_active_tab'] ) ? sanitize_key( wp_unslash( (string) $_POST['pdt_active_tab'] ) ) : 'general';

		$defaults = Installer::get_default_settings();
		$existing = Plugin::instance()->get_settings( true );
		$merged   = array_merge( $defaults, $existing );

		if ( ! empty( $_POST['pdt_reset_styles'] ) && 'styles' === $tab ) {
			foreach ( $defaults as $k => $v ) {
				if ( str_starts_with( $k, 'style_' ) || in_array( $k, array( 'adapt_theme_colors', 'brand_color', 'brand_accent', 'color_scheme' ), true ) ) {
					$merged[ $k ] = $v;
				}
			}
			update_option( Plugin::OPTION_NAME, $merged, false );
			wp_safe_redirect(
				add_query_arg(
					array(
						'post_type' => 'pdt_job',
						'page'      => self::PAGE_SLUG,
						'tab'       => 'styles',
						'saved'     => '1',
					),
					admin_url( 'edit.php' )
				)
			);
			exit;
		}

		if ( 'general' === $tab ) {
			$merged['default_view_mode']          = in_array( $raw_input['default_view_mode'] ?? 'list', array( 'list', 'grid' ), true ) ? (string) $raw_input['default_view_mode'] : 'list';
			$merged['jobs_per_page']              = max( 1, min( 60, absint( $raw_input['jobs_per_page'] ?? 12 ) ) );
			$merged['job_duration_days']          = max( 1, min( 365, absint( $raw_input['job_duration_days'] ?? 30 ) ) );
			$merged['job_default_currency']       = strtoupper( sanitize_text_field( (string) ( $raw_input['job_default_currency'] ?? 'PEN' ) ) );
			$merged['job_enable_salary_fields']   = ! empty( $raw_input['job_enable_salary_fields'] );
			$merged['job_enable_json_ld']         = ! empty( $raw_input['job_enable_json_ld'] );
			$merged['job_rss_enabled']            = ! empty( $raw_input['job_rss_enabled'] );
			$merged['deadline_closing_soon_days'] = max( 1, min( 30, absint( $raw_input['deadline_closing_soon_days'] ?? 5 ) ) );
			$merged['deadline_block_expired']     = ! empty( $raw_input['deadline_block_expired'] );
			$merged['alerts_allow_guests']        = ! empty( $raw_input['alerts_allow_guests'] );
			$merged['alerts_moderate_new']        = ! empty( $raw_input['alerts_moderate_new'] );
			$merged['captcha_provider']           = in_array( $raw_input['captcha_provider'] ?? 'none', array( 'none', 'recaptcha_v3', 'turnstile' ), true ) ? (string) $raw_input['captcha_provider'] : 'none';
			$merged['captcha_site_key']           = sanitize_text_field( (string) ( $raw_input['captcha_site_key'] ?? '' ) );
			$merged['captcha_secret_key']         = sanitize_text_field( (string) ( $raw_input['captcha_secret_key'] ?? '' ) );
		} elseif ( 'styles' === $tab ) {
			$allowed_fonts   = array( 'inherit', 'system-ui, -apple-system, sans-serif', '"Inter", sans-serif', '"Roboto", sans-serif', '"Poppins", sans-serif', '"Lato", sans-serif', '"Open Sans", sans-serif', '"Montserrat", sans-serif' );
			$allowed_weights = array( '300', '400', '500', '600', '700', '800' );

			$merged['adapt_theme_colors']     = ! empty( $raw_input['adapt_theme_colors'] );
			$merged['brand_color']            = sanitize_hex_color( (string) ( $raw_input['brand_color'] ?? $defaults['brand_color'] ) ) ?: $defaults['brand_color'];
			$merged['brand_accent']           = sanitize_hex_color( (string) ( $raw_input['brand_accent'] ?? $defaults['brand_accent'] ) ) ?: $defaults['brand_accent'];
			$merged['color_scheme']           = in_array( $raw_input['color_scheme'] ?? 'light', array( 'light', 'dark' ), true ) ? (string) $raw_input['color_scheme'] : 'light';

			$merged['style_font_family']      = in_array( $raw_input['style_font_family'] ?? 'inherit', $allowed_fonts, true ) ? (string) $raw_input['style_font_family'] : 'inherit';
			$merged['style_font_size']        = (string) max( 12, min( 22, absint( $raw_input['style_font_size'] ?? 15 ) ) );
			$merged['style_heading_size']     = (string) max( 18, min( 42, absint( $raw_input['style_heading_size'] ?? 26 ) ) );
			$merged['style_font_weight']      = in_array( $raw_input['style_font_weight'] ?? '400', $allowed_weights, true ) ? (string) $raw_input['style_font_weight'] : '400';
			$merged['style_heading_weight']   = in_array( $raw_input['style_heading_weight'] ?? '700', $allowed_weights, true ) ? (string) $raw_input['style_heading_weight'] : '700';
			$merged['style_heading_color']    = self::sanitize_optional_hex( (string) ( $raw_input['style_heading_color'] ?? '' ) );
			$merged['style_text_color']       = self::sanitize_optional_hex( (string) ( $raw_input['style_text_color'] ?? '' ) );
			$merged['style_muted_color']      = self::sanitize_optional_hex( (string) ( $raw_input['style_muted_color'] ?? '' ) );

			$merged['style_btn_font_family']  = in_array( $raw_input['style_btn_font_family'] ?? 'inherit', $allowed_fonts, true ) ? (string) $raw_input['style_btn_font_family'] : 'inherit';
			$merged['style_btn_font_size']    = (string) max( 11, min( 20, absint( $raw_input['style_btn_font_size'] ?? 14 ) ) );
			$merged['style_btn_font_weight']  = in_array( $raw_input['style_btn_font_weight'] ?? '600', $allowed_weights, true ) ? (string) $raw_input['style_btn_font_weight'] : '600';
			$merged['style_btn_radius']       = (string) max( 0, min( 999, absint( $raw_input['style_btn_radius'] ?? 10 ) ) );
			$merged['style_btn_bg']           = self::sanitize_optional_hex( (string) ( $raw_input['style_btn_bg'] ?? '' ) );
			$merged['style_btn_text']         = sanitize_hex_color( (string) ( $raw_input['style_btn_text'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
			$merged['style_btn_hover_bg']     = self::sanitize_optional_hex( (string) ( $raw_input['style_btn_hover_bg'] ?? '' ) );
			$merged['style_btn_hover_text']   = sanitize_hex_color( (string) ( $raw_input['style_btn_hover_text'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';

			$raw_cont_bg                      = trim( (string) ( $raw_input['style_container_bg'] ?? 'transparent' ) );
			$merged['style_container_bg']     = ( '' === $raw_cont_bg || 'transparent' === strtolower( $raw_cont_bg ) ) ? 'transparent' : ( sanitize_hex_color( $raw_cont_bg ) ?: 'transparent' );
			$merged['style_card_bg']          = sanitize_hex_color( (string) ( $raw_input['style_card_bg'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
			$merged['style_card_border']      = sanitize_hex_color( (string) ( $raw_input['style_card_border'] ?? '#E2E8F0' ) ) ?: '#E2E8F0';
			$merged['style_card_hover_bg']    = sanitize_hex_color( (string) ( $raw_input['style_card_hover_bg'] ?? '#FFFFFF' ) ) ?: '#FFFFFF';
			$merged['style_card_hover_border'] = self::sanitize_optional_hex( (string) ( $raw_input['style_card_hover_border'] ?? '' ) );
			$merged['style_card_radius']      = (string) max( 0, min( 32, absint( $raw_input['style_card_radius'] ?? 14 ) ) );
		} elseif ( 'modules' === $tab ) {
			$module_keys = array( 'applications', 'resumes', 'alerts', 'bookmarks', 'deadline', 'embed' );
			$submitted   = isset( $raw_input['modules'] ) && is_array( $raw_input['modules'] ) ? $raw_input['modules'] : array();
			$merged['modules'] = array();
			foreach ( $module_keys as $key ) {
				$merged['modules'][ $key ] = ! empty( $submitted[ $key ] );
			}
		} elseif ( 'applications_resumes' === $tab ) {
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
		} elseif ( 'updates' === $tab ) {
			$url                                = esc_url_raw( trim( (string) ( $raw_input['updater_info_url'] ?? Updater::DEFAULT_INFO_URL ) ) );
			$merged['updater_info_url']         = '' !== $url ? $url : Updater::DEFAULT_INFO_URL;
			$merged['delete_data_on_uninstall'] = ! empty( $raw_input['delete_data_on_uninstall'] );
			delete_transient( 'pdt_github_update_info' );
		}

		update_option( Plugin::OPTION_NAME, $merged, false );

		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type' => 'pdt_job',
					'page'      => self::PAGE_SLUG,
					'tab'       => $tab,
					'saved'     => '1',
				),
				admin_url( 'edit.php' )
			)
		);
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
		if ( '' === $value ) {
			return '';
		}
		return sanitize_hex_color( $value ) ?: '';
	}

	/**
	 * Renders the compact tabbed settings page.
	 *
	 * @param string|null $forced_tab Optional forced tab.
	 * @return void
	 */
	public static function render_page( ?string $forced_tab = null ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes para acceder a esta página.', 'portal-de-trabajo' ) );
		}

		$tabs = array(
			'general'              => array( 'label' => __( 'General', 'portal-de-trabajo' ), 'icon' => 'sliders' ),
			'styles'               => array( 'label' => __( 'Diseño y Estilos', 'portal-de-trabajo' ), 'icon' => 'sun' ),
			'modules'              => array( 'label' => __( 'Módulos', 'portal-de-trabajo' ), 'icon' => 'layers' ),
			'applications_resumes' => array( 'label' => __( 'Postulaciones y CVs', 'portal-de-trabajo' ), 'icon' => 'file-text' ),
			'updates'              => array( 'label' => __( 'Actualizaciones', 'portal-de-trabajo' ), 'icon' => 'refresh' ),
			'guide'                => array( 'label' => __( 'Guía y Beneficios', 'portal-de-trabajo' ), 'icon' => 'sparkles' ),
			'author'               => array( 'label' => __( 'Autor', 'portal-de-trabajo' ), 'icon' => 'user' ),
		);

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
		$requested_tab = $forced_tab ?? ( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'general' );
		$saved_notice  = ! empty( $_GET['saved'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$active_tab = array_key_exists( $requested_tab, $tabs ) ? $requested_tab : 'general';
		$settings   = Plugin::instance()->get_settings( true );
		$base_url   = admin_url( 'edit.php?post_type=pdt_job&page=' . self::PAGE_SLUG );
		?>
		<div class="wrap pdt-admin-wrap">
			<div class="pdt-admin-header pdt-admin-header--compact">
				<div class="pdt-admin-header__brand">
					<span class="pdt-admin-logo"><?php Icons::render( 'briefcase', array( 'size' => 20 ) ); ?></span>
					<div>
						<h1><?php esc_html_e( 'Portal de trabajo', 'portal-de-trabajo' ); ?> <span class="pdt-admin-badge">v<?php echo esc_html( PDT_VERSION ); ?></span></h1>
						<p><?php esc_html_e( 'Gestión de convocatorias, postulaciones y currículums para WordPress', 'portal-de-trabajo' ); ?></p>
					</div>
				</div>
				<div class="pdt-admin-header__meta">
					<a class="button" href="<?php echo esc_url( (string) get_post_type_archive_link( 'pdt_job' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Ver /convocatorias/', 'portal-de-trabajo' ); ?>
					</a>
				</div>
			</div>

			<?php if ( $saved_notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Ajustes guardados correctamente.', 'portal-de-trabajo' ); ?></strong></p></div>
			<?php endif; ?>

			<nav class="pdt-admin-tabs" aria-label="<?php esc_attr_e( 'Pestañas de configuración', 'portal-de-trabajo' ); ?>">
				<?php foreach ( $tabs as $slug => $tab ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'tab', $slug, $base_url ) ); ?>" class="pdt-admin-tab <?php echo $active_tab === $slug ? 'is-active' : ''; ?>">
						<?php Icons::render( $tab['icon'], array( 'size' => 15 ) ); ?>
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
					?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pdt-admin-form">
						<input type="hidden" name="action" value="pdt_save_settings" />
						<input type="hidden" name="pdt_active_tab" value="<?php echo esc_attr( $active_tab ); ?>" />
						<?php wp_nonce_field( 'pdt_save_settings', 'pdt_settings_nonce' ); ?>

						<?php
						match ( $active_tab ) {
							'styles'               => self::render_styles_tab( $settings ),
							'modules'              => self::render_modules_tab( $settings ),
							'applications_resumes' => self::render_applications_resumes_tab( $settings ),
							'updates'              => self::render_updates_tab( $settings ),
							default                => self::render_general_tab( $settings ),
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
	 * Renders compact General settings tab.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return void
	 */
	private static function render_general_tab( array $s ): void {
		?>
		<div class="pdt-compact-settings-grid">
			<div class="pdt-admin-card">
				<h2><?php esc_html_e( 'Listado y Convocatorias', 'portal-de-trabajo' ); ?></h2>
				<div class="pdt-compact-fields">
					<div class="pdt-cf-row">
						<label for="pdt_view_mode"><?php esc_html_e( 'Vista predeterminada', 'portal-de-trabajo' ); ?></label>
						<select id="pdt_view_mode" name="pdt[default_view_mode]">
							<option value="list" <?php selected( $s['default_view_mode'], 'list' ); ?>><?php esc_html_e( 'Lista', 'portal-de-trabajo' ); ?></option>
							<option value="grid" <?php selected( $s['default_view_mode'], 'grid' ); ?>><?php esc_html_e( 'Cuadrícula', 'portal-de-trabajo' ); ?></option>
						</select>
					</div>
					<div class="pdt-cf-row">
						<label for="pdt_per_page"><?php esc_html_e( 'Convocatorias por página', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_per_page" type="number" min="1" max="60" name="pdt[jobs_per_page]" value="<?php echo esc_attr( (string) $s['jobs_per_page'] ); ?>" />
					</div>
					<div class="pdt-cf-row">
						<label for="pdt_duration"><?php esc_html_e( 'Vigencia por defecto (días)', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_duration" type="number" min="1" max="365" name="pdt[job_duration_days]" value="<?php echo esc_attr( (string) $s['job_duration_days'] ); ?>" />
					</div>
					<div class="pdt-cf-row">
						<label for="pdt_currency"><?php esc_html_e( 'Moneda (ISO)', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_currency" type="text" maxlength="5" name="pdt[job_default_currency]" value="<?php echo esc_attr( (string) $s['job_default_currency'] ); ?>" placeholder="PEN / USD" />
					</div>
				</div>
				<div class="pdt-compact-checks">
					<label><input type="checkbox" name="pdt[job_enable_salary_fields]" value="1" <?php checked( ! empty( $s['job_enable_salary_fields'] ) ); ?> /> <?php esc_html_e( 'Mostrar campo de remuneración/honorarios', 'portal-de-trabajo' ); ?></label>
					<label><input type="checkbox" name="pdt[job_enable_json_ld]" value="1" <?php checked( ! empty( $s['job_enable_json_ld'] ) ); ?> /> <?php esc_html_e( 'Inyectar JSON-LD (Google Jobs SEO)', 'portal-de-trabajo' ); ?></label>
					<label><input type="checkbox" name="pdt[job_rss_enabled]" value="1" <?php checked( ! empty( $s['job_rss_enabled'] ) ); ?> /> <?php esc_html_e( 'Habilitar feed RSS (?feed=pdt_jobs)', 'portal-de-trabajo' ); ?></label>
				</div>
			</div>

			<div class="pdt-admin-card">
				<h2><?php esc_html_e( 'Fechas Límite, Alertas y Anti-Spam', 'portal-de-trabajo' ); ?></h2>
				<div class="pdt-compact-fields">
					<div class="pdt-cf-row">
						<label for="pdt_dl_soon"><?php esc_html_e( 'Aviso "Cierra pronto" (días)', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_dl_soon" type="number" min="1" max="30" name="pdt[deadline_closing_soon_days]" value="<?php echo esc_attr( (string) $s['deadline_closing_soon_days'] ); ?>" />
					</div>
					<div class="pdt-cf-row">
						<label for="pdt_captcha"><?php esc_html_e( 'Protección Anti-Spam', 'portal-de-trabajo' ); ?></label>
						<select id="pdt_captcha" name="pdt[captcha_provider]">
							<option value="none" <?php selected( $s['captcha_provider'], 'none' ); ?>><?php esc_html_e( 'Desactivado', 'portal-de-trabajo' ); ?></option>
							<option value="recaptcha_v3" <?php selected( $s['captcha_provider'], 'recaptcha_v3' ); ?>>reCAPTCHA v3</option>
							<option value="turnstile" <?php selected( $s['captcha_provider'], 'turnstile' ); ?>>Cloudflare Turnstile</option>
						</select>
					</div>
					<div class="pdt-cf-row">
						<label for="pdt_ck_site"><?php esc_html_e( 'Captcha Site Key', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_ck_site" type="text" name="pdt[captcha_site_key]" value="<?php echo esc_attr( (string) $s['captcha_site_key'] ); ?>" />
					</div>
					<div class="pdt-cf-row">
						<label for="pdt_ck_sec"><?php esc_html_e( 'Captcha Secret Key', 'portal-de-trabajo' ); ?></label>
						<input id="pdt_ck_sec" type="password" name="pdt[captcha_secret_key]" value="<?php echo esc_attr( (string) $s['captcha_secret_key'] ); ?>" autocomplete="off" />
					</div>
				</div>
				<div class="pdt-compact-checks">
					<label><input type="checkbox" name="pdt[deadline_block_expired]" value="1" <?php checked( ! empty( $s['deadline_block_expired'] ) ); ?> /> <?php esc_html_e( 'Cerrar postulaciones automáticamente al vencer la fecha límite', 'portal-de-trabajo' ); ?></label>
					<label><input type="checkbox" name="pdt[alerts_allow_guests]" value="1" <?php checked( ! empty( $s['alerts_allow_guests'] ) ); ?> /> <?php esc_html_e( 'Permitir alertas de empleo a visitantes (con correo verificado)', 'portal-de-trabajo' ); ?></label>
					<label><input type="checkbox" name="pdt[alerts_moderate_new]" value="1" <?php checked( ! empty( $s['alerts_moderate_new'] ) ); ?> /> <?php esc_html_e( 'Moderar nuevas alertas antes de activarlas', 'portal-de-trabajo' ); ?></label>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders compact Full Styles tab (Fonts, Buttons, Backgrounds, Hover).
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return void
	 */
	private static function render_styles_tab( array $s ): void {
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
		$weights = array(
			'300' => '300 (Light)',
			'400' => '400 (Regular)',
			'500' => '500 (Medium)',
			'600' => '600 (SemiBold)',
			'700' => '700 (Bold)',
			'800' => '800 (ExtraBold)',
		);
		?>
		<div class="pdt-compact-settings-grid">
			<div class="pdt-admin-card">
				<h2><?php esc_html_e( 'Tema y Colores Principales', 'portal-de-trabajo' ); ?></h2>
				<div class="pdt-compact-checks" style="margin-bottom:12px;">
					<label><input type="checkbox" name="pdt[adapt_theme_colors]" value="1" <?php checked( ! empty( $s['adapt_theme_colors'] ) ); ?> /> <strong><?php esc_html_e( 'Adaptar automáticamente al color principal del tema', 'portal-de-trabajo' ); ?></strong></label>
				</div>
				<div class="pdt-compact-fields">
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Color principal manual', 'portal-de-trabajo' ); ?></label>
						<input type="color" name="pdt[brand_color]" value="<?php echo esc_attr( (string) $s['brand_color'] ); ?>" />
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Color de acento', 'portal-de-trabajo' ); ?></label>
						<input type="color" name="pdt[brand_accent]" value="<?php echo esc_attr( (string) $s['brand_accent'] ); ?>" />
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Esquema general', 'portal-de-trabajo' ); ?></label>
						<select name="pdt[color_scheme]">
							<option value="light" <?php selected( $s['color_scheme'], 'light' ); ?>><?php esc_html_e( 'Claro y sencillo (Recomendado)', 'portal-de-trabajo' ); ?></option>
							<option value="dark" <?php selected( $s['color_scheme'], 'dark' ); ?>><?php esc_html_e( 'Oscuro', 'portal-de-trabajo' ); ?></option>
						</select>
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Fondo contenedor', 'portal-de-trabajo' ); ?></label>
						<input type="text" name="pdt[style_container_bg]" value="<?php echo esc_attr( (string) $s['style_container_bg'] ); ?>" placeholder="transparent" />
					</div>
				</div>
			</div>

			<div class="pdt-admin-card">
				<h2><?php esc_html_e( 'Fuentes y Tipografía', 'portal-de-trabajo' ); ?></h2>
				<div class="pdt-compact-fields">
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
							<input type="number" min="12" max="22" name="pdt[style_font_size]" value="<?php echo esc_attr( (string) $s['style_font_size'] ); ?>" title="Texto" />
							<input type="number" min="18" max="42" name="pdt[style_heading_size]" value="<?php echo esc_attr( (string) $s['style_heading_size'] ); ?>" title="Título" />
						</div>
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Grosor texto / título', 'portal-de-trabajo' ); ?></label>
						<div class="pdt-inline-pair">
							<select name="pdt[style_font_weight]">
								<?php foreach ( $weights as $w => $lbl ) : ?>
									<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) $s['style_font_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
								<?php endforeach; ?>
							</select>
							<select name="pdt[style_heading_weight]">
								<?php foreach ( $weights as $w => $lbl ) : ?>
									<option value="<?php echo esc_attr( $w ); ?>" <?php selected( (string) $s['style_heading_weight'], $w ); ?>><?php echo esc_html( $w ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Color títulos / texto', 'portal-de-trabajo' ); ?></label>
						<div class="pdt-inline-pair">
							<input type="color" name="pdt[style_heading_color]" value="<?php echo esc_attr( '' !== $s['style_heading_color'] ? (string) $s['style_heading_color'] : '#0F172A' ); ?>" title="Títulos" />
							<input type="color" name="pdt[style_text_color]" value="<?php echo esc_attr( '' !== $s['style_text_color'] ? (string) $s['style_text_color'] : '#1E293B' ); ?>" title="Texto" />
						</div>
					</div>
				</div>
			</div>

			<div class="pdt-admin-card">
				<h2><?php esc_html_e( 'Botones (Fuente, Tamaño, Colores y Hover)', 'portal-de-trabajo' ); ?></h2>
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
						<label><?php esc_html_e( 'Tamaño / Radio (px)', 'portal-de-trabajo' ); ?></label>
						<div class="pdt-inline-pair">
							<input type="number" min="11" max="20" name="pdt[style_btn_font_size]" value="<?php echo esc_attr( (string) $s['style_btn_font_size'] ); ?>" />
							<input type="number" min="0" max="999" name="pdt[style_btn_radius]" value="<?php echo esc_attr( (string) $s['style_btn_radius'] ); ?>" />
						</div>
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Fondo / Texto normal', 'portal-de-trabajo' ); ?></label>
						<div class="pdt-inline-pair">
							<input type="color" name="pdt[style_btn_bg]" value="<?php echo esc_attr( '' !== $s['style_btn_bg'] ? (string) $s['style_btn_bg'] : (string) $s['brand_color'] ); ?>" title="Fondo botón" />
							<input type="color" name="pdt[style_btn_text]" value="<?php echo esc_attr( (string) $s['style_btn_text'] ); ?>" title="Texto botón" />
						</div>
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Fondo / Texto Hover', 'portal-de-trabajo' ); ?></label>
						<div class="pdt-inline-pair">
							<input type="color" name="pdt[style_btn_hover_bg]" value="<?php echo esc_attr( '' !== $s['style_btn_hover_bg'] ? (string) $s['style_btn_hover_bg'] : '#1D4ED8' ); ?>" title="Fondo hover" />
							<input type="color" name="pdt[style_btn_hover_text]" value="<?php echo esc_attr( (string) $s['style_btn_hover_text'] ); ?>" title="Texto hover" />
						</div>
					</div>
				</div>
			</div>

			<div class="pdt-admin-card">
				<h2><?php esc_html_e( 'Tarjetas y Efecto Hover', 'portal-de-trabajo' ); ?></h2>
				<div class="pdt-compact-fields">
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Fondo / Borde normal', 'portal-de-trabajo' ); ?></label>
						<div class="pdt-inline-pair">
							<input type="color" name="pdt[style_card_bg]" value="<?php echo esc_attr( (string) $s['style_card_bg'] ); ?>" />
							<input type="color" name="pdt[style_card_border]" value="<?php echo esc_attr( (string) $s['style_card_border'] ); ?>" />
						</div>
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Fondo Hover / Borde Hover', 'portal-de-trabajo' ); ?></label>
						<div class="pdt-inline-pair">
							<input type="color" name="pdt[style_card_hover_bg]" value="<?php echo esc_attr( (string) $s['style_card_hover_bg'] ); ?>" title="Fondo hover" />
							<input type="color" name="pdt[style_card_hover_border]" value="<?php echo esc_attr( '' !== $s['style_card_hover_border'] ? (string) $s['style_card_hover_border'] : (string) $s['brand_color'] ); ?>" title="Borde hover" />
						</div>
					</div>
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Radio de tarjetas (px)', 'portal-de-trabajo' ); ?></label>
						<input type="number" min="0" max="32" name="pdt[style_card_radius]" value="<?php echo esc_attr( (string) $s['style_card_radius'] ); ?>" />
					</div>
				</div>
				<p style="margin:14px 0 0;">
					<button type="submit" name="pdt_reset_styles" value="1" class="button button-secondary" onclick="return confirm('¿Restablecer todos los estilos a los valores por defecto?');">
						<?php esc_html_e( 'Restablecer estilos por defecto', 'portal-de-trabajo' ); ?>
					</button>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the Modules toggle-switches tab (without Monetization/Payments).
	 *
	 * @param array<string, mixed> $settings Current settings.
	 * @return void
	 */
	private static function render_modules_tab( array $settings ): void {
		$modules_catalog = array(
			'applications' => array(
				'title' => __( 'Postulaciones y Dashboard', 'portal-de-trabajo' ),
				'desc'  => __( 'Formulario de postulación con subida segura de CV, editor de campos, dashboard de candidaturas y exportación CSV.', 'portal-de-trabajo' ),
				'icon'  => 'inbox',
			),
			'resumes'      => array(
				'title' => __( 'Gestor de Currículums', 'portal-de-trabajo' ),
				'desc'  => __( 'Gestión de CVs enviados por postulantes, directorio de perfiles, moderación de ediciones y privacidad.', 'portal-de-trabajo' ),
				'icon'  => 'graduation-cap',
			),
			'alerts'       => array(
				'title' => __( 'Alertas de Convocatorias', 'portal-de-trabajo' ),
				'desc'  => __( 'Suscripción por correo en un clic con envíos automáticos por WP-Cron.', 'portal-de-trabajo' ),
				'icon'  => 'bell',
			),
			'bookmarks'    => array(
				'title' => __( 'Favoritos y Notas', 'portal-de-trabajo' ),
				'desc'  => __( 'Guarda convocatorias y currículums en favoritos con notas privadas.', 'portal-de-trabajo' ),
				'icon'  => 'bookmark',
			),
			'deadline'     => array(
				'title' => __( 'Fechas Límite', 'portal-de-trabajo' ),
				'desc'  => __( 'Bloqueo automático al vencer y etiquetas de Solicitud Abierta / Cerrada.', 'portal-de-trabajo' ),
				'icon'  => 'calendar',
			),
			'embed'        => array(
				'title' => __( 'Widget Embebible', 'portal-de-trabajo' ),
				'desc'  => __( 'Generador en vivo [pdt_widget_generator] para incrustar convocatorias en otros sitios.', 'portal-de-trabajo' ),
				'icon'  => 'code',
			),
		);

		$enabled = isset( $settings['modules'] ) && is_array( $settings['modules'] ) ? $settings['modules'] : array();
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Módulos Activos', 'portal-de-trabajo' ); ?></h2>
			<div class="pdt-modules-grid">
				<?php foreach ( $modules_catalog as $key => $info ) : ?>
					<?php $is_on = ! empty( $enabled[ $key ] ); ?>
					<div class="pdt-module-card <?php echo $is_on ? 'is-enabled' : ''; ?>">
						<div class="pdt-module-card__head">
							<span class="pdt-module-card__icon"><?php Icons::render( $info['icon'], array( 'size' => 18 ) ); ?></span>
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
		<?php
	}

	/**
	 * Renders compact Applications & Resumes settings tab.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return void
	 */
	private static function render_applications_resumes_tab( array $s ): void {
		$exts = is_array( $s['app_allowed_cv_extensions'] ) ? implode( ',', $s['app_allowed_cv_extensions'] ) : 'pdf,doc,docx';
		?>
		<div class="pdt-compact-settings-grid">
			<div class="pdt-admin-card">
				<h2><?php esc_html_e( 'Postulaciones', 'portal-de-trabajo' ); ?></h2>
				<div class="pdt-compact-fields">
					<div class="pdt-cf-row">
						<label><?php esc_html_e( 'Tamaño máx. de CV (MB)', 'portal-de-trabajo' ); ?></label>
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
		<?php
	}

	/**
	 * Renders GitHub Auto-Updater & Uninstall settings tab.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return void
	 */
	private static function render_updates_tab( array $s ): void {
		$check_url = wp_nonce_url( admin_url( 'plugins.php?pdt_force_update_check=1' ), 'pdt_force_update_check' );
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Actualizaciones Automáticas desde GitHub', 'portal-de-trabajo' ); ?></h2>
			<div class="pdt-compact-fields" style="grid-template-columns:1fr;">
				<div class="pdt-cf-row">
					<label for="pdt_upd_url"><?php esc_html_e( 'URL del manifiesto info.json', 'portal-de-trabajo' ); ?></label>
					<input id="pdt_upd_url" type="url" name="pdt[updater_info_url]" value="<?php echo esc_attr( (string) $s['updater_info_url'] ); ?>" class="code" />
				</div>
			</div>
			<p style="margin-top:12px;">
				<a href="<?php echo esc_url( $check_url ); ?>" class="button button-secondary"><?php esc_html_e( 'Comprobar actualizaciones ahora', 'portal-de-trabajo' ); ?></a>
			</p>
			<div class="pdt-compact-checks" style="margin-top:14px;">
				<label><input type="checkbox" name="pdt[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $s['delete_data_on_uninstall'] ) ); ?> /> <?php esc_html_e( 'Eliminar tablas personalizadas y ajustes al desinstalar el plugin', 'portal-de-trabajo' ); ?></label>
			</div>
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
			array( 'code' => '[pdt_jobs]', 'desc' => __( 'Listado de convocatorias con filtro horizontal compacto por nombre/puesto, modalidad, tipo y categoría.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_job_applications]', 'desc' => __( 'Dashboard frontend de candidaturas con calificación, notas y exportación CSV.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_submit_resume]', 'desc' => __( 'Formulario de envío de currículum para postulantes.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_resumes]', 'desc' => __( 'Directorio AJAX de currículums.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_candidate_dashboard]', 'desc' => __( 'Panel del postulante para gestionar su CV y privacidad.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_my_bookmarks]', 'desc' => __( 'Convocatorias y CVs guardados en favoritos con notas.', 'portal-de-trabajo' ) ),
			array( 'code' => '[pdt_widget_generator]', 'desc' => __( 'Generador de widget embebible para mostrar convocatorias en sitios externos.', 'portal-de-trabajo' ) ),
		);
		?>
		<div class="pdt-admin-card">
			<h2><?php esc_html_e( 'Guía Rápida y Beneficios', 'portal-de-trabajo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Publica convocatorias desde Convocatorias > Añadir nueva con imagen, TDR, LinkedIn, documentos descargables y campos manuales. Se muestran automáticamente en /convocatorias/ o con [pdt_jobs].', 'portal-de-trabajo' ); ?></p>
			<table class="widefat striped" style="margin-top:14px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Shortcode', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Descripción', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Copiar', 'portal-de-trabajo' ); ?></th>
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
					<span class="pdt-admin-badge"><?php esc_html_e( 'Autor del Plugin', 'portal-de-trabajo' ); ?></span>
					<h2>Abel Daza</h2>
					<p><?php esc_html_e( 'Desarrollador Full-Stack & Especialista en WordPress, plugins a medida y soluciones web modernas.', 'portal-de-trabajo' ); ?></p>
					<div class="pdt-author-actions">
						<a href="https://wa.me/51994447715" target="_blank" rel="noopener noreferrer" class="button button-primary button-hero">
							<?php Icons::render( 'phone', array( 'size' => 16 ) ); ?>
							<span>WhatsApp: +51 994447715</span>
						</a>
						<a href="tel:+51994447715" class="button button-secondary button-hero">
							<?php Icons::render( 'phone', array( 'size' => 16 ) ); ?>
							<span>+51 994447715</span>
						</a>
						<a href="https://github.com/AbelDM/Portal_Trabajo_Plugin_WP" target="_blank" rel="noopener noreferrer" class="button button-secondary button-hero">
							<?php Icons::render( 'code', array( 'size' => 16 ) ); ?>
							<span>GitHub</span>
						</a>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
