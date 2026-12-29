<?php
/**
 * Document migration interface.
 *
 * @package ModularBuilder\Document\Migrations
 */

declare( strict_types=1 );

namespace ModularBuilder\Document\Migrations;

/**
 * Interface MigrationInterface.
 */
interface MigrationInterface {

	/**
	 * Get source schema version.
	 *
	 * @return int
	 */
	public function get_source_version(): int;

	/**
	 * Get target schema version.
	 *
	 * @return int
	 */
	public function get_target_version(): int;

	/**
	 * Migrate raw document data array from source version to target version.
	 *
	 * @param array<string, mixed> $document_data Document array.
	 * @return array<string, mixed> Migrated document array.
	 */
	public function migrate( array $document_data ): array;
}
