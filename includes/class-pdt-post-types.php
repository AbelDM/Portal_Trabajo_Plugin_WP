<?php
/**
 * Custom Post Types, Custom Post Statuses, and Taxonomies registration.
 *
 * Registers:
 * - CPTs: pdt_job, pdt_resume, pdt_application, pdt_alert
 * - Statuses: pending_payment, expired, preview, filled, hidden,
 *             pdt_new, pdt_interviewed, pdt_offer, pdt_hired, pdt_archived
 * - Taxonomies: pdt_job_category, pdt_job_type, pdt_job_tag, pdt_resume_category
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo;

defined( 'ABSPATH' ) || exit;

/**
 * Class Post_Types
 */
final class Post_Types {

	/**
	 * Hooks registration callbacks into WordPress.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register_post_types' ), 5 );
		add_action( 'init', array( self::class, 'register_post_statuses' ), 6 );
		add_action( 'init', array( self::class, 'register_taxonomies' ), 7 );
		add_filter( 'display_post_states', array( self::class, 'display_post_states' ), 10, 2 );
	}

	/**
	 * Registers all plugin Custom Post Types.
	 *
	 * @return void
	 */
	public static function register_post_types(): void {
		// Avoid slug conflict if a WordPress Page with slug 'convocatorias' already exists.
		$existing_page = get_page_by_path( 'convocatorias', OBJECT, 'page' );
		$has_archive   = ( $existing_page instanceof \WP_Post && 'trash' !== $existing_page->post_status ) ? false : 'convocatorias';

		// 1. Convocatorias (pdt_job) - managed exclusively from the website admin.
		register_post_type(
			'pdt_job',
			array(
				'labels'              => array(
					'name'                  => __( 'Convocatorias', 'portal-de-trabajo' ),
					'singular_name'         => __( 'Convocatoria', 'portal-de-trabajo' ),
					'menu_name'             => __( 'Convocatorias', 'portal-de-trabajo' ),
					'all_items'             => __( 'Todas las convocatorias', 'portal-de-trabajo' ),
					'add_new'               => __( 'Añadir convocatoria', 'portal-de-trabajo' ),
					'add_new_item'          => __( 'Añadir nueva convocatoria', 'portal-de-trabajo' ),
					'edit_item'             => __( 'Editar convocatoria', 'portal-de-trabajo' ),
					'new_item'              => __( 'Nueva convocatoria', 'portal-de-trabajo' ),
					'view_item'             => __( 'Ver convocatoria', 'portal-de-trabajo' ),
					'search_items'          => __( 'Buscar convocatorias', 'portal-de-trabajo' ),
					'not_found'             => __( 'No se encontraron convocatorias.', 'portal-de-trabajo' ),
					'not_found_in_trash'    => __( 'No hay convocatorias en la papelera.', 'portal-de-trabajo' ),
					'featured_image'        => __( 'Imagen de la convocatoria', 'portal-de-trabajo' ),
					'set_featured_image'    => __( 'Establecer imagen de la convocatoria', 'portal-de-trabajo' ),
					'remove_featured_image' => __( 'Quitar imagen', 'portal-de-trabajo' ),
					'use_featured_image'    => __( 'Usar como imagen de la convocatoria', 'portal-de-trabajo' ),
				),
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => true,
				'show_in_rest'        => true,
				'rest_base'           => 'convocatorias',
				'menu_position'       => 26,
				'menu_icon'           => Icons::get_admin_menu_icon_uri(),
				'has_archive'         => $has_archive,
				'rewrite'             => array(
					'slug'       => 'convocatorias',
					'with_front' => false,
				),
				'supports'            => array( 'title', 'editor', 'author', 'thumbnail', 'custom-fields', 'revisions' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);

		$plugin = Plugin::instance();

		// 2. Resumes (pdt_resume).
		register_post_type(
			'pdt_resume',
			array(
				'labels'              => array(
					'name'                  => __( 'Currículums', 'portal-de-trabajo' ),
					'singular_name'         => __( 'Currículum', 'portal-de-trabajo' ),
					'menu_name'             => __( 'Currículums', 'portal-de-trabajo' ),
					'all_items'             => __( 'Currículums', 'portal-de-trabajo' ),
					'add_new'               => __( 'Añadir currículum', 'portal-de-trabajo' ),
					'add_new_item'          => __( 'Añadir nuevo currículum', 'portal-de-trabajo' ),
					'edit_item'             => __( 'Editar currículum', 'portal-de-trabajo' ),
					'new_item'              => __( 'Nuevo currículum', 'portal-de-trabajo' ),
					'view_item'             => __( 'Ver currículum', 'portal-de-trabajo' ),
					'search_items'          => __( 'Buscar currículums', 'portal-de-trabajo' ),
					'not_found'             => __( 'No se encontraron currículums.', 'portal-de-trabajo' ),
					'not_found_in_trash'    => __( 'No hay currículums en la papelera.', 'portal-de-trabajo' ),
					'featured_image'        => __( 'Foto del candidato', 'portal-de-trabajo' ),
					'set_featured_image'    => __( 'Establecer foto', 'portal-de-trabajo' ),
					'remove_featured_image' => __( 'Quitar foto', 'portal-de-trabajo' ),
					'use_featured_image'    => __( 'Usar como foto', 'portal-de-trabajo' ),
				),
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => $plugin->is_module_enabled( 'resumes' ),
				'show_in_menu'        => $plugin->is_module_enabled( 'resumes' ) ? 'edit.php?post_type=pdt_job' : false,
				'show_in_rest'        => true,
				'rest_base'           => 'pdt-resumes',
				'has_archive'         => _x( 'curriculums', 'Resume archive slug', 'portal-de-trabajo' ),
				'rewrite'             => array(
					'slug'       => _x( 'curriculum', 'Single resume slug', 'portal-de-trabajo' ),
					'with_front' => false,
				),
				'supports'            => array( 'title', 'editor', 'author', 'thumbnail', 'custom-fields' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);

		// 3. Applications (pdt_application) - linked to pdt_job via post_parent.
		register_post_type(
			'pdt_application',
			array(
				'labels'              => array(
					'name'               => __( 'Postulaciones', 'portal-de-trabajo' ),
					'singular_name'      => __( 'Postulación', 'portal-de-trabajo' ),
					'menu_name'          => __( 'Postulaciones', 'portal-de-trabajo' ),
					'all_items'          => __( 'Postulaciones', 'portal-de-trabajo' ),
					'edit_item'          => __( 'Ver / Editar postulación', 'portal-de-trabajo' ),
					'search_items'       => __( 'Buscar postulaciones', 'portal-de-trabajo' ),
					'not_found'          => __( 'No se encontraron postulaciones.', 'portal-de-trabajo' ),
					'not_found_in_trash' => __( 'No hay postulaciones en la papelera.', 'portal-de-trabajo' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => $plugin->is_module_enabled( 'applications' ),
				'show_in_menu'        => $plugin->is_module_enabled( 'applications' ) ? 'edit.php?post_type=pdt_job' : false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'rewrite'             => false,
				'supports'            => array( 'title', 'editor', 'author', 'custom-fields' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);

		// 4. Job Alerts (pdt_alert) - linked to user or guest email.
		register_post_type(
			'pdt_alert',
			array(
				'labels'              => array(
					'name'               => __( 'Alertas de empleo', 'portal-de-trabajo' ),
					'singular_name'      => __( 'Alerta de empleo', 'portal-de-trabajo' ),
					'menu_name'          => __( 'Alertas de empleo', 'portal-de-trabajo' ),
					'all_items'          => __( 'Alertas de empleo', 'portal-de-trabajo' ),
					'add_new_item'       => __( 'Añadir nueva alerta', 'portal-de-trabajo' ),
					'edit_item'          => __( 'Editar alerta', 'portal-de-trabajo' ),
					'search_items'       => __( 'Buscar alertas', 'portal-de-trabajo' ),
					'not_found'          => __( 'No se encontraron alertas.', 'portal-de-trabajo' ),
					'not_found_in_trash' => __( 'No hay alertas en la papelera.', 'portal-de-trabajo' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => $plugin->is_module_enabled( 'alerts' ),
				'show_in_menu'        => $plugin->is_module_enabled( 'alerts' ) ? 'edit.php?post_type=pdt_job' : false,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => false,
				'rewrite'             => false,
				'supports'            => array( 'title', 'author', 'custom-fields' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * Registers custom post statuses for jobs, resumes, and applications.
	 *
	 * @return void
	 */
	public static function register_post_statuses(): void {
		$statuses = array(
			// Shared / Job & Resume statuses.
			'pending_payment' => array(
				'label'                     => _x( 'Pendiente de pago', 'Post status', 'portal-de-trabajo' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Pendiente de pago <span class="count">(%s)</span>', 'Pendientes de pago <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			'expired'         => array(
				'label'                     => _x( 'Expirada', 'Post status', 'portal-de-trabajo' ),
				'public'                    => false,
				'protected'                 => true,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Expirada <span class="count">(%s)</span>', 'Expiradas <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			'preview'         => array(
				'label'                     => _x( 'Vista previa', 'Post status', 'portal-de-trabajo' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => false,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Vista previa <span class="count">(%s)</span>', 'Vistas previas <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			'filled'          => array(
				'label'                     => _x( 'Cubierta', 'Post status', 'portal-de-trabajo' ),
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Cubierta <span class="count">(%s)</span>', 'Cubiertas <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			'hidden'          => array(
				'label'                     => _x( 'Oculto', 'Post status', 'portal-de-trabajo' ),
				'public'                    => false,
				'protected'                 => true,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Oculto <span class="count">(%s)</span>', 'Ocultos <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			// Application pipeline statuses.
			'pdt_new'         => array(
				'label'                     => _x( 'Nueva', 'Application status', 'portal-de-trabajo' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Nueva <span class="count">(%s)</span>', 'Nuevas <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			'pdt_interviewed' => array(
				'label'                     => _x( 'Entrevistada', 'Application status', 'portal-de-trabajo' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Entrevistada <span class="count">(%s)</span>', 'Entrevistadas <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			'pdt_offer'       => array(
				'label'                     => _x( 'Oferta enviada', 'Application status', 'portal-de-trabajo' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Oferta enviada <span class="count">(%s)</span>', 'Ofertas enviadas <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			'pdt_hired'       => array(
				'label'                     => _x( 'Contratada', 'Application status', 'portal-de-trabajo' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Contratada <span class="count">(%s)</span>', 'Contratadas <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
			'pdt_archived'    => array(
				'label'                     => _x( 'Archivada', 'Application status', 'portal-de-trabajo' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => false,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of items. */
				'label_count'               => _n_noop( 'Archivada <span class="count">(%s)</span>', 'Archivadas <span class="count">(%s)</span>', 'portal-de-trabajo' ),
			),
		);

		foreach ( $statuses as $status_key => $args ) {
			register_post_status( $status_key, $args );
		}
	}

	/**
	 * Registers all plugin taxonomies.
	 *
	 * @return void
	 */
	public static function register_taxonomies(): void {
		// 1. Job Categories (pdt_job_category).
		register_taxonomy(
			'pdt_job_category',
			array( 'pdt_job' ),
			array(
				'labels'            => array(
					'name'              => __( 'Categorías de empleo', 'portal-de-trabajo' ),
					'singular_name'     => __( 'Categoría de empleo', 'portal-de-trabajo' ),
					'menu_name'         => __( 'Categorías', 'portal-de-trabajo' ),
					'all_items'         => __( 'Todas las categorías', 'portal-de-trabajo' ),
					'edit_item'         => __( 'Editar categoría', 'portal-de-trabajo' ),
					'add_new_item'      => __( 'Añadir nueva categoría', 'portal-de-trabajo' ),
					'search_items'      => __( 'Buscar categorías', 'portal-de-trabajo' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'         => _x( 'categoria-convocatoria', 'Job category slug', 'portal-de-trabajo' ),
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);

		// 2. Job Types (pdt_job_type).
		register_taxonomy(
			'pdt_job_type',
			array( 'pdt_job' ),
			array(
				'labels'            => array(
					'name'          => __( 'Tipos de empleo', 'portal-de-trabajo' ),
					'singular_name' => __( 'Tipo de empleo', 'portal-de-trabajo' ),
					'menu_name'     => __( 'Tipos de empleo', 'portal-de-trabajo' ),
					'all_items'     => __( 'Todos los tipos', 'portal-de-trabajo' ),
					'edit_item'     => __( 'Editar tipo', 'portal-de-trabajo' ),
					'add_new_item'  => __( 'Añadir nuevo tipo', 'portal-de-trabajo' ),
					'search_items'  => __( 'Buscar tipos', 'portal-de-trabajo' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => _x( 'tipo-convocatoria', 'Job type slug', 'portal-de-trabajo' ),
					'with_front' => false,
				),
			)
		);

		// 3. Job Tags / Skills (pdt_job_tag).
		register_taxonomy(
			'pdt_job_tag',
			array( 'pdt_job' ),
			array(
				'labels'            => array(
					'name'                       => __( 'Etiquetas / Habilidades', 'portal-de-trabajo' ),
					'singular_name'              => __( 'Etiqueta', 'portal-de-trabajo' ),
					'menu_name'                  => __( 'Etiquetas', 'portal-de-trabajo' ),
					'all_items'                  => __( 'Todas las etiquetas', 'portal-de-trabajo' ),
					'edit_item'                  => __( 'Editar etiqueta', 'portal-de-trabajo' ),
					'add_new_item'               => __( 'Añadir nueva etiqueta', 'portal-de-trabajo' ),
					'search_items'               => __( 'Buscar etiquetas', 'portal-de-trabajo' ),
					'separate_items_with_commas' => __( 'Separa las habilidades o tecnologías con comas', 'portal-de-trabajo' ),
				),
				'hierarchical'      => false,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => _x( 'habilidad', 'Job tag slug', 'portal-de-trabajo' ),
					'with_front' => false,
				),
			)
		);

		// 4. Resume Categories (pdt_resume_category).
		register_taxonomy(
			'pdt_resume_category',
			array( 'pdt_resume' ),
			array(
				'labels'            => array(
					'name'          => __( 'Categorías de CV', 'portal-de-trabajo' ),
					'singular_name' => __( 'Categoría de CV', 'portal-de-trabajo' ),
					'menu_name'     => __( 'Categorías de CV', 'portal-de-trabajo' ),
					'all_items'     => __( 'Todas las categorías de CV', 'portal-de-trabajo' ),
					'edit_item'     => __( 'Editar categoría de CV', 'portal-de-trabajo' ),
					'add_new_item'  => __( 'Añadir categoría de CV', 'portal-de-trabajo' ),
					'search_items'  => __( 'Buscar categorías de CV', 'portal-de-trabajo' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'         => _x( 'categoria-cv', 'Resume category slug', 'portal-de-trabajo' ),
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);
	}

	/**
	 * Displays readable post state labels in WordPress admin list tables.
	 *
	 * @param array<string, string> $post_states Existing post states.
	 * @param \WP_Post              $post        Current post object.
	 * @return array<string, string>
	 */
	public static function display_post_states( array $post_states, \WP_Post $post ): array {
		$plugin_types = array( 'pdt_job', 'pdt_resume', 'pdt_application', 'pdt_alert' );
		if ( ! in_array( $post->post_type, $plugin_types, true ) ) {
			return $post_states;
		}

		$labels = array(
			'pending_payment' => __( 'Pendiente de pago', 'portal-de-trabajo' ),
			'expired'         => __( 'Expirada', 'portal-de-trabajo' ),
			'preview'         => __( 'Vista previa', 'portal-de-trabajo' ),
			'filled'          => __( 'Cubierta', 'portal-de-trabajo' ),
			'hidden'          => __( 'Oculto', 'portal-de-trabajo' ),
			'pdt_new'         => __( 'Nueva', 'portal-de-trabajo' ),
			'pdt_interviewed' => __( 'Entrevistada', 'portal-de-trabajo' ),
			'pdt_offer'       => __( 'Oferta enviada', 'portal-de-trabajo' ),
			'pdt_hired'       => __( 'Contratada', 'portal-de-trabajo' ),
			'pdt_archived'    => __( 'Archivada', 'portal-de-trabajo' ),
		);

		if ( isset( $labels[ $post->post_status ] ) ) {
			$post_states[ $post->post_status ] = $labels[ $post->post_status ];
		}

		return $post_states;
	}

	/**
	 * Returns human-readable labels for application pipeline statuses.
	 *
	 * @return array<string, string>
	 */
	public static function get_application_statuses(): array {
		return array(
			'pdt_new'         => __( 'Nueva', 'portal-de-trabajo' ),
			'pdt_interviewed' => __( 'Entrevistada', 'portal-de-trabajo' ),
			'pdt_offer'       => __( 'Oferta enviada', 'portal-de-trabajo' ),
			'pdt_hired'       => __( 'Contratada', 'portal-de-trabajo' ),
			'pdt_archived'    => __( 'Archivada', 'portal-de-trabajo' ),
		);
	}
}
