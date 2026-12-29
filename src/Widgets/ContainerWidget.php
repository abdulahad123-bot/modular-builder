<?php
/**
 * Container widget.
 *
 * @package ModularBuilder\Widgets
 */

declare( strict_types=1 );

namespace ModularBuilder\Widgets;

/**
 * Class ContainerWidget.
 */
class ContainerWidget extends AbstractWidget {

	public const NAME = 'container';

	/**
	 * Get widget name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return self::NAME;
	}

	/**
	 * Get widget display title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return 'Container';
	}

	/**
	 * Get widget category.
	 *
	 * @return string
	 */
	public function get_category(): string {
		return 'layout';
	}

	/**
	 * Get widget directory.
	 *
	 * @return string
	 */
	public function get_directory(): string {
		if ( defined( 'MODULAR_BUILDER_PLUGIN_DIR' ) ) {
			return MODULAR_BUILDER_PLUGIN_DIR . 'widgets/container';
		}
		return dirname( __DIR__, 2 ) . '/widgets/container';
	}

	/**
	 * Whether container supports children.
	 *
	 * @return bool
	 */
	public function supports_children(): bool {
		return true;
	}
}
