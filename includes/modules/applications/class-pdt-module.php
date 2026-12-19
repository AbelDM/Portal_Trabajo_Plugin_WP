<?php
/**
 * Internal Applications Module.
 *
 * Handles frontend modal/inline application submissions, protected CV uploads & downloads,
 * HTML email notifications, star ratings, private notes, pipeline statuses, and CSV export.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Applications;

use PortalDeTrabajo\Installer;
use PortalDeTrabajo\Modules\Jobs\Analytics;
use PortalDeTrabajo\Modules\Jobs\Module as Jobs_Module;
use PortalDeTrabajo\Plugin;
use PortalDeTrabajo\Post_Types;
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
		if ( is_admin() ) {
			Form_Editor::init();
		}

		add_action( 'pdt_single_job_application_section', array( $this, 'render_single_job_application_ui' ), 10, 2 );
		add_shortcode( 'pdt_job_applications', array( $this, 'render_employer_applications_shortcode' ) );

		// AJAX endpoints.
		add_action( 'wp_ajax_pdt_submit_application', array( $this, 'ajax_submit_application' ) );
		add_action( 'wp_ajax_nopriv_pdt_submit_application', array( $this, 'ajax_submit_application' ) );
		add_action( 'wp_ajax_pdt_update_application', array( $this, 'ajax_update_application' ) );
		add_action( 'wp_ajax_pdt_download_cv', array( $this, 'handle_secure_cv_download' ) );
		add_action( 'admin_post_pdt_export_applications_csv', array( $this, 'handle_csv_export' ) );

		// Admin list table, dashboard & metabox.
		add_action( 'admin_menu', array( $this, 'register_applications_dashboard_menu' ), 32 );
		add_filter( 'manage_pdt_application_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_pdt_application_posts_custom_column', array( $this, 'admin_column_content' ), 10, 2 );
		add_action( 'manage_posts_extra_tablenav', array( $this, 'render_admin_csv_button' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_metaboxes' ) );
		add_action( 'save_post_pdt_application', array( $this, 'save_metabox' ) );
	}

	/**
	 * Renders the internal application trigger & modal on single job pages.
	 *
	 * @param \WP_Post             $job  Job post object.
	 * @param array<string, mixed> $meta Job metadata.
	 * @return void
	 */
	public function render_single_job_application_ui( \WP_Post $job, array $meta ): void {
		if ( 'filled' === $job->post_status ) {
			return;
		}

		/**
		 * Filters whether a job currently accepts applications (used by Deadline module).
		 *
		 * @param bool     $can_apply Default true.
		 * @param \WP_Post $job       Job post object.
		 */
		$can_apply = (bool) apply_filters( 'pdt_can_apply_to_job', true, $job );
		if ( ! $can_apply ) {
			echo '<div class="pdt-alert pdt-alert--danger">' . esc_html__( 'El plazo de postulación para esta oferta ha finalizado.', 'portal-de-trabajo' ) . '</div>';
			return;
		}

		$settings = Plugin::instance()->get_settings();
		if ( ! empty( $settings['app_require_login'] ) && ! is_user_logged_in() ) {
			printf(
				'<div class="pdt-auth-notice"><p>%s</p><a class="pdt-btn pdt-btn--primary" href="%s">%s</a></div>',
				esc_html__( 'Inicia sesión para postular a esta oferta.', 'portal-de-trabajo' ),
				esc_url( wp_login_url( (string) get_permalink( $job ) ) ),
				esc_html__( 'Iniciar sesión para postular', 'portal-de-trabajo' )
			);
			return;
		}

		$saved_resumes = array();
		if ( is_user_logged_in() && ! empty( $settings['app_allow_saved_resume'] ) ) {
			$saved_resumes = get_posts(
				array(
					'post_type'      => 'pdt_resume',
					'author'         => get_current_user_id(),
					'post_status'    => array( 'publish', 'hidden', 'pending' ),
					'posts_per_page' => 20,
				)
			);
		}

		Template_Loader::get_template(
			'applications/application-form.php',
			array(
				'job'           => $job,
				'meta'          => $meta,
				'fields'        => Form_Editor::get_fields(),
				'saved_resumes' => $saved_resumes,
				'settings'      => $settings,
			)
		);
	}

	/**
	 * Shortcode [pdt_job_applications] for employers to review, rate, annotate, and export applications.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_employer_applications_shortcode( array|string $atts = array() ): string {
		if ( ! is_user_logged_in() ) {
			return sprintf(
				'<div class="pdt-wrap pdt-auth-notice"><p>%s</p><a class="pdt-btn pdt-btn--primary" href="%s">%s</a></div>',
				esc_html__( 'Inicia sesión para gestionar las postulaciones recibidas.', 'portal-de-trabajo' ),
				esc_url( wp_login_url( (string) get_permalink() ) ),
				esc_html__( 'Iniciar sesión', 'portal-de-trabajo' )
			);
		}

		$atts = shortcode_atts(
			array(
				'job_id' => 0,
			),
			is_array( $atts ) ? $atts : array(),
			'pdt_job_applications'
		);

		$user_id = get_current_user_id();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Filter verified against owned job IDs below.
		$requested_job = isset( $_GET['job_id'] ) ? absint( $_GET['job_id'] ) : absint( $atts['job_id'] );

		$employer_jobs = get_posts(
			array(
				'post_type'      => 'pdt_job',
				'author'         => current_user_can( 'manage_options' ) ? '' : $user_id,
				'post_status'    => array( 'publish', 'filled', 'expired', 'pending', 'draft' ),
				'posts_per_page' => 100,
			)
		);

		$owned_ids = array_map( static fn( \WP_Post $p ): int => $p->ID, $employer_jobs );
		$parent_in = ( $requested_job > 0 && in_array( $requested_job, $owned_ids, true ) )
			? array( $requested_job )
			: $owned_ids;

		$applications = array();
		if ( ! empty( $parent_in ) ) {
			$applications = get_posts(
				array(
					'post_type'       => 'pdt_application',
					'post_status'     => array( 'pdt_new', 'pdt_interviewed', 'pdt_offer', 'pdt_hired', 'pdt_archived', 'publish' ),
					'post_parent__in' => $parent_in,
					'posts_per_page'  => 100,
					'orderby'         => 'date',
					'order'           => 'DESC',
				)
			);
		}

		$export_url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'pdt_export_applications_csv',
					'job_id' => $requested_job,
				),
				admin_url( 'admin-post.php' )
			),
			'pdt_export_csv'
		);

		return Template_Loader::get_template_html(
			'applications/employer-applications.php',
			array(
				'applications'  => $applications,
				'employer_jobs' => $employer_jobs,
				'selected_job'  => $requested_job,
				'statuses'      => Post_Types::get_application_statuses(),
				'export_url'    => $export_url,
			)
		);
	}

	/**
	 * AJAX handler for submitting a job application with protected CV upload or saved resume.
	 *
	 * @return void
	 */
	public function ajax_submit_application(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		$settings = Plugin::instance()->get_settings();
		if ( ! empty( $settings['app_require_login'] ) && ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Debes iniciar sesión para postular.', 'portal-de-trabajo' ) ), 401 );
		}

		$job_id = isset( $_POST['job_id'] ) ? absint( $_POST['job_id'] ) : 0;
		$job    = get_post( $job_id );

		if ( ! $job instanceof \WP_Post || 'pdt_job' !== $job->post_type || 'publish' !== $job->post_status ) {
			wp_send_json_error( array( 'message' => __( 'La oferta no está disponible para postulaciones.', 'portal-de-trabajo' ) ), 404 );
		}

		if ( ! (bool) apply_filters( 'pdt_can_apply_to_job', true, $job ) ) {
			wp_send_json_error( array( 'message' => __( 'El plazo de postulación para esta oferta ya cerró.', 'portal-de-trabajo' ) ), 403 );
		}

		$fields       = Form_Editor::get_fields();
		$custom_data  = array();
		$name         = '';
		$email        = '';
		$cover_letter = '';

		foreach ( $fields as $field ) {
			$key      = (string) $field['key'];
			$type     = (string) $field['type'];
			$required = ! empty( $field['required'] );
			$raw_val  = isset( $_POST[ 'pdt_field_' . $key ] ) ? wp_unslash( (string) $_POST[ 'pdt_field_' . $key ] ) : '';

			$val = match ( $type ) {
				'email'    => sanitize_email( $raw_val ),
				'url'      => esc_url_raw( $raw_val ),
				'textarea' => sanitize_textarea_field( $raw_val ),
				default    => sanitize_text_field( $raw_val ),
			};

			if ( $required && '' === $val ) {
				wp_send_json_error(
					array(
						'message' => sprintf(
							/* translators: %s: Field label. */
							__( 'El campo "%s" es obligatorio.', 'portal-de-trabajo' ),
							$field['label']
						),
					),
					400
				);
			}

			if ( 'email' === $type && '' !== $val && ! is_email( $val ) ) {
				wp_send_json_error( array( 'message' => __( 'Ingresa un correo electrónico válido.', 'portal-de-trabajo' ) ), 400 );
			}

			$custom_data[ $key ] = array(
				'label' => (string) $field['label'],
				'value' => $val,
			);

			if ( 'candidate_name' === $key ) {
				$name = $val;
			} elseif ( 'candidate_email' === $key ) {
				$email = $val;
			} elseif ( 'cover_letter' === $key ) {
				$cover_letter = $val;
			}
		}

		// Handle optional saved resume selection (verify ownership).
		$resume_id = isset( $_POST['saved_resume_id'] ) ? absint( $_POST['saved_resume_id'] ) : 0;
		if ( $resume_id > 0 ) {
			$resume = get_post( $resume_id );
			if ( ! $resume instanceof \WP_Post || 'pdt_resume' !== $resume->post_type || (int) $resume->post_author !== get_current_user_id() ) {
				$resume_id = 0;
			}
		}

		// Handle optional external CV link (Google Drive, Dropbox, OneDrive, etc.).
		$cv_link_raw = isset( $_POST['application_cv_link'] ) ? trim( wp_unslash( (string) $_POST['application_cv_link'] ) ) : '';
		$cv_link     = '' !== $cv_link_raw ? esc_url_raw( $cv_link_raw, array( 'http', 'https' ) ) : '';
		if ( '' !== $cv_link_raw && '' === $cv_link ) {
			wp_send_json_error( array( 'message' => __( 'Ingresa un enlace válido para tu CV (debe comenzar con http:// o https://).', 'portal-de-trabajo' ) ), 400 );
		}

		// Handle protected CV file upload.
		$cv_file_name = '';
		$cv_orig_name = '';
		if ( ! empty( $_FILES['application_cv']['name'] ) && is_array( $_FILES['application_cv'] ) ) {
			$upload_result = self::store_protected_cv( $_FILES['application_cv'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( is_wp_error( $upload_result ) ) {
				wp_send_json_error( array( 'message' => $upload_result->get_error_message() ), 400 );
			}
			$cv_file_name = $upload_result['stored_name'];
			$cv_orig_name = $upload_result['original_name'];
		}

		$app_id = wp_insert_post(
			array(
				'post_type'    => 'pdt_application',
				'post_title'   => '' !== $name ? $name : $email,
				'post_content' => $cover_letter,
				'post_status'  => 'pdt_new',
				'post_parent'  => $job_id,
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $app_id ) ) {
			wp_send_json_error( array( 'message' => $app_id->get_error_message() ), 500 );
		}

		$app_id = (int) $app_id;
		update_post_meta( $app_id, '_pdt_candidate_email', $email );
		update_post_meta( $app_id, '_pdt_application_fields', $custom_data );
		update_post_meta( $app_id, '_pdt_rating', 0 );
		update_post_meta( $app_id, '_pdt_private_notes', '' );

		if ( $resume_id > 0 ) {
			update_post_meta( $app_id, '_pdt_resume_id', $resume_id );
		}
		if ( '' !== $cv_link ) {
			update_post_meta( $app_id, '_pdt_cv_link', $cv_link );
		}
		if ( '' !== $cv_file_name ) {
			update_post_meta( $app_id, '_pdt_cv_file', $cv_file_name );
			update_post_meta( $app_id, '_pdt_cv_original_name', $cv_orig_name );

			// Sync submitted applicant CV into the Resume Manager (Gestor de Currículums) automatically.
			if ( 0 === $resume_id && Plugin::instance()->is_module_enabled( 'resumes' ) ) {
				$synced_resume_id = wp_insert_post(
					array(
						'post_type'    => 'pdt_resume',
						'post_title'   => '' !== $name ? $name : $email,
						'post_content' => $cover_letter,
						'post_status'  => 'hidden',
						'post_author'  => get_current_user_id(),
					),
					true
				);
				if ( ! is_wp_error( $synced_resume_id ) ) {
					$synced_resume_id = (int) $synced_resume_id;
					update_post_meta( $synced_resume_id, '_pdt_candidate_title', sprintf( __( 'Postulante a: %s', 'portal-de-trabajo' ), get_the_title( $job ) ) );
					update_post_meta( $synced_resume_id, '_pdt_candidate_email', $email );
					update_post_meta( $synced_resume_id, '_pdt_resume_cv_file', $cv_file_name );
					update_post_meta( $synced_resume_id, '_pdt_resume_cv_orig_name', $cv_orig_name );
					update_post_meta( $synced_resume_id, '_pdt_resume_privacy', 'employers' );
					update_post_meta( $app_id, '_pdt_resume_id', $synced_resume_id );
				}
			}
		}

		Analytics::record_event( $job_id, 'apply_click' );
		$this->send_application_emails( $app_id, $job, $name, $email, $cover_letter );

		wp_send_json_success(
			array(
				'application_id' => $app_id,
				'message'        => __( '¡Tu postulación fue enviada con éxito! Revisa tu correo para la confirmación.', 'portal-de-trabajo' ),
			)
		);
	}

	/**
	 * AJAX handler for employer/admin quick updates (status, star rating, private notes).
	 *
	 * @return void
	 */
	public function ajax_update_application(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Sesión expirada.', 'portal-de-trabajo' ) ), 401 );
		}

		$app_id = isset( $_POST['app_id'] ) ? absint( $_POST['app_id'] ) : 0;
		$app    = get_post( $app_id );
		if ( ! $app instanceof \WP_Post || 'pdt_application' !== $app->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Postulación no encontrada.', 'portal-de-trabajo' ) ), 404 );
		}

		$job = get_post( $app->post_parent );
		if ( ! current_user_can( 'manage_options' ) && ( ! $job instanceof \WP_Post || (int) $job->post_author !== get_current_user_id() ) ) {
			wp_send_json_error( array( 'message' => __( 'No tienes permiso para modificar esta postulación.', 'portal-de-trabajo' ) ), 403 );
		}

		$valid_statuses = array_keys( Post_Types::get_application_statuses() );
		if ( isset( $_POST['status'] ) ) {
			$status = sanitize_key( wp_unslash( (string) $_POST['status'] ) );
			if ( in_array( $status, $valid_statuses, true ) ) {
				wp_update_post(
					array(
						'ID'          => $app_id,
						'post_status' => $status,
					)
				);
			}
		}

		if ( isset( $_POST['rating'] ) ) {
			$rating = max( 0, min( 5, absint( $_POST['rating'] ) ) );
			update_post_meta( $app_id, '_pdt_rating', $rating );
		}

		if ( isset( $_POST['notes'] ) ) {
			$notes = sanitize_textarea_field( wp_unslash( (string) $_POST['notes'] ) );
			update_post_meta( $app_id, '_pdt_private_notes', $notes );
		}

		wp_send_json_success( array( 'message' => __( 'Postulación actualizada.', 'portal-de-trabajo' ) ) );
	}

	/**
	 * Securely stores an uploaded CV inside the protected directory (validates extension, MIME, and max MB).
	 *
	 * @param array<string, mixed> $file Uploaded $_FILES entry.
	 * @return array{stored_name: string, original_name: string}|\WP_Error
	 */
	public static function store_protected_cv( array $file ): array|\WP_Error {
		if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new \WP_Error( 'pdt_upload_error', __( 'Error al subir el archivo CV.', 'portal-de-trabajo' ) );
		}

		$settings   = Plugin::instance()->get_settings();
		$max_mb     = max( 1, (int) ( $settings['app_max_cv_size_mb'] ?? 5 ) );
		$max_bytes  = $max_mb * 1024 * 1024;
		$allowed_ex = is_array( $settings['app_allowed_cv_extensions'] ?? null ) ? $settings['app_allowed_cv_extensions'] : array( 'pdf', 'doc', 'docx' );

		if ( (int) ( $file['size'] ?? 0 ) > $max_bytes ) {
			return new \WP_Error(
				'pdt_cv_too_large',
				sprintf(
					/* translators: %d: Max CV size in MB. */
					__( 'El CV supera el tamaño máximo permitido (%d MB).', 'portal-de-trabajo' ),
					$max_mb
				)
			);
		}

		$mime_catalog = array(
			'pdf'  => 'application/pdf',
			'doc'  => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'rtf'  => 'application/rtf',
			'txt'  => 'text/plain',
		);

		$allowed_mimes = array();
		foreach ( $allowed_ex as $ext ) {
			$ext = strtolower( trim( (string) $ext ) );
			if ( isset( $mime_catalog[ $ext ] ) ) {
				$allowed_mimes[ $ext ] = $mime_catalog[ $ext ];
			}
		}

		$orig_name = sanitize_file_name( (string) ( $file['name'] ?? 'cv.pdf' ) );
		$tmp_name  = (string) ( $file['tmp_name'] ?? '' );
		$checked   = wp_check_filetype_and_ext( $tmp_name, $orig_name, $allowed_mimes );

		if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
			return new \WP_Error(
				'pdt_cv_invalid_type',
				sprintf(
					/* translators: %s: Comma-separated allowed extensions. */
					__( 'Formato de archivo no permitido. Extensiones aceptadas: %s.', 'portal-de-trabajo' ),
					strtoupper( implode( ', ', array_keys( $allowed_mimes ) ) )
				)
			);
		}

		Installer::create_protected_cv_directory();
		$cv_dir      = Plugin::get_cv_upload_dir();
		$stored_name = sprintf( 'cv_%s_%s.%s', gmdate( 'Ymd' ), wp_generate_password( 16, false, false ), $checked['ext'] );
		$target_path = trailingslashit( $cv_dir ) . $stored_name;

		if ( ! is_uploaded_file( $tmp_name ) || ! move_uploaded_file( $tmp_name, $target_path ) ) {
			return new \WP_Error( 'pdt_cv_move_failed', __( 'No se pudo almacenar el CV en el servidor.', 'portal-de-trabajo' ) );
		}

		return array(
			'stored_name'   => $stored_name,
			'original_name' => $orig_name,
		);
	}

	/**
	 * Streams a protected CV file only to authorized users (employer, candidate, or admin).
	 *
	 * @return void
	 */
	public function handle_secure_cv_download(): void {
		check_ajax_referer( 'pdt_download_cv', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Debes iniciar sesión para descargar este documento.', 'portal-de-trabajo' ), 401 );
		}

		$app_id = isset( $_GET['app_id'] ) ? absint( $_GET['app_id'] ) : 0;
		$app    = get_post( $app_id );
		if ( ! $app instanceof \WP_Post || 'pdt_application' !== $app->post_type ) {
			wp_die( esc_html__( 'Postulación no encontrada.', 'portal-de-trabajo' ), 404 );
		}

		$user_id = get_current_user_id();
		$job     = get_post( $app->post_parent );
		$allowed = current_user_can( 'manage_options' )
			|| (int) $app->post_author === $user_id
			|| ( $job instanceof \WP_Post && (int) $job->post_author === $user_id );

		if ( ! $allowed ) {
			wp_die( esc_html__( 'No tienes permiso para descargar este CV.', 'portal-de-trabajo' ), 403 );
		}

		$stored_name = basename( (string) get_post_meta( $app_id, '_pdt_cv_file', true ) );
		$orig_name   = sanitize_file_name( (string) ( get_post_meta( $app_id, '_pdt_cv_original_name', true ) ?: $stored_name ) );
		$file_path   = trailingslashit( Plugin::get_cv_upload_dir() ) . $stored_name;

		if ( '' === $stored_name || ! is_readable( $file_path ) ) {
			wp_die( esc_html__( 'El archivo CV no existe o fue eliminado.', 'portal-de-trabajo' ), 404 );
		}

		nocache_headers();
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . $orig_name . '"' );
		header( 'Content-Length: ' . (string) filesize( $file_path ) );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		readfile( $file_path );
		exit;
	}

	/**
	 * Exports applications to CSV (UTF-8 with BOM and CSV formula injection protection).
	 *
	 * @return void
	 */
	public function handle_csv_export(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Debes iniciar sesión para exportar.', 'portal-de-trabajo' ), 401 );
		}

		check_admin_referer( 'pdt_export_csv' );

		$user_id   = get_current_user_id();
		$is_admin  = current_user_can( 'manage_options' );
		$job_id    = isset( $_GET['job_id'] ) ? absint( $_GET['job_id'] ) : 0;

		$query_args = array(
			'post_type'      => 'pdt_application',
			'post_status'    => array( 'pdt_new', 'pdt_interviewed', 'pdt_offer', 'pdt_hired', 'pdt_archived', 'publish' ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( $is_admin ) {
			if ( $job_id > 0 ) {
				$query_args['post_parent'] = $job_id;
			}
		} else {
			$owned_jobs = get_posts(
				array(
					'post_type'      => 'pdt_job',
					'author'         => $user_id,
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
				)
			);
			$owned_jobs = array_map( 'intval', $owned_jobs );
			if ( empty( $owned_jobs ) ) {
				wp_die( esc_html__( 'No tienes ofertas con postulaciones para exportar.', 'portal-de-trabajo' ), 403 );
			}
			if ( $job_id > 0 && in_array( $job_id, $owned_jobs, true ) ) {
				$query_args['post_parent'] = $job_id;
			} else {
				$query_args['post_parent__in'] = $owned_jobs;
			}
		}

		$applications = get_posts( $query_args );
		$statuses     = Post_Types::get_application_statuses();
		$filename     = 'postulaciones-' . gmdate( 'Y-m-d-His' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			exit;
		}

		// UTF-8 BOM for Excel.
		fwrite( $output, "\xEF\xBB\xBF" );

		fputcsv(
			$output,
			array(
				'ID',
				__( 'Fecha', 'portal-de-trabajo' ),
				__( 'Oferta', 'portal-de-trabajo' ),
				__( 'Candidato', 'portal-de-trabajo' ),
				__( 'Correo', 'portal-de-trabajo' ),
				__( 'Estado', 'portal-de-trabajo' ),
				__( 'Calificación (1-5)', 'portal-de-trabajo' ),
				__( 'Enlace CV', 'portal-de-trabajo' ),
				__( 'Mensaje', 'portal-de-trabajo' ),
				__( 'Notas privadas', 'portal-de-trabajo' ),
			)
		);

		foreach ( $applications as $app ) {
			$email   = (string) get_post_meta( $app->ID, '_pdt_candidate_email', true );
			$rating  = (int) get_post_meta( $app->ID, '_pdt_rating', true );
			$notes   = (string) get_post_meta( $app->ID, '_pdt_private_notes', true );
			$cv_link = (string) get_post_meta( $app->ID, '_pdt_cv_link', true );
			$status  = $statuses[ $app->post_status ] ?? $app->post_status;

			fputcsv(
				$output,
				array(
					$app->ID,
					$app->post_date,
					self::escape_csv_cell( get_the_title( $app->post_parent ) ),
					self::escape_csv_cell( $app->post_title ),
					self::escape_csv_cell( $email ),
					self::escape_csv_cell( $status ),
					$rating,
					self::escape_csv_cell( $cv_link ),
					self::escape_csv_cell( wp_strip_all_tags( $app->post_content ) ),
					self::escape_csv_cell( $notes ),
				)
			);
		}

		fclose( $output );
		exit;
	}

	/**
	 * Neutralizes CSV formula injection characters (=, +, -, @).
	 *
	 * @param string $value Raw cell value.
	 * @return string
	 */
	private static function escape_csv_cell( string $value ): string {
		$value = str_replace( array( "\r", "\n" ), ' ', $value );
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) {
			return "'" . $value;
		}

		return $value;
	}

	/**
	 * Sends customized HTML notification emails to the employer and candidate.
	 *
	 * @param int      $app_id       Application post ID.
	 * @param \WP_Post $job          Job post object.
	 * @param string   $name         Candidate name.
	 * @param string   $email        Candidate email.
	 * @param string   $cover_letter Cover letter text.
	 * @return void
	 */
	private function send_application_emails( int $app_id, \WP_Post $job, string $name, string $email, string $cover_letter ): void {
		$templates    = Form_Editor::get_email_templates();
		$meta         = Jobs_Module::get_job_meta( $job->ID );
		$company_name = '' !== $meta['company_name'] ? $meta['company_name'] : get_bloginfo( 'name' );

		$employer_email = is_email( (string) $meta['application_contact'] )
			? (string) $meta['application_contact']
			: (string) get_the_author_meta( 'user_email', (int) $job->post_author );

		$replacements = array(
			'{job_title}'       => esc_html( get_the_title( $job ) ),
			'{company_name}'    => esc_html( $company_name ),
			'{candidate_name}'  => esc_html( $name ),
			'{candidate_email}' => esc_html( $email ),
			'{cover_letter}'    => nl2br( esc_html( $cover_letter ) ),
			'{application_url}' => esc_url( admin_url( 'post.php?post=' . $app_id . '&action=edit' ) ),
			'{site_name}'       => esc_html( get_bloginfo( 'name' ) ),
		);

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		if ( is_email( $employer_email ) ) {
			$subj = strtr( $templates['employer_subject'], $replacements );
			$body = self::wrap_email_shell( strtr( $templates['employer_body'], $replacements ) );
			wp_mail( $employer_email, wp_strip_all_tags( $subj ), $body, $headers );
		}

		if ( is_email( $email ) ) {
			$subj = strtr( $templates['candidate_subject'], $replacements );
			$body = self::wrap_email_shell( strtr( $templates['candidate_body'], $replacements ) );
			wp_mail( $email, wp_strip_all_tags( $subj ), $body, $headers );
		}
	}

	/**
	 * Wraps HTML email body in a clean, modern responsive email shell.
	 *
	 * @param string $inner_html Email content HTML.
	 * @return string
	 */
	public static function wrap_email_shell( string $inner_html ): string {
		$brand = sanitize_hex_color( (string) Plugin::instance()->get_option( 'brand_color', '#4F46E5' ) ) ?: '#4F46E5';
		$site  = esc_html( get_bloginfo( 'name' ) );

		return sprintf(
			'<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#F3F4F6;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;color:#1F2937;">'
			. '<div style="max-width:600px;margin:0 auto;background:#FFFFFF;border-radius:14px;overflow:hidden;border:1px solid #E5E7EB;">'
			. '<div style="background:%1$s;padding:20px 28px;color:#FFFFFF;font-weight:700;font-size:18px;">%2$s</div>'
			. '<div style="padding:28px;line-height:1.6;font-size:15px;">%3$s</div>'
			. '</div></body></html>',
			esc_attr( $brand ),
			$site,
			$inner_html
		);
	}

	/**
	 * Registers the visual Candidaturas Dashboard submenu in wp-admin.
	 *
	 * @return void
	 */
	public function register_applications_dashboard_menu(): void {
		add_submenu_page(
			'edit.php?post_type=pdt_job',
			__( 'Dashboard de Candidaturas', 'portal-de-trabajo' ),
			__( 'Dashboard Candidaturas', 'portal-de-trabajo' ),
			'edit_others_posts',
			'pdt-applications-dashboard',
			array( $this, 'render_admin_applications_dashboard' )
		);
	}

	/**
	 * Renders the visual Applications & Candidates Management Dashboard in wp-admin.
	 *
	 * @return void
	 */
	public function render_admin_applications_dashboard(): void {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'Permisos insuficientes.', 'portal-de-trabajo' ) );
		}

		$all_apps = get_posts(
			array(
				'post_type'      => 'pdt_application',
				'post_status'    => array( 'pdt_new', 'pdt_interviewed', 'pdt_offer', 'pdt_hired', 'pdt_archived', 'publish' ),
				'posts_per_page' => 200,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$counts = array(
			'total'       => count( $all_apps ),
			'new'         => 0,
			'interviewed' => 0,
			'hired'       => 0,
		);
		foreach ( $all_apps as $a ) {
			if ( 'pdt_new' === $a->post_status || 'publish' === $a->post_status ) {
				++$counts['new'];
			} elseif ( 'pdt_interviewed' === $a->post_status ) {
				++$counts['interviewed'];
			} elseif ( 'pdt_hired' === $a->post_status ) {
				++$counts['hired'];
			}
		}

		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=pdt_export_applications_csv' ), 'pdt_export_csv' );
		$statuses   = Post_Types::get_application_statuses();
		?>
		<div class="wrap pdt-admin-wrap">
			<div class="pdt-admin-header">
				<div class="pdt-admin-header__brand">
					<div>
						<h1><?php esc_html_e( 'Dashboard de Candidaturas', 'portal-de-trabajo' ); ?></h1>
						<p><?php esc_html_e( 'Visualiza, califica, descarga CVs y gestiona todas las postulaciones recibidas en tus convocatorias.', 'portal-de-trabajo' ); ?></p>
					</div>
				</div>
				<div class="pdt-admin-header__meta">
					<a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary"><?php esc_html_e( 'Exportar todas a CSV', 'portal-de-trabajo' ); ?></a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=pdt_resume' ) ); ?>" class="button"><?php esc_html_e( 'Ir al Gestor de Currículums', 'portal-de-trabajo' ); ?></a>
				</div>
			</div>

			<div class="pdt-modules-grid" style="margin-bottom:20px;">
				<div class="pdt-module-card is-enabled">
					<h3 style="margin:0;"><?php echo esc_html( (string) $counts['total'] ); ?></h3>
					<p><?php esc_html_e( 'Postulaciones totales', 'portal-de-trabajo' ); ?></p>
				</div>
				<div class="pdt-module-card is-enabled">
					<h3 style="margin:0;"><?php echo esc_html( (string) $counts['new'] ); ?></h3>
					<p><?php esc_html_e( 'Nuevas por revisar', 'portal-de-trabajo' ); ?></p>
				</div>
				<div class="pdt-module-card is-enabled">
					<h3 style="margin:0;"><?php echo esc_html( (string) $counts['interviewed'] ); ?></h3>
					<p><?php esc_html_e( 'En entrevista', 'portal-de-trabajo' ); ?></p>
				</div>
				<div class="pdt-module-card is-enabled">
					<h3 style="margin:0;"><?php echo esc_html( (string) $counts['hired'] ); ?></h3>
					<p><?php esc_html_e( 'Seleccionadas / Contratadas', 'portal-de-trabajo' ); ?></p>
				</div>
			</div>

			<div class="pdt-admin-card">
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Candidato', 'portal-de-trabajo' ); ?></th>
							<th><?php esc_html_e( 'Convocatoria', 'portal-de-trabajo' ); ?></th>
							<th><?php esc_html_e( 'Estado', 'portal-de-trabajo' ); ?></th>
							<th><?php esc_html_e( 'Calificación', 'portal-de-trabajo' ); ?></th>
							<th><?php esc_html_e( 'CV', 'portal-de-trabajo' ); ?></th>
							<th><?php esc_html_e( 'Fecha', 'portal-de-trabajo' ); ?></th>
							<th><?php esc_html_e( 'Gestionar', 'portal-de-trabajo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $all_apps ) ) : ?>
							<tr><td colspan="7"><?php esc_html_e( 'Aún no hay postulaciones registradas.', 'portal-de-trabajo' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $all_apps as $app ) : ?>
								<?php
								$email   = (string) get_post_meta( $app->ID, '_pdt_candidate_email', true );
								$rating  = (int) get_post_meta( $app->ID, '_pdt_rating', true );
								$cv      = (string) get_post_meta( $app->ID, '_pdt_cv_file', true );
								$cv_link = (string) get_post_meta( $app->ID, '_pdt_cv_link', true );
								$dl_url  = '' !== $cv ? wp_nonce_url( admin_url( 'admin-ajax.php?action=pdt_download_cv&app_id=' . $app->ID ), 'pdt_download_cv', 'nonce' ) : '';
								?>
								<tr>
									<td><strong><?php echo esc_html( $app->post_title ); ?></strong><br /><small><?php echo esc_html( $email ); ?></small></td>
									<td><?php echo esc_html( get_the_title( $app->post_parent ) ); ?></td>
									<td><span class="pdt-admin-pill"><?php echo esc_html( $statuses[ $app->post_status ] ?? $app->post_status ); ?></span></td>
									<td><?php echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', max( 0, 5 - $rating ) ) ); ?></td>
									<td>
										<?php if ( '' !== $dl_url ) : ?>
											<a href="<?php echo esc_url( $dl_url ); ?>" class="button button-small"><?php esc_html_e( 'Descargar CV', 'portal-de-trabajo' ); ?></a>
										<?php endif; ?>
										<?php if ( '' !== $cv_link ) : ?>
											<a href="<?php echo esc_url( $cv_link ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small"><?php esc_html_e( 'Ver enlace CV', 'portal-de-trabajo' ); ?></a>
										<?php endif; ?>
										<?php if ( '' === $dl_url && '' === $cv_link ) : ?>
											—
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( get_the_date( '', $app ) ); ?></td>
									<td><a href="<?php echo esc_url( (string) get_edit_post_link( $app->ID ) ); ?>" class="button button-small"><?php esc_html_e( 'Ver / Calificar', 'portal-de-trabajo' ); ?></a></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Adds custom columns to wp-admin Applications list table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function admin_columns( array $columns ): array {
		return array(
			'cb'              => $columns['cb'] ?? '<input type="checkbox" />',
			'title'           => __( 'Candidato', 'portal-de-trabajo' ),
			'pdt_job_parent'  => __( 'Oferta', 'portal-de-trabajo' ),
			'pdt_app_status'  => __( 'Estado', 'portal-de-trabajo' ),
			'pdt_app_rating'  => __( 'Calificación', 'portal-de-trabajo' ),
			'pdt_app_cv'      => __( 'CV', 'portal-de-trabajo' ),
			'date'            => __( 'Fecha', 'portal-de-trabajo' ),
		);
	}

	/**
	 * Renders custom column values for pdt_application in wp-admin.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Application post ID.
	 * @return void
	 */
	public function admin_column_content( string $column, int $post_id ): void {
		$post     = get_post( $post_id );
		$statuses = Post_Types::get_application_statuses();

		if ( 'pdt_job_parent' === $column && $post ) {
			echo esc_html( get_the_title( $post->post_parent ) );
		} elseif ( 'pdt_app_status' === $column && $post ) {
			echo '<span class="pdt-admin-pill">' . esc_html( $statuses[ $post->post_status ] ?? $post->post_status ) . '</span>';
		} elseif ( 'pdt_app_rating' === $column ) {
			$rating = (int) get_post_meta( $post_id, '_pdt_rating', true );
			echo esc_html( str_repeat( '★', $rating ) . str_repeat( '☆', max( 0, 5 - $rating ) ) );
		} elseif ( 'pdt_app_cv' === $column ) {
			$cv      = (string) get_post_meta( $post_id, '_pdt_cv_file', true );
			$cv_link = (string) get_post_meta( $post_id, '_pdt_cv_link', true );
			if ( '' !== $cv ) {
				$dl_url = wp_nonce_url(
					admin_url( 'admin-ajax.php?action=pdt_download_cv&app_id=' . $post_id ),
					'pdt_download_cv',
					'nonce'
				);
				printf( '<a class="button button-small" href="%s">%s</a> ', esc_url( $dl_url ), esc_html__( 'Descargar CV', 'portal-de-trabajo' ) );
			}
			if ( '' !== $cv_link ) {
				printf( '<a class="button button-small" href="%s" target="_blank" rel="noopener noreferrer">%s</a>', esc_url( $cv_link ), esc_html__( 'Enlace CV', 'portal-de-trabajo' ) );
			}
			if ( '' === $cv && '' === $cv_link ) {
				echo '—';
			}
		}
	}

	/**
	 * Adds an "Exportar CSV" button above the wp-admin Applications table.
	 *
	 * @param string $which Top or bottom tablenav.
	 * @return void
	 */
	public function render_admin_csv_button( string $which ): void {
		$screen = get_current_screen();
		if ( 'top' !== $which || ! $screen || 'pdt_application' !== $screen->post_type ) {
			return;
		}

		$url = wp_nonce_url( admin_url( 'admin-post.php?action=pdt_export_applications_csv' ), 'pdt_export_csv' );
		printf(
			'<div class="alignleft actions"><a href="%s" class="button button-primary">%s</a></div>',
			esc_url( $url ),
			esc_html__( 'Exportar a CSV', 'portal-de-trabajo' )
		);
	}

	/**
	 * Registers admin metabox on pdt_application edit screen.
	 *
	 * @return void
	 */
	public function register_metaboxes(): void {
		add_meta_box(
			'pdt_application_details',
			__( 'Datos de la Postulación, Calificación y Notas', 'portal-de-trabajo' ),
			array( $this, 'render_metabox' ),
			'pdt_application',
			'normal',
			'high'
		);
	}

	/**
	 * Renders the application details metabox.
	 *
	 * @param \WP_Post $post Application post.
	 * @return void
	 */
	public function render_metabox( \WP_Post $post ): void {
		wp_nonce_field( 'pdt_save_app_meta', 'pdt_app_meta_nonce' );
		$fields   = get_post_meta( $post->ID, '_pdt_application_fields', true );
		$rating   = (int) get_post_meta( $post->ID, '_pdt_rating', true );
		$notes    = (string) get_post_meta( $post->ID, '_pdt_private_notes', true );
		$cv_file  = (string) get_post_meta( $post->ID, '_pdt_cv_file', true );
		$cv_link  = (string) get_post_meta( $post->ID, '_pdt_cv_link', true );
		$statuses = Post_Types::get_application_statuses();
		?>
		<p><strong><?php esc_html_e( 'Oferta:', 'portal-de-trabajo' ); ?></strong> <?php echo esc_html( get_the_title( $post->post_parent ) ); ?></p>

		<?php if ( is_array( $fields ) && ! empty( $fields ) ) : ?>
			<table class="widefat striped" style="margin-bottom:16px;">
				<tbody>
					<?php foreach ( $fields as $item ) : ?>
						<tr>
							<th style="width:220px;"><?php echo esc_html( (string) ( $item['label'] ?? '' ) ); ?></th>
							<td><?php echo nl2br( esc_html( (string) ( $item['value'] ?? '' ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php if ( '' !== $cv_file ) : ?>
			<?php
			$dl_url = wp_nonce_url(
				admin_url( 'admin-ajax.php?action=pdt_download_cv&app_id=' . $post->ID ),
				'pdt_download_cv',
				'nonce'
			);
			?>
			<p>
				<a href="<?php echo esc_url( $dl_url ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Descargar CV adjunto (protegido)', 'portal-de-trabajo' ); ?>
				</a>
			</p>
		<?php endif; ?>

		<?php if ( '' !== $cv_link ) : ?>
			<p>
				<strong><?php esc_html_e( 'Enlace de CV:', 'portal-de-trabajo' ); ?></strong>
				<a href="<?php echo esc_url( $cv_link ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary" style="margin-left:6px;">
					<?php esc_html_e( 'Abrir enlace externo del CV', 'portal-de-trabajo' ); ?>
				</a>
			</p>
		<?php endif; ?>

		<p>
			<label for="pdt_app_status"><strong><?php esc_html_e( 'Estado de la postulación', 'portal-de-trabajo' ); ?></strong></label><br />
			<select id="pdt_app_status" name="pdt_app_status">
				<?php foreach ( $statuses as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $post->post_status, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p>
			<label for="pdt_app_rating"><strong><?php esc_html_e( 'Calificación (0 a 5 estrellas)', 'portal-de-trabajo' ); ?></strong></label><br />
			<input id="pdt_app_rating" type="number" min="0" max="5" name="pdt_app_rating" value="<?php echo esc_attr( (string) $rating ); ?>" class="small-text" />
		</p>

		<p>
			<label for="pdt_app_notes"><strong><?php esc_html_e( 'Notas privadas del reclutador', 'portal-de-trabajo' ); ?></strong></label><br />
			<textarea id="pdt_app_notes" name="pdt_app_notes" rows="4" class="widefat"><?php echo esc_textarea( $notes ); ?></textarea>
		</p>
		<?php
	}

	/**
	 * Saves application metabox fields.
	 *
	 * @param int $post_id Application post ID.
	 * @return void
	 */
	public function save_metabox( int $post_id ): void {
		if ( ! isset( $_POST['pdt_app_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['pdt_app_meta_nonce'] ) ), 'pdt_save_app_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['pdt_app_rating'] ) ) {
			update_post_meta( $post_id, '_pdt_rating', max( 0, min( 5, absint( $_POST['pdt_app_rating'] ) ) ) );
		}
		if ( isset( $_POST['pdt_app_notes'] ) ) {
			update_post_meta( $post_id, '_pdt_private_notes', sanitize_textarea_field( wp_unslash( (string) $_POST['pdt_app_notes'] ) ) );
		}
		if ( isset( $_POST['pdt_app_status'] ) ) {
			$status = sanitize_key( wp_unslash( (string) $_POST['pdt_app_status'] ) );
			if ( array_key_exists( $status, Post_Types::get_application_statuses() ) ) {
				remove_action( 'save_post_pdt_application', array( $this, 'save_metabox' ) );
				wp_update_post( array( 'ID' => $post_id, 'post_status' => $status ) );
				add_action( 'save_post_pdt_application', array( $this, 'save_metabox' ) );
			}
		}
	}
}
