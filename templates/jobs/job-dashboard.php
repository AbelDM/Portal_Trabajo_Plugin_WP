<?php
/**
 * Overridable template: Employer Job Dashboard ([pdt_job_dashboard]).
 *
 * Theme override path: your-theme/portal-de-trabajo/jobs/job-dashboard.php
 *
 * @var array<int, \WP_Post> $jobs
 * @var int                  $active_count
 * @var int                  $total_views
 * @var int                  $new_applications
 * @var string               $submit_url
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Jobs\Analytics;
use PortalDeTrabajo\Modules\Jobs\Module;

defined( 'ABSPATH' ) || exit;

$status_labels = array(
	'publish'         => array( __( 'Activa', 'portal-de-trabajo' ), 'pdt-badge--success' ),
	'pending'         => array( __( 'En revisión', 'portal-de-trabajo' ), 'pdt-badge--warning' ),
	'draft'           => array( __( 'Borrador', 'portal-de-trabajo' ), 'pdt-badge--muted' ),
	'expired'         => array( __( 'Expirada', 'portal-de-trabajo' ), 'pdt-badge--danger' ),
	'filled'          => array( __( 'Cubierta', 'portal-de-trabajo' ), 'pdt-badge--soft' ),
	'pending_payment' => array( __( 'Pendiente de pago', 'portal-de-trabajo' ), 'pdt-badge--warning' ),
);
?>
<div class="pdt-wrap pdt-dashboard" data-pdt-job-dashboard>
	<div class="pdt-kpi-grid">
		<div class="pdt-kpi-card">
			<span class="pdt-kpi-card__icon"><?php Icons::render( 'briefcase', array( 'size' => 20 ) ); ?></span>
			<div>
				<span class="pdt-kpi-card__value"><?php echo esc_html( (string) $active_count ); ?></span>
				<span class="pdt-kpi-card__label"><?php esc_html_e( 'Ofertas activas', 'portal-de-trabajo' ); ?></span>
			</div>
		</div>

		<div class="pdt-kpi-card">
			<span class="pdt-kpi-card__icon"><?php Icons::render( 'eye', array( 'size' => 20 ) ); ?></span>
			<div>
				<span class="pdt-kpi-card__value"><?php echo esc_html( number_format_i18n( $total_views ) ); ?></span>
				<span class="pdt-kpi-card__label"><?php esc_html_e( 'Vistas totales', 'portal-de-trabajo' ); ?></span>
			</div>
		</div>

		<div class="pdt-kpi-card">
			<span class="pdt-kpi-card__icon"><?php Icons::render( 'inbox', array( 'size' => 20 ) ); ?></span>
			<div>
				<span class="pdt-kpi-card__value"><?php echo esc_html( (string) $new_applications ); ?></span>
				<span class="pdt-kpi-card__label"><?php esc_html_e( 'Postulaciones nuevas', 'portal-de-trabajo' ); ?></span>
			</div>
		</div>
	</div>

	<?php if ( empty( $jobs ) ) : ?>
		<div class="pdt-empty-state">
			<?php echo wp_kses( Icons::get_illustration( 'no-jobs' ), Icons::get_allowed_svg_html() ); ?>
			<h3><?php esc_html_e( 'Aún no has publicado ofertas', 'portal-de-trabajo' ); ?></h3>
			<p><?php esc_html_e( 'Crea tu primera vacante en menos de 2 minutos y comienza a recibir candidatos.', 'portal-de-trabajo' ); ?></p>
			<?php if ( '' !== $submit_url ) : ?>
				<a href="<?php echo esc_url( $submit_url ); ?>" class="pdt-btn pdt-btn--primary">
					<?php Icons::render( 'plus', array( 'size' => 16 ) ); ?>
					<?php esc_html_e( 'Publicar nueva oferta', 'portal-de-trabajo' ); ?>
				</a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="pdt-responsive-table-wrap">
			<table class="pdt-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Oferta', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Estado', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Vistas', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Expira', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Acciones', 'portal-de-trabajo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $jobs as $job ) : ?>
						<?php
						$meta       = Module::get_job_meta( $job->ID );
						$views      = Analytics::get_job_views( $job->ID );
						$st_info    = $status_labels[ $job->post_status ] ?? array( $job->post_status, 'pdt-badge--muted' );
						$edit_link  = '' !== $submit_url ? add_query_arg( 'edit_job', $job->ID, $submit_url ) : get_edit_post_link( $job->ID );
						?>
						<tr data-dashboard-row="<?php echo esc_attr( (string) $job->ID ); ?>">
							<td data-label="<?php esc_attr_e( 'Oferta', 'portal-de-trabajo' ); ?>">
								<a href="<?php echo esc_url( (string) get_permalink( $job->ID ) ); ?>" class="pdt-table__title">
									<?php echo esc_html( $job->post_title ); ?>
								</a>
								<small class="pdt-table__sub"><?php echo esc_html( (string) $meta['company_name'] ); ?></small>
							</td>
							<td data-label="<?php esc_attr_e( 'Estado', 'portal-de-trabajo' ); ?>">
								<span class="pdt-badge <?php echo esc_attr( $st_info[1] ); ?>" data-status-badge>
									<?php echo esc_html( $st_info[0] ); ?>
								</span>
							</td>
							<td data-label="<?php esc_attr_e( 'Vistas', 'portal-de-trabajo' ); ?>">
								<?php echo esc_html( number_format_i18n( $views ) ); ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Expira', 'portal-de-trabajo' ); ?>">
								<?php echo esc_html( '' !== $meta['expires'] ? $meta['expires'] : '—' ); ?>
							</td>
							<td data-label="<?php esc_attr_e( 'Acciones', 'portal-de-trabajo' ); ?>">
								<div class="pdt-row-actions">
									<?php if ( $edit_link ) : ?>
										<a href="<?php echo esc_url( $edit_link ); ?>" class="pdt-icon-btn" title="<?php esc_attr_e( 'Editar', 'portal-de-trabajo' ); ?>">
											<?php Icons::render( 'edit', array( 'size' => 15 ) ); ?>
										</a>
									<?php endif; ?>

									<button type="button" class="pdt-icon-btn" data-pdt-dash-action="duplicate" data-job-id="<?php echo esc_attr( (string) $job->ID ); ?>" title="<?php esc_attr_e( 'Duplicar', 'portal-de-trabajo' ); ?>">
										<?php Icons::render( 'copy', array( 'size' => 15 ) ); ?>
									</button>

									<?php if ( 'expired' === $job->post_status ) : ?>
										<button type="button" class="pdt-btn pdt-btn--primary pdt-btn--xs" data-pdt-dash-action="renew" data-job-id="<?php echo esc_attr( (string) $job->ID ); ?>">
											<?php Icons::render( 'refresh', array( 'size' => 14 ) ); ?>
											<span><?php esc_html_e( 'Renovar', 'portal-de-trabajo' ); ?></span>
										</button>
									<?php else : ?>
										<button type="button" class="pdt-icon-btn" data-pdt-dash-action="toggle_filled" data-job-id="<?php echo esc_attr( (string) $job->ID ); ?>" title="<?php echo 'filled' === $job->post_status ? esc_attr__( 'Reabrir oferta', 'portal-de-trabajo' ) : esc_attr__( 'Marcar como cubierta', 'portal-de-trabajo' ); ?>">
											<?php Icons::render( 'check-circle', array( 'size' => 15 ) ); ?>
										</button>
									<?php endif; ?>

									<button type="button" class="pdt-icon-btn pdt-icon-btn--danger" data-pdt-dash-action="delete" data-job-id="<?php echo esc_attr( (string) $job->ID ); ?>" title="<?php esc_attr_e( 'Eliminar', 'portal-de-trabajo' ); ?>">
										<?php Icons::render( 'trash', array( 'size' => 15 ) ); ?>
									</button>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
