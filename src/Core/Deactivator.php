<?php
/**
 * Deactivator for Modular Builder.
 *
 * @package ModularBuilder\Core
 */

declare( strict_types=1 );

namespace ModularBuilder\Core;

/**
 * Class Deactivator.
 *
 * Handles plugin deactivation. Per spec, deactivation preserves all data.
 */
class Deactivator {

	/**
	 * Run deactivation tasks.
	 */
	public static function deactivate(): void {
		// No data loss on deactivation per spec.
	}
}
