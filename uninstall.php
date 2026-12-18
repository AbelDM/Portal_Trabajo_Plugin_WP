<?php
/**
 * Uninstall handler for Portal de trabajo.
 *
 * Cleans up database tables, options, and transients only if the user explicitly
 * opted in via the "Eliminar datos al desinstalar" setting.
 *
 * @package PortalDeTrabajo
 */

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$pdt_settings = get_option( 'pdt_settings', array() );
$pdt_delete   = is_array( $pdt_settings ) && ! empty( $pdt_settings['delete_data_on_uninstall'] );

if ( ! $pdt_delete ) {
	return;
}

global $wpdb;

// Drop custom tables.
$pdt_tables = array(
	$wpdb->prefix . 'pdt_bookmarks',
	$wpdb->prefix . 'pdt_analytics',
	$wpdb->prefix . 'pdt_user_packages',
);

foreach ( $pdt_tables as $pdt_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS `{$pdt_table}`" );
}

// Delete plugin options and transients.
delete_option( 'pdt_settings' );
delete_option( 'pdt_db_version' );
delete_option( 'pdt_installed_at' );
delete_option( 'pdt_application_form_fields' );
delete_transient( 'pdt_github_update_info' );

// Clear scheduled hooks.
wp_clear_scheduled_hook( 'pdt_daily_maintenance' );
wp_clear_scheduled_hook( 'pdt_process_job_alerts' );

// Remove custom roles.
remove_role( 'pdt_employer' );
remove_role( 'pdt_candidate' );
