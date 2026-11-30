<?php
/**
 * Admin functions for filemgr functions
 *
 * @package Extensions for Leaflet Map
 */

// Direktzugriff auf diese Datei verhindern.
defined( 'ABSPATH' ) || die();

// list all files with extensions in dir and subdirs
function leafext_list_allfiles( $directory, $extensions ) {
	$files = array();
	$dir   = trailingslashit( $directory );
	foreach ( glob( $dir . '*.' . $extensions, GLOB_BRACE ) as $file ) {
		$files[] = $file;
	}
	foreach ( glob( $dir . '*', GLOB_ONLYDIR ) as $filedir ) {
		$files = array_merge( $files, leafext_list_allfiles( $filedir, $extensions ) );
	}
	sort( $files, SORT_NATURAL | SORT_FLAG_CASE );
	return $files;
}

// list all dirs with at least count files with extensions in each dir and subdir
function leafext_list_dirs( $directory, $extensions, $count ) {
	$upload_dir  = wp_get_upload_dir();
	$upload_path = trailingslashit( $upload_dir['basedir'] );
	$directories = array();
	$dir         = trailingslashit( $directory );
	if ( count( glob( $dir . '*.' . $extensions, GLOB_BRACE ) ) >= $count ) {
		$directories [] = str_replace( $upload_path, '', $dir );
	}
	foreach ( glob( $dir . '*', GLOB_ONLYDIR ) as $file ) {
		$directories = array_merge( $directories, leafext_list_dirs( $file, $extensions, $count ) );
	}
	sort( $directories, SORT_NATURAL | SORT_FLAG_CASE );
	return $directories;
}

// list all files with extensions in dir
function leafext_list_dir( $directory, $extensions ) {
	$upload_dir  = wp_get_upload_dir();
	$upload_path = trailingslashit( $upload_dir['basedir'] );
	$directory   = trailingslashit( $directory );
	$dir         = $upload_path . $directory;
	$files       = glob( $dir . '*.' . $extensions, GLOB_BRACE );
	return $files;
}

// Unterteile Liste aller Files in pages
function leafext_list_paginate( $files, $anzahl ) {
	if ( ! empty( $_POST ) && check_admin_referer( 'leafext_file', 'leafext_file_nonce' ) ) {
		$post = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
	} else {
		$post = array();
	}
	//phpcs:ignore WordPress.Security.NonceVerification.Recommended -- form is with $_POST
	$get = map_deep( wp_unslash( $_GET ), 'sanitize_text_field' );
	if ( count( $files ) > 0 ) {
		$page = isset( $get['page'] ) ? filter_input( INPUT_GET, 'page', FILTER_SANITIZE_SPECIAL_CHARS ) : '';
		$tab  = isset( $get['tab'] ) ? filter_input( INPUT_GET, 'tab', FILTER_SANITIZE_SPECIAL_CHARS ) : '';
		if ( count( $post ) !== 0 ) {
			// var_dump($_POST);
			$all  = isset( $post['all'] ) ? '&all="on"' : '';
			$dir  = isset( $post['dir'] ) ? '&dir=' . $post['dir'] : '';
			$type = isset( $post['type'] ) ? '&type=' . implode( ',', $post['type'] ) : '';
		} else {
			// var_dump($_GET);
			$all  = isset( $get['all'] ) ? '&all="on"' : '';
			$dir  = isset( $get['dir'] ) ? '&dir=' . filter_input( INPUT_GET, 'dir', FILTER_SANITIZE_SPECIAL_CHARS ) : '';
			$type = isset( $get['type'] ) ? '&type=' . filter_input( INPUT_GET, 'type', FILTER_SANITIZE_SPECIAL_CHARS ) : '';
		}
		$pageurl   = admin_url( 'admin.php' ) . '?page=' . $page . '&tab=' . $tab . '&anzahl=' . $anzahl . $type . $all . $dir . '&nr=%_%';
		$pages     = intdiv( count( $files ), $anzahl ) + 1;
		$pagenr    = max( 1, isset( $get['nr'] ) ? $get['nr'] : '1' );
		$pagefiles = array_chunk( $files, $anzahl );

		echo '<h2>' . esc_html__( 'Listing - page', 'extensions-leaflet-map' ) . ' ' . esc_html( $pagenr . '/' . $pages ) . '</h2>';
		echo '<p>';
		if ( count( $pagefiles ) > 1 ) {
			echo wp_kses_post(
				paginate_links(
					array(
						'base'               => $pageurl, // http://example.com/all_posts.php%_% : %_% is replaced by format (below).
						'format'             => '%#%', // ?page=%#% : %#% is replaced by the page number.
						'total'              => $pages,
						'current'            => $pagenr,
						'aria_current'       => 'page',
						'show_all'           => false,
						'prev_next'          => true,
						'prev_text'          => '&laquo; ' . __( 'Previous', 'extensions-leaflet-map' ),
						'next_text'          => __( 'Next', 'extensions-leaflet-map' ) . ' &raquo;',
						'end_size'           => 1,
						'mid_size'           => 2,
						'type'               => 'plain',
						'add_args'           => array( 'leafext_file_nonce' => wp_create_nonce( 'leafext_file' ) ),
						'add_fragment'       => '',
						'before_page_number' => '',
						'after_page_number'  => '',
					)
				)
			);
		}
		echo '</p><p>';
		//phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pagefiles
		echo leafext_files_table( $pagefiles[ $pagenr - 1 ] );
		echo '</p>';
	} else {
		echo '<h2>' . esc_html__( 'Listing Files', 'extensions-leaflet-map' ) . '</h2>';
		echo '<p>';
		echo esc_html__( 'no files', 'extensions-leaflet-map' );
		echo '</p>';
	}
}

// enqueue javascript and css for creating shortcode for copy
function leafext_create_shortcode_js() {
	wp_enqueue_script(
		'leafext_create_shortcode_js',
		plugins_url(
			'admin/filemgr/create_copy/createShortcode.js',
			LEAFEXT_PLUGIN_FILE
		),
		array(),
		LEAFEXT_VERSION,
		true
	);
}
function leafext_create_shortcode_css() {
	wp_enqueue_style(
		'leafext_create_shortcode_css',
		plugins_url(
			'admin/filemgr/create_copy/createShortcode.css',
			LEAFEXT_PLUGIN_FILE
		),
		array(),
		LEAFEXT_VERSION
	);
}

// Baue Tabelle
function leafext_files_table( $track_files ) {
	//phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$get = map_deep( wp_unslash( $_GET ), 'sanitize_text_field' );
	//
	// date_default_timezone_set(wp_timezone_string());

	$track_table   = array();
	$entry         = array(
		'<b>' . __( 'Date', 'extensions-leaflet-map' ) . '</b>',
		'<b>' . __( 'Name', 'extensions-leaflet-map' ) . '</b>',
		'<b>' . __( 'Preview', 'extensions-leaflet-map' ) . '</b>',
		'<b>' . __( 'Media Library', 'extensions-leaflet-map' ) . '<sup>3</sup></b>',
		'<b>leaflet Shortcode</b>',
		'<b>elevation<sup>1</sup> Shortcode</b>',
		/* translators: %s is a shortcode. */
		'<b>' . wp_sprintf( __( 'track in %s', 'extensions-leaflet-map' ), 'multielevation<sup>1,2</sup>' ) . '</b>',
	);
	$track_table[] = $entry;

	foreach ( $track_files as $file ) {
		$upload_dir  = wp_get_upload_dir();
		$upload_path = trailingslashit( $upload_dir['basedir'] );
		$upload_url  = trailingslashit( $upload_dir['baseurl'] );
		$page        = isset( $get['page'] ) ? $get['page'] : '';
		$tab         = isset( $get['tab'] ) ? $get['tab'] : '';
		$entry       = array();
		$myfile      = str_replace( $upload_path, '/', $file );
		$path_parts  = pathinfo( $myfile );
		$type        = strtolower( $path_parts['extension'] );
		switch ( $type ) {
			case 'geojson':
				break;
			case 'json':
				$type = 'geojson';
				break;
			case 'kml':
				break;
			case 'gpx':
				break;
			default:
				$type = '';
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT post_id FROM %i WHERE meta_value LIKE %s',
				$wpdb->postmeta,
				substr( $myfile, 1 )
			),
		);

		// https://codex.wordpress.org/Javascript_Reference/ThickBox
		add_thickbox();
		if ( count( $results ) > 0 ) {
			foreach ( $results as $result ) {
				$key                 = get_post( get_object_vars( $result )['post_id'] );
				$entry['post_date']  = $key->post_date;
				$entry['post_title'] = $key->post_title;
				if ( current_user_can( 'edit_post', $key->ID ) ) {
					// View as thickbox
					$entry['view'] = '<a href="' . wp_nonce_url(
						get_admin_url( null, 'admin.php?action=' . $tab ) .
						'&track=' . $myfile . '&TB_iframe=true',
						'leafext-thickbox',
						'leafext-thickbox_nonce'
					) . '" class="thickbox">' . __( 'Preview', 'extensions-leaflet-map' ) . '</a>';
					$entry['edit'] = '<a href ="' . get_admin_url() . 'post.php?post=' . $key->ID . '&action=edit">' . __( 'Edit', 'extensions-leaflet-map' ) . '</a>';
				} elseif ( current_user_can( 'read', $key->ID ) ) {
					// View as thickbox
					$entry['view'] = '<a href="' . wp_nonce_url(
						get_admin_url( null, 'admin.php?action=' . $tab )
						. '&track=' . $myfile . '&TB_iframe=true',
						'leafext-thickbox',
						'leafext-thickbox_nonce'
					) . '" class="thickbox">' . __( 'Preview', 'extensions-leaflet-map' ) . '</a>';
					$entry['edit'] = '<a href ="' . get_admin_url() . 'upload.php?item=' . $key->ID . '">' . __( 'View', 'extensions-leaflet-map' ) . '</a>';
				} else {
					$entry['view'] = 'none';
					$entry['edit'] = 'none';
				}
			}
		} else {
			$entry['post_date']  = get_date_from_gmt( gmdate( 'Y-m-d G:i:s', filemtime( $file ) ) );
			$entry['post_title'] = $myfile;
			if ( $type !== '' ) {
				$entry['view'] = '<a href="' . wp_nonce_url(
					get_admin_url( null, 'admin.php?action=' . $tab )
					. '&track=' . $myfile . '&TB_iframe=true',
					'leafext-thickbox',
					'leafext-thickbox_nonce'
				) . '" class="thickbox">' . __( 'Preview', 'extensions-leaflet-map' ) .
				'</a>';
			} else {
				$entry['view'] = 'none';
			}
			$entry['edit'] = 'no media';
		}

		$uploadurl = $upload_url;
		$file      = trim( $myfile, '/' );
		if ( $type !== '' ) {
			$shortcode        = '[leaflet-' . $path_parts['extension'] . ' src=';
			$end              = ']';
			$entry['leaflet'] = '<span class="leafexttooltip" href="#" ' .
			'onclick="leafext_create_shortcode(\'' . $shortcode . '\',\'' . $uploadurl . '\',\'' . $file . '\',\'' . $end . '\')" ' .
			'onmouseout="leafext_outFunc()">
			<span class="leafextcopy" id="leafextTooltip">Copy to clipboard</span>
			<code>[leaflet-' . $type . ' src="..."]</code></span>';
		} else {
			$entry['leaflet'] = '';
		}

		$shortcode          = '[elevation gpx=';
		$end                = ']';
		$entry['elevation'] = '<span class="leafexttooltip" href="#" ' .
		'onclick="leafext_create_shortcode(\'' . $shortcode . '\',\'' . $uploadurl . '\',\'' . $file . '\',\'' . $end . '\')" ' .
		'onmouseout="leafext_outFunc()">
		<span class="leafextcopy" id="leafextTooltip">Copy to clipboard</span>
		<code>[elevation gpx="..."]</code></span>';

		if ( $path_parts['extension'] === 'gpx' || $path_parts['extension'] === 'kml' ) {
			$shortcode               = '[elevation-track file=';
			$end                     = ']';
			$entry['multielevation'] = '<span class="leafexttooltip" href="#" ' .
			'onclick="leafext_create_shortcode(\'' . $shortcode . '\',\'' . $uploadurl . '\',\'' . $file . '\',\'' . $end . '\')" ' .
			'onmouseout="leafext_outFunc()">
			<span class="leafextcopy" id="leafextTooltip">Copy to clipboard</span>
			<code>[elevation-track file="..."]</code></span>';
		} else {
			$entry['multielevation'] = '';
		}
		$track_table[] = $entry;
	}

	// $text = leafext_html_table( $track_table );
	$data      = $track_table;
	$rows      = array();
	$cellstyle = ( is_singular() || is_archive() ) ? "style='border:1px solid #195b7a;'" : '';
	foreach ( $data as $row ) {
		$cells = array();
		foreach ( $row as $cell ) {
			// Sonst funktioniert Copy to Clipboard nicht
			if ( strpos( $cell, 'Copy to clipboard' ) === false ) {
				$cell = wp_kses_post( $cell );
			}
			$cells[] = '<td ' . $cellstyle . ">{$cell}</td>";
		}
		$rows[] = '<tr>' . implode( '', $cells ) . '</tr>' . "\n";
	}
	$head = '<div style="width:' . ( ( is_singular() || is_archive() ) ? '100' : '80' ) . '%;">';
	$head = $head . '<figure class="wp-block-table aligncenter is-style-stripes"><table border=1>';
	$text = $head . implode( '', $rows ) . '</table></figure></div>';

	$text = $text . '<small>&nbsp;&nbsp;<sup>1</sup> - ' . __( 'It is not checked whether the file contains a track with elevation data.', 'extensions-leaflet-map' ) . '</small>';
	$text = $text . '<br><small>&nbsp;&nbsp;<sup>2</sup> - ' . __( 'It works with gpx and kml files.', 'extensions-leaflet-map' ) . ' ';
	/* translators: %s is a shortcode. */
	$text = $text . wp_sprintf( __( "Don't forget to declare %s at last statement.", 'extensions-leaflet-map' ), '<code>[multielevation]</code>' ) . '</small>';
	$text = $text . '<br><small>&nbsp;&nbsp;<sup>3</sup> - ';
	if ( get_option( 'wp_attachment_pages_enabled' ) ) {
		/* translators: %s is a href. */
		$text = $text . wp_sprintf( __( '%1$sAttachment pages%2$s are enabled.', 'extensions-leaflet-map' ), '<a href="https://make.wordpress.org/core/2023/10/16/changes-to-attachment-pages/">', '</a>' );
	} else {
		/* translators: %s is a href. */
		$text = $text . wp_sprintf( __( '%1$sAttachment pages%2$s are disabled.', 'extensions-leaflet-map' ), '<a href="https://make.wordpress.org/core/2023/10/16/changes-to-attachment-pages/">', '</a>' );
	}
	$text = $text . '</small>';
	return $text;
}

// see https://core.trac.wordpress.org/ticket/36418
function leafext_get_custom_icon( $icon, $mime, $post_id ) {
	if ( $post_id > 0 ) {
		switch ( $mime ) {
			case 'application/gpx+xml':
				$icon = LEAFEXT_PLUGIN_URL . '/pict/gpx-file-svgrepo-com.svg';
				break;
			case 'application/vnd.google-earth.kml+xml':
				$icon = LEAFEXT_PLUGIN_URL . '/pict/kml-file-svgrepo-com.svg';
				break;
			case 'application/geo+json':
				$icon = LEAFEXT_PLUGIN_URL . '/pict/geojson-file-svgrepo-com.svg';
				break;
			default:
		}
	}
	return $icon;
}
add_filter( 'wp_mime_type_icon', 'leafext_get_custom_icon', 10, 3 );

function leafext_custom_icon_dir( $path ) {
	$path = LEAFEXT_PLUGIN_DIR . '/pict/';
	return $path;
}
add_filter( 'icon_dir', 'leafext_custom_icon_dir', 10, 1 );
