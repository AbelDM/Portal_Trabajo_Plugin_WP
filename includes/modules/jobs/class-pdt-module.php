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
		add_filter( 'template_include', array( $this, 'maybe_load_archive_template' ), 20 );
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
		$settings = Plugin::instance()->get_settings();

		if ( file_exists( PDT_PATH . 'assets/css/pdt-frontend.css' ) ) {
			wp_enqueue_style(
				'pdt-frontend',
				PDT_URL . 'assets/css/pdt-frontend.css',
				array(),
				PDT_VERSION
			);

			$adapt_theme = ! empty( $settings['adapt_theme_colors'] );
			if ( $adapt_theme ) {
				$theme_primary = self::detect_theme_primary_color();
				$saved_brand   = sanitize_hex_color( (string) ( $settings['brand_color'] ?? '#2563EB' ) ) ?: '#2563EB';
				$fallback      = '' !== $theme_primary ? $theme_primary : $saved_brand;
				$inline_css    = sprintf(
					':root { --pdt-primary: var(--ast-global-color-0, var(--global-palette1, var(--e-global-color-primary, var(--wp--preset--color--primary, %1$s)))); --pdt-accent: var(--ast-global-color-1, var(--global-palette2, var(--e-global-color-accent, var(--wp--preset--color--secondary, %1$s)))); }',
					esc_attr( $fallback )
				);
			} else {
				$primary    = sanitize_hex_color( (string) ( $settings['brand_color'] ?? '#4F46E5' ) ) ?: '#4F46E5';
				$accent     = sanitize_hex_color( (string) ( $settings['brand_accent'] ?? '#06B6D4' ) ) ?: '#06B6D4';
				$inline_css = sprintf(
					':root { --pdt-primary: %1$s; --pdt-accent: %2$s; }',
					$primary,
					$accent
				);
			}
			wp_add_inline_style( 'pdt-frontend', $inline_css );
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
		if ( is_post_type_archive( 'pdt_job' ) || is_tax( array( 'pdt_job_category', 'pdt_job_type', 'pdt_job_tag' ) ) ) {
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
		$meta      = self::get_job_meta( $post->ID );
		$image_id  = (int) $meta['convocatoria_image_id'];
		$image_url = $image_id > 0 ? (string) wp_get_attachment_image_url( $image_id, 'medium' ) : '';
		?>
		<div class="pdt-metabox-image-box" style="margin-bottom:18px;padding:16px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;">
			<label style="display:block;margin-bottom:8px;"><strong><?php esc_html_e( 'Imagen o afiche de la convocatoria (visible en la vista individual)', 'portal-de-trabajo' ); ?></strong></label>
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
			<p class="description"><?php esc_html_e( 'Adjunta un banner, afiche o fotografía ilustrativa para la convocatoria. Si se deja vacío, se usará la Imagen destacada si existe.', 'portal-de-trabajo' ); ?></p>
		</div>

		<div class="pdt-metabox-grid">
			<p>
				<label for="pdt_convocatoria_code"><strong><?php esc_html_e( 'Código de convocatoria (opcional)', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_convocatoria_code" name="pdt_convocatoria_code" value="<?php echo esc_attr( $meta['code'] ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Ej. CONV-2026-001', 'portal-de-trabajo' ); ?>" />
			</p>
			<p>
				<label for="pdt_company_name"><strong><?php esc_html_e( 'Área / Dependencia / Unidad', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_company_name" name="pdt_company_name" value="<?php echo esc_attr( $meta['company_name'] ); ?>" class="widefat" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
			</p>
			<p>
				<label for="pdt_company_website"><strong><?php esc_html_e( 'Sitio web de la empresa', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="url" id="pdt_company_website" name="pdt_company_website" value="<?php echo esc_attr( $meta['company_website'] ); ?>" class="widefat" placeholder="https://" />
			</p>
			<p>
				<label for="pdt_job_location"><strong><?php esc_html_e( 'Ubicación', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_job_location" name="pdt_job_location" value="<?php echo esc_attr( $meta['location'] ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'Ej. Lima, Perú / Remoto LATAM', 'portal-de-trabajo' ); ?>" />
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
				<label for="pdt_application_contact"><strong><?php esc_html_e( 'Correo o URL externa de postulación', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" id="pdt_application_contact" name="pdt_application_contact" value="<?php echo esc_attr( $meta['application_contact'] ); ?>" class="widefat" placeholder="talento@empresa.com o https://..." />
			</p>
			<p>
				<label for="pdt_salary_min"><strong><?php esc_html_e( 'Salario mínimo', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="number" step="0.01" id="pdt_salary_min" name="pdt_salary_min" value="<?php echo esc_attr( $meta['salary_min'] ); ?>" class="widefat" />
			</p>
			<p>
				<label for="pdt_salary_max"><strong><?php esc_html_e( 'Salario máximo', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="number" step="0.01" id="pdt_salary_max" name="pdt_salary_max" value="<?php echo esc_attr( $meta['salary_max'] ); ?>" class="widefat" />
			</p>
			<p>
				<label for="pdt_salary_currency"><strong><?php esc_html_e( 'Moneda (ISO)', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="text" maxlength="5" id="pdt_salary_currency" name="pdt_salary_currency" value="<?php echo esc_attr( $meta['salary_currency'] ); ?>" class="widefat" placeholder="USD" />
			</p>
			<p>
				<label for="pdt_salary_unit"><strong><?php esc_html_e( 'Periodo salarial', 'portal-de-trabajo' ); ?></strong></label><br />
				<select id="pdt_salary_unit" name="pdt_salary_unit" class="widefat">
					<option value="MONTH" <?php selected( $meta['salary_unit'], 'MONTH' ); ?>><?php esc_html_e( 'Mensual', 'portal-de-trabajo' ); ?></option>
					<option value="YEAR" <?php selected( $meta['salary_unit'], 'YEAR' ); ?>><?php esc_html_e( 'Anual', 'portal-de-trabajo' ); ?></option>
					<option value="HOUR" <?php selected( $meta['salary_unit'], 'HOUR' ); ?>><?php esc_html_e( 'Por hora', 'portal-de-trabajo' ); ?></option>
					<option value="WEEK" <?php selected( $meta['salary_unit'], 'WEEK' ); ?>><?php esc_html_e( 'Semanal', 'portal-de-trabajo' ); ?></option>
				</select>
			</p>
			<p>
				<label for="pdt_job_expires"><strong><?php esc_html_e( 'Fecha de expiración de la oferta', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="date" id="pdt_job_expires" name="pdt_job_expires" value="<?php echo esc_attr( $meta['expires'] ); ?>" class="widefat" />
			</p>
			<p>
				<label for="pdt_application_deadline"><strong><?php esc_html_e( 'Fecha límite de postulación', 'portal-de-trabajo' ); ?></strong></label><br />
				<input type="date" id="pdt_application_deadline" name="pdt_application_deadline" value="<?php echo esc_attr( $meta['deadline'] ); ?>" class="widefat" />
			</p>
			<p>
				<label>
					<input type="checkbox" name="pdt_featured" value="1" <?php checked( $meta['featured'] ); ?> />
					<strong><?php esc_html_e( 'Marcar como convocatoria Destacada', 'portal-de-trabajo' ); ?></strong>
				</label>
			</p>
		</div>

		<?php $docs = is_array( $meta['documents'] ?? null ) ? $meta['documents'] : array(); ?>
		<div class="pdt-metabox-docs-box" style="margin-top:20px;padding:16px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;">
			<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:10px;">
				<div>
					<strong><?php esc_html_e( 'Documentos adjuntos (TDR, Bases, Anexos, Cronograma, Resultados)', 'portal-de-trabajo' ); ?></strong>
					<p class="description" style="margin:2px 0 0;"><?php esc_html_e( 'Adjunta los archivos PDF/DOC/XLS necesarios para que los interesados puedan descargarlos en el detalle de la convocatoria.', 'portal-de-trabajo' ); ?></p>
				</div>
				<button type="button" class="button button-secondary" data-pdt-add-doc>
					+ <?php esc_html_e( 'Añadir documento', 'portal-de-trabajo' ); ?>
				</button>
			</div>

			<div data-pdt-docs-list>
				<?php
				if ( empty( $docs ) ) {
					$docs = array(
						array(
							'title' => '',
							'url'   => '',
						),
					);
				}
				foreach ( $docs as $idx => $doc ) :
					?>
					<div class="pdt-doc-row" data-pdt-doc-row style="display:grid;grid-template-columns:1fr 1.4fr auto auto;gap:8px;align-items:center;margin-bottom:8px;">
						<input type="text" name="pdt_docs[<?php echo esc_attr( (string) $idx ); ?>][title]" value="<?php echo esc_attr( (string) ( $doc['title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Ej. TDR - Términos de Referencia', 'portal-de-trabajo' ); ?>" />
						<input type="url" name="pdt_docs[<?php echo esc_attr( (string) $idx ); ?>][url]" value="<?php echo esc_attr( (string) ( $doc['url'] ?? '' ) ); ?>" placeholder="https://... (PDF, DOCX, XLS)" data-pdt-doc-url />
						<button type="button" class="button button-secondary" data-pdt-doc-upload><?php esc_html_e( 'Subir / Elegir', 'portal-de-trabajo' ); ?></button>
						<button type="button" class="button button-link-delete" data-pdt-doc-remove><?php esc_html_e( 'Quitar', 'portal-de-trabajo' ); ?></button>
					</div>
				<?php endforeach; ?>
			</div>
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
			'_pdt_convocatoria_image_id' => absint( $_POST['pdt_convocatoria_image_id'] ?? 0 ),
			'_pdt_convocatoria_code'     => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_convocatoria_code'] ?? '' ) ) ),
			'_pdt_company_name'          => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_company_name'] ?? '' ) ) ),
			'_pdt_company_website'     => esc_url_raw( wp_unslash( (string) ( $_POST['pdt_company_website'] ?? '' ) ) ),
			'_pdt_job_location'        => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_job_location'] ?? '' ) ) ),
			'_pdt_job_modality'        => in_array( $_POST['pdt_job_modality'] ?? 'onsite', array( 'onsite', 'remote', 'hybrid' ), true ) ? sanitize_key( wp_unslash( (string) $_POST['pdt_job_modality'] ) ) : 'onsite',
			'_pdt_application_contact' => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_application_contact'] ?? '' ) ) ),
			'_pdt_salary_min'          => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_salary_min'] ?? '' ) ) ),
			'_pdt_salary_max'          => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_salary_max'] ?? '' ) ) ),
			'_pdt_salary_currency'     => strtoupper( sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_salary_currency'] ?? 'USD' ) ) ) ),
			'_pdt_salary_unit'         => in_array( $_POST['pdt_salary_unit'] ?? 'MONTH', array( 'HOUR', 'DAY', 'WEEK', 'MONTH', 'YEAR' ), true ) ? strtoupper( sanitize_key( wp_unslash( (string) $_POST['pdt_salary_unit'] ) ) ) : 'MONTH',
			'_pdt_job_expires'         => sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_job_expires'] ?? '' ) ) ),
			'_pdt_application_deadline'=> sanitize_text_field( wp_unslash( (string) ( $_POST['pdt_application_deadline'] ?? '' ) ) ),
			'_pdt_featured'            => ! empty( $_POST['pdt_featured'] ) ? '1' : '0',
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
		$docs = get_post_meta( $job_id, '_pdt_convocatoria_docs', true );

		return array(
			'convocatoria_image_id' => absint( get_post_meta( $job_id, '_pdt_convocatoria_image_id', true ) ),
			'code'                  => (string) get_post_meta( $job_id, '_pdt_convocatoria_code', true ),
			'documents'             => is_array( $docs ) ? $docs : array(),
			'company_name'          => (string) ( get_post_meta( $job_id, '_pdt_company_name', true ) ?: get_bloginfo( 'name' ) ),
			'company_website'     => (string) get_post_meta( $job_id, '_pdt_company_website', true ),
			'location'            => (string) get_post_meta( $job_id, '_pdt_job_location', true ),
			'modality'            => (string) ( get_post_meta( $job_id, '_pdt_job_modality', true ) ?: 'onsite' ),
			'application_contact' => (string) get_post_meta( $job_id, '_pdt_application_contact', true ),
			'salary_min'          => (string) get_post_meta( $job_id, '_pdt_salary_min', true ),
			'salary_max'          => (string) get_post_meta( $job_id, '_pdt_salary_max', true ),
			'salary_currency'     => (string) ( get_post_meta( $job_id, '_pdt_salary_currency', true ) ?: Plugin::instance()->get_option( 'job_default_currency', 'USD' ) ),
			'salary_unit'         => (string) ( get_post_meta( $job_id, '_pdt_salary_unit', true ) ?: 'MONTH' ),
			'expires'             => (string) get_post_meta( $job_id, '_pdt_job_expires', true ),
			'deadline'            => (string) get_post_meta( $job_id, '_pdt_application_deadline', true ),
			'featured'            => '1' === (string) get_post_meta( $job_id, '_pdt_featured', true ),
		);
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
		$min = (string) ( $meta['salary_min'] ?? '' );
		$max = (string) ( $meta['salary_max'] ?? '' );

		if ( '' === $min && '' === $max ) {
			return '';
		}

		$currency = strtoupper( (string) ( $meta['salary_currency'] ?? 'USD' ) );
		$unit_lbl = match ( strtoupper( (string) ( $meta['salary_unit'] ?? 'MONTH' ) ) ) {
			'HOUR'  => __( '/hora', 'portal-de-trabajo' ),
			'DAY'   => __( '/día', 'portal-de-trabajo' ),
			'WEEK'  => __( '/semana', 'portal-de-trabajo' ),
			'YEAR'  => __( '/año', 'portal-de-trabajo' ),
			default => __( '/mes', 'portal-de-trabajo' ),
		};

		if ( '' !== $min && '' !== $max ) {
			return sprintf(
				'%s %s – %s%s',
				$currency,
				number_format_i18n( (float) $min ),
				number_format_i18n( (float) $max ),
				$unit_lbl
			);
		}

		$single = '' !== $min ? (float) $min : (float) $max;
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
