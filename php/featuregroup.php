<?php
/**
 * Functions for leaflet-featuregroup and leaflet-optiongroup shortcode
 *
 * @package Extensions for Leaflet Map
 */

// Direktzugriff auf diese Datei verhindern.
defined( 'ABSPATH' ) || die();

add_filter(
	'pre_do_shortcode_tag',
	function ( $output, $shortcode ) {
		if ( 'leaflet-map' === $shortcode ) {
			global $leafext_group_menu;
			$leafext_group_menu = array();
		}
		return $output;
	},
	10,
	2
);

// both Shortcodes
function leafext_featuregroup_script( $options, $params ) {
	$text = '<script>';
	ob_start();
	?>/*<script>*/
	window.WPLeafletMapPlugin = window.WPLeafletMapPlugin || [];
	window.WPLeafletMapPlugin.push(function () {
		let att_property = <?php echo wp_json_encode( $options['property'] ); ?>;
		let att_option = <?php echo wp_json_encode( $options['option'] ); ?>;
		let groups  = <?php echo wp_json_encode( $options['groups'] ); ?>;
		let grouptext  = <?php echo wp_json_encode( $options['grouptext'] ); ?>;
		let visible = <?php echo wp_json_encode( $options['visible'] ); ?>;
		let substr = <?php echo wp_json_encode( $options['substr'] ); ?>;
		let	alle = new L.markerClusterGroup({
			<?php
			foreach ( $params as $k => $v ) {
				echo wp_json_encode( $k ) . ': ';
				if ( is_bool( $v ) ) {
					echo $v ? esc_attr( 'true' ) : esc_attr( 'false' );
				} elseif ( is_numeric( $v ) ) {
					echo esc_attr( $v );
				}
				echo ',';
			}
			?>
		});
		let position = <?php echo wp_json_encode( $options['position'] ); ?>;
		let collapsed = <?php echo wp_json_encode( filter_var( $options['collapsed'], FILTER_VALIDATE_BOOL ) ); ?>;
		leafext_featuregroup_js(att_property,att_option,groups,grouptext,visible,substr,alle,position,collapsed);
	});
	<?php
	$javascript = ob_get_clean();
	$text       = $text . $javascript . "\n" . '</script>';

	$text = \JShrink\Minifier::minify( $text );
	return "\n" . $text . "\n";
}

function leafext_featuregroup_function( $atts, $content, $shortcode ) {
	$text = leafext_should_interpret_shortcode( $shortcode, $atts );
	if ( $text !== '' ) {
		return $text;
	} else {
		// var_dump($atts); wp_die();
		leafext_enqueue_leafext( 'featuregroup', 'purify-js' );
		leafext_enqueue_markercluster();
		leafext_enqueue_clustergroup();
		leafext_enqueue_purify();
		leafext_enqueue_js();
		$options     = shortcode_atts(
			array(
				'property' => '',
				'option'   => '',
				'values'   => '',
				'groups'   => '',
				'substr'   => $shortcode === 'leaflet-featuregroup' ? false : true,
				'visible'  => false,
			),
			leafext_clear_params_true_false( $atts )
		);
		$ctl_options = shortcode_atts(
			array(
				'position'  => 'topright',
				'collapsed' => false,
			),
			leafext_clear_params_true_false( $atts )
		);
		if ( ! leafext_check_position_control( $ctl_options['position'] ) ) {
			$ctl_options['position'] = 'topright';
		}

		if ( ( $options['values'] === '' || $options['groups'] === '' ) ) {
			$text = '[' . $shortcode . ' ';
			foreach ( $atts as $key => $item ) {
				$text .= esc_html( "$key=$item " );
			}
			$text .= ']';
			$text .= ' - no values and/or groups. ';
			return esc_attr( $text );
		}

		if ( $options['property'] === '' && $options['option'] === '' ) {
			$text = '[' . $shortcode . ' ';
			foreach ( $atts as $key => $item ) {
				$text .= esc_html( "$key=$item " );
			}
			if ( $shortcode === 'leaflet-featuregroup' ) {
				$missing = 'property';
			} else {
				$missing = 'option';
			}
			$text .= ' - ' . $missing . ' is missing. ';
			$text .= ']';
			return esc_attr( $text );
		}

		if ( substr_count( $options['values'], ',' ) !== substr_count( $options['groups'], ',' ) ) {
			$text = '[' . $shortcode . ' ';
			if ( is_array( $atts ) ) {
				foreach ( $atts as $key => $item ) {
					$text .= esc_html( "$key=$item " );
				}
			}
			$text .= ' - values and groups do not match. ';
			$text .= ']';
			return esc_attr( $text );
		}

		$cl_values    = array_map( 'trim', explode( ',', $options['values'] ) );
		$groups_array = array_map( 'trim', explode( ',', $options['groups'] ) );

		$grouptext = array();
		$cl_groups = array();
		foreach ( $groups_array as $group ) {
			$grouptext[] = leafext_sanitize_html_for_js( $group );
			$cl_groups[] = trim( wp_strip_all_tags( $group ) );
		}
		global $leafext_group_menu;
		$leafext_group_menu = array_merge( $leafext_group_menu, array_combine( $cl_groups, $grouptext ) );

		if ( $options['visible'] === false ) {
			$options['visible'] = array_fill( 0, count( $cl_values ), '1' );
			$cl_on              = array_fill( 0, count( $cl_values ), '1' );
		} else {
			$cl_on = array_map( 'trim', explode( ',', $options['visible'] ) );
			if ( count( $cl_on ) === 1 ) {
				$cl_on = array_fill( 0, count( $cl_values ), '0' );
			} elseif ( count( $cl_values ) !== count( $cl_on ) ) {
				$text = '[' . $shortcode . ' ';
				foreach ( $atts as $key => $item ) {
					$text .= esc_html( "$key=$item " );
				}
				$text .= ' - groups and visible do not match. ';
				$text .= ']';
				return esc_attr( $text );
			}
		}

		$options = array(
			'property'  => sanitize_text_field( $options['property'] ),
			'option'    => sanitize_text_field( $options['option'] ),
			'values'    => sanitize_text_field( $options['values'] ),
			'groups'    => array_combine( $cl_values, $cl_groups ),
			'grouptext' => $leafext_group_menu,
			'substr'    => (bool) $options['substr'],
			'visible'   => array_combine( $cl_values, $cl_on ),
			'position'  => $ctl_options['position'],
			'collapsed' => (bool) $ctl_options['collapsed'],
		);

		$clusteroptions = leafext_cluster_atts( $atts );
		return leafext_featuregroup_script( $options, $clusteroptions );
	}
}
add_shortcode( 'leaflet-featuregroup', 'leafext_featuregroup_function' );
add_shortcode( 'leaflet-optiongroup', 'leafext_featuregroup_function' );
