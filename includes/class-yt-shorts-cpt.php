<?php
/**
 * Custom Post Type Registration for YouTube Shorts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShortsBox_CPT {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'init', array( __CLASS__, 'register_taxonomy' ) );

		// Custom columns in WP admin list table.
		add_filter( 'manage_shortsbox_short_posts_columns', array( $this, 'custom_columns' ) );
		add_action( 'manage_shortsbox_short_posts_custom_column', array( $this, 'render_custom_columns' ), 10, 2 );
		add_filter( 'manage_edit-shortsbox_short_sortable_columns', array( $this, 'sortable_columns' ) );
		add_action( 'pre_get_posts', array( $this, 'sort_custom_columns' ) );
	}

	/**
	 * Register Custom Post Type.
	 */
	public static function register_cpt() {
		$labels = array(
			'name'                  => _x( 'YouTube Shorts', 'Post type general name', 'shortsbox-for-youtube' ),
			'singular_name'         => _x( 'YouTube Short', 'Post type singular name', 'shortsbox-for-youtube' ),
			'menu_name'             => _x( 'YouTube Shorts', 'Admin Menu text', 'shortsbox-for-youtube' ),
			'name_admin_bar'        => _x( 'YouTube Short', 'Add New on Toolbar', 'shortsbox-for-youtube' ),
			'add_new'               => __( 'Add New Short', 'shortsbox-for-youtube' ),
			'add_new_item'          => __( 'Add New YouTube Short', 'shortsbox-for-youtube' ),
			'new_item'              => __( 'New YouTube Short', 'shortsbox-for-youtube' ),
			'edit_item'             => __( 'Edit YouTube Short', 'shortsbox-for-youtube' ),
			'view_item'             => __( 'View YouTube Short', 'shortsbox-for-youtube' ),
			'all_items'             => __( 'All Shorts', 'shortsbox-for-youtube' ),
			'search_items'          => __( 'Search Shorts', 'shortsbox-for-youtube' ),
			'parent_item_colon'     => __( 'Parent Shorts:', 'shortsbox-for-youtube' ),
			'not_found'             => __( 'No shorts found.', 'shortsbox-for-youtube' ),
			'not_found_in_trash'    => __( 'No shorts found in Trash.', 'shortsbox-for-youtube' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'shortsbox-for-youtube' ),
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => 20,
			'menu_icon'          => 'dashicons-video-alt3',
			'supports'           => array( 'title', 'thumbnail' ),
			'show_in_rest'       => true,
		);

		register_post_type( 'shortsbox_short', $args );
	}

	/**
	 * Register Taxonomies.
	 */
	public static function register_taxonomy() {
		$labels = array(
			'name'              => _x( 'Categories', 'taxonomy general name', 'shortsbox-for-youtube' ),
			'singular_name'     => _x( 'Category', 'taxonomy singular name', 'shortsbox-for-youtube' ),
			'search_items'      => __( 'Search Categories', 'shortsbox-for-youtube' ),
			'all_items'         => __( 'All Categories', 'shortsbox-for-youtube' ),
			'parent_item'       => __( 'Parent Category', 'shortsbox-for-youtube' ),
			'parent_item_colon' => __( 'Parent Category:', 'shortsbox-for-youtube' ),
			'edit_item'         => __( 'Edit Category', 'shortsbox-for-youtube' ),
			'update_item'       => __( 'Update Category', 'shortsbox-for-youtube' ),
			'add_new_item'      => __( 'Add New Category', 'shortsbox-for-youtube' ),
			'new_item_name'     => __( 'New Category Name', 'shortsbox-for-youtube' ),
			'menu_name'         => __( 'Categories', 'shortsbox-for-youtube' ),
		);

		$args = array(
			'hierarchical'      => true,
			'labels'            => $labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => 'short-category' ),
			'show_in_rest'      => true,
		);

		register_taxonomy( 'shortsbox_category', array( 'shortsbox_short' ), $args );
	}

	/**
	 * Add custom columns.
	 */
	public function custom_columns( $columns ) {
		$new_columns = array();
		foreach ( $columns as $key => $title ) {
			if ( 'title' === $key ) {
				$new_columns['shortsbox_thumb'] = __( 'Preview', 'shortsbox-for-youtube' );
				$new_columns[ $key ]     = $title;
				$new_columns['shortsbox_id']    = __( 'Video ID / URL', 'shortsbox-for-youtube' );
				$new_columns['shortsbox_views'] = __( 'Views Count', 'shortsbox-for-youtube' );
			} else {
				$new_columns[ $key ] = $title;
			}
		}
		$new_columns['shortsbox_shortcode'] = __( 'Shortcode', 'shortsbox-for-youtube' );
		return $new_columns;
	}

	/**
	 * Render custom column content.
	 */
	public function render_custom_columns( $column, $post_id ) {
		$video_id = get_post_meta( $post_id, '_shortsbox_short_video_id', true );
		$views    = get_post_meta( $post_id, '_shortsbox_short_views', true );
		$thumb    = ShortsBox_Meta::get_video_thumbnail( $post_id, $video_id );

		switch ( $column ) {
			case 'shortsbox_thumb':
				if ( ! empty( $thumb ) ) {
					echo '<div style="width: 50px; height: 88px; border-radius: 6px; overflow: hidden; background: #000; box-shadow: 0 2px 6px rgba(0,0,0,0.15);">';
					echo '<img src="' . esc_url( $thumb ) . '" style="width: 100%; height: 100%; object-fit: cover;" alt="" />';
					echo '</div>';
				} else {
					echo '<span class="dashicons dashicons-video-alt3" style="font-size: 32px; color: #ccc;"></span>';
				}
				break;

			case 'shortsbox_id':
				if ( ! empty( $video_id ) ) {
					echo '<code>' . esc_html( $video_id ) . '</code><br>';
					echo '<a href="https://www.youtube.com/shorts/' . esc_attr( $video_id ) . '" target="_blank" rel="noopener noreferrer" style="font-size: 11px; text-decoration: none; color: #d00;">';
					echo '<span class="dashicons dashicons-external" style="font-size: 12px; vertical-align: middle;"></span> ' . esc_html__( 'Open Short', 'shortsbox-for-youtube' );
					echo '</a>';
				} else {
					echo '<em>' . esc_html__( 'None set', 'shortsbox-for-youtube' ) . '</em>';
				}
				break;

			case 'shortsbox_views':
				$formatted_views = is_numeric( $views ) ? number_format( (int) $views ) : '0';
				echo '<strong>' . esc_html( $formatted_views ) . '</strong>';
				break;

			case 'shortsbox_shortcode':
				if ( ! empty( $video_id ) ) {
					echo '<code style="user-select: all; cursor: pointer;" title="' . esc_attr__( 'Click to copy', 'shortsbox-for-youtube' ) . '">[shortsbox_shorts ids="' . esc_attr( $video_id ) . '"]</code>';
				} else {
					echo '<code style="user-select: all;">[shortsbox_shorts]</code>';
				}
				break;
		}
	}

	/**
	 * Sortable columns.
	 */
	public function sortable_columns( $columns ) {
		$columns['shortsbox_views'] = 'shortsbox_views';
		return $columns;
	}

	/**
	 * Handle sortable columns query.
	 */
	public function sort_custom_columns( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( 'shortsbox_views' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', '_shortsbox_short_views' );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}
}

new ShortsBox_CPT();
