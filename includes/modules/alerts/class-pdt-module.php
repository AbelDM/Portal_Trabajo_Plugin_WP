<?php
/**
 * Job Alerts Module.
 *
 * Adds a 1-click alert creation modal on the search page supporting both
 * registered users and guests (with verified email), admin moderation columns,
 * and automated WP-Cron HTML digest emails (daily, weekly, biweekly, monthly).
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Alerts;

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Applications\Module as Applications_Module;
use PortalDeTrabajo\Modules\Jobs\Module as Jobs_Module;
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
		add_action( 'pdt_jobs_toolbar_actions', array( $this, 'render_alert_trigger_and_modal' ) );
		add_action( 'wp_ajax_pdt_create_alert', array( $this, 'ajax_create_alert' ) );
		add_action( 'wp_ajax_nopriv_pdt_create_alert', array( $this, 'ajax_create_alert' ) );

		add_action( 'init', array( $this, 'handle_verify_and_unsubscribe' ) );
		add_action( 'pdt_process_job_alerts', array( $this, 'process_scheduled_alerts' ) );

		// Admin moderation columns.
		add_filter( 'manage_pdt_alert_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_pdt_alert_posts_custom_column', array( $this, 'admin_column_content' ), 10, 2 );
	}

	/**
	 * Renders the "Crear alerta" button in the search toolbar and the modal markup.
	 *
	 * @return void
	 */
	public function render_alert_trigger_and_modal(): void {
		$settings = Plugin::instance()->get_settings();
		if ( ! is_user_logged_in() && empty( $settings['alerts_allow_guests'] ) ) {
			return;
		}

		?>
		<button type="button" class="pdt-btn pdt-btn--secondary pdt-btn--sm" data-pdt-open-modal="pdt-alert-modal" data-pdt-sync-alert-filters>
			<?php Icons::render( 'bell', array( 'size' => 15 ) ); ?>
			<span><?php esc_html_e( 'Crear alerta', 'portal-de-trabajo' ); ?></span>
		</button>
		<?php
		Template_Loader::get_template(
			'alerts/alert-modal.php',
			array(
				'is_logged_in' => is_user_logged_in(),
				'user_email'   => is_user_logged_in() ? wp_get_current_user()->user_email : '',
			)
		);
	}

	/**
	 * AJAX handler for creating a job alert (registered user or guest with email verification).
	 *
	 * @return void
	 */
	public function ajax_create_alert(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		$settings     = Plugin::instance()->get_settings();
		$is_logged_in = is_user_logged_in();

		if ( ! $is_logged_in && empty( $settings['alerts_allow_guests'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Inicia sesión para crear alertas de empleo.', 'portal-de-trabajo' ) ), 401 );
		}

		$name      = sanitize_text_field( wp_unslash( (string) ( $_POST['alert_name'] ?? '' ) ) );
		$keywords  = sanitize_text_field( wp_unslash( (string) ( $_POST['keywords'] ?? '' ) ) );
		$location  = sanitize_text_field( wp_unslash( (string) ( $_POST['location'] ?? '' ) ) );
		$modality  = sanitize_key( wp_unslash( (string) ( $_POST['modality'] ?? '' ) ) );
		$category  = sanitize_title( wp_unslash( (string) ( $_POST['category'] ?? '' ) ) );
		$frequency = in_array( $_POST['frequency'] ?? 'weekly', array( 'daily', 'weekly', 'biweekly', 'monthly' ), true )
			? sanitize_key( wp_unslash( (string) $_POST['frequency'] ) )
			: 'weekly';

		$email = $is_logged_in
			? wp_get_current_user()->user_email
			: sanitize_email( wp_unslash( (string) ( $_POST['guest_email'] ?? '' ) ) );

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Ingresa un correo electrónico válido para recibir la alerta.', 'portal-de-trabajo' ) ), 400 );
		}

		if ( '' === $name ) {
			$name = '' !== $keywords ? $keywords : __( 'Alerta de empleo', 'portal-de-trabajo' );
		}

		$moderate = ! empty( $settings['alerts_moderate_new'] ) && ! current_user_can( 'manage_options' );
		$verified = $is_logged_in ? '1' : '0';
		$status   = ( $moderate || '0' === $verified ) ? 'pending' : 'publish';

		$alert_id = wp_insert_post(
			array(
				'post_type'   => 'pdt_alert',
				'post_title'  => $name,
				'post_status' => $status,
				'post_author' => $is_logged_in ? get_current_user_id() : 0,
			),
			true
		);

		if ( is_wp_error( $alert_id ) ) {
			wp_send_json_error( array( 'message' => $alert_id->get_error_message() ), 500 );
		}

		$alert_id          = (int) $alert_id;
		$verify_token      = wp_generate_password( 28, false, false );
		$unsubscribe_token = wp_generate_password( 28, false, false );

		update_post_meta( $alert_id, '_pdt_alert_email', $email );
		update_post_meta( $alert_id, '_pdt_alert_keywords', $keywords );
		update_post_meta( $alert_id, '_pdt_alert_location', $location );
		update_post_meta( $alert_id, '_pdt_alert_modality', $modality );
		update_post_meta( $alert_id, '_pdt_alert_category', $category );
		update_post_meta( $alert_id, '_pdt_alert_frequency', $frequency );
		update_post_meta( $alert_id, '_pdt_alert_verified', $verified );
		update_post_meta( $alert_id, '_pdt_alert_verify_token', $verify_token );
		update_post_meta( $alert_id, '_pdt_alert_unsub_token', $unsubscribe_token );
		update_post_meta( $alert_id, '_pdt_alert_last_sent', 0 );

		// Send verification email to guest users.
		if ( '0' === $verified ) {
			$verify_url = add_query_arg(
				array(
					'pdt_verify_alert' => $alert_id,
					'token'            => $verify_token,
				),
				home_url( '/' )
			);

			$body = sprintf(
				'<h2>%1$s</h2><p>%2$s</p><p><a href="%3$s" style="display:inline-block;padding:12px 20px;background:#4F46E5;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;">%4$s</a></p>',
				esc_html__( 'Confirma tu alerta de empleo', 'portal-de-trabajo' ),
				esc_html( sprintf( __( 'Haz clic en el siguiente botón para activar tu alerta "%s" y empezar a recibir nuevas ofertas.', 'portal-de-trabajo' ), $name ) ),
				esc_url( $verify_url ),
				esc_html__( 'Verificar mi correo y activar alerta', 'portal-de-trabajo' )
			);

			wp_mail(
				$email,
				sprintf( __( 'Confirma tu alerta de empleo en %s', 'portal-de-trabajo' ), get_bloginfo( 'name' ) ),
				Applications_Module::wrap_email_shell( $body ),
				array( 'Content-Type: text/html; charset=UTF-8' )
			);

			wp_send_json_success(
				array(
					'message' => __( '¡Casi listo! Te enviamos un correo para confirmar tu alerta de empleo.', 'portal-de-trabajo' ),
				)
			);
		}

		wp_send_json_success(
			array(
				'message' => $moderate
					? __( 'Alerta creada. Quedó pendiente de aprobación por el administrador.', 'portal-de-trabajo' )
					: __( '¡Alerta creada! Te avisaremos cuando se publiquen nuevas ofertas.', 'portal-de-trabajo' ),
			)
		);
	}

	/**
	 * Handles guest email verification (?pdt_verify_alert=ID&token=...) and 1-click unsubscribe.
	 *
	 * @return void
	 */
	public function handle_verify_and_unsubscribe(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Token-authenticated email links.
		if ( isset( $_GET['pdt_verify_alert'], $_GET['token'] ) ) {
			$alert_id = absint( $_GET['pdt_verify_alert'] );
			$token    = sanitize_text_field( wp_unslash( (string) $_GET['token'] ) );
			$stored   = (string) get_post_meta( $alert_id, '_pdt_alert_verify_token', true );

			if ( '' !== $stored && hash_equals( $stored, $token ) ) {
				update_post_meta( $alert_id, '_pdt_alert_verified', '1' );
				delete_post_meta( $alert_id, '_pdt_alert_verify_token' );
				$moderate = ! empty( Plugin::instance()->get_option( 'alerts_moderate_new', false ) );
				if ( ! $moderate ) {
					wp_update_post( array( 'ID' => $alert_id, 'post_status' => 'publish' ) );
				}
				wp_die(
					esc_html__( '¡Tu correo fue verificado y tu alerta de empleo ya está activa!', 'portal-de-trabajo' ),
					esc_html__( 'Alerta confirmada', 'portal-de-trabajo' ),
					array( 'response' => 200 )
				);
			}
		}

		if ( isset( $_GET['pdt_unsubscribe_alert'], $_GET['token'] ) ) {
			$alert_id = absint( $_GET['pdt_unsubscribe_alert'] );
			$token    = sanitize_text_field( wp_unslash( (string) $_GET['token'] ) );
			$stored   = (string) get_post_meta( $alert_id, '_pdt_alert_unsub_token', true );

			if ( '' !== $stored && hash_equals( $stored, $token ) ) {
				wp_trash_post( $alert_id );
				wp_die(
					esc_html__( 'Te diste de baja de esta alerta de empleo correctamente.', 'portal-de-trabajo' ),
					esc_html__( 'Suscripción cancelada', 'portal-de-trabajo' ),
					array( 'response' => 200 )
				);
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}

	/**
	 * WP-Cron processor that sends HTML digest emails for due job alerts.
	 *
	 * @return void
	 */
	public function process_scheduled_alerts(): void {
		$alerts = get_posts(
			array(
				'post_type'      => 'pdt_alert',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'meta_query'     => array(
					array(
						'key'   => '_pdt_alert_verified',
						'value' => '1',
					),
				),
			)
		);

		$now = time();

		foreach ( $alerts as $alert ) {
			$frequency = (string) ( get_post_meta( $alert->ID, '_pdt_alert_frequency', true ) ?: 'weekly' );
			$last_sent = (int) get_post_meta( $alert->ID, '_pdt_alert_last_sent', true );
			$interval  = match ( $frequency ) {
				'daily'    => DAY_IN_SECONDS,
				'biweekly' => 14 * DAY_IN_SECONDS,
				'monthly'  => 30 * DAY_IN_SECONDS,
				default    => WEEK_IN_SECONDS,
			};

			if ( $last_sent > 0 && ( $now - $last_sent ) < $interval ) {
				continue;
			}

			$email = (string) get_post_meta( $alert->ID, '_pdt_alert_email', true );
			if ( ! is_email( $email ) ) {
				continue;
			}

			$query_args = Jobs_Module::build_query_args(
				array(
					'keywords' => (string) get_post_meta( $alert->ID, '_pdt_alert_keywords', true ),
					'location' => (string) get_post_meta( $alert->ID, '_pdt_alert_location', true ),
					'modality' => (string) get_post_meta( $alert->ID, '_pdt_alert_modality', true ),
					'category' => (string) get_post_meta( $alert->ID, '_pdt_alert_category', true ),
					'per_page' => 10,
					'paged'    => 1,
				)
			);

			if ( $last_sent > 0 ) {
				$query_args['date_query'] = array(
					array(
						'after'     => gmdate( 'Y-m-d H:i:s', $last_sent ),
						'inclusive' => false,
					),
				);
			}

			$jobs = new \WP_Query( $query_args );
			if ( ! $jobs->have_posts() ) {
				update_post_meta( $alert->ID, '_pdt_alert_last_sent', $now );
				continue;
			}

			$items_html = '';
			while ( $jobs->have_posts() ) {
				$jobs->the_post();
				$jid  = get_the_ID();
				$meta = Jobs_Module::get_job_meta( (int) $jid );
				$items_html .= sprintf(
					'<div style="padding:14px;border:1px solid #E5E7EB;border-radius:10px;margin-bottom:12px;">'
					. '<a href="%1$s" style="font-size:16px;font-weight:700;color:#111827;text-decoration:none;">%2$s</a>'
					. '<div style="color:#6B7280;font-size:13px;margin-top:4px;">%3$s &middot; %4$s</div>'
					. '</div>',
					esc_url( (string) get_permalink() ),
					esc_html( get_the_title() ),
					esc_html( '' !== $meta['company_name'] ? $meta['company_name'] : get_bloginfo( 'name' ) ),
					esc_html( Jobs_Module::get_modality_label( (string) $meta['modality'] ) )
				);
			}
			wp_reset_postdata();

			$unsub_token = (string) get_post_meta( $alert->ID, '_pdt_alert_unsub_token', true );
			$unsub_url   = add_query_arg(
				array(
					'pdt_unsubscribe_alert' => $alert->ID,
					'token'                 => $unsub_token,
				),
				home_url( '/' )
			);

			$body = sprintf(
				'<h2>%1$s</h2><p>%2$s</p>%3$s<p style="margin-top:20px;font-size:12px;color:#6B7280;"><a href="%4$s">%5$s</a></p>',
				esc_html( sprintf( __( 'Nuevas ofertas para "%s"', 'portal-de-trabajo' ), $alert->post_title ) ),
				esc_html__( 'Encontramos estas oportunidades recientes que coinciden con tu alerta:', 'portal-de-trabajo' ),
				$items_html,
				esc_url( $unsub_url ),
				esc_html__( 'Cancelar esta alerta', 'portal-de-trabajo' )
			);

			wp_mail(
				$email,
				sprintf( __( '[%1$s] Nuevas ofertas: %2$s', 'portal-de-trabajo' ), get_bloginfo( 'name' ), $alert->post_title ),
				Applications_Module::wrap_email_shell( $body ),
				array( 'Content-Type: text/html; charset=UTF-8' )
			);

			update_post_meta( $alert->ID, '_pdt_alert_last_sent', $now );
		}
	}

	/**
	 * Adds moderation columns to the pdt_alert wp-admin list table.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function admin_columns( array $columns ): array {
		return array(
			'cb'              => $columns['cb'] ?? '<input type="checkbox" />',
			'title'           => __( 'Nombre de alerta', 'portal-de-trabajo' ),
			'pdt_alert_email' => __( 'Correo / Usuario', 'portal-de-trabajo' ),
			'pdt_alert_freq'  => __( 'Frecuencia', 'portal-de-trabajo' ),
			'pdt_alert_ver'   => __( 'Verificada', 'portal-de-trabajo' ),
			'date'            => __( 'Creada', 'portal-de-trabajo' ),
		);
	}

	/**
	 * Renders custom column values for pdt_alert in wp-admin.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Alert post ID.
	 * @return void
	 */
	public function admin_column_content( string $column, int $post_id ): void {
		if ( 'pdt_alert_email' === $column ) {
			echo esc_html( (string) get_post_meta( $post_id, '_pdt_alert_email', true ) );
		} elseif ( 'pdt_alert_freq' === $column ) {
			$freq   = (string) get_post_meta( $post_id, '_pdt_alert_frequency', true );
			$labels = array(
				'daily'    => __( 'Diaria', 'portal-de-trabajo' ),
				'weekly'   => __( 'Semanal', 'portal-de-trabajo' ),
				'biweekly' => __( 'Quincenal', 'portal-de-trabajo' ),
				'monthly'  => __( 'Mensual', 'portal-de-trabajo' ),
			);
			echo esc_html( $labels[ $freq ] ?? $freq );
		} elseif ( 'pdt_alert_ver' === $column ) {
			$verified = '1' === (string) get_post_meta( $post_id, '_pdt_alert_verified', true );
			echo $verified ? '<span class="pdt-admin-pill">✓ ' . esc_html__( 'Sí', 'portal-de-trabajo' ) . '</span>' : esc_html__( 'Pendiente', 'portal-de-trabajo' );
		}
	}
}
