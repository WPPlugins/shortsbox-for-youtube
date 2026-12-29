<?php
/**
 * AJAX endpoints for YouTube Shorts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShortsBox_AJAX {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Admin AJAX: Fetch video info via oEmbed.
		add_action( 'wp_ajax_shortsbox_fetch_oembed', array( $this, 'ajax_fetch_oembed' ) );

		// Admin AJAX: 1-click import demo data.
		add_action( 'wp_ajax_shortsbox_import_demo', array( $this, 'ajax_import_demo' ) );

		// Frontend & Guest AJAX: Infinite scroll load more.
		add_action( 'wp_ajax_shortsbox_load_more', array( $this, 'ajax_load_more' ) );
		add_action( 'wp_ajax_nopriv_shortsbox_load_more', array( $this, 'ajax_load_more' ) );
	}

	/**
	 * Fetch video metadata via YouTube oEmbed API without requiring an API key.
	 */
	public function ajax_fetch_oembed() {
		check_ajax_referer( 'shortsbox_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'shortsbox-for-youtube' ) ) );
		}

		$raw_input = isset( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
		$video_id  = ShortsBox_Meta::extract_video_id( $raw_input );

		if ( ! $video_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid YouTube Short URL or ID.', 'shortsbox-for-youtube' ) ) );
		}

		$oembed_url = 'https://www.youtube.com/oembed?url=https://www.youtube.com/watch?v=' . urlencode( $video_id ) . '&format=json';
		$response   = wp_remote_get( $oembed_url, array( 'timeout' => 10 ) );

		if ( is_wp_error( $response ) ) {
			// Even if oEmbed fails (e.g. offline/restricted), we still return the extracted ID and thumbnail.
			wp_send_json_success(
				array(
					'video_id'      => $video_id,
					'title'         => '',
					'author_name'   => '',
					'thumbnail_url' => 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
				)
			);
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! is_array( $data ) ) {
			wp_send_json_success(
				array(
					'video_id'      => $video_id,
					'title'         => '',
					'author_name'   => '',
					'thumbnail_url' => 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
				)
			);
		}

		wp_send_json_success(
			array(
				'video_id'      => $video_id,
				'title'         => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '',
				'author_name'   => isset( $data['author_name'] ) ? sanitize_text_field( $data['author_name'] ) : '',
				'thumbnail_url' => 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
			)
		);
	}

	/**
	 * 1-Click Import Demo YouTube Shorts.
	 */
	public function ajax_import_demo() {
		check_ajax_referer( 'shortsbox_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'shortsbox-for-youtube' ) ) );
		}

		// Ensure category exists.
		$cat_term = term_exists( 'Tutorials', 'shortsbox_category' );
		if ( ! $cat_term ) {
			$cat_term = wp_insert_term( 'Tutorials', 'shortsbox_category', array( 'slug' => 'tutorials' ) );
		}
		$cat_id = is_array( $cat_term ) ? $cat_term['term_id'] : 0;

		// 6 realistic demo shorts matching the user's uploaded screenshot.
		$demo_shorts = array(
			array(
				'title'    => 'Learn How to Add Rating Badge in Elementor & WordPress',
				'video_id' => 'kJQP7kiw5Fk',
				'views'    => 24500,
				'days_ago' => 1,
				'channel'  => 'WP Tutorials',
			),
			array(
				'title'    => 'We Tested Elementor AI and Found Out it\'s the Reality Now!',
				'video_id' => '9bZkp7q19f0',
				'views'    => 89200,
				'days_ago' => 3,
				'channel'  => 'Design Hub',
			),
			array(
				'title'    => 'How to Automate Regular Backups in WordPress for Free',
				'video_id' => '3jZ_aK3o2kY',
				'views'    => 12400,
				'days_ago' => 5,
				'channel'  => 'WP Security',
			),
			array(
				'title'    => 'Add This Dynamic Widget to Your Modern Website Header',
				'video_id' => '2Vv-BfVoq4g',
				'views'    => 45100,
				'days_ago' => 8,
				'channel'  => 'NextGen Dev',
			),
			array(
				'title'    => 'Learn How to resolve 404 Page not found errors easily',
				'video_id' => 'dQw4w9WgXcQ',
				'views'    => 67800,
				'days_ago' => 12,
				'channel'  => 'Code Lab',
			),
			array(
				'title'    => 'Highlights of #WCAhmedabad 5.0 Community Day Celebration',
				'video_id' => 'fJ9rUzIMcZQ',
				'views'    => 18300,
				'days_ago' => 16,
				'channel'  => 'WP Community',
			),
		);

		$created_count = 0;

		foreach ( $demo_shorts as $demo ) {
			// Check if already exists with this video_id to avoid duplicate imports.
			$existing = get_posts(
				array(
					'post_type'      => 'shortsbox_short',
					'meta_key'       => '_shortsbox_short_video_id',
					'meta_value'     => $demo['video_id'],
					'posts_per_page' => 1,
					'post_status'    => 'any',
				)
			);

			if ( ! empty( $existing ) ) {
				continue;
			}

			$post_date = gmdate( 'Y-m-d H:i:s', time() - ( $demo['days_ago'] * 86400 ) );

			$post_id = wp_insert_post(
				array(
					'post_title'   => $demo['title'],
					'post_type'    => 'shortsbox_short',
					'post_status'  => 'publish',
					'post_date'    => $post_date,
					'post_date_gmt'=> $post_date,
				)
			);

			if ( $post_id && ! is_wp_error( $post_id ) ) {
				update_post_meta( $post_id, '_shortsbox_short_video_id', $demo['video_id'] );
				update_post_meta( $post_id, '_shortsbox_short_url', 'https://www.youtube.com/shorts/' . $demo['video_id'] );
				update_post_meta( $post_id, '_shortsbox_short_views', $demo['views'] );
				update_post_meta( $post_id, '_shortsbox_short_channel_title', $demo['channel'] );

				if ( $cat_id ) {
					wp_set_post_terms( $post_id, array( $cat_id ), 'shortsbox_category' );
				}

				$created_count++;
			}
		}

		wp_send_json_success(
			array(
				/* translators: %d: count of imported shorts. */
				'message' => sprintf(
					/* translators: %d: count of imported shorts. */
					__( 'Successfully imported %d demo YouTube Shorts! You can now view them on your page using [shortsbox_shorts].', 'shortsbox-for-youtube' ),
					$created_count
				),
				'count'   => $created_count,
			)
		);
	}

	/**
	 * AJAX handler for infinite scroll pagination.
	 */
	public function ajax_load_more() {
		check_ajax_referer( 'shortsbox_front_nonce', 'nonce' );

		$page         = max( 1, isset( $_POST['page'] ) ? absint( $_POST['page'] ) : 1 );
		$limit        = max( 1, isset( $_POST['limit'] ) ? absint( $_POST['limit'] ) : 10 );
		$channel      = isset( $_POST['channel'] ) ? sanitize_text_field( wp_unslash( $_POST['channel'] ) ) : '';
		$ids          = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
		$category     = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
		$filter       = isset( $_POST['filter'] ) ? sanitize_text_field( wp_unslash( $_POST['filter'] ) ) : 'latest';
		$show_title   = ! isset( $_POST['show_title'] ) || 'no' !== $_POST['show_title'];
		$show_menu    = ! isset( $_POST['show_menu'] ) || 'no' !== $_POST['show_menu'];
		$title_action = isset( $_POST['title_action'] ) ? sanitize_text_field( wp_unslash( $_POST['title_action'] ) ) : 'modal';
		$channel_url  = isset( $_POST['channel_url'] ) ? esc_url_raw( wp_unslash( $_POST['channel_url'] ) ) : '';

		$batch    = array();
		$has_more = false;
		$offset   = ( $page - 1 ) * $limit;

		// 1. Channel or Channel in IDs.
		$is_channel = ! empty( $channel );
		if ( ! $is_channel && ! empty( $ids ) ) {
			if ( strpos( $ids, '@' ) !== false || strpos( $ids, 'youtube.com' ) !== false || ( strpos( $ids, ',' ) === false && ! ShortsBox_Meta::extract_video_id( $ids ) ) ) {
				$is_channel = true;
				$channel    = $ids;
			}
		}

		if ( $is_channel ) {
			// Retrieve all available shorts from channel cache.
			$all_channel_shorts = ShortsBox_Meta::fetch_channel_shorts( $channel, -1 );

			// Sort according to filter.
			if ( 'popular' === $filter ) {
				usort( $all_channel_shorts, function ( $a, $b ) {
					return ( (int) $b['views'] ) - ( (int) $a['views'] );
				} );
			} elseif ( 'oldest' === $filter ) {
				usort( $all_channel_shorts, function ( $a, $b ) {
					return ( (int) $a['timestamp'] ) - ( (int) $b['timestamp'] );
				} );
			} else {
				usort( $all_channel_shorts, function ( $a, $b ) {
					return ( (int) $b['timestamp'] ) - ( (int) $a['timestamp'] );
				} );
			}

			$batch    = array_slice( $all_channel_shorts, $offset, $limit );
			$has_more = ( $offset + $limit ) < count( $all_channel_shorts );
		} else {
			// 2. Query from CPT 'shortsbox_short'.
			$query_args = array(
				'post_type'      => 'shortsbox_short',
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'paged'          => $page,
			);

			if ( 'popular' === $filter ) {
				$query_args['meta_key'] = '_shortsbox_short_views';
				$query_args['orderby']  = 'meta_value_num';
				$query_args['order']    = 'DESC';
			} elseif ( 'oldest' === $filter ) {
				$query_args['orderby'] = 'date';
				$query_args['order']   = 'ASC';
			} else {
				$query_args['orderby'] = 'date';
				$query_args['order']   = 'DESC';
			}

			if ( ! empty( $category ) ) {
				$query_args['tax_query'] = array(
					array(
						'taxonomy' => 'shortsbox_category',
						'field'    => 'slug',
						'terms'    => $category,
					),
				);
			}

			$query = new WP_Query( $query_args );

			if ( $query->have_posts() ) {
				while ( $query->have_posts() ) {
					$query->the_post();
					$data = ShortsBox_Meta::get_short_data( get_the_ID() );
					if ( $data && ! empty( $data['video_id'] ) ) {
						$batch[] = $data;
					}
				}
				wp_reset_postdata();
			}

			$has_more = $page < (int) $query->max_num_pages;
		}

		// Render HTML cards.
		$html = '';
		$idx  = $offset;
		foreach ( $batch as $short ) {
			$html .= ShortsBox_Shortcode::render_card_html( $short, $idx++, $show_title, $show_menu, $title_action, $channel_url );
		}

		wp_send_json_success(
			array(
				'html'     => $html,
				'has_more' => $has_more,
				'count'    => count( $batch ),
				'page'     => $page,
			)
		);
	}
}

new ShortsBox_AJAX();
