<?php
/**
 * Jobs Core Module orchestrator.
 *
 * Handles frontend assets with brand CSS variables, single job rendering,
 * admin metaboxes for job details, dynamic RSS feed, and daily expiration cron.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Jobs;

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
		Shortcodes::init();
		Ajax::init();
		Json_Ld::init();

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_metabox_media' ) );
		add_filter( 'the_content', array( $this, 'render_single_job_content' ), 20 );
		add_action( 'add_meta_boxes', array( $this, 'register_metaboxes' ) );
		add_action( 'save_post_pdt_job', array( $this, 'save_metaboxes' ), 10, 2 );
		add_action( 'pdt_daily_maintenance', array( $this, 'expire_old_jobs' ) );
		add_action( 'init', array( $this, 'register_rss_feed' ) );
		add_filter( 'manage_pdt_job_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_pdt_job_posts_custom_column', array( $this, 'admin_column_content' ), 10, 2 );
	}

	/**
	 * Enqueues WordPress Media Library on pdt_job editor for attaching convocatoria images.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public function enqueue_metabox_media( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && 'pdt_job' === $screen->post_type ) {
			wp_enqueue_media();
		}
	}

	/**
	 * Enqueues frontend stylesheet, theme-adaptive or custom brand CSS variables, and interactive JS.
	 *
	 * @return void
	 */
	public function enqueue_frontend_assets(): void {
		// Load plugin CSS/JS ONLY on single convocatorias/resumes or pages containing a [pdt_*] shortcode (including Elementor/page builders).
		$should_load = is_singular( array( 'pdt_job', 'pdt_resume' ) );
		if ( ! $should_load && is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$elementor_data = (string) get_post_meta( $post->ID, '_elementor_data', true );
				if ( str_contains( (string) $post->post_content, '[pdt_' ) || str_contains( $elementor_data, '[pdt_' ) ) {
					$should_load = true;
				}
			}
		}
		if ( ! $should_load ) {
			return;
		}

		$settings = Plugin::instance()->get_settings();

		if ( file_exists( PDT_PATH . 'assets/css/pdt-frontend.css' ) ) {
			wp_enqueue_style(
				'pdt-frontend',
				PDT_URL . 'assets/css/pdt-frontend.css',
				array(),
				PDT_VERSION
			);

			$adapt_theme = ! empty( $settings['adapt_theme_colors'] );
			$saved_brand = sanitize_hex_color( (string) ( $settings['brand_color'] ?? '#2563EB' ) ) ?: '#2563EB';
			$saved_acc   = sanitize_hex_color( (string) ( $settings['brand_accent'] ?? '#0EA5E9' ) ) ?: '#0EA5E9';

			if ( $adapt_theme ) {
				$theme_primary = self::detect_theme_primary_color();
				$fallback      = '' !== $theme_primary ? $theme_primary : $saved_brand;
				$primary_val   = sprintf( 'var(--ast-global-color-0, var(--global-palette1, var(--e-global-color-primary, var(--wp--preset--color--primary, %s))))', esc_attr( $fallback ) );
				$accent_val    = sprintf( 'var(--ast-global-color-1, var(--global-palette2, var(--e-global-color-accent, var(--wp--preset--color--secondary, %s))))', esc_attr( $fallback ) );
			} else {
				$primary_val = $saved_brand;
				$accent_val  = $saved_acc;
			}

			$css_vars = array(
				'--pdt-primary'           => $primary_val,
				'--pdt-accent'            => $accent_val,
				'--pdt-font'              => (string) ( $settings['style_font_family'] ?? 'inherit' ),
				'--pdt-font-size'         => absint( $settings['style_font_size'] ?? 15 ) . 'px',
				'--pdt-heading-size'      => absint( $settings['style_heading_size'] ?? 26 ) . 'px',
				'--pdt-font-weight'       => (string) ( $settings['style_font_weight'] ?? '400' ),
				'--pdt-heading-weight'    => (string) ( $settings['style_heading_weight'] ?? '700' ),
				'--pdt-btn-font'          => (string) ( $settings['style_btn_font_family'] ?? 'inherit' ),
				'--pdt-btn-size'          => absint( $settings['style_btn_font_size'] ?? 14 ) . 'px',
				'--pdt-btn-weight'        => (string) ( $settings['style_btn_font_weight'] ?? '600' ),
				'--pdt-btn-radius'        => absint( $settings['style_btn_radius'] ?? 10 ) . 'px',
				'--pdt-btn-bg'            => ! empty( $settings['style_btn_bg'] ) ? (string) $settings['style_btn_bg'] : 'var(--pdt-primary)',
				'--pdt-btn-text'          => (string) ( $settings['style_btn_text'] ?? '#FFFFFF' ),
				'--pdt-btn-hover-bg'      => ! empty( $settings['style_btn_hover_bg'] ) ? (string) $settings['style_btn_hover_bg'] : 'color-mix(in srgb, var(--pdt-btn-bg) 88%, #000000)',
				'--pdt-btn-hover-text'    => (string) ( $settings['style_btn_hover_text'] ?? '#FFFFFF' ),
				'--pdt-bg'                => (string) ( $settings['style_container_bg'] ?? 'transparent' ),
				'--pdt-surface'           => (string) ( $settings['style_card_bg'] ?? '#FFFFFF' ),
				'--pdt-border'            => (string) ( $settings['style_card_border'] ?? '#E2E8F0' ),
				'--pdt-card-hover-bg'     => (string) ( $settings['style_card_hover_bg'] ?? '#FFFFFF' ),
				'--pdt-card-hover-border' => ! empty( $settings['style_card_hover_border'] ) ? (string) $settings['style_card_hover_border'] : 'var(--pdt-primary)',
				'--pdt-radius-lg'         => absint( $settings['style_card_radius'] ?? 14 ) . 'px',
			);

			if ( ! empty( $settings['style_heading_color'] ) ) {
				$css_vars['--pdt-heading-color'] = (string) $settings['style_heading_color'];
			}
			if ( ! empty( $settings['style_text_color'] ) ) {
				$css_vars['--pdt-text'] = (string) $settings['style_text_color'];
			}
			if ( ! empty( $settings['style_muted_color'] ) ) {
				$css_vars['--pdt-text-muted'] = (string) $settings['style_muted_color'];
			}

			// Enqueue Google Fonts automatically when selected in Diseño y Estilos.
			$google_font_map = array(
				'"Inter", sans-serif'      => 'Inter:wght@300;400;500;600;700;800',
				'"Roboto", sans-serif'     => 'Roboto:wght@300;400;500;700',
				'"Poppins", sans-serif'    => 'Poppins:wght@300;400;500;600;700;800',
				'"Lato", sans-serif'       => 'Lato:wght@300;400;700;900',
				'"Open Sans", sans-serif'  => 'Open+Sans:wght@300;400;600;700;800',
				'"Montserrat", sans-serif' => 'Montserrat:wght@300;400;500;600;700;800',
			);
			$fonts_to_load = array();
			foreach ( array( 'style_font_family', 'style_btn_font_family', 'style_view_more_font_family', 'style_apply_font_family' ) as $fk ) {
				$chosen = (string) ( $settings[ $fk ] ?? 'inherit' );
				if ( isset( $google_font_map[ $chosen ] ) ) {
					$fonts_to_load[ $chosen ] = 'family=' . $google_font_map[ $chosen ];
				}
			}
			if ( ! empty( $fonts_to_load ) ) {
				wp_enqueue_style(
					'pdt-google-fonts',
					'https://fonts.googleapis.com/css2?' . implode( '&', array_values( $fonts_to_load ) ) . '&display=swap',
					array(),
					PDT_VERSION
				);
			}

			$declarations = array();
			foreach ( $css_vars as $var => $val ) {
				$declarations[] = sprintf( '%s: %s;', $var, wp_strip_all_tags( $val ) );
			}
			$vars_block = implode( ' ', $declarations );

			// Explicit high-specificity rules so Diseño y Estilos settings always override aggressive theme CSS.
			$font_family    = wp_strip_all_tags( (string) $css_vars['--pdt-font'] );
			$font_size      = wp_strip_all_tags( (string) $css_vars['--pdt-font-size'] );
			$font_weight    = wp_strip_all_tags( (string) $css_vars['--pdt-font-weight'] );
			$heading_size   = wp_strip_all_tags( (string) $css_vars['--pdt-heading-size'] );
			$heading_weight = wp_strip_all_tags( (string) $css_vars['--pdt-heading-weight'] );
			$heading_color  = ! empty( $css_vars['--pdt-heading-color'] ) ? wp_strip_all_tags( (string) $css_vars['--pdt-heading-color'] ) : '';
			$text_color     = ! empty( $css_vars['--pdt-text'] ) ? wp_strip_all_tags( (string) $css_vars['--pdt-text'] ) : '';
			$btn_font       = wp_strip_all_tags( (string) $css_vars['--pdt-btn-font'] );
			$btn_size       = wp_strip_all_tags( (string) $css_vars['--pdt-btn-size'] );
			$btn_weight     = wp_strip_all_tags( (string) $css_vars['--pdt-btn-weight'] );
			$btn_radius     = wp_strip_all_tags( (string) $css_vars['--pdt-btn-radius'] );
			$btn_bg         = wp_strip_all_tags( (string) $css_vars['--pdt-btn-bg'] );
			$btn_text       = wp_strip_all_tags( (string) $css_vars['--pdt-btn-text'] );
			$btn_hbg        = wp_strip_all_tags( (string) $css_vars['--pdt-btn-hover-bg'] );
			$btn_htext      = wp_strip_all_tags( (string) $css_vars['--pdt-btn-hover-text'] );
			$cont_bg        = wp_strip_all_tags( (string) $css_vars['--pdt-bg'] );
			$card_bg        = wp_strip_all_tags( (string) $css_vars['--pdt-surface'] );
			$card_border    = wp_strip_all_tags( (string) $css_vars['--pdt-border'] );
			$card_hbg       = wp_strip_all_tags( (string) $css_vars['--pdt-card-hover-bg'] );
			$card_hborder   = wp_strip_all_tags( (string) $css_vars['--pdt-card-hover-border'] );
			$card_radius    = wp_strip_all_tags( (string) $css_vars['--pdt-radius-lg'] );

			$extra_rules  = ".pdt-wrap, .pdt-modal { {$vars_block} }";
			$extra_rules .= " .pdt-wrap.pdt-wrap { font-family: {$font_family} !important; font-size: {$font_size} !important; font-weight: {$font_weight} !important; background-color: {$cont_bg} !important;" . ( '' !== $text_color ? " color: {$text_color} !important;" : '' ) . ' }';
			$extra_rules .= " .pdt-wrap.pdt-wrap h2, .pdt-wrap.pdt-wrap h3, .pdt-wrap.pdt-wrap h4, .pdt-wrap.pdt-wrap .pdt-job-card__title a { font-family: {$font_family} !important; font-weight: {$heading_weight} !important;" . ( '' !== $heading_color ? " color: {$heading_color} !important;" : '' ) . ' }';
			$extra_rules .= " .pdt-wrap.pdt-wrap .pdt-single-title { font-size: clamp(20px, 5vw, {$heading_size}) !important; }";
			$extra_rules .= " .pdt-wrap.pdt-wrap .pdt-btn--primary, .pdt-wrap.pdt-wrap a.pdt-btn--primary, .pdt-wrap.pdt-wrap button.pdt-btn--primary, .pdt-modal .pdt-btn--primary { font-family: {$btn_font} !important; font-size: {$btn_size} !important; font-weight: {$btn_weight} !important; border-radius: {$btn_radius} !important; background: {$btn_bg} !important; color: {$btn_text} !important; border-color: {$btn_bg} !important; }";
			$extra_rules .= " .pdt-wrap.pdt-wrap .pdt-btn--primary:hover, .pdt-wrap.pdt-wrap a.pdt-btn--primary:hover, .pdt-wrap.pdt-wrap button.pdt-btn--primary:hover, .pdt-modal .pdt-btn--primary:hover { background: {$btn_hbg} !important; color: {$btn_htext} !important; border-color: {$btn_hbg} !important; }";
			$extra_rules .= " .pdt-wrap.pdt-wrap .pdt-job-card:not(.is-featured), .pdt-wrap.pdt-wrap .pdt-card-surface { background-color: {$card_bg} !important; border-color: {$card_border} !important; border-radius: {$card_radius} !important; }";
			$extra_rules .= " .pdt-wrap.pdt-wrap .pdt-job-card:not(.is-featured):hover { background-color: {$card_hbg} !important; border-color: {$card_hborder} !important; }";

			// Dedicated styles for "VER MÁS" button (list) and "POSTULAR A ESTA OFERTA" button (single).
			$vm_font   = wp_strip_all_tags( (string) ( $settings['style_view_more_font_family'] ?? 'inherit' ) );
			$vm_size   = absint( $settings['style_view_more_font_size'] ?? 13 ) . 'px';
			$vm_weight = wp_strip_all_tags( (string) ( $settings['style_view_more_font_weight'] ?? '700' ) );
			$vm_color  = ! empty( $settings['style_view_more_color'] ) ? wp_strip_all_tags( (string) $settings['style_view_more_color'] ) : $btn_text;
			$vm_bg     = ! empty( $settings['style_view_more_bg'] ) ? wp_strip_all_tags( (string) $settings['style_view_more_bg'] ) : $btn_bg;
			$extra_rules .= " .pdt-wrap.pdt-wrap a.pdt-btn--view-more, .pdt-wrap.pdt-wrap .pdt-btn--view-more { font-family: {$vm_font} !important; font-size: {$vm_size} !important; font-weight: {$vm_weight} !important; color: {$vm_color} !important; background: {$vm_bg} !important; border-color: {$vm_bg} !important; }";

			$ap_font   = wp_strip_all_tags( (string) ( $settings['style_apply_font_family'] ?? 'inherit' ) );
			$ap_size   = absint( $settings['style_apply_font_size'] ?? 15 ) . 'px';
			$ap_weight = wp_strip_all_tags( (string) ( $settings['style_apply_font_weight'] ?? '700' ) );
			$extra_rules .= " .pdt-wrap.pdt-wrap button.pdt-btn--apply-cta, .pdt-wrap.pdt-wrap .pdt-btn--apply-cta { font-family: {$ap_font} !important; font-size: {$ap_size} !important; font-weight: {$ap_weight} !important; }";

			wp_add_inline_style( 'pdt-frontend', $extra_rules );
		}

		if ( file_exists( PDT_PATH . 'assets/js/pdt-frontend.js' ) ) {
			wp_enqueue_script(
				'pdt-frontend',
				PDT_URL . 'assets/js/pdt-frontend.js',
				array(),
				PDT_VERSION,
				true
			);

			wp_localize_script(
				'pdt-frontend',
				'pdtData',
				array(
					'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
					'nonce'        => wp_create_nonce( 'pdt_frontend_nonce' ),
					'isLoggedIn'   => is_user_logged_in(),
					'colorScheme'  => (string) ( $settings['color_scheme'] ?? 'auto' ),
					'logoMaxMb'    => (int) ( $settings['job_logo_max_size_mb'] ?? 2 ),
					'cvMaxMb'      => (int) ( $settings['app_max_cv_size_mb'] ?? 5 ),
					'captchaType'  => (string) ( $settings['captcha_provider'] ?? 'none' ),
					'captchaKey'   => (string) ( $settings['captcha_site_key'] ?? '' ),
					'i18n'         => array(
						'loading'          => __( 'Cargando resultados...', 'portal-de-trabajo' ),
						'copied'           => __( 'Copiado al portapapeles', 'portal-de-trabajo' ),
						'confirmDelete'    => __( '¿Seguro que deseas eliminar esta oferta? Esta acción no se puede deshacer.', 'portal-de-trabajo' ),
						'errorGeneric'     => __( 'Ocurrió un error inesperado. Inténtalo de nuevo.', 'portal-de-trabajo' ),
						'savedDraft'       => __( 'Borrador guardado correctamente.', 'portal-de-trabajo' ),
						'jobRenewed'       => __( 'Oferta renovada y reactivada.', 'portal-de-trabajo' ),
						'jobDuplicated'    => __( 'Oferta duplicada como borrador.', 'portal-de-trabajo' ),
						'bookmarkAdded'    => __( 'Guardado en tus favoritos.', 'portal-de-trabajo' ),
						'bookmarkRemoved'  => __( 'Eliminado de favoritos.', 'portal-de-trabajo' ),
						'fileTooLarge'     => __( 'El archivo supera el tamaño máximo permitido.', 'portal-de-trabajo' ),
					),
				)
			);
		}
	}

	/**
	 * Loads the overridable /convocatorias/ archive template so listings always display cleanly.
	 *
	 * @param string $template Resolved theme template path.
	 * @return string
	 */
	public function maybe_load_archive_template( string $template ): string {
		if ( ! is_page() && ( is_post_type_archive( 'pdt_job' ) || is_tax( array( 'pdt_job_category', 'pdt_job_type', 'pdt_job_tag' ) ) ) ) {
			$located = Template_Loader::locate( 'jobs/archive-convocatorias.php' );
			if ( '' !== $located ) {
				return $located;
			}
		}

		return $template;
	}

	/**
	 * Wraps single pdt_job content in our overridable single-job template and records a unique view.
	 *
	 * @param string $content Original post content.
	 * @return string
	 */
	public function render_single_job_content( string $content ): string {
		if ( ! is_singular( 'pdt_job' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return $content;
		}

		Analytics::record_view( $post->ID );

		return Template_Loader::get_template_html(
			'jobs/single-job.php',
			array(
				'job'     => $post,
				'content' => $content,
				'meta'    => self::get_job_meta( $post->ID ),
			)
		);
	}

	/**
	 * Registers admin metaboxes for pdt_job.
	 *
	 * @return void
	 */
	public function register_metaboxes(): void {
		add_meta_box(
			'pdt_job_details',
			__( 'Detalles e Imagen de la Convocatoria', 'portal-de-trabajo' ),
			array( $this, 'render_job_metabox' ),
			'pdt_job',
			'normal',
			'high'
		);
	}

	/**
	 * Renders the convocatoria details metabox in wp-admin, including image uploader.
	 *
	 * @param \WP_Post $post Current job post.
	 * @return void
	 */
	public function render_job_metabox( \WP_Post $post ): void {
		wp_nonce_field( 'pdt_save_job_meta', 'pdt_job_meta_nonce' );
		$meta        = self::get_job_meta( $post->ID );
		$image_id    = (int) $meta['convocatoria_image_id'];
		$image_url   = $image_id > 0 ? (string) wp_get_attachment_image_url( $image_id, 'medium' ) : '';
		$docs        = is_array( $meta['documents'] ?? null ) ? $meta['documents'] : array();
		$extra_links = is_array( $meta['extra_links'] ?? null ) ? $meta['extra_links'] : array();
		$custom_flds = is_array( $meta['custom_fields'] ?? null ) ? $meta['custom_fields'] : array();
		?>
		<!-- 1. Imagen opcional -->
		<div class="pdt-metabox-image-box" style="margin-bottom:18px;padding:16px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;">
			<label style="display:block;margin-bottom:8px;"><strong><?php esc_html_e( 'Imagen o afiche de la convocatoria (opcional)', 'portal-de-trabajo' ); ?></strong></label>
			<input type="hidden" id="pdt_convocatoria_image_id" name="pdt_convocatoria_image_id" value="<?php echo esc_attr( (string) $image_id ); ?>" />
			<div id="pdt_convocatoria_image_preview" style="margin-bottom:10px;">
				<?php if ( '' !== $image_url ) : ?>
					<img src="<?php echo esc_url( $image_url ); ?>" alt="" style="max-width:340px;max-height:180px;border-radius:8px;border:1px solid #CBD5E1;display:block;" />
				<?php endif; ?>
			</div>
			<button type="button" class="button button-secondary" data-pdt-media-upload="#pdt_convocatoria_image_id" data-pdt-media-preview="#pdt_convocatoria_image_preview">
				<?php esc_html_e( 'Adjuntar / Cambiar imagen', 'portal-de-trabajo' ); ?>
			</button>
			<button type="button" class="button button-link-delete" data-pdt-media-remove="#pdt_convocatoria_image_id" data-pdt-media-preview="#pdt_convocatoria_image_preview" <?php echo '' === $image_url ? 'style="display:none;"' : ''; ?>>
				<?php esc_html_e( 'Quitar imagen', 'portal-de-trabajo' ); ?>
			</button>
		</div>

		<!-- 2. Datos del Puesto o Servicio -->
		<h3 style="margin:12px 0 8px;"><?php esc_html_e( 'Información del puesto o servicio', 'portal-de-trabajo' ); ?></h3>
		<div class="pdt-metabox-grid">
			<p>
				<label for="pdt_position_name"><strong><?php esc_html_e( 'Nombre del puesto o servicio', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_position_name" name="pdt_position_name" value="<?php echo esc_attr( $meta['position_name'] ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Ej. Especialista en Gestión de Proyectos', 'portal-de-trabajo' ); ?>" />
			</p>
			<p>
				<label for="pdt_job_modality"><strong><?php esc_html_e( 'Modalidad de trabajo', 'portal-de-trabajo' ); ?></strong></label><br />
				<select id="pdt_job_modality" name="pdt_job_modality" class="widefat">
					<option value="onsite" <?php selected( $meta['modality'], 'onsite' ); ?>><?php esc_html_e( 'Presencial', 'portal-de-trabajo' ); ?></option>
					<option value="remote" <?php selected( $meta['modality'], 'remote' ); ?>><?php esc_html_e( 'Remoto', 'portal-de-trabajo' ); ?></option>
					<option value="hybrid" <?php selected( $meta['modality'], 'hybrid' ); ?>><?php esc_html_e( 'Híbrido', 'portal-de-trabajo' ); ?></option>
				</select>
			</p>
			<p>
				<label for="pdt_job_location"><strong><?php esc_html_e( 'Localización del trabajo', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_job_location" name="pdt_job_location" value="<?php echo esc_attr( $meta['location'] ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Ej. Lima, Perú / Remoto Nacional', 'portal-de-trabajo' ); ?>" />
			</p>
			<p>
				<label for="pdt_job_duration"><strong><?php esc_html_e( 'Duración', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_job_duration" name="pdt_job_duration" value="<?php echo esc_attr( $meta['duration'] ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Ej. 6 meses renovables / 60 días', 'portal-de-trabajo' ); ?>" />
			</p>
			<p>
				<label for="pdt_vacancies"><strong><?php esc_html_e( 'Vacantes disponibles (opcional)', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_vacancies" name="pdt_vacancies" value="<?php echo esc_attr( $meta['vacancies'] ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Ej. 1 / 2 vacantes', 'portal-de-trabajo' ); ?>" />
			</p>
			<p>
				<label for="pdt_application_deadline"><strong><?php esc_html_e( 'Fecha límite de postulación', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="date" id="pdt_application_deadline" name="pdt_application_deadline" value="<?php echo esc_attr( $meta['deadline'] ); ?>" class="widefat" />
			</p>
			<p>
				<label for="pdt_application_deadline_time"><strong><?php esc_html_e( 'Hora límite (opcional)', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="time" id="pdt_application_deadline_time" name="pdt_application_deadline_time" value="<?php echo esc_attr( $meta['deadline_time'] ); ?>" class="widefat" />
			</p>
		</div>

		<?php
		$editor_base = array(
			'media_buttons' => false,
			'textarea_rows' => 5,
			'teeny'         => false,
			'quicktags'     => true,
			'tinymce'       => array(
				'toolbar1' => 'bold,italic,underline,bullist,numlist,link,unlink,undo,redo',
				'toolbar2' => '',
			),
		);
		?>
		<div style="margin:14px 0;">
			<label for="pdt_objective_scope" style="display:block;margin-bottom:6px;"><strong><?php esc_html_e( 'Objetivo y alcance', 'portal-de-trabajo' ); ?></strong></label>
			<?php wp_editor( (string) $meta['objective_scope'], 'pdt_objective_scope', array_merge( $editor_base, array( 'textarea_name' => 'pdt_objective_scope' ) ) ); ?>
		</div>
		<div style="margin:14px 0;">
			<label for="pdt_required_profile" style="display:block;margin-bottom:6px;"><strong><?php esc_html_e( 'Perfil requerido', 'portal-de-trabajo' ); ?></strong></label>
			<?php wp_editor( (string) $meta['required_profile'], 'pdt_required_profile', array_merge( $editor_base, array( 'textarea_name' => 'pdt_required_profile' ) ) ); ?>
		</div>
		<div style="margin:14px 0;">
			<label for="pdt_main_functions" style="display:block;margin-bottom:6px;"><strong><?php esc_html_e( 'Funciones principales', 'portal-de-trabajo' ); ?></strong></label>
			<?php wp_editor( (string) $meta['main_functions'], 'pdt_main_functions', array_merge( $editor_base, array( 'textarea_name' => 'pdt_main_functions' ) ) ); ?>
		</div>
		<div style="margin:14px 0;">
			<label for="pdt_experience_in" style="display:block;margin-bottom:6px;"><strong><?php esc_html_e( 'Con experiencia en', 'portal-de-trabajo' ); ?></strong></label>
			<?php wp_editor( (string) $meta['experience_in'], 'pdt_experience_in', array_merge( $editor_base, array( 'textarea_name' => 'pdt_experience_in' ) ) ); ?>
		</div>
		<div style="margin:14px 0;">
			<label for="pdt_technical_knowledge" style="display:block;margin-bottom:6px;"><strong><?php esc_html_e( 'Conocimiento y capacidad técnica en', 'portal-de-trabajo' ); ?></strong></label>
			<?php wp_editor( (string) $meta['technical_knowledge'], 'pdt_technical_knowledge', array_merge( $editor_base, array( 'textarea_name' => 'pdt_technical_knowledge', 'textarea_rows' => 4 ) ) ); ?>
		</div>
		<div style="margin:14px 0;">
			<label for="pdt_service_conditions" style="display:block;margin-bottom:6px;"><strong><?php esc_html_e( 'Condiciones del servicio', 'portal-de-trabajo' ); ?></strong></label>
			<?php wp_editor( (string) $meta['service_conditions'], 'pdt_service_conditions', array_merge( $editor_base, array( 'textarea_name' => 'pdt_service_conditions', 'textarea_rows' => 4 ) ) ); ?>
		</div>
		<div style="margin:14px 0;">
			<label for="pdt_documents_to_submit" style="display:block;margin-bottom:6px;"><strong><?php esc_html_e( 'Documentos a presentar', 'portal-de-trabajo' ); ?></strong></label>
			<?php wp_editor( (string) $meta['documents_to_submit'], 'pdt_documents_to_submit', array_merge( $editor_base, array( 'textarea_name' => 'pdt_documents_to_submit', 'textarea_rows' => 4 ) ) ); ?>
		</div>
		<div style="margin:14px 0;padding:12px 14px;background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;">
			<label for="pdt_custom_warning" style="display:block;margin-bottom:6px;"><strong><?php esc_html_e( 'Mensaje personalizado / advertencia (opcional)', 'portal-de-trabajo' ); ?></strong></label>
			<?php wp_editor( (string) $meta['custom_warning'], 'pdt_custom_warning', array_merge( $editor_base, array( 'textarea_name' => 'pdt_custom_warning', 'textarea_rows' => 3 ) ) ); ?>
		</div>

		<!-- 3. Datos de Postulación y Enlaces -->
		<h3 style="margin:18px 0 8px;"><?php esc_html_e( 'Forma de postulación, Correo, Teléfono y LinkedIn', 'portal-de-trabajo' ); ?></h3>
		<div class="pdt-metabox-grid">
			<p>
				<label for="pdt_application_method"><strong><?php esc_html_e( 'Forma de postulación', 'portal-de-trabajo' ); ?></strong></label><br />
				<select id="pdt_application_method" name="pdt_application_method" class="widefat">
					<option value="form" <?php selected( $meta['application_method'], 'form' ); ?>><?php esc_html_e( 'Formulario web integrado (subir CV en la web)', 'portal-de-trabajo' ); ?></option>
					<option value="email_info" <?php selected( $meta['application_method'], 'email_info' ); ?>><?php esc_html_e( 'Solo información (mostrar correo y asunto para postular)', 'portal-de-trabajo' ); ?></option>
					<option value="both" <?php selected( $meta['application_method'], 'both' ); ?>><?php esc_html_e( 'Ambos (formulario web + correo y asunto)', 'portal-de-trabajo' ); ?></option>
				</select>
			</p>
			<p>
				<label for="pdt_application_email"><strong><?php esc_html_e( 'Correo a postular', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="email" id="pdt_application_email" name="pdt_application_email" value="<?php echo esc_attr( $meta['application_email'] ); ?>" class="widefat" placeholder="convocatorias@entidad.org" />
			</p>
			<p>
				<label for="pdt_application_cc_email"><strong><?php esc_html_e( 'Con copia al correo (opcional)', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="email" id="pdt_application_cc_email" name="pdt_application_cc_email" value="<?php echo esc_attr( $meta['application_cc_email'] ); ?>" class="widefat" placeholder="copia@entidad.org" />
			</p>
			<p>
				<label for="pdt_application_phone"><strong><?php esc_html_e( 'Teléfono de contacto', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_application_phone" name="pdt_application_phone" value="<?php echo esc_attr( $meta['application_phone'] ); ?>" class="widefat" placeholder="+51 999 999 999" />
			</p>
			<p>
				<label for="pdt_application_subject"><strong><?php esc_html_e( 'Asunto sugerido del correo', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_application_subject" name="pdt_application_subject" value="<?php echo esc_attr( $meta['application_subject'] ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Ej. POSTULACIÓN ESPECIALISTA - APELLIDOS', 'portal-de-trabajo' ); ?>" />
			</p>
			<p>
				<label for="pdt_linkedin_url"><strong><?php esc_html_e( 'Enlace de LinkedIn (botón LinkedIn)', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="url" id="pdt_linkedin_url" name="pdt_linkedin_url" value="<?php echo esc_attr( $meta['linkedin_url'] ); ?>" class="widefat" placeholder="https://www.linkedin.com/jobs/..." />
			</p>
			<p>
				<label for="pdt_salary_min"><strong><?php esc_html_e( 'Remuneración / Honorarios (número o texto, ej. "A tratar")', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_salary_min" name="pdt_salary_min" value="<?php echo esc_attr( $meta['salary_min'] ); ?>" class="widefat" placeholder="Ej. A tratar / S/ 3,500" />
			</p>
		</div>

		<!-- 4. Documentos adjuntos (TDR, Bases, Anexos) -->
		<div class="pdt-metabox-docs-box" style="margin-top:16px;padding:16px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;">
			<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px;">
				<div>
					<strong><?php esc_html_e( 'Documentos descargables (TDR, Bases, Anexos, Resultados)', 'portal-de-trabajo' ); ?></strong>
				</div>
				<button type="button" class="button button-secondary" data-pdt-add-doc>+ <?php esc_html_e( 'Añadir documento', 'portal-de-trabajo' ); ?></button>
			</div>
			<div data-pdt-docs-list>
				<?php
				if ( empty( $docs ) ) {
					$docs = array( array( 'title' => '', 'url' => '' ) );
				}
				foreach ( $docs as $idx => $doc ) :
					?>
					<div class="pdt-doc-row" data-pdt-doc-row style="display:grid;grid-template-columns:1fr 1.4fr auto auto;gap:8px;align-items:center;margin-bottom:8px;">
						<input type="text" name="pdt_docs[<?php echo esc_attr( (string) $idx ); ?>][title]" value="<?php echo esc_attr( (string) ( $doc['title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Ej. TDR - Términos de Referencia', 'portal-de-trabajo' ); ?>" />
						<input type="url" name="pdt_docs[<?php echo esc_attr( (string) $idx ); ?>][url]" value="<?php echo esc_attr( (string) ( $doc['url'] ?? '' ) ); ?>" placeholder="https://... (PDF, DOCX)" data-pdt-doc-url />
						<button type="button" class="button button-secondary" data-pdt-doc-upload><?php esc_html_e( 'Subir / Elegir', 'portal-de-trabajo' ); ?></button>
						<button type="button" class="button button-link-delete" data-pdt-doc-remove><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- 5. Otros enlaces en botones -->
		<div class="pdt-metabox-docs-box" style="margin-top:14px;padding:16px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;">
			<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px;">
				<strong><?php esc_html_e( 'Otros botones de enlace (Formulario externo, Bases, Cronograma, etc.)', 'portal-de-trabajo' ); ?></strong>
				<button type="button" class="button button-secondary" data-pdt-add-link>+ <?php esc_html_e( 'Añadir botón', 'portal-de-trabajo' ); ?></button>
			</div>
			<div data-pdt-links-list>
				<?php
				if ( empty( $extra_links ) ) {
					$extra_links = array( array( 'label' => '', 'url' => '' ) );
				}
				foreach ( $extra_links as $idx => $lnk ) :
					?>
					<div data-pdt-link-row style="display:grid;grid-template-columns:1fr 1.5fr auto;gap:8px;align-items:center;margin-bottom:8px;">
						<input type="text" name="pdt_extra_links[<?php echo esc_attr( (string) $idx ); ?>][label]" value="<?php echo esc_attr( (string) ( $lnk['label'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Texto del botón (Ej. Ver Bases)', 'portal-de-trabajo' ); ?>" />
						<input type="url" name="pdt_extra_links[<?php echo esc_attr( (string) $idx ); ?>][url]" value="<?php echo esc_attr( (string) ( $lnk['url'] ?? '' ) ); ?>" placeholder="https://..." />
						<button type="button" class="button button-link-delete" data-pdt-generic-remove><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- 6. Campos adicionales manuales (con editor enriquecido para negrita y listas) -->
		<div class="pdt-metabox-docs-box" style="margin-top:14px;padding:16px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;">
			<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px;">
				<strong><?php esc_html_e( 'Otros campos personalizados (añadir manualmente — soporta negrita y listas)', 'portal-de-trabajo' ); ?></strong>
				<button type="button" class="button button-secondary" data-pdt-add-custom-field>+ <?php esc_html_e( 'Añadir campo', 'portal-de-trabajo' ); ?></button>
			</div>
			<div data-pdt-custom-fields-list>
				<?php
				if ( empty( $custom_flds ) ) {
					$custom_flds = array( array( 'label' => '', 'value' => '' ) );
				}
				foreach ( $custom_flds as $idx => $cf ) :
					?>
					<div data-pdt-cf-row style="padding:12px;background:#FFFFFF;border:1px solid #CBD5E1;border-radius:8px;margin-bottom:10px;">
						<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
							<input type="text" name="pdt_custom_fields[<?php echo esc_attr( (string) $idx ); ?>][label]" value="<?php echo esc_attr( (string) ( $cf['label'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Título de la sección o campo (Ej. Beneficios / Cronograma)', 'portal-de-trabajo' ); ?>" style="flex:1;" />
							<button type="button" class="button button-link-delete" data-pdt-generic-remove><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
						</div>
						<div class="pdt-mini-toolbar" style="display:flex;gap:4px;margin-bottom:6px;">
							<button type="button" class="button button-small" data-pdt-exec="bold"><strong>B</strong></button>
							<button type="button" class="button button-small" data-pdt-exec="italic"><em>I</em></button>
							<button type="button" class="button button-small" data-pdt-exec="insertUnorderedList">&bull; <?php esc_html_e( 'Lista', 'portal-de-trabajo' ); ?></button>
							<button type="button" class="button button-small" data-pdt-exec="insertOrderedList">1. <?php esc_html_e( 'Numerada', 'portal-de-trabajo' ); ?></button>
						</div>
						<div class="pdt-mini-editor" contenteditable="true" data-pdt-rich-editor style="min-height:74px;padding:8px 10px;border:1px solid #CBD5E1;border-radius:6px;background:#FFF;line-height:1.5;"><?php echo wp_kses_post( (string) ( $cf['value'] ?? '' ) ); ?></div>
						<textarea name="pdt_custom_fields[<?php echo esc_attr( (string) $idx ); ?>][value]" data-pdt-rich-hidden style="display:none;"><?php echo esc_textarea( (string) ( $cf['value'] ?? '' ) ); ?></textarea>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<!-- 7. Opciones adicionales (Convocante se configura globalmente en Ajustes) -->
		<h3 style="margin:18px 0 8px;"><?php esc_html_e( 'Opciones adicionales y Convocante', 'portal-de-trabajo' ); ?></h3>
		<p class="description" style="margin-bottom:10px;">
			<?php
			printf(
				/* translators: %s: Settings link. */
				wp_kses_post( __( 'La información y logotipo del convocante se toman automáticamente desde <a href="%s"><strong>Convocatorias &gt; Ajustes</strong></a>.', 'portal-de-trabajo' ) ),
				esc_url( admin_url( 'edit.php?post_type=pdt_job&page=pdt-settings#pdt-sec-convocante' ) )
			);
			?>
		</p>
		<div class="pdt-metabox-grid">
			<p>
				<label for="pdt_job_expires"><strong><?php esc_html_e( 'Fecha de expiración automática', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="date" id="pdt_job_expires" name="pdt_job_expires" value="<?php echo esc_attr( $meta['expires'] ); ?>" class="widefat" />
			</p>
			<p style="padding-top:22px;">
				<label>
					<input type="checkbox" name="pdt_featured" value="1" <?php checked( $meta['featured'] ); ?> />
					<strong><?php esc_html_e( 'Marcar como "Se requiere urgente"', 'portal-de-trabajo' ); ?></strong>
				</label>
			</p>
		</div>
		<?php
	}

	/**
	 * Saves job details metabox values securely.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save_metaboxes( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST['pdt_job_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['pdt_job_meta_nonce'] ) ), 'pdt_save_job_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'_pdt_convocatoria_image_id'      => absint( $_POST['pdt_convocatoria_image_id'] ?? 0 ),
			'_pdt_application_method'         => in_array( $_POST['pdt_application_method'] ?? 'form', array( 'form', 'email_info', 'both' ), true ) ? sanitize_key( wp_unslash( (string) $_POST['pdt_application_method'] ) ) : 'form',
			'_pdt_position_name'              => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_position_name'] ?? '' ) ) ),
			'_pdt_job_location'               => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_job_location'] ?? '' ) ) ),
			'_pdt_job_duration'               => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_job_duration'] ?? '' ) ) ),
			'_pdt_vacancies'                  => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_vacancies'] ?? '' ) ) ),
			'_pdt_job_modality'               => in_array( $_POST['pdt_job_modality'] ?? 'onsite', array( 'onsite', 'remote', 'hybrid' ), true ) ? sanitize_key( wp_unslash( (string) $_POST['pdt_job_modality'] ) ) : 'onsite',
			'_pdt_objective_scope'            => wp_kses_post( wp_unslash( (string) ( $_POST['pdt_objective_scope'] ?? '' ) ) ),
			'_pdt_required_profile'           => wp_kses_post( wp_unslash( (string) ( $_POST['pdt_required_profile'] ?? '' ) ) ),
			'_pdt_main_functions'             => wp_kses_post( wp_unslash( (string) ( $_POST['pdt_main_functions'] ?? '' ) ) ),
			'_pdt_experience_in'              => wp_kses_post( wp_unslash( (string) ( $_POST['pdt_experience_in'] ?? '' ) ) ),
			'_pdt_technical_knowledge'        => wp_kses_post( wp_unslash( (string) ( $_POST['pdt_technical_knowledge'] ?? '' ) ) ),
			'_pdt_service_conditions'         => wp_kses_post( wp_unslash( (string) ( $_POST['pdt_service_conditions'] ?? '' ) ) ),
			'_pdt_documents_to_submit'        => wp_kses_post( wp_unslash( (string) ( $_POST['pdt_documents_to_submit'] ?? '' ) ) ),
			'_pdt_custom_warning'             => wp_kses_post( wp_unslash( (string) ( $_POST['pdt_custom_warning'] ?? '' ) ) ),
			'_pdt_application_email'          => sanitize_email( wp_unslash( (string) ( $_POST['pdt_application_email'] ?? '' ) ) ),
			'_pdt_application_cc_email'       => sanitize_email( wp_unslash( (string) ( $_POST['pdt_application_cc_email'] ?? '' ) ) ),
			'_pdt_application_phone'          => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_application_phone'] ?? '' ) ) ),
			'_pdt_application_subject'        => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_application_subject'] ?? '' ) ) ),
			'_pdt_application_contact'        => sanitize_email( wp_unslash( (string) ( $_POST['pdt_application_email'] ?? '' ) ) ),
			'_pdt_linkedin_url'               => esc_url_raw( wp_unslash( (string) ( $_POST['pdt_linkedin_url'] ?? '' ) ) ),
			'_pdt_salary_min'                 => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_salary_min'] ?? '' ) ) ),
			'_pdt_job_expires'                => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_job_expires'] ?? '' ) ) ),
			'_pdt_application_deadline'       => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_application_deadline'] ?? '' ) ) ),
			'_pdt_application_deadline_time'  => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_application_deadline_time'] ?? '' ) ) ),
			'_pdt_featured'                   => ! empty( $_POST['pdt_featured'] ) ? '1' : '0',
		);

		foreach ( $fields as $meta_key => $value ) {
			update_post_meta( $post_id, $meta_key, $value );
		}

		// Save attached documents (TDR, Bases, Anexos, etc.).
		$raw_docs   = isset( $_POST['pdt_docs'] ) && is_array( $_POST['pdt_docs'] ) ? wp_unslash( $_POST['pdt_docs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean_docs = array();
		foreach ( $raw_docs as $doc ) {
			if ( ! is_array( $doc ) ) {
				continue;
			}
			$url   = esc_url_raw( trim( (string) ( $doc['url'] ?? '' ) ) );
			$title = sanitize_text_field( trim( (string) ( $doc['title'] ?? '' ) ) );
			if ( '' === $url ) {
				continue;
			}
			$clean_docs[] = array(
				'title' => '' !== $title ? $title : basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ),
				'url'   => $url,
			);
		}
		update_post_meta( $post_id, '_pdt_convocatoria_docs', $clean_docs );

		// Save extra link buttons.
		$raw_links   = isset( $_POST['pdt_extra_links'] ) && is_array( $_POST['pdt_extra_links'] ) ? wp_unslash( $_POST['pdt_extra_links'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean_links = array();
		foreach ( $raw_links as $lnk ) {
			if ( ! is_array( $lnk ) ) {
				continue;
			}
			$url   = esc_url_raw( trim( (string) ( $lnk['url'] ?? '' ) ) );
			$label = sanitize_text_field( trim( (string) ( $lnk['label'] ?? '' ) ) );
			if ( '' === $url || '' === $label ) {
				continue;
			}
			$clean_links[] = array( 'label' => $label, 'url' => $url );
		}
		update_post_meta( $post_id, '_pdt_extra_links', $clean_links );

		// Save manual custom fields (supports rich HTML: bold, italic, lists).
		$raw_cfs   = isset( $_POST['pdt_custom_fields'] ) && is_array( $_POST['pdt_custom_fields'] ) ? wp_unslash( $_POST['pdt_custom_fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean_cfs = array();
		foreach ( $raw_cfs as $cf ) {
			if ( ! is_array( $cf ) ) {
				continue;
			}
			$label = sanitize_text_field( trim( (string) ( $cf['label'] ?? '' ) ) );
			$value = wp_kses_post( trim( (string) ( $cf['value'] ?? '' ) ) );
			if ( '' === $label || '' === wp_strip_all_tags( $value ) ) {
				continue;
			}
			$clean_cfs[] = array( 'label' => $label, 'value' => $value );
		}
		update_post_meta( $post_id, '_pdt_custom_fields', $clean_cfs );
	}

	/**
	 * Marks expired jobs via daily WP-Cron.
	 *
	 * @return void
	 */
	public function expire_old_jobs(): void {
		$today = current_time( 'Y-m-d' );
		$query = new \WP_Query(
			array(
				'post_type'      => 'pdt_job',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => '_pdt_job_expires',
						'value'   => $today,
						'compare' => '<',
						'type'    => 'DATE',
					),
					array(
						'key'     => '_pdt_job_expires',
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);

		foreach ( $query->posts as $job_id ) {
			wp_update_post(
				array(
					'ID'          => (int) $job_id,
					'post_status' => 'expired',
				)
			);
		}
	}

	/**
	 * Registers dynamic RSS feed endpoint (?feed=pdt_jobs).
	 *
	 * @return void
	 */
	public function register_rss_feed(): void {
		if ( ! Plugin::instance()->get_option( 'job_rss_enabled', true ) ) {
			return;
		}

		add_feed( 'pdt_jobs', array( $this, 'render_rss_feed' ) );
	}

	/**
	 * Outputs filtered RSS 2.0 feed for active jobs.
	 *
	 * @return void
	 */
	public function render_rss_feed(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public RSS feed filters.
		$keywords = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['q'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$modality = isset( $_GET['modality'] ) ? sanitize_key( wp_unslash( (string) $_GET['modality'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$category = isset( $_GET['category'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['category'] ) ) : '';

		$args = self::build_query_args(
			array(
				'keywords' => $keywords,
				'modality' => $modality,
				'category' => $category,
				'per_page' => 25,
				'paged'    => 1,
			)
		);

		$jobs = new \WP_Query( $args );

		header( 'Content-Type: application/rss+xml; charset=' . get_option( 'blog_charset' ), true );
		echo '<?xml version="1.0" encoding="' . esc_attr( (string) get_option( 'blog_charset' ) ) . '"?' . ">\n";
		?>
		<rss version="2.0">
			<channel>
				<title><?php echo esc_html( get_bloginfo( 'name' ) . ' — ' . __( 'Ofertas de empleo', 'portal-de-trabajo' ) ); ?></title>
				<link><?php echo esc_url( home_url( '/' ) ); ?></link>
				<description><?php echo esc_html( get_bloginfo( 'description' ) ); ?></description>
				<language><?php echo esc_html( get_bloginfo( 'language' ) ); ?></language>
				<?php while ( $jobs->have_posts() ) : ?>
					<?php
					$jobs->the_post();
					$job_id = get_the_ID();
					$meta   = self::get_job_meta( (int) $job_id );
					?>
					<item>
						<title><?php echo esc_html( get_the_title() ); ?></title>
						<link><?php echo esc_url( (string) get_permalink() ); ?></link>
						<guid isPermaLink="true"><?php echo esc_url( (string) get_permalink() ); ?></guid>
						<pubDate><?php echo esc_html( (string) get_post_time( 'r', true ) ); ?></pubDate>
						<description><![CDATA[<?php echo wp_kses_post( wp_trim_words( get_the_content(), 45 ) ); ?>]]></description>
						<?php if ( '' !== $meta['company_name'] ) : ?>
							<author><?php echo esc_html( $meta['company_name'] ); ?></author>
						<?php endif; ?>
					</item>
				<?php endwhile; ?>
				<?php wp_reset_postdata(); ?>
			</channel>
		</rss>
		<?php
		exit;
	}

	/**
	 * Adds custom columns to the pdt_job admin list table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function admin_columns( array $columns ): array {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['pdt_company']  = __( 'Empresa', 'portal-de-trabajo' );
				$new['pdt_location'] = __( 'Ubicación / Modalidad', 'portal-de-trabajo' );
				$new['pdt_views']    = __( 'Vistas', 'portal-de-trabajo' );
				$new['pdt_expires']  = __( 'Expira', 'portal-de-trabajo' );
			}
		}

		return $new;
	}

	/**
	 * Renders custom column values in wp-admin.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function admin_column_content( string $column, int $post_id ): void {
		$meta = self::get_job_meta( $post_id );

		match ( $column ) {
			'pdt_company'  => printf(
				'<strong>%s</strong>%s',
				esc_html( '' !== $meta['company_name'] ? $meta['company_name'] : '—' ),
				$meta['featured'] ? ' <span class="pdt-admin-pill">★</span>' : ''
			),
			'pdt_location' => printf(
				'%s <small>(%s)</small>',
				esc_html( '' !== $meta['location'] ? $meta['location'] : '—' ),
				esc_html( self::get_modality_label( $meta['modality'] ) )
			),
			'pdt_views'    => print esc_html( (string) Analytics::get_job_views( $post_id ) ),
			'pdt_expires'  => print esc_html( '' !== $meta['expires'] ? $meta['expires'] : '—' ),
			default        => null,
		};
	}

	/**
	 * Detects the active WordPress theme's primary / accent color while avoiding black/white contrast colors.
	 *
	 * @return string Hex color or empty string.
	 */
	private static function detect_theme_primary_color(): string {
		$candidates = array();

		// Popular classic themes (Astra, GeneratePress, OceanWP).
		$astra = get_option( 'astra-settings', array() );
		if ( is_array( $astra ) && ! empty( $astra['theme-color'] ) ) {
			$candidates[] = (string) $astra['theme-color'];
		}
		$gp = get_option( 'generate_settings', array() );
		if ( is_array( $gp ) && ! empty( $gp['link_color'] ) ) {
			$candidates[] = (string) $gp['link_color'];
		}

		// Theme Customizer mods (skip header_textcolor which is usually black).
		foreach ( array( 'accent_color', 'primary_color', 'ocean_primary_color', 'link_color' ) as $mod ) {
			$val = (string) get_theme_mod( $mod, '' );
			if ( '' !== $val ) {
				$candidates[] = '#' . ltrim( $val, '#' );
			}
		}

		// Block themes (theme.json) - explicitly exclude 'contrast' / 'base' (black/white).
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
			if ( is_array( $palette ) ) {
				foreach ( $palette as $entry ) {
					if ( isset( $entry['slug'], $entry['color'] ) && in_array( $entry['slug'], array( 'primary', 'accent', 'brand', 'accent-1', 'accent-2' ), true ) ) {
						$candidates[] = (string) $entry['color'];
					}
				}
			}
		}

		foreach ( $candidates as $raw ) {
			$hex = sanitize_hex_color( $raw );
			if ( $hex && self::is_usable_brand_color( $hex ) ) {
				return $hex;
			}
		}

		return '';
	}

	/**
	 * Rejects near-black, near-white, or pure grayscale colors so buttons never turn pitch black.
	 *
	 * @param string $hex Sanitized hex color (#RRGGBB or #RGB).
	 * @return bool
	 */
	private static function is_usable_brand_color( string $hex ): bool {
		$clean = ltrim( $hex, '#' );
		if ( 3 === strlen( $clean ) ) {
			$clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
		}
		if ( 6 !== strlen( $clean ) ) {
			return false;
		}

		$r = hexdec( substr( $clean, 0, 2 ) );
		$g = hexdec( substr( $clean, 2, 2 ) );
		$b = hexdec( substr( $clean, 4, 2 ) );

		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$lum = ( 0.299 * $r ) + ( 0.587 * $g ) + ( 0.114 * $b );

		// Avoid near-black (< 38), near-white (> 230), or flat dark gray.
		if ( $lum < 38 || $lum > 230 ) {
			return false;
		}
		if ( ( $max - $min ) < 18 && $lum < 90 ) {
			return false;
		}

		return true;
	}

	/**
	 * Retrieves normalized metadata for a job post.
	 *
	 * @param int $job_id Job post ID.
	 * @return array<string, mixed>
	 */
	public static function get_job_meta( int $job_id ): array {
		$settings    = Plugin::instance()->get_settings();
		$docs        = get_post_meta( $job_id, '_pdt_convocatoria_docs', true );
		$extra_links = get_post_meta( $job_id, '_pdt_extra_links', true );
		$custom_flds = get_post_meta( $job_id, '_pdt_custom_fields', true );
		$app_email   = (string) get_post_meta( $job_id, '_pdt_application_email', true );
		$app_contact = (string) get_post_meta( $job_id, '_pdt_application_contact', true );

		// Convocante info comes globally from Settings (with fallback to legacy per-post meta if global is empty).
		$g_name = trim( (string) ( $settings['convocante_name'] ?? '' ) );
		$g_web  = trim( (string) ( $settings['convocante_website'] ?? '' ) );
		$g_info = trim( (string) ( $settings['convocante_info'] ?? '' ) );
		$g_logo = absint( $settings['convocante_logo_id'] ?? 0 );

		return array(
			'convocatoria_image_id' => absint( get_post_meta( $job_id, '_pdt_convocatoria_image_id', true ) ),
			'convocante_logo_id'    => $g_logo > 0 ? $g_logo : absint( get_post_meta( $job_id, '_pdt_convocante_logo_id', true ) ),
			'application_method'    => (string) ( get_post_meta( $job_id, '_pdt_application_method', true ) ?: 'form' ),
			'position_name'         => (string) get_post_meta( $job_id, '_pdt_position_name', true ),
			'code'                  => (string) get_post_meta( $job_id, '_pdt_convocatoria_code', true ),
			'documents'             => is_array( $docs ) ? $docs : array(),
			'extra_links'           => is_array( $extra_links ) ? $extra_links : array(),
			'custom_fields'         => is_array( $custom_flds ) ? $custom_flds : array(),
			'company_name'          => '' !== $g_name ? $g_name : (string) ( get_post_meta( $job_id, '_pdt_company_name', true ) ?: get_bloginfo( 'name' ) ),
			'company_website'       => '' !== $g_web ? $g_web : (string) get_post_meta( $job_id, '_pdt_company_website', true ),
			'convocante_info'       => '' !== $g_info ? $g_info : (string) get_post_meta( $job_id, '_pdt_convocante_info', true ),
			'location'              => (string) get_post_meta( $job_id, '_pdt_job_location', true ),
			'duration'              => (string) get_post_meta( $job_id, '_pdt_job_duration', true ),
			'vacancies'             => (string) get_post_meta( $job_id, '_pdt_vacancies', true ),
			'modality'              => (string) ( get_post_meta( $job_id, '_pdt_job_modality', true ) ?: 'onsite' ),
			'objective_scope'       => (string) get_post_meta( $job_id, '_pdt_objective_scope', true ),
			'required_profile'      => (string) get_post_meta( $job_id, '_pdt_required_profile', true ),
			'main_functions'        => (string) get_post_meta( $job_id, '_pdt_main_functions', true ),
			'experience_in'         => (string) get_post_meta( $job_id, '_pdt_experience_in', true ),
			'technical_knowledge'   => (string) get_post_meta( $job_id, '_pdt_technical_knowledge', true ),
			'service_conditions'    => (string) get_post_meta( $job_id, '_pdt_service_conditions', true ),
			'documents_to_submit'   => (string) get_post_meta( $job_id, '_pdt_documents_to_submit', true ),
			'custom_warning'        => (string) get_post_meta( $job_id, '_pdt_custom_warning', true ),
			'share_count'           => absint( get_post_meta( $job_id, '_pdt_share_count', true ) ),
			'application_email'     => '' !== $app_email ? $app_email : ( is_email( $app_contact ) ? $app_contact : '' ),
			'application_cc_email'  => (string) get_post_meta( $job_id, '_pdt_application_cc_email', true ),
			'application_phone'     => (string) get_post_meta( $job_id, '_pdt_application_phone', true ),
			'application_subject'   => (string) get_post_meta( $job_id, '_pdt_application_subject', true ),
			'application_contact'   => '' !== $app_email ? $app_email : $app_contact,
			'linkedin_url'          => (string) get_post_meta( $job_id, '_pdt_linkedin_url', true ),
			'salary_min'            => (string) get_post_meta( $job_id, '_pdt_salary_min', true ),
			'salary_max'            => (string) get_post_meta( $job_id, '_pdt_salary_max', true ),
			'salary_currency'       => (string) ( get_post_meta( $job_id, '_pdt_salary_currency', true ) ?: Plugin::instance()->get_option( 'job_default_currency', 'USD' ) ),
			'salary_unit'           => (string) ( get_post_meta( $job_id, '_pdt_salary_unit', true ) ?: 'MONTH' ),
			'expires'               => (string) get_post_meta( $job_id, '_pdt_job_expires', true ),
			'deadline'              => (string) get_post_meta( $job_id, '_pdt_application_deadline', true ),
			'deadline_time'         => (string) get_post_meta( $job_id, '_pdt_application_deadline_time', true ),
			'featured'              => '1' === (string) get_post_meta( $job_id, '_pdt_featured', true ),
		);
	}

	/**
	 * Determines whether a convocatoria is currently open for applications (respecting optional closing time).
	 *
	 * @param \WP_Post $job Job post object.
	 * @return bool
	 */
	public static function is_convocatoria_open( \WP_Post $job ): bool {
		if ( 'publish' !== $job->post_status ) {
			return false;
		}
		$deadline = (string) get_post_meta( $job->ID, '_pdt_application_deadline', true );
		if ( '' !== $deadline ) {
			$dl_time = trim( (string) get_post_meta( $job->ID, '_pdt_application_deadline_time', true ) );
			$time_str = '' !== $dl_time ? $dl_time . ':00' : '23:59:59';
			$ts       = strtotime( $deadline . ' ' . $time_str );
			if ( false !== $ts && current_time( 'timestamp' ) > $ts ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Builds a WP_Query argument array for job search/filtering.
	 *
	 * @param array<string, mixed> $filters Filter parameters.
	 * @return array<string, mixed>
	 */
	public static function build_query_args( array $filters = array() ): array {
		$per_page = max( 1, min( 60, absint( $filters['per_page'] ?? Plugin::instance()->get_option( 'jobs_per_page', 12 ) ) ) );
		$paged    = max( 1, absint( $filters['paged'] ?? 1 ) );

		$status_filter = isset( $filters['status_filter'] ) ? sanitize_key( (string) $filters['status_filter'] ) : 'open';
		$post_statuses = 'all' === $status_filter ? array( 'publish', 'filled' ) : 'publish';

		$args = array(
			'post_type'      => 'pdt_job',
			'post_status'    => $post_statuses,
			'posts_per_page' => $per_page,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( ! empty( $filters['author'] ) ) {
			$args['author'] = absint( $filters['author'] );
		}

		if ( ! empty( $filters['keywords'] ) ) {
			$args['s'] = sanitize_text_field( (string) $filters['keywords'] );
		}

		$meta_query = array( 'relation' => 'AND' );

		if ( ! empty( $filters['location'] ) ) {
			$meta_query[] = array(
				'key'     => '_pdt_job_location',
				'value'   => sanitize_text_field( (string) $filters['location'] ),
				'compare' => 'LIKE',
			);
		}

		if ( ! empty( $filters['modality'] ) && in_array( $filters['modality'], array( 'remote', 'onsite', 'hybrid' ), true ) ) {
			$meta_query[] = array(
				'key'     => '_pdt_job_modality',
				'value'   => sanitize_key( (string) $filters['modality'] ),
				'compare' => '=',
			);
		}

		if ( count( $meta_query ) > 1 ) {
			$args['meta_query'] = $meta_query;
		}

		$tax_query = array( 'relation' => 'AND' );

		if ( ! empty( $filters['category'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'pdt_job_category',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', (array) $filters['category'] ),
			);
		}

		if ( ! empty( $filters['job_type'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'pdt_job_type',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', (array) $filters['job_type'] ),
			);
		}

		if ( ! empty( $filters['tag'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'pdt_job_tag',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', (array) $filters['tag'] ),
			);
		}

		if ( count( $tax_query ) > 1 ) {
			$args['tax_query'] = $tax_query;
		}

		return $args;
	}

	/**
	 * Formats a job's salary range into a human-readable string.
	 *
	 * @param array<string, mixed> $meta Normalized job meta.
	 * @return string
	 */
	public static function format_salary( array $meta ): string {
		$min = trim( (string) ( $meta['salary_min'] ?? '' ) );
		$max = trim( (string) ( $meta['salary_max'] ?? '' ) );

		if ( '' === $min && '' === $max ) {
			return '';
		}

		// Allow free-form text such as "A tratar", "Según evaluación", "S/ 4,500 negociable".
		if ( '' !== $min && ! is_numeric( str_replace( array( ',', ' ' ), '', $min ) ) ) {
			return $min;
		}

		$currency = strtoupper( (string) ( $meta['salary_currency'] ?? 'PEN' ) );
		$unit_lbl = match ( strtoupper( (string) ( $meta['salary_unit'] ?? 'MONTH' ) ) ) {
			'HOUR'  => __( '/hora', 'portal-de-trabajo' ),
			'DAY'   => __( '/día', 'portal-de-trabajo' ),
			'WEEK'  => __( '/semana', 'portal-de-trabajo' ),
			'YEAR'  => __( '/año', 'portal-de-trabajo' ),
			default => __( '/mes', 'portal-de-trabajo' ),
		};

		if ( '' !== $min && '' !== $max && is_numeric( $max ) ) {
			return sprintf(
				'%s %s – %s%s',
				$currency,
				number_format_i18n( (float) str_replace( ',', '', $min ) ),
				number_format_i18n( (float) $max ),
				$unit_lbl
			);
		}

		$single = '' !== $min ? (float) str_replace( ',', '', $min ) : (float) $max;
		return sprintf( '%s %s%s', $currency, number_format_i18n( $single ), $unit_lbl );
	}

	/**
	 * Returns human-readable label for a work modality.
	 *
	 * @param string $modality Modality slug.
	 * @return string
	 */
	public static function get_modality_label( string $modality ): string {
		return match ( $modality ) {
			'remote' => __( 'Remoto', 'portal-de-trabajo' ),
			'hybrid' => __( 'Híbrido', 'portal-de-trabajo' ),
			default  => __( 'Presencial', 'portal-de-trabajo' ),
		};
	}

	/**
	 * Returns company initials fallback (up to 2 uppercase characters).
	 *
	 * @param string $company_name Company name.
	 * @return string
	 */
	public static function get_company_initials( string $company_name ): string {
		$name = trim( $company_name );
		if ( '' === $name ) {
			return 'PT';
		}

		$words = preg_split( '/\s+/', $name ) ?: array( $name );
		if ( count( $words ) >= 2 ) {
			return strtoupper( mb_substr( $words[0], 0, 1 ) . mb_substr( $words[1], 0, 1 ) );
		}

		return strtoupper( mb_substr( $name, 0, 2 ) );
	}
}
