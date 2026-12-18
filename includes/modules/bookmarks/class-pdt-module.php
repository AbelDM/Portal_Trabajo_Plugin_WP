<?php
/**
 * Bookmarks & Private Notes Module.
 *
 * Uses {$wpdb->prefix}pdt_bookmarks for saving favorite jobs and resumes
 * with private notes, animated AJAX toggle button, and [pdt_my_bookmarks]
 * showing company logos or candidate photos.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Bookmarks;

use PortalDeTrabajo\Icons;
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
	 * Per-request cache of the current user's bookmarked post IDs.
	 *
	 * @var array<int, bool>|null
	 */
	private ?array $user_bookmarks_cache = null;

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
		add_action( 'pdt_job_card_actions', array( $this, 'render_bookmark_button' ), 10, 2 );
		add_shortcode( 'pdt_my_bookmarks', array( $this, 'render_my_bookmarks_shortcode' ) );

		add_action( 'wp_ajax_pdt_toggle_bookmark', array( $this, 'ajax_toggle_bookmark' ) );
		add_action( 'wp_ajax_pdt_save_bookmark_note', array( $this, 'ajax_save_note' ) );
	}

	/**
	 * Checks if a post is bookmarked by the current user (cached per request).
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public function is_bookmarked( int $post_id ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		if ( null === $this->user_bookmarks_cache ) {
			global $wpdb;
			$table = $wpdb->prefix . 'pdt_bookmarks';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT post_id FROM {$table} WHERE user_id = %d",
					get_current_user_id()
				)
			);
			$this->user_bookmarks_cache = array();
			foreach ( $ids as $id ) {
				$this->user_bookmarks_cache[ (int) $id ] = true;
			}
		}

		return ! empty( $this->user_bookmarks_cache[ $post_id ] );
	}

	/**
	 * Renders the animated bookmark button on job and resume cards.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Post type (pdt_job or pdt_resume).
	 * @return void
	 */
	public function render_bookmark_button( int $post_id, string $post_type = 'pdt_job' ): void {
		$active = $this->is_bookmarked( $post_id );
		?>
		<button
			type="button"
			class="pdt-icon-btn pdt-bookmark-btn <?php echo $active ? 'is-bookmarked' : ''; ?>"
			data-pdt-bookmark
			data-post-id="<?php echo esc_attr( (string) $post_id ); ?>"
			data-post-type="<?php echo esc_attr( $post_type ); ?>"
			aria-pressed="<?php echo $active ? 'true' : 'false'; ?>"
			title="<?php echo $active ? esc_attr__( 'Quitar de favoritos', 'portal-de-trabajo' ) : esc_attr__( 'Guardar en favoritos', 'portal-de-trabajo' ); ?>"
		>
			<?php Icons::render( $active ? 'bookmark-filled' : 'bookmark', array( 'size' => 16 ) ); ?>
		</button>
		<?php
	}

	/**
	 * AJAX handler to toggle a bookmark in {$wpdb->prefix}pdt_bookmarks.
	 *
	 * @return void
	 */
	public function ajax_toggle_bookmark(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Inicia sesión para guardar favoritos.', 'portal-de-trabajo' ) ), 401 );
		}

		$post_id   = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$post      = get_post( $post_id );
		$user_id   = get_current_user_id();

		if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, array( 'pdt_job', 'pdt_resume' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Elemento no válido.', 'portal-de-trabajo' ) ), 404 );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'pdt_bookmarks';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE user_id = %d AND post_id = %d",
				$user_id,
				$post_id
			)
		);

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->delete( $table, array( 'id' => (int) $existing ), array( '%d' ) );
			wp_send_json_success(
				array(
					'bookmarked' => false,
					'icon'       => Icons::get( 'bookmark', array( 'size' => 16 ) ),
					'message'    => __( 'Eliminado de favoritos.', 'portal-de-trabajo' ),
				)
			);
		}

		$note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['note'] ) ) : '';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			array(
				'user_id'       => $user_id,
				'post_id'       => $post_id,
				'post_type'     => $post->post_type,
				'bookmark_note' => $note,
				'created_at'    => current_time( 'mysql', true ),
				'updated_at'    => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s' )
		);

		wp_send_json_success(
			array(
				'bookmarked' => true,
				'icon'       => Icons::get( 'bookmark-filled', array( 'size' => 16 ) ),
				'message'    => __( 'Guardado en tus favoritos.', 'portal-de-trabajo' ),
			)
		);
	}

	/**
	 * AJAX handler to save or update a private bookmark note.
	 *
	 * @return void
	 */
	public function ajax_save_note(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Sesión expirada.', 'portal-de-trabajo' ) ), 401 );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$note    = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['note'] ) ) : '';

		global $wpdb;
		$table = $wpdb->prefix . 'pdt_bookmarks';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$table,
			array(
				'bookmark_note' => $note,
				'updated_at'    => current_time( 'mysql', true ),
			),
			array(
				'user_id' => get_current_user_id(),
				'post_id' => $post_id,
			),
			array( '%s', '%s' ),
			array( '%d', '%d' )
		);

		wp_send_json_success( array( 'message' => __( 'Nota privada guardada.', 'portal-de-trabajo' ) ) );
	}

	/**
	 * Shortcode [pdt_my_bookmarks] with clean tabs and company logos / candidate photos.
	 *
	 * @return string
	 */
	public function render_my_bookmarks_shortcode(): string {
		if ( ! is_user_logged_in() ) {
			return sprintf(
				'<div class="pdt-wrap pdt-auth-notice"><p>%s</p><a class="pdt-btn pdt-btn--primary" href="%s">%s</a></div>',
				esc_html__( 'Inicia sesión para ver tus ofertas y currículums guardados.', 'portal-de-trabajo' ),
				esc_url( wp_login_url( (string) get_permalink() ) ),
				esc_html__( 'Iniciar sesión', 'portal-de-trabajo' )
			);
		}

		global $wpdb;
		$table = $wpdb->prefix . 'pdt_bookmarks';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id = %d ORDER BY created_at DESC",
				get_current_user_id()
			)
		);

		$job_bookmarks    = array();
		$resume_bookmarks = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$post = get_post( (int) $row->post_id );
				if ( ! $post instanceof \WP_Post || 'trash' === $post->post_status ) {
					continue;
				}
				$entry = array(
					'post' => $post,
					'note' => (string) ( $row->bookmark_note ?? '' ),
				);
				if ( 'pdt_resume' === $row->post_type ) {
					$resume_bookmarks[] = $entry;
				} else {
					$job_bookmarks[] = $entry;
				}
			}
		}

		return Template_Loader::get_template_html(
			'bookmarks/my-bookmarks.php',
			array(
				'job_bookmarks'    => $job_bookmarks,
				'resume_bookmarks' => $resume_bookmarks,
			)
		);
	}
}
