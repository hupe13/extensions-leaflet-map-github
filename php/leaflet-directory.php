<?php
/**
 * Functions for leaflet-directory shortcode
 *
 * @package Extensions for Leaflet Map
 */

// Direktzugriff auf diese Datei verhindern.
defined( 'ABSPATH' ) || die();

function leafext_color_name_to_hex( $color_name ) {
	$colors         = array(
		'blue'   => '0000FF',
		'green'  => '008000',
		'orange' => 'FFA500',
		'red'    => 'FF0000',
		'yellow' => 'FFFF00',
	);
		$color_name = strtolower( $color_name );
	if ( isset( $colors[ $color_name ] ) ) {
		return ( '#' . $colors[ $color_name ] );
	} else {
		return ( $color_name );
	}
}

// Shortcode: [leaflet-directory dir=...]
function leafext_directory_function( $atts, $content, $shortcode ) {
	$text = leafext_should_interpret_shortcode( $shortcode, $atts );
	if ( $text !== '' ) {
		return $text;
	} else {
		$defaults        = array(
			'src'       => '',
			'url'       => '',
			'type'      => 'gpx',
			'start'     => false,
			'elevation' => true,
			'leaflet'   => false,
		);
		$options         = shortcode_atts( $defaults, leafext_clear_params_true_false( $atts ) );
		$options['src']  = $options['src'] !== '' ? validate_file( $options['src'] ) : '';
		$options['url']  = $options['url'] !== '' ? esc_url( $options['url'] ) : '';
		$options['type'] = wp_strip_all_tags( $options['type'] );
		if ( $options['leaflet'] ) {
			$options['elevation'] = false;
		}

		if ( $options['src'] === '' ) {
			$options['src'] = '...missing...';
			$text           = '[leaflet-directory ';
			foreach ( $options as $key => $item ) {
				$text .= $key . '="' . $item . '" ';
			}
			$text .= ']';
			return esc_attr( $text );
		}
		$dir = $atts['src'];

		$upload_dir  = wp_get_upload_dir();
		$upload_path = $upload_dir['basedir'];
		$upload_url  = $upload_dir['baseurl'];

		if ( ! is_dir( $dir ) ) {
			if ( ! is_dir( $upload_path . '/' . $dir ) ) {
				// changed in 3.4.2 from path to basedir
				$upload_path = $upload_dir['path'];
				$upload_url  = $upload_dir['url'];
			}
			if ( ! is_dir( $upload_path . '/' . $dir ) ) {
				$text           = '[leaflet-directory ';
				$options['src'] = '...not exists... ' . $options['src'];
				foreach ( $options as $key => $item ) {
					$text .= $key . '="' . $item . '" ';
				}
				$text .= ']';
				return esc_attr( $text );
			}
		}

		if ( $options['url'] === '' ) {
			$url = trailingslashit( $upload_url );
		} else {
			$url = trailingslashit( $options['url'] );
		}

		if ( ! is_dir( $dir ) ) {
			$dirpath = $upload_path;
		} else {
			$dirpath = '';
		}

		if ( $options['elevation'] ) {
			$type = 'gpx';
		} else {
			$valid = array_diff( explode( ',', $options['type'] ), array( 'gpx', 'kml', 'geojson', 'json' ) );
			if ( count( $valid ) > 0 ) {
				$options['type'] = '...not valid... ' . $options['type'];
				$text            = '[leaflet-directory ';
				foreach ( $options as $key => $item ) {
					$text .= $key . '="' . $item . '" ';
				}
				$text .= ']';
				return esc_attr( $text );
			} else {
				$type = $options['type'];
			}
		}

		$files = glob( $dirpath . $dir . '/*.{' . $type . '}', GLOB_BRACE );
		if ( count( $files ) === 0 ) {
			$text = '[leaflet-directory ';
			foreach ( $options as $key => $item ) {
				$text .= $key . '="' . $item . '" ';
			}
			$text .= ']';
			$text .= ' * no any ' . $options['type'] . ' files found in directory ' . $dirpath . $dir;
			return esc_attr( $text );
		}

		if ( $options['leaflet'] ) {
			$farben    = array( 'green', 'red', 'blue', 'yellow', 'orange' );
			$count     = 1;
			$shortcode = '';

			foreach ( $files as $file ) {
				$farbe = leafext_color_name_to_hex( $farben[ $count % count( $farben ) ] );
				++$count;
				if ( $dirpath !== '' ) {
					$file = str_replace( $dirpath . '/', '', $file );
				}
				$ext = pathinfo( $file, PATHINFO_EXTENSION );
				if ( $ext === 'json' ) {
					$ext = 'geojson';
				}
				if ( ! in_array( $ext, array( 'gpx', 'kml', 'geojson' ), true ) ) {
					$text  = '[leaflet-directory ... ';
					$text .= $ext . ' not valid ... ';
					foreach ( $options as $key => $item ) {
						$text .= $key . '="' . $item . '" ';
					}
					$text .= ']';
					return esc_attr( $text );
				}
				$shortcode = $shortcode . '[leaflet-' . $ext . ' src="' . $url . $file . '" color="' . $farbe . '"]{name}[/leaflet-' . $ext . ']';
			}
			$shortcode = $shortcode . '[hidemarkers]';
			if ( $options['start'] ) {
				foreach ( $files as $file ) {
					if ( pathinfo( $file, PATHINFO_EXTENSION ) === 'gpx' ) {
						$gpx       = simplexml_load_file( $file );
						$trackname = isset( $gpx->trk->name ) ? $gpx->trk->name : basename( $file );
						$trackname = leafext_sanitize_html_for_js( $trackname );
						if ( $trackname === '' ) {
							$trackname = basename( $file );
						}
						$startlat = isset( $gpx->trk->trkseg->trkpt[0]->attributes()->lat ) ? (float) $gpx->trk->trkseg->trkpt[0]->attributes()->lat : '';
						$startlon = isset( $gpx->trk->trkseg->trkpt[0]->attributes()->lon ) ? (float) $gpx->trk->trkseg->trkpt[0]->attributes()->lon : '';
						if ( $startlat !== '' && $startlon !== '' ) {
							$shortcode = $shortcode . '[leaflet-marker lat=' . $startlat . ' lng=' . $startlon . ']' . $trackname . '[/leaflet-marker]';
						}
					}
				}
				$shortcode = $shortcode . '[cluster]';
			}
			$text = do_shortcode( $shortcode );
			// $text=$shortcode;
			return $text;
		} else {
			// [elevation-track file="..." ]
			$shortcode = '';
			foreach ( $files as $file ) {
				if ( $dirpath !== '' ) {
					$file = str_replace( $dirpath . '/', '', $file );
				}
				$shortcode = $shortcode . '[elevation-track file="' . $url . $file . '"]';
			}
			$text = do_shortcode( $shortcode );
			// $text = $shortcode;
			return $text;
		}
	}
}
add_shortcode( 'leaflet-directory', 'leafext_directory_function' );
