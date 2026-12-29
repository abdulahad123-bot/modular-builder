<?php
/**
 * Global classes manager for Modular Builder.
 *
 * @package ModularBuilder\Styles
 */

declare( strict_types=1 );

namespace ModularBuilder\Styles;

/**
 * Class GlobalClassesManager.
 *
 * Manages reusable global class models and compiles them into CSS.
 */
class GlobalClassesManager {

	public const OPTION_KEY = '_modular_builder_classes';

	/**
	 * Compile an array of global class definitions into CSS.
	 *
	 * @param array<int, array<string, mixed>> $classes Array of class objects.
	 * @param StyleCompiler                    $compiler Style compiler instance.
	 * @return string
	 */
	public function compile_classes( array $classes, StyleCompiler $compiler ): string {
		$rules_by_breakpoint = array(
			'base'   => array(),
			'tablet' => array(),
			'mobile' => array(),
		);

		foreach ( $classes as $class_def ) {
			if ( empty( $class_def['slug'] ) || ! is_string( $class_def['slug'] ) ) {
				continue;
			}

			$slug  = sanitize_html_class( $class_def['slug'] );
			$style = isset( $class_def['style'] ) && is_array( $class_def['style'] ) ? $class_def['style'] : array();

			foreach ( StyleCompiler::BREAKPOINTS as $breakpoint => $media_query ) {
				if ( empty( $style[ $breakpoint ] ) || ! is_array( $style[ $breakpoint ] ) ) {
					continue;
				}

				$bp_data = $style[ $breakpoint ];

				foreach ( StyleCompiler::STATES as $state => $pseudo ) {
					if ( ! empty( $bp_data[ $state ] ) && is_array( $bp_data[ $state ] ) ) {
						$declarations = $compiler->compile_declarations_list( $bp_data[ $state ] );
						if ( ! empty( $declarations ) ) {
							$selector                             = sprintf( '.mdb-c-%s%s', $slug, $pseudo );
							$rules_by_breakpoint[ $breakpoint ][] = $compiler->format_rule( $selector, $declarations );
						}
					}
				}
			}
		}

		$output = array();

		// 1. Base rules (unwrapped).
		if ( ! empty( $rules_by_breakpoint['base'] ) ) {
			$output[] = implode( "\n\n", $rules_by_breakpoint['base'] );
		}

		// 2. Responsive breakpoints (tablet, mobile).
		foreach ( array( 'tablet', 'mobile' ) as $bp ) {
			if ( ! empty( $rules_by_breakpoint[ $bp ] ) ) {
				$media_query = StyleCompiler::BREAKPOINTS[ $bp ];
				if ( null !== $media_query ) {
					$inner_rules = array();
					foreach ( $rules_by_breakpoint[ $bp ] as $rule ) {
						$lines         = explode( "\n", $rule );
						$indented      = array_map(
							function ( $line ) {
								return '' !== $line ? '  ' . $line : '';
							},
							$lines
						);
						$inner_rules[] = implode( "\n", $indented );
					}
					$output[] = sprintf( "%s {\n%s\n}", $media_query, implode( "\n\n", $inner_rules ) );
				}
			}
		}

		return implode( "\n\n", $output );
	}
}
