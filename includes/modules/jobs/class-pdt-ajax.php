<?php
/**
 * Jobs Core AJAX endpoints: filtering, wizard submission/preview, logo upload, and dashboard actions.
 *
 * Enforces nonce validation, capability/ownership checks, MIME/size validation,
 * and optional reCAPTCHA v3 / Cloudflare Turnstile verification.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Jobs;

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Plugin;
use PortalDeTrabajo\Template_Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Class Ajax
 */
final class Ajax {

	/**
	 * Registers AJAX hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'wp_ajax_pdt_filter_jobs', array( self::class, 'filter_jobs' ) );
		add_action( 'wp_ajax_nopriv_pdt_filter_jobs', array( self::class, 'filter_jobs' ) );

		add_action( 'wp_ajax_pdt_increment_share', array( self::class, 'increment_share' ) );
		add_action( 'wp_ajax_nopriv_pdt_increment_share', array( self::class, 'increment_share' ) );

		add_action( 'wp_ajax_pdt_submit_job', array( self::class, 'submit_job' ) );
		add_action( 'wp_ajax_pdt_upload_logo', array( self::class, 'upload_logo' ) );
		add_action( 'wp_ajax_pdt_dashboard_job_action', array( self::class, 'dashboard_action' ) );
	}

	/**
	 * AJAX handler for searching, filtering, and paginating jobs.
	 *
	 * @return void
	 */
	public static function filter_jobs(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		$filters = array(
			'keywords'      => isset( $_POST['keywords'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['keywords'] ) ) : '',
			'location'      => isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['location'] ) ) : '',
			'modality'      => isset( $_POST['modality'] ) ? sanitize_key( wp_unslash( (string) $_POST['modality'] ) ) : '',
			'category'      => isset( $_POST['category'] ) ? sanitize_title( wp_unslash( (string) $_POST['category'] ) ) : '',
			'job_type'      => isset( $_POST['job_type'] ) ? sanitize_title( wp_unslash( (string) $_POST['job_type'] ) ) : '',
			'status_filter' => isset( $_POST['status_filter'] ) && 'all' === $_POST['status_filter'] ? 'all' : 'open',
			'author'        => isset( $_POST['author'] ) ? absint( $_POST['author'] ) : 0,
			'per_page'      => isset( $_POST['per_page'] ) ? absint( $_POST['per_page'] ) : (int) Plugin::instance()->get_option( 'jobs_per_page', 12 ),
			'paged'         => isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1,
		);

		$view  = isset( $_POST['view'] ) && in_array( $_POST['view'], array( 'list', 'grid' ), true ) ? sanitize_key( wp_unslash( (string) $_POST['view'] ) ) : 'list';
		$query = new \WP_Query( Module::build_query_args( $filters ) );

		ob_start();
		if ( ! empty( $query->posts ) ) {
			$ids = array();
			foreach ( $query->posts as $job_post ) {
				if ( ! $job_post instanceof \WP_Post ) {
					continue;
				}
				$ids[] = $job_post->ID;
				Template_Loader::get_template(
					'jobs/job-card.php',
					array(
						'job'  => $job_post,
						'meta' => Module::get_job_meta( $job_post->ID ),
						'view' => $view,
					)
				);
			}
			Analytics::record_impressions( $ids );
		} else {
			?>
			<div class="pdt-empty-state">
				<?php echo wp_kses( Icons::get_illustration( 'no-jobs' ), Icons::get_allowed_svg_html() ); ?>
				<h3><?php esc_html_e( 'No encontramos ofertas con esos filtros', 'portal-de-trabajo' ); ?></h3>
				<p><?php esc_html_e( 'Prueba ajustando las palabras clave, modalidad o categoría, o crea una alerta para avisarte cuando haya nuevas vacantes.', 'portal-de-trabajo' ); ?></p>
				<button type="button" class="pdt-btn pdt-btn--secondary pdt-reset-filters-btn">
					<?php esc_html_e( 'Limpiar filtros', 'portal-de-trabajo' ); ?>
				</button>
			</div>
			<?php
		}
		$html = (string) ob_get_clean();

		$rss_url = add_query_arg(
			array_filter(
				array(
					'feed'     => 'pdt_jobs',
					'q'        => $filters['keywords'],
					'modality' => $filters['modality'],
					'category' => $filters['category'],
				)
			),
			home_url( '/' )
		);

		wp_send_json_success(
			array(
				'html'       => $html,
				'found'      => (int) $query->found_posts,
				'max_pages'  => (int) $query->max_num_pages,
				'paged'      => $filters['paged'],
				'rss_url'    => esc_url_raw( $rss_url ),
				'pagination' => self::render_pagination_html( $filters['paged'], (int) $query->max_num_pages ),
			)
		);
	}

	/**
	 * AJAX handler for incrementing the share counter on a convocatoria.
	 *
	 * @return void
	 */
	public static function increment_share(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		$job_id = isset( $_POST['job_id'] ) ? absint( $_POST['job_id'] ) : 0;
		$post   = get_post( $job_id );
		if ( ! $post instanceof \WP_Post || 'pdt_job' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Convocatoria no encontrada.', 'portal-de-trabajo' ) ), 404 );
		}

		$count = absint( get_post_meta( $job_id, '_pdt_share_count', true ) ) + 1;
		update_post_meta( $job_id, '_pdt_share_count', $count );

		wp_send_json_success( array( 'count' => $count ) );
	}

	/**
	 * AJAX handler for secure company logo uploads (validates MIME type and max MB size).
	 *
	 * @return void
	 */
	public static function upload_logo(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() || ( ! current_user_can( 'edit_others_posts' ) && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Solo el equipo administrador de la web puede gestionar imágenes de convocatorias.', 'portal-de-trabajo' ) ), 403 );
		}

		if ( empty( $_FILES['logo'] ) || ! is_array( $_FILES['logo'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No se recibió ningún archivo.', 'portal-de-trabajo' ) ), 400 );
		}

		$file      = $_FILES['logo']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$max_mb    = max( 1, (int) Plugin::instance()->get_option( 'job_logo_max_size_mb', 2 ) );
		$max_bytes = $max_mb * 1024 * 1024;

		if ( (int) ( $file['size'] ?? 0 ) > $max_bytes ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: %d: Max file size in MB. */
						__( 'El logotipo supera el tamaño máximo permitido (%d MB).', 'portal-de-trabajo' ),
						$max_mb
					),
				),
				400
			);
		}

		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
		);

		$filetype = wp_check_filetype_and_ext(
			(string) ( $file['tmp_name'] ?? '' ),
			sanitize_file_name( (string) ( $file['name'] ?? '' ) ),
			$allowed_mimes
		);

		if ( empty( $filetype['type'] ) || ! in_array( $filetype['type'], $allowed_mimes, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Formato no permitido. Usa PNG, JPG o WebP (se recomienda formato cuadrado).', 'portal-de-trabajo' ) ), 400 );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_upload(
			'logo',
			0,
			array(),
			array(
				'test_form' => false,
				'mimes'     => $allowed_mimes,
			)
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'attachment_id' => (int) $attachment_id,
				'url'           => esc_url_raw( (string) wp_get_attachment_image_url( (int) $attachment_id, 'thumbnail' ) ),
			)
		);
	}

	/**
	 * AJAX handler for submitting, saving draft, or previewing a job in the wizard.
	 *
	 * @return void
	 */
	public static function submit_job(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() || ( ! current_user_can( 'edit_others_posts' ) && ! current_user_can( 'manage_options' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Solo el equipo administrador de la web puede publicar convocatorias.', 'portal-de-trabajo' ) ), 403 );
		}

		$user_id = get_current_user_id();
		$mode    = isset( $_POST['submit_mode'] ) ? sanitize_key( wp_unslash( (string) $_POST['submit_mode'] ) ) : 'publish';
		if ( ! in_array( $mode, array( 'draft', 'preview', 'publish' ), true ) ) {
			$mode = 'publish';
		}

		// Optional anti-spam check when publishing.
		if ( 'publish' === $mode && ! self::verify_captcha( isset( $_POST['captcha_token'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['captcha_token'] ) ) : '' ) ) {
			wp_send_json_error( array( 'message' => __( 'La verificación anti-spam falló. Por favor inténtalo nuevamente.', 'portal-de-trabajo' ) ), 403 );
		}

		$title       = sanitize_text_field( wp_unslash( (string) ( $_POST['job_title'] ?? '' ) ) );
		$description = wp_kses_post( wp_unslash( (string) ( $_POST['job_description'] ?? '' ) ) );
		$company     = sanitize_text_field( wp_unslash( (string) ( $_POST['company_name'] ?? '' ) ) );

		if ( '' === $title ) {
			wp_send_json_error( array( 'message' => __( 'El título de la oferta es obligatorio.', 'portal-de-trabajo' ) ), 400 );
		}

		if ( 'publish' === $mode && ( '' === wp_strip_all_tags( $description ) || '' === $company ) ) {
			wp_send_json_error( array( 'message' => __( 'Completa el nombre de la empresa y la descripción antes de publicar.', 'portal-de-trabajo' ) ), 400 );
		}

		$job_id = isset( $_POST['job_id'] ) ? absint( $_POST['job_id'] ) : 0;

		// Validate ownership when updating an existing job.
		if ( $job_id > 0 ) {
			$existing = get_post( $job_id );
			if (
				! $existing instanceof \WP_Post
				|| 'pdt_job' !== $existing->post_type
				|| ( (int) $existing->post_author !== $user_id && ! current_user_can( 'edit_others_posts' ) )
			) {
				wp_send_json_error( array( 'message' => __( 'No tienes permiso para editar esta oferta.', 'portal-de-trabajo' ) ), 403 );
			}
		}

		// Validate logo attachment ownership before reusing an existing attachment ID.
		$logo_id = isset( $_POST['logo_id'] ) ? absint( $_POST['logo_id'] ) : 0;
		if ( $logo_id > 0 ) {
			$attachment = get_post( $logo_id );
			if (
				! $attachment instanceof \WP_Post
				|| 'attachment' !== $attachment->post_type
				|| ( (int) $attachment->post_author !== $user_id && ! current_user_can( 'manage_options' ) )
			) {
				$logo_id = 0;
			}
		}

		$settings = Plugin::instance()->get_settings();
		$status   = match ( $mode ) {
			'draft'   => 'draft',
			'preview' => 'preview',
			default   => ! empty( $settings['job_moderation_required'] ) && ! current_user_can( 'manage_options' ) ? 'pending' : 'publish',
		};

		$post_arr = array(
			'ID'           => $job_id,
			'post_type'    => 'pdt_job',
			'post_title'   => $title,
			'post_content' => $description,
			'post_status'  => $status,
			'post_author'  => $job_id > 0 ? (int) get_post_field( 'post_author', $job_id ) : $user_id,
		);

		$saved_id = $job_id > 0 ? wp_update_post( $post_arr, true ) : wp_insert_post( $post_arr, true );
		if ( is_wp_error( $saved_id ) ) {
			wp_send_json_error( array( 'message' => $saved_id->get_error_message() ), 500 );
		}

		$saved_id      = (int) $saved_id;
		$duration_days = max( 1, (int) ( $settings['job_duration_days'] ?? 30 ) );
		$expires_date  = gmdate( 'Y-m-d', strtotime( '+' . $duration_days . ' days' ) );

		$meta_map = array(
			'_pdt_company_name'        => $company,
			'_pdt_company_website'     => esc_url_raw( wp_unslash( (string) ( $_POST['company_website'] ?? '' ) ) ),
			'_pdt_job_location'        => sanitize_text_field( wp_unslash( (string) ( $_POST['job_location'] ?? '' ) ) ),
			'_pdt_job_modality'        => in_array( $_POST['job_modality'] ?? 'remote', array( 'remote', 'onsite', 'hybrid' ), true ) ? sanitize_key( wp_unslash( (string) $_POST['job_modality'] ) ) : 'remote',
			'_pdt_application_contact' => sanitize_text_field( wp_unslash( (string) ( $_POST['application_contact'] ?? '' ) ) ),
			'_pdt_salary_min'          => sanitize_text_field( wp_unslash( (string) ( $_POST['salary_min'] ?? '' ) ) ),
			'_pdt_salary_max'          => sanitize_text_field( wp_unslash( (string) ( $_POST['salary_max'] ?? '' ) ) ),
			'_pdt_salary_currency'     => strtoupper( sanitize_text_field( wp_unslash( (string) ( $_POST['salary_currency'] ?? 'USD' ) ) ) ),
			'_pdt_salary_unit'         => in_array( $_POST['salary_unit'] ?? 'MONTH', array( 'HOUR', 'DAY', 'WEEK', 'MONTH', 'YEAR' ), true ) ? strtoupper( sanitize_key( wp_unslash( (string) $_POST['salary_unit'] ) ) ) : 'MONTH',
			'_pdt_application_deadline'=> sanitize_text_field( wp_unslash( (string) ( $_POST['application_deadline'] ?? '' ) ) ),
		);

		foreach ( $meta_map as $key => $val ) {
			update_post_meta( $saved_id, $key, $val );
		}

		if ( '' === (string) get_post_meta( $saved_id, '_pdt_job_expires', true ) ) {
			update_post_meta( $saved_id, '_pdt_job_expires', $expires_date );
		}
		if ( '' === (string) get_post_meta( $saved_id, '_pdt_featured', true ) ) {
			update_post_meta( $saved_id, '_pdt_featured', '0' );
		}

		if ( $logo_id > 0 ) {
			set_post_thumbnail( $saved_id, $logo_id );
		}

		if ( ! empty( $_POST['job_category'] ) ) {
			wp_set_object_terms( $saved_id, array( absint( $_POST['job_category'] ) ), 'pdt_job_category' );
		}
		if ( ! empty( $_POST['job_type'] ) ) {
			wp_set_object_terms( $saved_id, array( absint( $_POST['job_type'] ) ), 'pdt_job_type' );
		}
		if ( isset( $_POST['job_tags'] ) ) {
			$tags = array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( (string) $_POST['job_tags'] ) ) ) ) );
			wp_set_object_terms( $saved_id, $tags, 'pdt_job_tag' );
		}

		$response = array(
			'job_id' => $saved_id,
			'status' => $status,
			'url'    => get_permalink( $saved_id ),
		);

		if ( 'preview' === $mode ) {
			$post                    = get_post( $saved_id );
			$response['preview_html'] = Template_Loader::get_template_html(
				'jobs/job-card.php',
				array(
					'job'        => $post,
					'meta'       => Module::get_job_meta( $saved_id ),
					'view'       => 'list',
					'is_preview' => true,
				)
			);
		} elseif ( 'draft' === $mode ) {
			$response['message'] = __( 'Borrador guardado correctamente.', 'portal-de-trabajo' );
		} else {
			$response['message'] = 'pending' === $status
				? __( '¡Oferta enviada! Quedó pendiente de aprobación por el administrador.', 'portal-de-trabajo' )
				: __( '¡Oferta publicada con éxito!', 'portal-de-trabajo' );
		}

		wp_send_json_success( $response );
	}

	/**
	 * AJAX handler for Employer Dashboard quick actions: renew, duplicate, toggle_filled, delete.
	 *
	 * @return void
	 */
	public static function dashboard_action(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Sesión expirada.', 'portal-de-trabajo' ) ), 401 );
		}

		$job_id = isset( $_POST['job_id'] ) ? absint( $_POST['job_id'] ) : 0;
		$action = isset( $_POST['job_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['job_action'] ) ) : '';
		$post   = get_post( $job_id );

		if (
			! $post instanceof \WP_Post
			|| 'pdt_job' !== $post->post_type
			|| ( (int) $post->post_author !== get_current_user_id() && ! current_user_can( 'edit_others_posts' ) )
		) {
			wp_send_json_error( array( 'message' => __( 'No tienes permiso para realizar esta acción.', 'portal-de-trabajo' ) ), 403 );
		}

		switch ( $action ) {
			case 'renew':
				$duration     = max( 1, (int) Plugin::instance()->get_option( 'job_duration_days', 30 ) );
				$new_expires  = gmdate( 'Y-m-d', strtotime( '+' . $duration . ' days' ) );
				$needs_review = ! empty( Plugin::instance()->get_option( 'job_moderation_required', false ) ) && ! current_user_can( 'manage_options' );
				$new_status   = $needs_review ? 'pending' : 'publish';

				wp_update_post(
					array(
						'ID'          => $job_id,
						'post_status' => $new_status,
						'post_date'   => current_time( 'mysql' ),
					)
				);
				update_post_meta( $job_id, '_pdt_job_expires', $new_expires );

				wp_send_json_success(
					array(
						'message'    => __( 'Oferta renovada correctamente.', 'portal-de-trabajo' ),
						'new_status' => $new_status,
						'expires'    => $new_expires,
					)
				);

			case 'toggle_filled':
				$new_status = 'filled' === $post->post_status ? 'publish' : 'filled';
				wp_update_post(
					array(
						'ID'          => $job_id,
						'post_status' => $new_status,
					)
				);

				wp_send_json_success(
					array(
						'message'    => 'filled' === $new_status
							? __( 'Oferta marcada como cubierta.', 'portal-de-trabajo' )
							: __( 'Oferta reabierta y activa nuevamente.', 'portal-de-trabajo' ),
						'new_status' => $new_status,
					)
				);

			case 'duplicate':
				$new_id = wp_insert_post(
					array(
						'post_type'    => 'pdt_job',
						'post_title'   => $post->post_title . ' ' . __( '(Copia)', 'portal-de-trabajo' ),
						'post_content' => $post->post_content,
						'post_status'  => 'draft',
						'post_author'  => get_current_user_id(),
					),
					true
				);

				if ( is_wp_error( $new_id ) ) {
					wp_send_json_error( array( 'message' => $new_id->get_error_message() ), 500 );
				}

				// Copy metadata and taxonomies.
				$meta_keys = array(
					'_pdt_company_name',
					'_pdt_company_website',
					'_pdt_job_location',
					'_pdt_job_modality',
					'_pdt_application_contact',
					'_pdt_salary_min',
					'_pdt_salary_max',
					'_pdt_salary_currency',
					'_pdt_salary_unit',
				);
				foreach ( $meta_keys as $key ) {
					update_post_meta( (int) $new_id, $key, get_post_meta( $job_id, $key, true ) );
				}
				update_post_meta( (int) $new_id, '_pdt_featured', '0' );

				$thumb_id = get_post_thumbnail_id( $job_id );
				if ( $thumb_id ) {
					set_post_thumbnail( (int) $new_id, (int) $thumb_id );
				}

				foreach ( array( 'pdt_job_category', 'pdt_job_type', 'pdt_job_tag' ) as $tax ) {
					$terms = wp_get_object_terms( $job_id, $tax, array( 'fields' => 'ids' ) );
					if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
						wp_set_object_terms( (int) $new_id, $terms, $tax );
					}
				}

				wp_send_json_success(
					array(
						'message' => __( 'Oferta duplicada como borrador.', 'portal-de-trabajo' ),
						'new_id'  => (int) $new_id,
					)
				);

			case 'delete':
				wp_trash_post( $job_id );
				wp_send_json_success(
					array(
						'message' => __( 'Oferta eliminada correctamente.', 'portal-de-trabajo' ),
					)
				);

			default:
				wp_send_json_error( array( 'message' => __( 'Acción no reconocida.', 'portal-de-trabajo' ) ), 400 );
		}
	}

	/**
	 * Verifies optional Google reCAPTCHA v3 or Cloudflare Turnstile token.
	 *
	 * @param string $token Client-side token.
	 * @return bool
	 */
	private static function verify_captcha( string $token ): bool {
		$provider = (string) Plugin::instance()->get_option( 'captcha_provider', 'none' );
		$secret   = (string) Plugin::instance()->get_option( 'captcha_secret_key', '' );

		if ( 'none' === $provider || '' === $secret ) {
			return true;
		}

		if ( '' === $token ) {
			return false;
		}

		$endpoint = 'turnstile' === $provider
			? 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
			: 'https://www.google.com/recaptcha/api/siteverify';

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 8,
				'body'    => array(
					'secret'   => $secret,
					'response' => $token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['success'] ) ) {
			return false;
		}

		if ( 'recaptcha_v3' === $provider && isset( $body['score'] ) && (float) $body['score'] < 0.4 ) {
			return false;
		}

		return true;
	}

	/**
	 * Renders numbered pagination HTML for AJAX job listings.
	 *
	 * @param int $current   Current page.
	 * @param int $max_pages Total pages.
	 * @return string
	 */
	public static function render_pagination_html( int $current, int $max_pages ): string {
		if ( $max_pages <= 1 ) {
			return '';
		}

		ob_start();
		?>
		<nav class="pdt-pagination" aria-label="<?php esc_attr_e( 'Paginación de ofertas', 'portal-de-trabajo' ); ?>">
			<button type="button" class="pdt-page-btn" data-page="<?php echo esc_attr( (string) max( 1, $current - 1 ) ); ?>" <?php disabled( $current <= 1 ); ?>>
				<?php Icons::render( 'chevron-left', array( 'size' => 16 ) ); ?>
				<span><?php esc_html_e( 'Anterior', 'portal-de-trabajo' ); ?></span>
			</button>

			<div class="pdt-page-numbers">
				<?php for ( $i = 1; $i <= $max_pages; $i++ ) : ?>
					<?php if ( 1 === $i || $max_pages === $i || abs( $i - $current ) <= 2 ) : ?>
						<button
							type="button"
							class="pdt-page-num <?php echo $i === $current ? 'is-active' : ''; ?>"
							data-page="<?php echo esc_attr( (string) $i ); ?>"
							<?php echo $i === $current ? 'aria-current="page"' : ''; ?>
						>
							<?php echo esc_html( (string) $i ); ?>
						</button>
					<?php elseif ( abs( $i - $current ) === 3 ) : ?>
						<span class="pdt-page-ellipsis">&hellip;</span>
					<?php endif; ?>
				<?php endfor; ?>
			</div>

			<button type="button" class="pdt-page-btn" data-page="<?php echo esc_attr( (string) min( $max_pages, $current + 1 ) ); ?>" <?php disabled( $current >= $max_pages ); ?>>
				<span><?php esc_html_e( 'Siguiente', 'portal-de-trabajo' ); ?></span>
				<?php Icons::render( 'chevron-right', array( 'size' => 16 ) ); ?>
			</button>
		</nav>
		<?php
		return (string) ob_get_clean();
	}
}
