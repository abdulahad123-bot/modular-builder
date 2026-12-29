<?php
/**
 * Capabilities manager for Modular Builder.
 *
 * @package ModularBuilder\Core
 */

declare( strict_types=1 );

namespace ModularBuilder\Core;

/**
 * Class Capabilities.
 *
 * Maps Modular Builder meta capabilities to standard WordPress capabilities.
 */
class Capabilities {

	public const CAP_EDIT          = 'modular_builder_edit';
	public const CAP_MANAGE_GLOBAL = 'modular_builder_manage_global';
	public const CAP_CUSTOM_CODE   = 'modular_builder_custom_code';

	/**
	 * Register capability mapping filter.
	 */
	public function register(): void {
		add_filter( 'map_meta_cap', array( $this, 'map_meta_cap' ), 10, 4 );
	}

	/**
	 * Map custom capabilities to standard WordPress capabilities.
	 *
	 * @param array<int, string> $caps    Primitive capabilities required.
	 * @param string             $cap     Capability being checked.
	 * @param int                $user_id User ID being checked.
	 * @param array<int, mixed>  $args    Context arguments, e.g. post ID.
	 * @return array<int, string>
	 */
	public function map_meta_cap( array $caps, string $cap, int $user_id, array $args ): array {
		if ( self::CAP_EDIT === $cap ) {
			if ( ! empty( $args[0] ) ) {
				$post_id = (int) $args[0];
				if ( function_exists( 'map_meta_cap' ) ) {
					return map_meta_cap( 'edit_post', $user_id, $post_id );
				}
				return array( 'edit_post' );
			}
			if ( function_exists( 'map_meta_cap' ) ) {
				return map_meta_cap( 'edit_posts', $user_id );
			}
			return array( 'edit_posts' );
		}

		if ( self::CAP_MANAGE_GLOBAL === $cap ) {
			return array( 'manage_options' );
		}

		if ( self::CAP_CUSTOM_CODE === $cap ) {
			if ( function_exists( 'map_meta_cap' ) ) {
				return map_meta_cap( 'unfiltered_html', $user_id );
			}
			return array( 'unfiltered_html' );
		}

		return $caps;
	}

	/**
	 * Register capabilities on default WordPress roles.
	 */
	public static function register_role_capabilities(): void {
		if ( ! function_exists( 'get_role' ) ) {
			return;
		}

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( self::CAP_EDIT );
			$admin->add_cap( self::CAP_MANAGE_GLOBAL );
			$admin->add_cap( self::CAP_CUSTOM_CODE );
		}

		$editor = get_role( 'editor' );
		if ( $editor ) {
			$editor->add_cap( self::CAP_EDIT );
		}
	}

	/**
	 * Remove capabilities from default WordPress roles upon uninstall.
	 */
	public static function remove_role_capabilities(): void {
		if ( ! function_exists( 'get_role' ) ) {
			return;
		}

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->remove_cap( self::CAP_EDIT );
			$admin->remove_cap( self::CAP_MANAGE_GLOBAL );
			$admin->remove_cap( self::CAP_CUSTOM_CODE );
		}

		$editor = get_role( 'editor' );
		if ( $editor ) {
			$editor->remove_cap( self::CAP_EDIT );
		}
	}

	/**
	 * Check if current user can edit a specific post with Modular Builder.
	 *
	 * @param int $post_id Post ID to check.
	 * @return bool
	 */
	public static function can_edit( int $post_id ): bool {
		if ( ! function_exists( 'current_user_can' ) ) {
			return true;
		}

		if ( current_user_can( self::CAP_EDIT, $post_id ) ) {
			return true;
		}

		// Fallback to core edit_post capability.
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Check if current user can manage global Modular Builder settings.
	 *
	 * @return bool
	 */
	public static function can_manage_global(): bool {
		if ( ! function_exists( 'current_user_can' ) ) {
			return true;
		}

		if ( current_user_can( self::CAP_MANAGE_GLOBAL ) ) {
			return true;
		}

		// Fallback to core manage_options.
		return current_user_can( 'manage_options' );
	}
}
