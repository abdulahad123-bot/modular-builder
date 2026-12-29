<?php
/**
 * Migration from Schema v1 to v2.
 *
 * @package ModularBuilder\Document\Migrations
 */

declare( strict_types=1 );

namespace ModularBuilder\Document\Migrations;

/**
 * Class Migration001To002.
 */
class Migration001To002 implements MigrationInterface {

	/**
	 * Source version.
	 *
	 * @return int
	 */
	public function get_source_version(): int {
		return 1;
	}

	/**
	 * Target version.
	 *
	 * @return int
	 */
	public function get_target_version(): int {
		return 2;
	}

	/**
	 * Migrate document data.
	 *
	 * @param array<string, mixed> $document_data Document array.
	 * @return array<string, mixed>
	 */
	public function migrate( array $document_data ): array {
		// Example v1 -> v2 schema transformation: ensuring meta object exists.
		if ( ! isset( $document_data['meta'] ) || ! is_array( $document_data['meta'] ) ) {
			$document_data['meta'] = array(
				'createdWith' => '0.1.0',
				'revision'    => 1,
			);
		}

		$document_data['schemaVersion'] = 2;
		return $document_data;
	}
}
