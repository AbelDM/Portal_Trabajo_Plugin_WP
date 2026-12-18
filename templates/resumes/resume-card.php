<?php
/**
 * Overridable template: Candidate Resume Card.
 *
 * Theme override path: your-theme/portal-de-trabajo/resumes/resume-card.php
 *
 * @var \WP_Post             $resume
 * @var array<string, mixed> $meta
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

use PortalDeTrabajo\Icons;
use PortalDeTrabajo\Modules\Jobs\Module as Jobs_Module;

defined( 'ABSPATH' ) || exit;

$photo_url = get_the_post_thumbnail_url( $resume->ID, 'thumbnail' );
$initials  = Jobs_Module::get_company_initials( $resume->post_title );
$skills    = array_filter( array_map( 'trim', explode( ',', (string) ( $meta['skills'] ?? '' ) ) ) );
?>
<article class="pdt-resume-card">
	<div class="pdt-resume-card__head">
		<div class="pdt-job-card__logo pdt-avatar--round">
			<?php if ( is_string( $photo_url ) && '' !== $photo_url ) : ?>
				<img src="<?php echo esc_url( $photo_url ); ?>" alt="<?php echo esc_attr( $resume->post_title ); ?>" loading="lazy" />
			<?php else : ?>
				<span class="pdt-logo-fallback" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
			<?php endif; ?>
		</div>
		<div>
			<h3 class="pdt-job-card__title">
				<a href="<?php echo esc_url( (string) get_permalink( $resume->ID ) ); ?>"><?php echo esc_html( $resume->post_title ); ?></a>
			</h3>
			<p class="pdt-job-card__company"><?php echo esc_html( (string) ( $meta['candidate_title'] ?? '' ) ); ?></p>
		</div>
		<div class="pdt-resume-card__bookmark">
			<?php do_action( 'pdt_job_card_actions', $resume->ID, 'pdt_resume' ); ?>
		</div>
	</div>

	<?php if ( ! empty( $meta['location'] ) ) : ?>
		<p class="pdt-meta-item">
			<?php Icons::render( 'map-pin', array( 'size' => 14 ) ); ?>
			<span><?php echo esc_html( (string) $meta['location'] ); ?></span>
		</p>
	<?php endif; ?>

	<?php if ( ! empty( $skills ) ) : ?>
		<div class="pdt-skill-pills">
			<?php foreach ( array_slice( $skills, 0, 5 ) as $skill ) : ?>
				<span class="pdt-tag-pill"><?php echo esc_html( $skill ); ?></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="pdt-resume-card__foot">
		<a href="<?php echo esc_url( (string) get_permalink( $resume->ID ) ); ?>" class="pdt-btn pdt-btn--ghost pdt-btn--sm">
			<?php esc_html_e( 'Ver perfil', 'portal-de-trabajo' ); ?>
			<?php Icons::render( 'arrow-right', array( 'size' => 14 ) ); ?>
		</a>
	</div>
</article>
