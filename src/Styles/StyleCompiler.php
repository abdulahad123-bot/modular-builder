<?php
/**
 * Style compiler for Modular Builder.
 *
 * @package ModularBuilder\Styles
 */

declare( strict_types=1 );

namespace ModularBuilder\Styles;

use ModularBuilder\Document\Document;
use ModularBuilder\Document\Node;

/**
 * Class StyleCompiler.
 *
 * Authoritative PHP style compiler converting Document node styles into responsive CSS.
 * Supports breakpoints (base, tablet, mobile), states (normal, hover, focus, active),
 * pseudo-elements (before, after), and per-element custom CSS with {{ROOT}} placeholder.
 */
class StyleCompiler {

	/**
	 * Breakpoint media queries (desktop-first order).
	 *
	 * @var array<string, string|null>
	 */
	public const BREAKPOINTS = array(
		'base'   => null,
		'tablet' => '@media (max-width: 1024px)',
		'mobile' => '@media (max-width: 767px)',
	);

	/**
	 * Pseudo-class state suffixes.
	 *
	 * @var array<string, string>
	 */
	public const STATES = array(
		'normal' => '',
		'hover'  => ':hover',
		'focus'  => ':focus',
		'active' => ':active',
	);

	/**
	 * Pseudo-element selectors.
	 *
	 * @var array<string, string>
	 */
	public const PSEUDO_ELEMENTS = array(
		'before' => '::before',
		'after'  => '::after',
	);

	/**
	 * Compile a Document into CSS rules.
	 *
	 * @param Document $document Validated document.
	 * @return string
	 */
	public function compile_document( Document $document ): string {
		return $this->compile_nodes( $document->get_nodes() );
	}

	/**
	 * Compile an array of nodes into CSS rules.
	 *
	 * @param array<string, Node> $nodes Map of node ID to Node.
	 * @return string
	 */
	public function compile_nodes( array $nodes ): string {
		$nodes_data = array();
		foreach ( $nodes as $node ) {
			$nodes_data[] = $node->to_array();
		}
		return $this->compile_nodes_data( $nodes_data );
	}

	/**
	 * Compile raw nodes data array into CSS rules.
	 *
	 * @param array<int, array<string, mixed>> $nodes_data Array of node data arrays.
	 * @return string
	 */
	public function compile_nodes_data( array $nodes_data ): string {
		$rules_by_breakpoint = array(
			'base'   => array(),
			'tablet' => array(),
			'mobile' => array(),
		);

		$custom_css_rules = array();

		foreach ( $nodes_data as $node ) {
			$node_id = '';
			if ( isset( $node['id'] ) && is_string( $node['id'] ) && '' !== $node['id'] ) {
				$node_id = $node['id'];
			} elseif ( isset( $node['nodeId'] ) && is_string( $node['nodeId'] ) && '' !== $node['nodeId'] ) {
				$node_id = $node['nodeId'];
			}
			if ( '' === $node_id ) {
				continue;
			}

			$style = isset( $node['style'] ) && is_array( $node['style'] ) ? $node['style'] : array();

			// Normalize 'desktop' alias to 'base' if present.
			if ( isset( $style['desktop'] ) && ! isset( $style['base'] ) ) {
				$style['base'] = $style['desktop'];
			}

			foreach ( self::BREAKPOINTS as $breakpoint => $media_query ) {
				if ( empty( $style[ $breakpoint ] ) || ! is_array( $style[ $breakpoint ] ) ) {
					continue;
				}

				$bp_data = $style[ $breakpoint ];

				// 1. Compile states (normal, hover, focus, active).
				foreach ( self::STATES as $state => $pseudo ) {
					if ( ! empty( $bp_data[ $state ] ) && is_array( $bp_data[ $state ] ) ) {
						$declarations = $this->compile_declarations_list( $bp_data[ $state ] );
						if ( ! empty( $declarations ) ) {
							$selector                             = '.mdb-n-' . $node_id . $pseudo;
							$rules_by_breakpoint[ $breakpoint ][] = $this->format_rule( $selector, $declarations );
						}
					}
				}

				// 2. Compile pseudo-elements (before, after).
				foreach ( self::PSEUDO_ELEMENTS as $pseudo_key => $pseudo_sel ) {
					if ( ! empty( $bp_data[ $pseudo_key ] ) && is_array( $bp_data[ $pseudo_key ] ) ) {
						$declarations = $this->compile_declarations_list( $bp_data[ $pseudo_key ] );
						if ( ! empty( $declarations ) ) {
							$selector                             = '.mdb-n-' . $node_id . $pseudo_sel;
							$rules_by_breakpoint[ $breakpoint ][] = $this->format_rule( $selector, $declarations );
						}
					}
				}

				// 3. Fallback for flat property map (without normal wrapper).
				$flat_props = array();
				foreach ( $bp_data as $k => $v ) {
					if ( ! isset( self::STATES[ $k ] ) && ! isset( self::PSEUDO_ELEMENTS[ $k ] ) && is_scalar( $v ) ) {
						$flat_props[ $k ] = $v;
					}
				}
				if ( ! empty( $flat_props ) ) {
					$declarations = $this->compile_declarations_list( $flat_props );
					if ( ! empty( $declarations ) ) {
						$selector                             = '.mdb-n-' . $node_id;
						$rules_by_breakpoint[ $breakpoint ][] = $this->format_rule( $selector, $declarations );
					}
				}
			}

			// 4. Per-element Custom CSS with {{ROOT}} placeholder.
			if ( ! empty( $node['customCss'] ) && is_string( $node['customCss'] ) ) {
				$scoped_css = str_replace( '{{ROOT}}', '.mdb-n-' . $node_id, trim( $node['customCss'] ) );
				if ( '' !== $scoped_css ) {
					$custom_css_rules[] = $scoped_css;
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
				$media_query = self::BREAKPOINTS[ $bp ];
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

		// 3. Custom CSS.
		if ( ! empty( $custom_css_rules ) ) {
			$output[] = implode( "\n\n", $custom_css_rules );
		}

		$css = implode( "\n\n", $output );

		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Filter compiled CSS.
			 *
			 * @param string $css        Compiled CSS string.
			 * @param array  $nodes_data Nodes array.
			 */
			$css = (string) apply_filters( 'modular_builder/styles/compiled', $css, $nodes_data );
		}

		return $css;
	}

	/**
	 * Compile an associative array of style properties into an array of declaration strings.
	 *
	 * @param array<string, mixed> $properties Property-value map.
	 * @return array<int, string>
	 */
	public function compile_declarations_list( array $properties ): array {
		$declarations = array();

		foreach ( $properties as $raw_prop => $raw_value ) {
			if ( ! is_string( $raw_prop ) ) {
				continue;
			}

			$prop = PropertyWhitelist::normalize_property( $raw_prop );
			if ( null === $prop ) {
				continue;
			}

			$val = PropertyWhitelist::sanitize_value( $prop, $raw_value );
			if ( null === $val ) {
				continue;
			}

			$declarations[] = sprintf( '%s: %s;', $prop, $val );
		}

		return $declarations;
	}

	/**
	 * Compile an associative array of style properties into a single-line CSS declaration string.
	 *
	 * @param array<string, mixed> $properties Property-value map.
	 * @return string
	 */
	public function compile_declarations( array $properties ): string {
		$list = $this->compile_declarations_list( $properties );
		return implode( ' ', $list );
	}

	/**
	 * Format a CSS selector and its declaration list into an indented rule block.
	 *
	 * @param string             $selector     CSS selector.
	 * @param array<int, string> $declarations Array of 'prop: val;' declarations.
	 * @return string
	 */
	public function format_rule( string $selector, array $declarations ): string {
		$lines = array();
		foreach ( $declarations as $decl ) {
			$lines[] = '  ' . $decl;
		}
		return sprintf( "%s {\n%s\n}", $selector, implode( "\n", $lines ) );
	}
}
