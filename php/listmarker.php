<?php
/**
 * Functions for listmarker
 *
 * @package Extensions for Leaflet Map
 */

// Direktzugriff auf diese Datei verhindern.
defined( 'ABSPATH' ) || die();

// Parameter and Values
function leafext_listmarker_params() {
	$params = array(
		array(
			'param'   => 'propertyName',
			'desc'    => wp_sprintf(
				/* translators: %1$s is "feature.property", %2$s is a shortcode, %3$s is an option. */
				__(
					'a %1$s for geojson marker. For %2$s it is always %3$s and is ignored.',
					'extensions-leaflet-map'
				),
				'feature.property',
				'<code>leaflet-(extra)marker</code>',
				'<code>title</code>'
			),
			'default' => '',
			'type'    => 'name',
		),
		array(
			'param'   => 'overiconurl',
			'desc'    => wp_sprintf(
			/* translators: %s is iconurl */
				__( 'URL to the icon when it hover or clicked. If it is an empty string or the marker icon has not an %s, the icon does not change. Default: red icon', 'extensions-leaflet-map' ),
				'<code>iconurl</code>'
			),
			'default' => LEAFEXT_PLUGIN_URL . '/pict/marker-icon-red.png',
			'type'    => 'url',
		),
		array(
			'param'   => 'collapse',
			'desc'    => __( 'true or false - the list is collapsed or not (default)', 'extensions-leaflet-map' ),
			'default' => false,
			'type'    => 'bool',
		),
		array(
			'param'   => 'update',
			'desc'    => __( 'true or false - show only visible marker in list (default) / show all marker in list', 'extensions-leaflet-map' ),
			'default' => true,
			'type'    => 'bool',
		),
		array(
			'param'   => 'hover',
			'desc'    => __( 'true or false - show marker in list when hover', 'extensions-leaflet-map' ),
			'default' => false,
			'type'    => 'bool',
		),
		array(
			'param'   => 'background',
			'desc'    => __( 'background color for the list', 'extensions-leaflet-map' ),
			'default' => 'rgba(255, 255, 255, 0.4)',
			'type'    => 'color',
		),
		array(
			'param'   => 'highlight',
			'desc'    => __( 'color to highlight the list entry', 'extensions-leaflet-map' ),
			'default' => 'rgba(255, 255, 255, 0.8)',
			'type'    => 'color',
		),
		array(
			'param'   => 'maxheight',
			'desc'    => __( 'maximum height of list in relation to the height of the map', 'extensions-leaflet-map' ),
			'default' => 0.7,
			'type'    => 'float',
		),
		array(
			'param'   => 'maxwidth',
			'desc'    => __( 'maximum width of list in relation to the width of the map', 'extensions-leaflet-map' ),
			'default' => 0.5,
			'type'    => 'float',
		),
	);
	return $params;
}

// Interpretiere !parameter und parameter als false und true and validate
function leafext_clear_params_listmarker( $atts ) {
	if ( is_array( $atts ) ) {
		$types  = array();
		$params = leafext_listmarker_params();
		foreach ( $params as $param ) {
			$types[ strtolower( $param['param'] ) ] = $param['type'];
		}
		foreach ( $atts as $attr => $value ) {
			if ( is_int( $attr ) ) {
				if ( strpos( $atts[ $attr ], '!' ) === false ) {
					$atts[ $atts[ $attr ] ] = true;
				} else {
					$atts[ substr( $atts[ $attr ], 1 ) ] = false;
				}
				unset( $atts[ $attr ] );
			} else {
				switch ( $types[ $attr ] ) {
					case 'bool':
						$atts[ $attr ] = (bool) ( $value ) ? true : false;
						break;
					case 'float':
						$atts[ $attr ] = filter_var( $value, FILTER_VALIDATE_FLOAT );
						if ( $atts[ $attr ] === false ) {
							unset( $atts[ $attr ] );
						}
						break;
					case 'color':
						if ( leafext_valid_color( $value ) !== '' ) {
							$atts[ $attr ] = $value;
						} else {
							unset( $atts[ $attr ] );
						}
						break;
					case 'url':
						if ( wp_http_validate_url( $atts[ $attr ] ) === false
						&& wp_http_validate_url( get_site_url() . $atts[ $attr ] ) === false ) {
							unset( $atts[ $attr ] );
						} else {
							$atts[ $attr ] = esc_url( $value );
						}
						break;
					case 'name':
						$atts[ $attr ] = esc_html( $value );
						break;
					default:
						// var_dump( $attr );
						unset( $atts[ $attr ] );
				}
			}
		}
	}
	return( $atts );
}

function leafext_listmarker_script( $options ) {
	$text = '<script>';
	ob_start();
	?>/*<script>*/
	window.WPLeafletMapPlugin = window.WPLeafletMapPlugin || [];
	window.WPLeafletMapPlugin.push(function () {
		let propertyName = <?php echo wp_json_encode( $options['propertyName'] ); ?>;
		let overiconurl = <?php echo wp_json_encode( $options['overiconurl'] ); ?>;
		let collapse = <?php echo wp_json_encode( filter_var( $options['collapse'], FILTER_VALIDATE_BOOL ) ); ?>;
		let update = <?php echo wp_json_encode( $options['update'] ); ?>;
		let hover = <?php echo wp_json_encode( $options['hover'] ); ?>;
		let highlight = <?php echo wp_json_encode( $options['highlight'] ); ?>;
		let maxheight = <?php echo wp_json_encode( $options['maxheight'] ); ?>;
		let maxwidth = <?php echo wp_json_encode( $options['maxwidth'] ); ?>;
		leafext_listmarker_js(propertyName,overiconurl,collapse,update,hover,highlight,maxheight,maxwidth);
	});
	<?php
	$javascript = ob_get_clean();
	$text       = $text . $javascript . "\n" . '</script>';
	$text       = \JShrink\Minifier::minify( $text );
	return "\n" . $text . "\n";
}

function leafext_listmarker_function( $atts, $content, $shortcode ) {
	$text = leafext_should_interpret_shortcode( $shortcode, $atts );
	if ( $text !== '' ) {
		return $text;
	} else {
		if ( ! is_array( $atts ) ) {
			$atts = array();
		}
		$defaults = array();
		$params   = leafext_listmarker_params();
		foreach ( $params as $param ) {
			$defaults[ $param['param'] ] = $param['default'];
		}
		$atts1               = leafext_case( array_keys( $defaults ), leafext_clear_params_listmarker( $atts ) );
		$options             = shortcode_atts( $defaults, $atts1 );
		$options['collapse'] = filter_var( $options['collapse'], FILTER_VALIDATE_BOOL );
		$options['update']   = filter_var( $options['update'], FILTER_VALIDATE_BOOL );
		$options['hover']    = filter_var( $options['hover'], FILTER_VALIDATE_BOOL );
		if ( leafext_valid_color( $options['background'] ) !== '' && $options['background'] !== $defaults['background'] ) {
			$text .= '<style>ul.list-markers-ul {background-color: ' . $options['background'] . '}</style>';
		}

		leafext_enqueue_listmarker();
		return $text . leafext_listmarker_script( $options );
	}
}
add_shortcode( 'listmarker', 'leafext_listmarker_function' );
