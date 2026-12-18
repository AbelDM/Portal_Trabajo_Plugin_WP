<?php
/**
 * Resumes Module (Resume Manager).
 *
 * Provides [pdt_submit_resume] with repeatable Education/Experience/Links blocks,
 * optional moderation of edits, [pdt_resumes] AJAX directory, [pdt_candidate_dashboard],
 * and strict privacy controls for candidate contact details & CV downloads.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Resumes;

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Applications\Module as Applications_Module;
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
		add_shortcode( 'pdt_submit_resume', array( $this, 'render_submit_resume' ) );
		add_shortcode( 'pdt_resumes', array( $this, 'render_resumes_directory' ) );
		add_shortcode( 'pdt_candidate_dashboard', array( $this, 'render_candidate_dashboard' ) );

		add_filter( 'the_content', array( $this, 'render_single_resume_content' ), 20 );

		// AJAX endpoints.
		add_action( 'wp_ajax_pdt_submit_resume', array( $this, 'ajax_submit_resume' ) );
		add_action( 'wp_ajax_pdt_filter_resumes', array( $this, 'ajax_filter_resumes' ) );
		add_action( 'wp_ajax_nopriv_pdt_filter_resumes', array( $this, 'ajax_filter_resumes' ) );
		add_action( 'wp_ajax_pdt_candidate_resume_action', array( $this, 'ajax_candidate_action' ) );
		add_action( 'wp_ajax_pdt_download_resume_cv', array( $this, 'handle_resume_cv_download' ) );
		add_action( 'wp_ajax_nopriv_pdt_download_resume_cv', array( $this, 'handle_resume_cv_download' ) );
	}

	/**
	 * Checks whether the current visitor is allowed to see a candidate's contact details & download CV.
	 *
	 * @param \WP_Post $resume Resume post object.
	 * @return bool
	 */
	public static function can_view_contact( \WP_Post $resume ): bool {
		if ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
			if ( (int) $resume->post_author === $user_id || current_user_can( 'manage_options' ) ) {
				return true;
			}
		}

		$resume_privacy = (string) get_post_meta( $resume->ID, '_pdt_resume_privacy', true );
		$global_privacy = (string) Plugin::instance()->get_option( 'resume_privacy_contact', 'employers' );
		$effective      = '' !== $resume_privacy ? $resume_privacy : $global_privacy;

		return match ( $effective ) {
			'public'    => true,
			'logged_in' => is_user_logged_in(),
			default     => is_user_logged_in() && ( current_user_can( 'pdt_view_resumes' ) || current_user_can( 'pdt_manage_jobs' ) || current_user_can( 'manage_options' ) ),
		};
	}

	/**
	 * Retrieves normalized resume metadata.
	 *
	 * @param int $resume_id Resume post ID.
	 * @return array<string, mixed>
	 */
	public static function get_resume_meta( int $resume_id ): array {
		$education  = get_post_meta( $resume_id, '_pdt_resume_education', true );
		$experience = get_post_meta( $resume_id, '_pdt_resume_experience', true );
		$links      = get_post_meta( $resume_id, '_pdt_resume_links', true );

		return array(
			'candidate_title' => (string) get_post_meta( $resume_id, '_pdt_candidate_title', true ),
			'email'           => (string) get_post_meta( $resume_id, '_pdt_candidate_email', true ),
			'phone'           => (string) get_post_meta( $resume_id, '_pdt_candidate_phone', true ),
			'location'        => (string) get_post_meta( $resume_id, '_pdt_candidate_location', true ),
			'skills'          => (string) get_post_meta( $resume_id, '_pdt_candidate_skills', true ),
			'privacy'         => (string) ( get_post_meta( $resume_id, '_pdt_resume_privacy', true ) ?: Plugin::instance()->get_option( 'resume_privacy_contact', 'employers' ) ),
			'cv_file'         => (string) get_post_meta( $resume_id, '_pdt_resume_cv_file', true ),
			'cv_orig_name'    => (string) get_post_meta( $resume_id, '_pdt_resume_cv_orig_name', true ),
			'education'       => is_array( $education ) ? $education : array(),
			'experience'      => is_array( $experience ) ? $experience : array(),
			'links'           => is_array( $links ) ? $links : array(),
		);
	}

	/**
	 * Shortcode [pdt_submit_resume] with repeatable Education, Experience, and Links blocks.
	 *
	 * @return string
	 */
	public function render_submit_resume(): string {
		if ( ! is_user_logged_in() ) {
			return sprintf(
				'<div class="pdt-wrap pdt-auth-notice"><p>%s</p><a class="pdt-btn pdt-btn--primary" href="%s">%s</a></div>',
				esc_html__( 'Inicia sesión para crear o editar tu currículum profesional.', 'portal-de-trabajo' ),
				esc_url( wp_login_url( (string) get_permalink() ) ),
				esc_html__( 'Iniciar sesión', 'portal-de-trabajo' )
			);
		}

		$user = wp_get_current_user();
		$data = array(
			'id'              => 0,
			'name'            => $user->display_name,
			'candidate_title' => '',
			'email'           => $user->user_email,
			'phone'           => '',
			'location'        => '',
			'skills'          => '',
			'bio'             => '',
			'category'        => 0,
			'privacy'         => (string) Plugin::instance()->get_option( 'resume_privacy_contact', 'employers' ),
			'education'       => array(),
			'experience'      => array(),
			'links'           => array(),
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Ownership checked strictly below.
		if ( isset( $_GET['edit_resume'] ) ) {
			$edit_id = absint( $_GET['edit_resume'] );
			$post    = get_post( $edit_id );
			if (
				$post instanceof \WP_Post
				&& 'pdt_resume' === $post->post_type
				&& ( (int) $post->post_author === $user->ID || current_user_can( 'edit_others_posts' ) )
			) {
				$meta = self::get_resume_meta( $edit_id );
				$cats = wp_get_post_terms( $edit_id, 'pdt_resume_category', array( 'fields' => 'ids' ) );
				$data = array_merge(
					$data,
					$meta,
					array(
						'id'       => $edit_id,
						'name'     => $post->post_title,
						'bio'      => $post->post_content,
						'category' => ! is_wp_error( $cats ) && ! empty( $cats ) ? (int) $cats[0] : 0,
					)
				);
			}
		}

		$categories = get_terms( array( 'taxonomy' => 'pdt_resume_category', 'hide_empty' => false ) );

		return Template_Loader::get_template_html(
			'resumes/resume-submit.php',
			array(
				'resume'     => $data,
				'categories' => is_wp_error( $categories ) ? array() : $categories,
			)
		);
	}

	/**
	 * Shortcode [pdt_resumes] AJAX visual candidate directory.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_resumes_directory( array|string $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'per_page' => 12,
				'category' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'pdt_resumes'
		);

		$query = new \WP_Query(
			array(
				'post_type'      => 'pdt_resume',
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, absint( $atts['per_page'] ) ),
				'paged'          => 1,
			)
		);

		$categories = get_terms( array( 'taxonomy' => 'pdt_resume_category', 'hide_empty' => false ) );

		return Template_Loader::get_template_html(
			'resumes/resume-listings.php',
			array(
				'query'      => $query,
				'categories' => is_wp_error( $categories ) ? array() : $categories,
				'per_page'   => absint( $atts['per_page'] ),
			)
		);
	}

	/**
	 * Shortcode [pdt_candidate_dashboard] for candidates to manage resumes and privacy controls.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_candidate_dashboard( array|string $atts = array() ): string {
		if ( ! is_user_logged_in() ) {
			return sprintf(
				'<div class="pdt-wrap pdt-auth-notice"><p>%s</p><a class="pdt-btn pdt-btn--primary" href="%s">%s</a></div>',
				esc_html__( 'Inicia sesión para acceder a tu panel de candidato.', 'portal-de-trabajo' ),
				esc_url( wp_login_url( (string) get_permalink() ) ),
				esc_html__( 'Iniciar sesión', 'portal-de-trabajo' )
			);
		}

		$atts = shortcode_atts(
			array(
				'submit_url' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'pdt_candidate_dashboard'
		);

		$resumes = get_posts(
			array(
				'post_type'      => 'pdt_resume',
				'author'         => get_current_user_id(),
				'post_status'    => array( 'publish', 'pending', 'hidden', 'expired', 'pending_payment' ),
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		return Template_Loader::get_template_html(
			'resumes/candidate-dashboard.php',
			array(
				'resumes'    => $resumes,
				'submit_url' => esc_url_raw( (string) $atts['submit_url'] ),
			)
		);
	}

	/**
	 * Wraps single pdt_resume post content in the overridable resume template.
	 *
	 * @param string $content Original post content.
	 * @return string
	 */
	public function render_single_resume_content( string $content ): string {
		if ( ! is_singular( 'pdt_resume' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return $content;
		}

		return Template_Loader::get_template_html(
			'resumes/single-resume.php',
			array(
				'resume'           => $post,
				'content'          => $content,
				'meta'             => self::get_resume_meta( $post->ID ),
				'can_view_contact' => self::can_view_contact( $post ),
			)
		);
	}

	/**
	 * AJAX handler for creating or editing a resume (with optional edit moderation).
	 *
	 * @return void
	 */
	public function ajax_submit_resume(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Debes iniciar sesión para guardar tu currículum.', 'portal-de-trabajo' ) ), 401 );
		}

		$user_id   = get_current_user_id();
		$resume_id = isset( $_POST['resume_id'] ) ? absint( $_POST['resume_id'] ) : 0;
		$name      = sanitize_text_field( wp_unslash( (string) ( $_POST['candidate_name'] ?? '' ) ) );
		$title     = sanitize_text_field( wp_unslash( (string) ( $_POST['candidate_title'] ?? '' ) ) );
		$email     = sanitize_email( wp_unslash( (string) ( $_POST['candidate_email'] ?? '' ) ) );
		$bio       = wp_kses_post( wp_unslash( (string) ( $_POST['candidate_bio'] ?? '' ) ) );

		if ( '' === $name || '' === $title || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Completa tu nombre, titular profesional y correo válido.', 'portal-de-trabajo' ) ), 400 );
		}

		$settings      = Plugin::instance()->get_settings();
		$is_editing    = $resume_id > 0;
		$target_status = ! empty( $settings['resume_moderation_required'] ) && ! current_user_can( 'manage_options' ) ? 'pending' : 'publish';

		if ( $is_editing ) {
			$existing = get_post( $resume_id );
			if (
				! $existing instanceof \WP_Post
				|| 'pdt_resume' !== $existing->post_type
				|| ( (int) $existing->post_author !== $user_id && ! current_user_can( 'edit_others_posts' ) )
			) {
				wp_send_json_error( array( 'message' => __( 'No tienes permiso para editar este currículum.', 'portal-de-trabajo' ) ), 403 );
			}

			// Optional moderation of edits on already published or pending resumes.
			$moderate_edits = ! empty( $settings['resume_moderate_edits'] ) && ! current_user_can( 'manage_options' );
			if ( $moderate_edits && in_array( $existing->post_status, array( 'publish', 'pending' ), true ) ) {
				$target_status = 'pending';
			} else {
				$target_status = $existing->post_status;
			}
		}

		$post_arr = array(
			'ID'           => $resume_id,
			'post_type'    => 'pdt_resume',
			'post_title'   => $name,
			'post_content' => $bio,
			'post_status'  => $target_status,
			'post_author'  => $is_editing ? (int) get_post_field( 'post_author', $resume_id ) : $user_id,
		);

		$saved_id = $is_editing ? wp_update_post( $post_arr, true ) : wp_insert_post( $post_arr, true );
		if ( is_wp_error( $saved_id ) ) {
			wp_send_json_error( array( 'message' => $saved_id->get_error_message() ), 500 );
		}
		$saved_id = (int) $saved_id;

		// Repeatable blocks sanitization.
		$education  = self::sanitize_repeater( $_POST['education'] ?? array(), array( 'institution', 'qualification', 'dates', 'notes' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$experience = self::sanitize_repeater( $_POST['experience'] ?? array(), array( 'employer', 'job_title', 'dates', 'notes' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$links      = self::sanitize_repeater( $_POST['links'] ?? array(), array( 'name', 'url' ), array( 'url' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$privacy = in_array( $_POST['resume_privacy'] ?? 'employers', array( 'public', 'logged_in', 'employers' ), true )
			? sanitize_key( wp_unslash( (string) $_POST['resume_privacy'] ) )
			: 'employers';

		update_post_meta( $saved_id, '_pdt_candidate_title', $title );
		update_post_meta( $saved_id, '_pdt_candidate_email', $email );
		update_post_meta( $saved_id, '_pdt_candidate_phone', sanitize_text_field( wp_unslash( (string) ( $_POST['candidate_phone'] ?? '' ) ) ) );
		update_post_meta( $saved_id, '_pdt_candidate_location', sanitize_text_field( wp_unslash( (string) ( $_POST['candidate_location'] ?? '' ) ) ) );
		update_post_meta( $saved_id, '_pdt_candidate_skills', sanitize_text_field( wp_unslash( (string) ( $_POST['candidate_skills'] ?? '' ) ) ) );
		update_post_meta( $saved_id, '_pdt_resume_privacy', $privacy );
		update_post_meta( $saved_id, '_pdt_resume_education', $education );
		update_post_meta( $saved_id, '_pdt_resume_experience', $experience );
		update_post_meta( $saved_id, '_pdt_resume_links', $links );

		if ( ! empty( $_POST['resume_category'] ) ) {
			wp_set_object_terms( $saved_id, array( absint( $_POST['resume_category'] ) ), 'pdt_resume_category' );
		}

		// Optional protected CV file upload.
		if ( ! empty( $_FILES['resume_cv']['name'] ) && is_array( $_FILES['resume_cv'] ) ) {
			$stored = Applications_Module::store_protected_cv( $_FILES['resume_cv'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( is_wp_error( $stored ) ) {
				wp_send_json_error( array( 'message' => $stored->get_error_message() ), 400 );
			}
			update_post_meta( $saved_id, '_pdt_resume_cv_file', $stored['stored_name'] );
			update_post_meta( $saved_id, '_pdt_resume_cv_orig_name', $stored['original_name'] );
		}

		// Optional candidate photo upload.
		if ( ! empty( $_FILES['candidate_photo']['name'] ) && is_array( $_FILES['candidate_photo'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$photo_id = media_handle_upload(
				'candidate_photo',
				$saved_id,
				array(),
				array(
					'test_form' => false,
					'mimes'     => array(
						'jpg|jpeg|jpe' => 'image/jpeg',
						'png'          => 'image/png',
						'webp'         => 'image/webp',
					),
				)
			);
			if ( ! is_wp_error( $photo_id ) ) {
				set_post_thumbnail( $saved_id, (int) $photo_id );
			}
		}

		$msg = 'pending' === $target_status
			? __( 'Tu currículum fue guardado y enviado a revisión del administrador.', 'portal-de-trabajo' )
			: __( '¡Tu currículum fue publicado correctamente!', 'portal-de-trabajo' );

		wp_send_json_success(
			array(
				'resume_id' => $saved_id,
				'status'    => $target_status,
				'url'       => get_permalink( $saved_id ),
				'message'   => $msg,
			)
		);
	}

	/**
	 * AJAX handler for filtering the resumes directory.
	 *
	 * @return void
	 */
	public function ajax_filter_resumes(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		$keywords = isset( $_POST['keywords'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['keywords'] ) ) : '';
		$location = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['location'] ) ) : '';
		$category = isset( $_POST['category'] ) ? sanitize_title( wp_unslash( (string) $_POST['category'] ) ) : '';
		$paged    = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
		$per_page = isset( $_POST['per_page'] ) ? max( 1, min( 48, absint( $_POST['per_page'] ) ) ) : 12;

		$args = array(
			'post_type'      => 'pdt_resume',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $paged,
		);

		if ( '' !== $keywords ) {
			$args['s'] = $keywords;
		}
		if ( '' !== $location ) {
			$args['meta_query'] = array(
				array(
					'key'     => '_pdt_candidate_location',
					'value'   => $location,
					'compare' => 'LIKE',
				),
			);
		}
		if ( '' !== $category ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'pdt_resume_category',
					'field'    => 'slug',
					'terms'    => $category,
				),
			);
		}

		$query = new \WP_Query( $args );
		ob_start();
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$post = get_post();
				Template_Loader::get_template(
					'resumes/resume-card.php',
					array(
						'resume' => $post,
						'meta'   => self::get_resume_meta( $post->ID ),
					)
				);
			}
			wp_reset_postdata();
		} else {
			echo '<div class="pdt-empty-state">' . wp_kses( Icons::get_illustration( 'no-resumes' ), Icons::get_allowed_svg_html() ) . '<h3>' . esc_html__( 'No se encontraron candidatos', 'portal-de-trabajo' ) . '</h3><p>' . esc_html__( 'Prueba con otras palabras clave o categorías.', 'portal-de-trabajo' ) . '</p></div>';
		}

		wp_send_json_success(
			array(
				'html'  => (string) ob_get_clean(),
				'found' => (int) $query->found_posts,
			)
		);
	}

	/**
	 * AJAX handler for Candidate Dashboard quick actions (toggle_hidden, update_privacy, delete).
	 *
	 * @return void
	 */
	public function ajax_candidate_action(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Sesión expirada.', 'portal-de-trabajo' ) ), 401 );
		}

		$resume_id = isset( $_POST['resume_id'] ) ? absint( $_POST['resume_id'] ) : 0;
		$action    = isset( $_POST['resume_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['resume_action'] ) ) : '';
		$post      = get_post( $resume_id );

		if (
			! $post instanceof \WP_Post
			|| 'pdt_resume' !== $post->post_type
			|| ( (int) $post->post_author !== get_current_user_id() && ! current_user_can( 'edit_others_posts' ) )
		) {
			wp_send_json_error( array( 'message' => __( 'Permiso denegado.', 'portal-de-trabajo' ) ), 403 );
		}

		if ( 'toggle_hidden' === $action ) {
			$new_status = 'hidden' === $post->post_status ? 'publish' : 'hidden';
			wp_update_post( array( 'ID' => $resume_id, 'post_status' => $new_status ) );
			wp_send_json_success(
				array(
					'new_status' => $new_status,
					'message'    => 'hidden' === $new_status
						? __( 'Currículum oculto del directorio público.', 'portal-de-trabajo' )
						: __( 'Currículum visible nuevamente.', 'portal-de-trabajo' ),
				)
			);
		}

		if ( 'update_privacy' === $action ) {
			$privacy = in_array( $_POST['privacy'] ?? 'employers', array( 'public', 'logged_in', 'employers' ), true )
				? sanitize_key( wp_unslash( (string) $_POST['privacy'] ) )
				: 'employers';
			update_post_meta( $resume_id, '_pdt_resume_privacy', $privacy );
			wp_send_json_success( array( 'message' => __( 'Privacidad de contacto actualizada.', 'portal-de-trabajo' ) ) );
		}

		if ( 'delete' === $action ) {
			wp_trash_post( $resume_id );
			wp_send_json_success( array( 'message' => __( 'Currículum eliminado.', 'portal-de-trabajo' ) ) );
		}

		wp_send_json_error( array( 'message' => __( 'Acción no válida.', 'portal-de-trabajo' ) ), 400 );
	}

	/**
	 * Streams a candidate's protected CV file enforcing privacy rules.
	 *
	 * @return void
	 */
	public function handle_resume_cv_download(): void {
		check_ajax_referer( 'pdt_download_resume_cv', 'nonce' );

		$resume_id = isset( $_GET['resume_id'] ) ? absint( $_GET['resume_id'] ) : 0;
		$resume    = get_post( $resume_id );

		if ( ! $resume instanceof \WP_Post || 'pdt_resume' !== $resume->post_type ) {
			wp_die( esc_html__( 'Currículum no encontrado.', 'portal-de-trabajo' ), 404 );
		}

		if ( ! self::can_view_contact( $resume ) ) {
			wp_die( esc_html__( 'No tienes permisos para descargar este currículum debido a su configuración de privacidad.', 'portal-de-trabajo' ), 403 );
		}

		$stored_name = basename( (string) get_post_meta( $resume_id, '_pdt_resume_cv_file', true ) );
		$orig_name   = sanitize_file_name( (string) ( get_post_meta( $resume_id, '_pdt_resume_cv_orig_name', true ) ?: $stored_name ) );
		$file_path   = trailingslashit( Plugin::get_cv_upload_dir() ) . $stored_name;

		if ( '' === $stored_name || ! is_readable( $file_path ) ) {
			wp_die( esc_html__( 'Archivo CV no disponible.', 'portal-de-trabajo' ), 404 );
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
	 * Sanitizes a repeatable array of structured items (Education, Experience, Links).
	 *
	 * @param mixed              $raw        Raw posted array.
	 * @param array<int, string> $keys       Allowed sub-keys.
	 * @param array<int, string> $url_keys   Sub-keys that should be sanitized as URLs.
	 * @return array<int, array<string, string>>
	 */
	private static function sanitize_repeater( mixed $raw, array $keys, array $url_keys = array() ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$clean = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$item      = array();
			$has_value = false;
			foreach ( $keys as $key ) {
				$raw_val = isset( $row[ $key ] ) ? wp_unslash( (string) $row[ $key ] ) : '';
				$val     = in_array( $key, $url_keys, true ) ? esc_url_raw( $raw_val ) : sanitize_text_field( $raw_val );
				if ( '' !== $val ) {
					$has_value = true;
				}
				$item[ $key ] = $val;
			}
			if ( $has_value ) {
				$clean[] = $item;
			}
		}

		return $clean;
	}
}
