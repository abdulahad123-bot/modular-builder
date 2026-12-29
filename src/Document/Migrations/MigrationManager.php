<?php
/**
 * Migration manager for Modular Builder documents.
 *
 * @package ModularBuilder\Document\Migrations
 */

declare( strict_types=1 );

namespace ModularBuilder\Document\Migrations;

use InvalidArgumentException;
use ModularBuilder\Document\Document;

/**
 * Class MigrationManager.
 */
class MigrationManager {

	/**
	 * Registered migration instances keyed by source version.
	 *
	 * @var array<int, MigrationInterface>
	 */
	private array $migrations = array();

	/**
	 * Register a migration.
	 *
	 * @param MigrationInterface $migration Migration instance.
	 */
	public function register_migration( MigrationInterface $migration ): void {
		$this->migrations[ $migration->get_source_version() ] = $migration;
	}

	/**
	 * Migrate raw document array to target schema version.
	 *
	 * @param array<string, mixed> $document_data  Raw document data.
	 * @param int                  $target_version Desired schema version (default: CURRENT_SCHEMA_VERSION).
	 * @return array<string, mixed>
	 * @throws InvalidArgumentException When migration path cannot be satisfied.
	 */
	public function migrate( array $document_data, int $target_version = Document::CURRENT_SCHEMA_VERSION ): array {
		$current_version = isset( $document_data['schemaVersion'] ) ? (int) $document_data['schemaVersion'] : 1;

		if ( $current_version === $target_version ) {
			return $document_data;
		}

		if ( $current_version > $target_version ) {
			throw new InvalidArgumentException(
				sprintf( 'Document schema version %d is newer than target version %d.', $current_version, $target_version )
			);
		}

		while ( $current_version < $target_version ) {
			if ( ! isset( $this->migrations[ $current_version ] ) ) {
				throw new InvalidArgumentException(
					sprintf( 'No migration found from schema version %d to %d.', $current_version, $current_version + 1 )
				);
			}

			$migration                      = $this->migrations[ $current_version ];
			$document_data                  = $migration->migrate( $document_data );
			$current_version                = $migration->get_target_version();
			$document_data['schemaVersion'] = $current_version;
		}

		return $document_data;
	}
}
