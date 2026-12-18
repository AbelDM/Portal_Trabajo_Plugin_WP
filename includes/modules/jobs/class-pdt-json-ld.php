<?php
/**
 * Automatic Schema.org JobPosting JSON-LD generator for Google Jobs SEO.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

namespace PortalDeTrabajo\Modules\Jobs;

use PortalDeTrabajo\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Json_Ld
 */
final class Json_Ld {

	/**
	 * Registers head hook to output JSON-LD on single job pages.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'wp_head', array( self::class, 'output_job_posting_schema' ), 20 );
	}

	/**
	 * Outputs the JobPosting structured data script tag on single pdt_job posts.
	 *
	 * @return void
	 */
	public static function output_job_posting_schema(): void {
		if ( ! is_singular( 'pdt_job' ) ) {
			return;
		}

		if ( ! Plugin::instance()->get_option( 'job_enable_json_ld', true ) ) {
			return;
		}

		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
			return;
		}

		$schema = self::build_schema( $post );

		/**
		 * Filters the JobPosting JSON-LD array before encoding.
		 *
		 * @param array<string, mixed> $schema Schema data.
		 * @param \WP_Post             $post   Job post object.
		 */
		$schema = (array) apply_filters( 'pdt_job_posting_json_ld', $schema, $post );

		echo "\n<script type=\"application/ld+json\">\n";
		echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		echo "\n</script>\n";
	}

	/**
	 * Builds the Schema.org JobPosting structured data array.
	 *
	 * @param \WP_Post $post Job post object.
	 * @return array<string, mixed>
	 */
	public static function build_schema( \WP_Post $post ): array {
		$job_id       = $post->ID;
		$company_name = (string) get_post_meta( $job_id, '_pdt_company_name', true );
		$company_web  = (string) get_post_meta( $job_id, '_pdt_company_website', true );
		$location     = (string) get_post_meta( $job_id, '_pdt_job_location', true );
		$modality     = (string) get_post_meta( $job_id, '_pdt_job_modality', true );
		$expires      = (string) get_post_meta( $job_id, '_pdt_job_expires', true );
		$deadline     = (string) get_post_meta( $job_id, '_pdt_application_deadline', true );
		$salary_min   = (string) get_post_meta( $job_id, '_pdt_salary_min', true );
		$salary_max   = (string) get_post_meta( $job_id, '_pdt_salary_max', true );
		$currency     = (string) get_post_meta( $job_id, '_pdt_salary_currency', true );
		$salary_unit  = (string) get_post_meta( $job_id, '_pdt_salary_unit', true );

		$valid_through = '' !== $deadline ? $deadline : $expires;
		$logo_url      = get_the_post_thumbnail_url( $job_id, 'medium' );

		$hiring_org = array(
			'@type' => 'Organization',
			'name'  => '' !== $company_name ? $company_name : get_bloginfo( 'name' ),
		);

		if ( '' !== $company_web ) {
			$hiring_org['sameAs'] = esc_url_raw( $company_web );
		}

		if ( is_string( $logo_url ) && '' !== $logo_url ) {
			$hiring_org['logo'] = esc_url_raw( $logo_url );
		}

		$schema = array(
			'@context'           => 'https://schema.org/',
			'@type'              => 'JobPosting',
			'title'              => wp_strip_all_tags( get_the_title( $post ) ),
			'description'        => wp_kses_post( apply_filters( 'the_content', $post->post_content ) ),
			'identifier'         => array(
				'@type' => 'PropertyValue',
				'name'  => $hiring_org['name'],
				'value' => (string) $job_id,
			),
			'datePosted'         => get_post_time( 'c', true, $post ),
			'hiringOrganization' => $hiring_org,
			'directApply'        => true,
		);

		if ( '' !== $valid_through ) {
			$timestamp = strtotime( $valid_through );
			if ( false !== $timestamp ) {
				$schema['validThrough'] = gmdate( 'c', $timestamp );
			}
		}

		// Map employment types from taxonomy terms.
		$types = wp_get_post_terms( $job_id, 'pdt_job_type', array( 'fields' => 'slugs' ) );
		if ( ! is_wp_error( $types ) && ! empty( $types ) ) {
			$mapped = array();
			foreach ( $types as $slug ) {
				$mapped[] = match ( $slug ) {
					'tiempo-completo', 'full-time' => 'FULL_TIME',
					'medio-tiempo', 'part-time'    => 'PART_TIME',
					'freelance', 'contractor'      => 'CONTRACTOR',
					'temporal', 'temporary'        => 'TEMPORARY',
					'practicas', 'internship'      => 'INTERN',
					default                        => 'OTHER',
				};
			}
			$schema['employmentType'] = array_values( array_unique( $mapped ) );
		}

		// Location / Remote work mapping.
		if ( 'remote' === $modality ) {
			$schema['jobLocationType'] = 'TELECOMMUTE';
			if ( '' !== $location ) {
				$schema['applicantLocationRequirements'] = array(
					'@type' => 'Country',
					'name'  => $location,
				);
			}
		} elseif ( '' !== $location ) {
			$schema['jobLocation'] = array(
				'@type'   => 'Place',
				'address' => array(
					'@type'           => 'PostalAddress',
					'addressLocality' => $location,
				),
			);
		}

		// Base salary mapping.
		if ( '' !== $salary_min || '' !== $salary_max ) {
			$unit_map = array(
				'HOUR'  => 'HOUR',
				'DAY'   => 'DAY',
				'WEEK'  => 'WEEK',
				'MONTH' => 'MONTH',
				'YEAR'  => 'YEAR',
			);
			$unit     = $unit_map[ strtoupper( $salary_unit ) ] ?? 'MONTH';
			$val      = array(
				'@type'    => 'QuantitativeValue',
				'unitText' => $unit,
			);

			if ( '' !== $salary_min && '' !== $salary_max ) {
				$val['minValue'] = (float) $salary_min;
				$val['maxValue'] = (float) $salary_max;
			} elseif ( '' !== $salary_min ) {
				$val['value'] = (float) $salary_min;
			} else {
				$val['value'] = (float) $salary_max;
			}

			$schema['baseSalary'] = array(
				'@type'    => 'MonetaryAmount',
				'currency' => '' !== $currency ? strtoupper( $currency ) : 'USD',
				'value'    => $val,
			);
		}

		return $schema;
	}
}
