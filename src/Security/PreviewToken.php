<?php
/**
 * Security Preview Token generator and verifier.
 *
 * @package ModularBuilder\Security
 */

declare( strict_types=1 );

namespace ModularBuilder\Security;

/**
 * Class PreviewToken.
 */
class PreviewToken {

	/**
	 * Default TTL: 15 minutes (900 seconds).
	 *
	 * @var int
	 */
	public const DEFAULT_TTL = 900;

	/**
	 * Generate an HMAC-signed preview token for a post and user.
	 *
	 * @param int $post_id     Post ID.
	 * @param int $user_id     User ID.
	 * @param int $ttl_seconds Time-to-live in seconds (max 900s).
	 * @return string
	 */
	public static function generate( int $post_id, int $user_id, int $ttl_seconds = self::DEFAULT_TTL ): string {
		$ttl        = min( $ttl_seconds, self::DEFAULT_TTL );
		$expires_at = time() + $ttl;

		$payload = array(
			'post_id'    => $post_id,
			'user_id'    => $user_id,
			'expires_at' => $expires_at,
		);

		$payload_json = (string) wp_json_encode( $payload );
		$payload_b64  = self::base64_url_encode( $payload_json );
		$signature    = hash_hmac( 'sha256', $payload_b64, self::get_secret() );

		return $payload_b64 . '.' . $signature;
	}

	/**
	 * Verify a preview token.
	 *
	 * @param string $token   Token to verify.
	 * @param int    $post_id Expected Post ID.
	 * @param int    $user_id Expected User ID.
	 * @return bool True if signature matches, not expired, and matches post & user.
	 */
	public static function verify( string $token, int $post_id, int $user_id ): bool {
		$parts = explode( '.', $token );
		if ( 2 !== count( $parts ) ) {
			return false;
		}

		$payload_b64 = $parts[0];
		$signature   = $parts[1];

		$expected_sig = hash_hmac( 'sha256', $payload_b64, self::get_secret() );
		if ( ! hash_equals( $expected_sig, $signature ) ) {
			return false;
		}

		$payload_json = self::base64_url_decode( $payload_b64 );
		if ( false === $payload_json ) {
			return false;
		}

		$data = json_decode( $payload_json, true );
		if ( ! is_array( $data ) ) {
			return false;
		}

		if ( ! isset( $data['post_id'], $data['user_id'], $data['expires_at'] ) ) {
			return false;
		}

		if ( (int) $data['post_id'] !== $post_id || (int) $data['user_id'] !== $user_id ) {
			return false;
		}

		if ( (int) $data['expires_at'] < time() ) {
			return false;
		}

		return true;
	}

	/**
	 * Verify the token present in the current request for a given post.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_valid_preview_request( int $post_id ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['modular_builder_preview'] ) ) {
			return false;
		}

		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		if ( ! $user_id ) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = ! empty( $_GET['token'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['token'] ) ) : '';
		if ( '' === $token ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$mb_preview = sanitize_text_field( wp_unslash( (string) $_GET['modular_builder_preview'] ) );
			if ( '1' !== $mb_preview ) {
				$token = $mb_preview;
			}
		}

		if ( '' === $token ) {
			return false;
		}

		return self::verify( $token, $post_id, $user_id );
	}

	/**
	 * Get HMAC secret key.
	 *
	 * @return string
	 */
	private static function get_secret(): string {
		if ( defined( 'MODULAR_BUILDER_SECRET' ) && is_string( MODULAR_BUILDER_SECRET ) && '' !== MODULAR_BUILDER_SECRET ) {
			return MODULAR_BUILDER_SECRET;
		}

		if ( function_exists( 'wp_salt' ) ) {
			return (string) wp_salt( 'auth' );
		}

		if ( defined( 'NONCE_KEY' ) && is_string( NONCE_KEY ) && '' !== NONCE_KEY ) {
			return NONCE_KEY;
		}

		return 'modular-builder-default-secret-salt';
	}

	/**
	 * Base64 URL safe encode.
	 *
	 * @param string $data Data to encode.
	 * @return string
	 */
	private static function base64_url_encode( string $data ): string {
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Used for URL-safe token serialization, not obfuscation.
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * Base64 URL safe decode.
	 *
	 * @param string $data Data to decode.
	 * @return string|false
	 */
	private static function base64_url_decode( string $data ) {
		$remainder = strlen( $data ) % 4;
		if ( 0 !== $remainder ) {
			$padlen = 4 - $remainder;
			$data  .= str_repeat( '=', $padlen );
		}
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Used for URL-safe token deserialization, not obfuscation.
		return base64_decode( strtr( $data, '-_', '+/' ), true );
	}
}
