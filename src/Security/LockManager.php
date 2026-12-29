<?php
/**
 * Concurrency lock manager for Modular Builder documents.
 *
 * @package ModularBuilder\Security
 */

declare( strict_types=1 );

namespace ModularBuilder\Security;

/**
 * Class LockManager.
 *
 * Manages post edit locks to prevent multiple editors from overwriting each other.
 */
class LockManager {

	public const META_KEY = '_modular_builder_edit_lock';

	/**
	 * Lock timeout in seconds (default: 150 seconds = 2.5 minutes).
	 */
	public const TIMEOUT_SECONDS = 150;

	/**
	 * Check if a document is locked by another user.
	 *
	 * @param int $post_id         Post ID.
	 * @param int $current_user_id Current user ID.
	 * @return array<string, mixed>|null Lock details array if locked by another user, null otherwise.
	 */
	public function check_lock( int $post_id, int $current_user_id ): ?array {
		$lock_val = get_post_meta( $post_id, self::META_KEY, true );

		if ( empty( $lock_val ) || ! is_string( $lock_val ) ) {
			return null;
		}

		$parts = explode( ':', $lock_val );
		if ( 2 !== count( $parts ) ) {
			return null;
		}

		$locked_time = (int) $parts[0];
		$locked_user = (int) $parts[1];

		// If the lock has expired, it is no longer locked.
		if ( time() - $locked_time > self::TIMEOUT_SECONDS ) {
			return null;
		}

		// If locked by the current user, it is not locked by another user.
		if ( $locked_user === $current_user_id ) {
			return null;
		}

		$user      = get_userdata( $locked_user );
		$user_name = $user ? $user->display_name : sprintf( 'User #%d', $locked_user );

		return array(
			'user_id'     => $locked_user,
			'user_name'   => $user_name,
			'locked_time' => $locked_time,
			'expires_in'  => max( 0, self::TIMEOUT_SECONDS - ( time() - $locked_time ) ),
		);
	}

	/**
	 * Acquire or refresh lock for the given user.
	 *
	 * @param int $post_id Post ID.
	 * @param int $user_id User ID.
	 * @return bool True on success.
	 */
	public function set_lock( int $post_id, int $user_id ): bool {
		$value = sprintf( '%d:%d', time(), $user_id );
		return (bool) update_post_meta( $post_id, self::META_KEY, $value );
	}

	/**
	 * Release lock if held by the given user.
	 *
	 * @param int $post_id Post ID.
	 * @param int $user_id User ID.
	 * @return bool True if released or not locked.
	 */
	public function release_lock( int $post_id, int $user_id ): bool {
		$lock_val = get_post_meta( $post_id, self::META_KEY, true );

		if ( empty( $lock_val ) || ! is_string( $lock_val ) ) {
			return true;
		}

		$parts = explode( ':', $lock_val );
		if ( 2 === count( $parts ) && (int) $parts[1] === $user_id ) {
			return delete_post_meta( $post_id, self::META_KEY );
		}

		return false;
	}

	/**
	 * Forcefully takeover lock from another user.
	 *
	 * @param int $post_id Post ID.
	 * @param int $user_id User ID taking over.
	 * @return bool True on success.
	 */
	public function takeover_lock( int $post_id, int $user_id ): bool {
		return $this->set_lock( $post_id, $user_id );
	}
}
