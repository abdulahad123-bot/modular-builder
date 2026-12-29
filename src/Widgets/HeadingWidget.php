<?php
/**
 * Heading widget.
 *
 * @package ModularBuilder\Widgets
 */

declare( strict_types=1 );

namespace ModularBuilder\Widgets;

/**
 * Class HeadingWidget.
 */
class HeadingWidget extends AbstractWidget {

	public const NAME = 'heading';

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
		return 'Heading';
	}

	/**
	 * Get widget category.
	 *
	 * @return string
	 */
	public function get_category(): string {
		return 'basic';
	}

	/**
	 * Get widget directory.
	 *
	 * @return string
	 */
	public function get_directory(): string {
		if ( defined( 'MODULAR_BUILDER_PLUGIN_DIR' ) ) {
			return MODULAR_BUILDER_PLUGIN_DIR . 'widgets/heading';
		}
		return dirname( __DIR__, 2 ) . '/widgets/heading';
	}

	/**
	 * Whether heading supports children.
	 *
	 * @return bool
	 */
	public function supports_children(): bool {
		return false;
	}
}
