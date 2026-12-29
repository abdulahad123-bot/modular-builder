<?php
/**
 * Activator for Modular Builder.
 *
 * @package ModularBuilder\Core
 */

declare( strict_types=1 );

namespace ModularBuilder\Core;

/**
 * Class Activator.
 *
 * Handles activation tasks: custom revisions table creation, capabilities, default options.
 */
class Activator {

	/**
	 * Run activation logic.
	 */
	public static function activate(): void {
		self::create_tables();
		self::set_default_options();
		Capabilities::register_role_capabilities();

		if ( defined( 'MODULAR_BUILDER_VERSION' ) ) {
			update_option( 'modular_builder_version', MODULAR_BUILDER_VERSION );
		}
	}

	/**
	 * Create custom tables via dbDelta and ensure all columns exist.
	 */
	public static function create_tables(): void {
		global $wpdb;

		if ( ! isset( $wpdb ) ) {
			return;
		}

		$table_name      = $wpdb->prefix . 'modular_builder_revisions';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
			post_id BIGINT UNSIGNED NOT NULL,
			parent_id BIGINT UNSIGNED NULL,
			user_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
			author_id BIGINT UNSIGNED NULL,
			created_at DATETIME NOT NULL,
			schema_version INT UNSIGNED NOT NULL DEFAULT 1,
			doc_hash VARCHAR(64) NULL,
			document LONGTEXT NOT NULL,
			document_json LONGTEXT NULL,
			css LONGTEXT NULL,
			note VARCHAR(255) NULL,
			is_autosave TINYINT(1) DEFAULT 0 NOT NULL,
			KEY post_created (post_id, created_at),
			KEY post_autosave (post_id, is_autosave)
		) {$charset_collate};";

		if ( ! function_exists( 'dbDelta' ) && defined( 'ABSPATH' ) ) {
			$upgrade_file = ABSPATH . 'wp-admin/includes/upgrade.php';
			if ( file_exists( $upgrade_file ) ) {
				require_once $upgrade_file;
			}
		}

		if ( function_exists( 'dbDelta' ) ) {
			dbDelta( $sql );
		}

		// Ensure columns exist even if dbDelta did not alter existing table.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing_cols = $wpdb->get_col( "DESCRIBE {$table_name}", 0 );
		if ( is_array( $existing_cols ) && ! empty( $existing_cols ) ) {
			if ( ! in_array( 'user_id', $existing_cols, true ) ) {
				$wpdb->query( "ALTER TABLE {$table_name} ADD COLUMN user_id BIGINT UNSIGNED NOT NULL DEFAULT 1 AFTER post_id" );
			}
			if ( ! in_array( 'document', $existing_cols, true ) ) {
				$wpdb->query( "ALTER TABLE {$table_name} ADD COLUMN document LONGTEXT NOT NULL AFTER doc_hash" );
			}
			if ( ! in_array( 'schema_version', $existing_cols, true ) ) {
				$wpdb->query( "ALTER TABLE {$table_name} ADD COLUMN schema_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER created_at" );
			}
			if ( ! in_array( 'doc_hash', $existing_cols, true ) ) {
				$wpdb->query( "ALTER TABLE {$table_name} ADD COLUMN doc_hash VARCHAR(64) NULL AFTER schema_version" );
			}
		}
		// phpcs:enable
	}

	/**
	 * Set default options if not already configured.
	 */
	public static function set_default_options(): void {
		if ( false === get_option( 'modular_builder_enabled_post_types', false ) ) {
			add_option( 'modular_builder_enabled_post_types', array( 'page' ) );
		}

		if ( false === get_option( 'modular_builder_delete_data_on_uninstall', false ) ) {
			add_option( 'modular_builder_delete_data_on_uninstall', false );
		}
	}
}
