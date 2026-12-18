<?php
/**
 * Monetization Module (Paid Listings).
 *
 * Supports optional WooCommerce integration (pdt_job_package & pdt_resume_package products)
 * as well as a direct payment mode ready for Stripe Checkout and PayPal without WooCommerce.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Monetization;

use PortalDeTrabajo\Plugin;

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
		add_shortcode( 'pdt_packages', array( $this, 'render_packages_shortcode' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'wp_ajax_pdt_create_direct_checkout', array( $this, 'ajax_create_direct_checkout' ) );

		// Optional WooCommerce integration (zero hard dependency).
		if ( class_exists( 'WooCommerce' ) ) {
			add_filter( 'product_type_selector', array( $this, 'register_wc_product_types' ) );
			add_action( 'woocommerce_product_options_general_product_data', array( $this, 'render_wc_package_fields' ) );
			add_action( 'woocommerce_process_product_meta', array( $this, 'save_wc_package_fields' ) );
			add_action( 'woocommerce_order_status_completed', array( $this, 'grant_wc_order_packages' ) );
		}
	}

	/**
	 * Registers pdt_job_package and pdt_resume_package product types in WooCommerce.
	 *
	 * @param array<string, string> $types Existing product types.
	 * @return array<string, string>
	 */
	public function register_wc_product_types( array $types ): array {
		$types['pdt_job_package']    = __( 'Paquete de Ofertas (Portal de trabajo)', 'portal-de-trabajo' );
		$types['pdt_resume_package'] = __( 'Paquete de Currículums (Portal de trabajo)', 'portal-de-trabajo' );
		return $types;
	}

	/**
	 * Renders package configuration fields on WooCommerce product edit screen.
	 *
	 * @return void
	 */
	public function render_wc_package_fields(): void {
		if ( ! function_exists( 'woocommerce_wp_text_input' ) || ! function_exists( 'woocommerce_wp_checkbox' ) ) {
			return;
		}

		echo '<div class="options_group show_if_pdt_job_package show_if_pdt_resume_package">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_pdt_package_limit',
				'label'       => __( 'Límite de publicaciones (0 = ilimitado)', 'portal-de-trabajo' ),
				'type'        => 'number',
				'desc_tip'    => true,
				'description' => __( 'Cantidad de ofertas o currículums incluidos en este paquete.', 'portal-de-trabajo' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_pdt_package_duration',
				'label'       => __( 'Duración de cada publicación (días)', 'portal-de-trabajo' ),
				'type'        => 'number',
				'value'       => get_post_meta( get_the_ID(), '_pdt_package_duration', true ) ?: '30',
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => '_pdt_package_featured',
				'label'       => __( 'Marcar como Destacado', 'portal-de-trabajo' ),
				'description' => __( 'Las publicaciones creadas con este paquete se resaltarán en la parte superior.', 'portal-de-trabajo' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Saves WooCommerce package metadata.
	 *
	 * @param int $post_id Product ID.
	 * @return void
	 */
	public function save_wc_package_fields( int $post_id ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce save_post hook.
		if ( isset( $_POST['_pdt_package_limit'] ) ) {
			update_post_meta( $post_id, '_pdt_package_limit', absint( $_POST['_pdt_package_limit'] ) );
		}
		if ( isset( $_POST['_pdt_package_duration'] ) ) {
			update_post_meta( $post_id, '_pdt_package_duration', max( 1, absint( $_POST['_pdt_package_duration'] ) ) );
		}
		update_post_meta( $post_id, '_pdt_package_featured', ! empty( $_POST['_pdt_package_featured'] ) ? 'yes' : 'no' );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Grants user package credits in {$wpdb->prefix}pdt_user_packages when a WooCommerce order completes.
	 *
	 * @param int $order_id WooCommerce Order ID.
	 * @return void
	 */
	public function grant_wc_order_packages( int $order_id ): void {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_pdt_packages_granted' ) ) {
			return;
		}

		$user_id = (int) $order->get_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}
			$type = $product->get_type();
			if ( ! in_array( $type, array( 'pdt_job_package', 'pdt_resume_package' ), true ) ) {
				continue;
			}

			$product_id = (int) $product->get_id();
			$limit      = absint( get_post_meta( $product_id, '_pdt_package_limit', true ) );
			$duration   = max( 1, absint( get_post_meta( $product_id, '_pdt_package_duration', true ) ?: 30 ) );
			$featured   = 'yes' === get_post_meta( $product_id, '_pdt_package_featured', true ) ? 1 : 0;
			$qty        = max( 1, (int) $item->get_quantity() );

			for ( $i = 0; $i < $qty; $i++ ) {
				self::grant_user_package(
					array(
						'user_id'          => $user_id,
						'product_id'       => $product_id,
						'order_id'         => $order_id,
						'package_type'     => 'pdt_resume_package' === $type ? 'resume' : 'job_listing',
						'package_name'     => $product->get_name(),
						'package_limit'    => $limit,
						'package_duration' => $duration,
						'package_featured' => $featured,
						'payment_gateway'  => 'woocommerce',
					)
				);
			}
		}

		$order->update_meta_data( '_pdt_packages_granted', '1' );
		$order->save();
	}

	/**
	 * Inserts a new active package record into {$wpdb->prefix}pdt_user_packages.
	 *
	 * @param array<string, mixed> $data Package fields.
	 * @return int Inserted row ID.
	 */
	public static function grant_user_package( array $data ): int {
		global $wpdb;
		$table = $wpdb->prefix . 'pdt_user_packages';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			array(
				'user_id'          => absint( $data['user_id'] ?? 0 ),
				'product_id'       => absint( $data['product_id'] ?? 0 ),
				'order_id'         => absint( $data['order_id'] ?? 0 ),
				'package_type'     => sanitize_key( (string) ( $data['package_type'] ?? 'job_listing' ) ),
				'package_name'     => sanitize_text_field( (string) ( $data['package_name'] ?? '' ) ),
				'package_limit'    => absint( $data['package_limit'] ?? 1 ),
				'package_count'    => 0,
				'package_duration' => max( 1, absint( $data['package_duration'] ?? 30 ) ),
				'package_featured' => ! empty( $data['package_featured'] ) ? 1 : 0,
				'payment_gateway'  => sanitize_key( (string) ( $data['payment_gateway'] ?? 'manual' ) ),
				'status'           => 'active',
				'created_at'       => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Retrieves active packages with remaining credits for a user.
	 *
	 * @param int    $user_id      User ID.
	 * @param string $package_type Package type: job_listing or resume.
	 * @return array<int, object>
	 */
	public static function get_user_active_packages( int $user_id, string $package_type = 'job_listing' ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'pdt_user_packages';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id = %d AND package_type = %s AND status = 'active' AND (package_limit = 0 OR package_count < package_limit) ORDER BY created_at ASC",
				$user_id,
				$package_type
			)
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Consumes one credit from an active user package.
	 *
	 * @param int $package_id Row ID in pdt_user_packages.
	 * @param int $user_id    Owner user ID.
	 * @return bool
	 */
	public static function consume_package_credit( int $package_id, int $user_id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'pdt_user_packages';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$pkg = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d AND user_id = %d AND status = 'active'",
				$package_id,
				$user_id
			)
		);

		if ( ! $pkg ) {
			return false;
		}

		$new_count = (int) $pkg->package_count + 1;
		$limit     = (int) $pkg->package_limit;
		$status    = ( $limit > 0 && $new_count >= $limit ) ? 'exhausted' : 'active';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$table,
			array(
				'package_count' => $new_count,
				'status'        => $status,
			),
			array( 'id' => $package_id ),
			array( '%d', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Registers REST webhook routes for direct Stripe / PayPal mode.
	 *
	 * @return void
	 */
	public function register_rest_routes(): void {
		register_rest_route(
			'pdt/v1',
			'/webhooks/stripe',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_stripe_webhook' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'pdt/v1',
			'/webhooks/paypal',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle_paypal_webhook' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Creates a Stripe Checkout session in direct mode (no WooCommerce required).
	 *
	 * @return void
	 */
	public function ajax_create_direct_checkout(): void {
		check_ajax_referer( 'pdt_frontend_nonce', 'nonce' );

		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Inicia sesión para adquirir un paquete.', 'portal-de-trabajo' ) ), 401 );
		}

		$settings   = Plugin::instance()->get_settings();
		$secret_key = (string) ( $settings['stripe_secret_key'] ?? '' );
		if ( '' === $secret_key ) {
			wp_send_json_error( array( 'message' => __( 'Configura tu clave secreta de Stripe en Ajustes > Pagos.', 'portal-de-trabajo' ) ), 400 );
		}

		$plan_name = sanitize_text_field( wp_unslash( (string) ( $_POST['plan_name'] ?? __( 'Paquete Destacado', 'portal-de-trabajo' ) ) ) );
		$amount    = max( 100, absint( $_POST['amount_cents'] ?? 2900 ) );
		$currency  = strtolower( sanitize_text_field( (string) ( $settings['job_default_currency'] ?? 'USD' ) ) );

		$response = wp_remote_post(
			'https://api.stripe.com/v1/checkout/sessions',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $secret_key,
				),
				'body'    => array(
					'mode'                                           => 'payment',
					'success_url'                                    => add_query_arg( 'pdt_payment', 'success', home_url( '/' ) ),
					'cancel_url'                                     => add_query_arg( 'pdt_payment', 'cancelled', home_url( '/' ) ),
					'client_reference_id'                            => (string) get_current_user_id(),
					'line_items[0][quantity]'                        => 1,
					'line_items[0][price_data][currency]'            => $currency,
					'line_items[0][price_data][unit_amount]'         => $amount,
					'line_items[0][price_data][product_data][name]'  => $plan_name,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ), 500 );
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['url'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No se pudo iniciar la sesión de pago en Stripe.', 'portal-de-trabajo' ) ), 400 );
		}

		wp_send_json_success( array( 'checkout_url' => esc_url_raw( (string) $data['url'] ) ) );
	}

	/**
	 * Stripe webhook endpoint (checkout.session.completed).
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function handle_stripe_webhook( \WP_REST_Request $request ): \WP_REST_Response {
		$payload = json_decode( (string) $request->get_body(), true );
		if ( ! is_array( $payload ) || ( $payload['type'] ?? '' ) !== 'checkout.session.completed' ) {
			return new \WP_REST_Response( array( 'received' => true ), 200 );
		}

		$session = $payload['data']['object'] ?? array();
		$user_id = absint( $session['client_reference_id'] ?? 0 );
		if ( $user_id > 0 ) {
			self::grant_user_package(
				array(
					'user_id'          => $user_id,
					'package_type'     => 'job_listing',
					'package_name'     => __( 'Paquete Stripe', 'portal-de-trabajo' ),
					'package_limit'    => 1,
					'package_duration' => (int) Plugin::instance()->get_option( 'job_duration_days', 30 ),
					'package_featured' => 1,
					'payment_gateway'  => 'stripe',
				)
			);
		}

		return new \WP_REST_Response( array( 'granted' => $user_id > 0 ), 200 );
	}

	/**
	 * PayPal webhook endpoint.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response
	 */
	public function handle_paypal_webhook( \WP_REST_Request $request ): \WP_REST_Response {
		$payload = json_decode( (string) $request->get_body(), true );
		if ( ! is_array( $payload ) || ( $payload['event_type'] ?? '' ) !== 'CHECKOUT.ORDER.APPROVED' ) {
			return new \WP_REST_Response( array( 'received' => true ), 200 );
		}

		$user_id = absint( $payload['resource']['purchase_units'][0]['custom_id'] ?? 0 );
		if ( $user_id > 0 ) {
			self::grant_user_package(
				array(
					'user_id'          => $user_id,
					'package_type'     => 'job_listing',
					'package_name'     => __( 'Paquete PayPal', 'portal-de-trabajo' ),
					'package_limit'    => 1,
					'package_duration' => (int) Plugin::instance()->get_option( 'job_duration_days', 30 ),
					'package_featured' => 1,
					'payment_gateway'  => 'paypal',
				)
			);
		}

		return new \WP_REST_Response( array( 'granted' => $user_id > 0 ), 200 );
	}

	/**
	 * Shortcode [pdt_packages] showing the user's active credits and available pricing cards.
	 *
	 * @return string
	 */
	public function render_packages_shortcode(): string {
		$active_packages = is_user_logged_in() ? self::get_user_active_packages( get_current_user_id(), 'job_listing' ) : array();
		$payment_mode    = (string) Plugin::instance()->get_option( 'payment_mode', 'free' );
		ob_start();
		?>
		<div class="pdt-wrap pdt-packages-wrap">
			<?php if ( ! empty( $active_packages ) ) : ?>
				<div class="pdt-card-surface" style="margin-bottom:20px;">
					<h3><?php esc_html_e( 'Tus paquetes activos', 'portal-de-trabajo' ); ?></h3>
					<ul class="pdt-packages-list">
						<?php foreach ( $active_packages as $pkg ) : ?>
							<li>
								<strong><?php echo esc_html( (string) $pkg->package_name ); ?></strong> —
								<?php
								$remaining = 0 === (int) $pkg->package_limit
									? __( 'Ilimitadas', 'portal-de-trabajo' )
									: sprintf( '%d / %d', (int) $pkg->package_limit - (int) $pkg->package_count, (int) $pkg->package_limit );
								echo esc_html( sprintf( __( 'Créditos disponibles: %s (%d días)', 'portal-de-trabajo' ), $remaining, (int) $pkg->package_duration ) );
								?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php if ( 'direct' === $payment_mode ) : ?>
				<div class="pdt-pricing-grid">
					<div class="pdt-pricing-card">
						<h4><?php esc_html_e( 'Publicación Estándar', 'portal-de-trabajo' ); ?></h4>
						<p class="pdt-pricing-card__price">$19</p>
						<p><?php esc_html_e( '1 oferta activa durante 30 días en el portal.', 'portal-de-trabajo' ); ?></p>
						<button type="button" class="pdt-btn pdt-btn--secondary" data-pdt-direct-checkout data-plan="Publicación Estándar" data-amount="1900">
							<?php esc_html_e( 'Comprar ahora', 'portal-de-trabajo' ); ?>
						</button>
					</div>
					<div class="pdt-pricing-card is-featured">
						<span class="pdt-badge pdt-badge--featured"><?php esc_html_e( 'Recomendado', 'portal-de-trabajo' ); ?></span>
						<h4><?php esc_html_e( 'Publicación Destacada', 'portal-de-trabajo' ); ?></h4>
						<p class="pdt-pricing-card__price">$39</p>
						<p><?php esc_html_e( '1 oferta destacada arriba de las búsquedas por 30 días.', 'portal-de-trabajo' ); ?></p>
						<button type="button" class="pdt-btn pdt-btn--primary" data-pdt-direct-checkout data-plan="Publicación Destacada" data-amount="3900">
							<?php esc_html_e( 'Destacar mi oferta', 'portal-de-trabajo' ); ?>
						</button>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
