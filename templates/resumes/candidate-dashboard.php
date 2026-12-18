<?php
/**
 * Overridable template: Candidate Dashboard ([pdt_candidate_dashboard]).
 *
 * Theme override path: your-theme/portal-de-trabajo/resumes/candidate-dashboard.php
 *
 * @var array<int, \WP_Post> $resumes
 * @var string               $submit_url
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Resumes\Module;

defined( 'ABSPATH' ) || exit;
?>
<div class="pdt-wrap pdt-dashboard" data-pdt-candidate-dashboard>
	<?php if ( empty( $resumes ) ) : ?>
		<div class="pdt-empty-state">
			<?php echo wp_kses( Icons::get_illustration( 'no-resumes' ), Icons::get_allowed_svg_html() ); ?>
			<h3><?php esc_html_e( 'Aún no has creado un currículum', 'portal-de-trabajo' ); ?></h3>
			<p><?php esc_html_e( 'Crea tu perfil profesional para postular en un clic y ser encontrado por empleadores.', 'portal-de-trabajo' ); ?></p>
			<?php if ( '' !== $submit_url ) : ?>
				<a href="<?php echo esc_url( $submit_url ); ?>" class="pdt-btn pdt-btn--primary">
					<?php Icons::render( 'plus', array( 'size' => 16 ) ); ?>
					<?php esc_html_e( 'Crear mi currículum', 'portal-de-trabajo' ); ?>
				</a>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="pdt-responsive-table-wrap">
			<table class="pdt-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Currículum', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Estado', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Privacidad de contacto y CV', 'portal-de-trabajo' ); ?></th>
						<th><?php esc_html_e( 'Acciones', 'portal-de-trabajo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $resumes as $res ) : ?>
						<?php
						$meta      = Module::get_resume_meta( $res->ID );
						$edit_link = '' !== $submit_url ? add_query_arg( 'edit_resume', $res->ID, $submit_url ) : get_edit_post_link( $res->ID );
						?>
						<tr data-resume-row="<?php echo esc_attr( (string) $res->ID ); ?>">
							<td data-label="<?php esc_attr_e( 'Currículum', 'portal-de-trabajo' ); ?>">
								<a href="<?php echo esc_url( (string) get_permalink( $res->ID ) ); ?>" class="pdt-table__title">
									<?php echo esc_html( $res->post_title ); ?>
								</a>
								<small class="pdt-table__sub"><?php echo esc_html( (string) $meta['candidate_title'] ); ?></small>
							</td>
							<td data-label="<?php esc_attr_e( 'Estado', 'portal-de-trabajo' ); ?>">
								<span class="pdt-badge <?php echo 'publish' === $res->post_status ? 'pdt-badge--success' : 'pdt-badge--muted'; ?>">
									<?php
									echo esc_html(
										match ( $res->post_status ) {
											'publish' => __( 'Visible', 'portal-de-trabajo' ),
											'hidden'  => __( 'Oculto', 'portal-de-trabajo' ),
											'pending' => __( 'En revisión', 'portal-de-trabajo' ),
											default   => $res->post_status,
										}
									);
									?>
								</span>
							</td>
							<td data-label="<?php esc_attr_e( 'Privacidad', 'portal-de-trabajo' ); ?>">
								<select class="pdt-select pdt-select--sm" data-pdt-resume-privacy data-resume-id="<?php echo esc_attr( (string) $res->ID ); ?>">
									<option value="employers" <?php selected( $meta['privacy'], 'employers' ); ?>><?php esc_html_e( 'Solo empleadores', 'portal-de-trabajo' ); ?></option>
									<option value="logged_in" <?php selected( $meta['privacy'], 'logged_in' ); ?>><?php esc_html_e( 'Usuarios registrados', 'portal-de-trabajo' ); ?></option>
									<option value="public" <?php selected( $meta['privacy'], 'public' ); ?>><?php esc_html_e( 'Público', 'portal-de-trabajo' ); ?></option>
								</select>
							</td>
							<td data-label="<?php esc_attr_e( 'Acciones', 'portal-de-trabajo' ); ?>">
								<div class="pdt-row-actions">
									<?php if ( $edit_link ) : ?>
										<a href="<?php echo esc_url( $edit_link ); ?>" class="pdt-icon-btn" title="<?php esc_attr_e( 'Editar', 'portal-de-trabajo' ); ?>">
											<?php Icons::render( 'edit', array( 'size' => 15 ) ); ?>
										</a>
									<?php endif; ?>
									<button type="button" class="pdt-icon-btn" data-pdt-resume-action="toggle_hidden" data-resume-id="<?php echo esc_attr( (string) $res->ID ); ?>" title="<?php esc_attr_e( 'Alternar visibilidad', 'portal-de-trabajo' ); ?>">
										<?php Icons::render( 'eye', array( 'size' => 15 ) ); ?>
									</button>
									<button type="button" class="pdt-icon-btn pdt-icon-btn--danger" data-pdt-resume-action="delete" data-resume-id="<?php echo esc_attr( (string) $res->ID ); ?>" title="<?php esc_attr_e( 'Eliminar', 'portal-de-trabajo' ); ?>">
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
