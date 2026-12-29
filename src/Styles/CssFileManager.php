<?php
/**
 * CSS file manager for Modular Builder.
 *
 * Generates and serves per-post CSS files stored under
 * uploads/modular-builder/css/post-{id}.css with content-hash versioning.
 *
 * @package ModularBuilder\Styles
 */

declare( strict_types=1 );

namespace ModularBuilder\Styles;

/**
 * Class CssFileManager.
 */
class CssFileManager {

	/**
	 * Subdirectory inside wp-content/uploads where CSS files are saved.
	 *
	 * @var string
	 */
	public const UPLOADS_SUBDIR = 'modular-builder/css';

	/**
	 * Write compiled CSS to file for a given post.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $css     Compiled CSS rules.
	 * @return bool True if file written successfully.
	 */
	public function write_post_css( int $post_id, string $css ): bool {
		$dir = $this->get_upload_dir();
		if ( ! is_dir( $dir ) ) {
			if ( function_exists( 'wp_mkdir_p' ) ) {
				wp_mkdir_p( $dir );
			} else {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
				mkdir( $dir, 0755, true );
			}
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
		if ( ! is_dir( $dir ) || ! is_writable( $dir ) ) {
			return false;
		}

		$file_path = $this->get_post_css_file_path( $post_id );
		$hash      = $this->calculate_hash( $css );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$written = file_put_contents( $file_path, $css, LOCK_EX );
		if ( false === $written ) {
			return false;
		}

		if ( function_exists( 'update_post_meta' ) ) {
			update_post_meta( $post_id, '_modular_builder_css_hash', $hash );
		}

		return true;
	}

	/**
	 * Get the public URL of the post's CSS file with cache-busting version parameter.
	 * Returns null if the file does not exist on disk, triggering inline fallback.
	 *
	 * @param int $post_id Post ID.
	 * @return string|null
	 */
	public function get_post_css_url( int $post_id ): ?string {
		$file_path = $this->get_post_css_file_path( $post_id );
		if ( ! file_exists( $file_path ) || 0 === filesize( $file_path ) ) {
			return null;
		}

		$base_url = $this->get_upload_url();
		$hash     = '';
		if ( function_exists( 'get_post_meta' ) ) {
			$hash = (string) get_post_meta( $post_id, '_modular_builder_css_hash', true );
		}

		if ( '' === $hash ) {
			// Fallback: file modification time as version.
			$hash = (string) filemtime( $file_path );
		}

		return sprintf( '%s/post-%d.css?ver=%s', $base_url, $post_id, rawurlencode( $hash ) );
	}

	/**
	 * Get absolute file path for a post's CSS file.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public function get_post_css_file_path( int $post_id ): string {
		return $this->get_upload_dir() . sprintf( '/post-%d.css', $post_id );
	}

	/**
	 * Delete CSS file for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public function delete_post_css( int $post_id ): bool {
		$file_path = $this->get_post_css_file_path( $post_id );
		if ( file_exists( $file_path ) ) {
			if ( function_exists( 'wp_delete_file' ) ) {
				wp_delete_file( $file_path );
			} else {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Fallback when wp_delete_file is unavailable.
				unlink( $file_path );
			}
		}

		if ( function_exists( 'delete_post_meta' ) ) {
			delete_post_meta( $post_id, '_modular_builder_css_hash' );
		}

		return true;
	}

	/**
	 * Calculate short content hash for versioning.
	 *
	 * @param string $content CSS content.
	 * @return string
	 */
	public function calculate_hash( string $content ): string {
		return substr( md5( $content ), 0, 8 );
	}

	/**
	 * Get the upload base directory path for Modular Builder CSS.
	 *
	 * @return string
	 */
	protected function get_upload_dir(): string {
		if ( function_exists( 'wp_upload_dir' ) ) {
			$upload = wp_upload_dir();
			if ( ! empty( $upload['basedir'] ) ) {
				return rtrim( (string) $upload['basedir'], '/\\' ) . '/' . self::UPLOADS_SUBDIR;
			}
		}

		// Fallback for standalone/mocked environments.
		if ( defined( 'MODULAR_BUILDER_PLUGIN_DIR' ) ) {
			return MODULAR_BUILDER_PLUGIN_DIR . 'uploads/' . self::UPLOADS_SUBDIR;
		}

		return dirname( __DIR__, 2 ) . '/uploads/' . self::UPLOADS_SUBDIR;
	}

	/**
	 * Get the upload base URL for Modular Builder CSS.
	 *
	 * @return string
	 */
	protected function get_upload_url(): string {
		if ( function_exists( 'wp_upload_dir' ) ) {
			$upload = wp_upload_dir();
			if ( ! empty( $upload['baseurl'] ) ) {
				return rtrim( (string) $upload['baseurl'], '/' ) . '/' . self::UPLOADS_SUBDIR;
			}
		}

		return 'https://example.com/wp-content/uploads/' . self::UPLOADS_SUBDIR;
	}
}
