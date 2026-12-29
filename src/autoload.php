<?php
/**
 * Standalone PSR-4 autoloader for Modular Builder.
 *
 * @package ModularBuilder
 */

declare( strict_types=1 );

spl_autoload_register(
	function ( string $class_name ): void {
		$prefix   = 'ModularBuilder\\';
		$base_dir = __DIR__ . '/';

		$len = strlen( $prefix );
		if ( 0 !== strncmp( $prefix, $class_name, $len ) ) {
			return;
		}

		$relative_class = substr( $class_name, $len );
		$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);
