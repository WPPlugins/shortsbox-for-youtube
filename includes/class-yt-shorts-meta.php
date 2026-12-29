<?php
/**
 * Meta Box and Data Helper for YouTube Shorts.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShortsBox_Meta {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_shortsbox_short', array( $this, 'save_meta_boxes' ), 10, 2 );
	}

	/**
	 * Register meta boxes.
	 */
	public function register_meta_boxes() {
		add_meta_box(
			'shortsbox_details_box',
			__( 'YouTube Short Video Details', 'shortsbox-for-youtube' ),
			array( $this, 'render_details_box' ),
			'shortsbox_short',
			'normal',
			'high'
		);
	}

	/**
	 * Render meta box HTML.
	 */
	public function render_details_box( $post ) {
		wp_nonce_field( 'shortsbox_short_meta_nonce_action', 'shortsbox_short_meta_nonce' );

		$video_url     = get_post_meta( $post->ID, '_shortsbox_short_url', true );
		$video_id      = get_post_meta( $post->ID, '_shortsbox_short_video_id', true );
		$views_count   = get_post_meta( $post->ID, '_shortsbox_short_views', true );
		$channel_title = get_post_meta( $post->ID, '_shortsbox_short_channel_title', true );
		$custom_thumb  = get_post_meta( $post->ID, '_shortsbox_short_custom_thumb', true );

		if ( empty( $views_count ) ) {
			$views_count = '0';
		}
		?>
		<div class="yt-shorts-meta-wrapper">
			<div class="yt-meta-grid">
				<div class="yt-meta-left">
					<!-- Video URL or ID -->
					<div class="yt-meta-field">
						<label for="shortsbox_short_url"><strong><?php esc_html_e( 'YouTube Short URL or Video ID', 'shortsbox-for-youtube' ); ?></strong> <span class="required">*</span></label>
						<div class="yt-input-group">
							<input type="text" id="shortsbox_short_url" name="shortsbox_short_url" value="<?php echo esc_attr( $video_url ? $video_url : $video_id ); ?>" class="widefat" placeholder="e.g. https://www.youtube.com/shorts/3jZ_aK3o2kY or 3jZ_aK3o2kY" />
							<button type="button" id="yt_fetch_details_btn" class="button button-primary">
								<span class="dashicons dashicons-download" style="margin-top: 3px;"></span> <?php esc_html_e( 'Auto-Fetch Info', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>
						<p class="description">
							<?php esc_html_e( 'Paste any YouTube Short URL (e.g., https://www.youtube.com/shorts/VIDEO_ID) or 11-character video ID.', 'shortsbox-for-youtube' ); ?>
						</p>
					</div>

					<!-- Extracted Video ID (hidden/display) -->
					<div class="yt-meta-field">
						<label for="shortsbox_short_video_id"><?php esc_html_e( 'Detected YouTube Video ID:', 'shortsbox-for-youtube' ); ?></label>
						<input type="text" id="shortsbox_short_video_id" name="shortsbox_short_video_id" value="<?php echo esc_attr( $video_id ); ?>" class="regular-text" readonly style="background: #f1f1f1;" />
						<span id="shortsbox_id_status" class="yt-status-badge"></span>
					</div>

					<!-- Views Count -->
					<div class="yt-meta-field">
						<label for="shortsbox_short_views"><strong><?php esc_html_e( 'Views Count (for "Popular" sorting)', 'shortsbox-for-youtube' ); ?></strong></label>
						<input type="number" id="shortsbox_short_views" name="shortsbox_short_views" value="<?php echo esc_attr( $views_count ); ?>" class="small-text" min="0" step="1" />
						<p class="description">
							<?php esc_html_e( 'Enter estimated views count. Used when visitors filter shorts by "Popular".', 'shortsbox-for-youtube' ); ?>
						</p>
					</div>

					<!-- Channel Title -->
					<div class="yt-meta-field">
						<label for="shortsbox_short_channel_title"><?php esc_html_e( 'Creator / Channel Name (Optional)', 'shortsbox-for-youtube' ); ?></label>
						<input type="text" id="shortsbox_short_channel_title" name="shortsbox_short_channel_title" value="<?php echo esc_attr( $channel_title ); ?>" class="regular-text" placeholder="e.g. Elementor Official" />
					</div>

					<!-- Custom Thumbnail Override -->
					<div class="yt-meta-field">
						<label for="shortsbox_short_custom_thumb"><?php esc_html_e( 'Custom Thumbnail Image URL (Optional)', 'shortsbox-for-youtube' ); ?></label>
						<div class="yt-input-group">
							<input type="text" id="shortsbox_short_custom_thumb" name="shortsbox_short_custom_thumb" value="<?php echo esc_attr( $custom_thumb ); ?>" class="widefat" placeholder="Leave blank to use default YouTube thumbnail" />
							<button type="button" id="yt_upload_thumb_btn" class="button">
								<?php esc_html_e( 'Select Image', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>
						<p class="description">
							<?php esc_html_e( 'By default, the plugin automatically fetches high-resolution YouTube cover posters.', 'shortsbox-for-youtube' ); ?>
						</p>
					</div>

					<!-- Shortcode Preview for this Short -->
					<div class="yt-meta-field yt-shortcode-helper">
						<label><?php esc_html_e( 'Quick Shortcode for this single Short:', 'shortsbox-for-youtube' ); ?></label>
						<div class="yt-code-box">
							<input type="text" readonly value='[shortsbox_shorts ids="<?php echo esc_attr( $video_id ? $video_id : 'VIDEO_ID' ); ?>"]' id="yt_single_shortcode" class="widefat code" onclick="this.select();" />
							<button type="button" class="button button-small" onclick="navigator.clipboard.writeText(document.getElementById('yt_single_shortcode').value); alert('Copied!');">
								<?php esc_html_e( 'Copy', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>
					</div>
				</div>

				<!-- Live Preview Panel on the Right -->
				<div class="yt-meta-right">
					<h4><?php esc_html_e( 'Live Short Preview', 'shortsbox-for-youtube' ); ?></h4>
					<div class="yt-preview-card" id="yt_preview_card">
						<div class="yt-preview-player" id="yt_preview_player_wrap">
							<?php if ( ! empty( $video_id ) ) : ?>
								<iframe
									src="https://www.youtube.com/embed/<?php echo esc_attr( $video_id ); ?>?rel=0&modestbranding=1"
									title="YouTube Short Preview"
									frameborder="0"
									allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
									allowfullscreen>
								</iframe>
							<?php else : ?>
								<div class="yt-preview-placeholder">
									<span class="dashicons dashicons-video-alt3"></span>
									<p><?php esc_html_e( 'Enter a YouTube Short link to preview video', 'shortsbox-for-youtube' ); ?></p>
								</div>
							<?php endif; ?>
						</div>
						<div class="yt-preview-title" id="yt_preview_title">
							<?php echo esc_html( $post->post_title ? $post->post_title : __( 'Short title will appear here', 'shortsbox-for-youtube' ) ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save meta box values.
	 */
	public function save_meta_boxes( $post_id, $post ) {
		// Nonce check.
		if ( ! isset( $_POST['shortsbox_short_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['shortsbox_short_meta_nonce'] ) ), 'shortsbox_short_meta_nonce_action' ) ) {
			return;
		}

		// Autosave check.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Permissions check.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Sanitize and save video URL.
		if ( isset( $_POST['shortsbox_short_url'] ) ) {
			$raw_url = trim( sanitize_text_field( wp_unslash( $_POST['shortsbox_short_url'] ) ) );
			update_post_meta( $post_id, '_shortsbox_short_url', $raw_url );

			// Extract and update video ID.
			$extracted_id = self::extract_video_id( $raw_url );
			if ( $extracted_id ) {
				update_post_meta( $post_id, '_shortsbox_short_video_id', $extracted_id );
			}
		}

		// Also check if video ID was passed directly.
		if ( isset( $_POST['shortsbox_short_video_id'] ) && ! empty( $_POST['shortsbox_short_video_id'] ) ) {
			$clean_id = sanitize_text_field( wp_unslash( $_POST['shortsbox_short_video_id'] ) );
			update_post_meta( $post_id, '_shortsbox_short_video_id', $clean_id );
		}

		// Save views count.
		if ( isset( $_POST['shortsbox_short_views'] ) ) {
			$views = absint( $_POST['shortsbox_short_views'] );
			update_post_meta( $post_id, '_shortsbox_short_views', $views );
		}

		// Save channel title.
		if ( isset( $_POST['shortsbox_short_channel_title'] ) ) {
			$channel = sanitize_text_field( wp_unslash( $_POST['shortsbox_short_channel_title'] ) );
			update_post_meta( $post_id, '_shortsbox_short_channel_title', $channel );
		}

		// Save custom thumbnail.
		if ( isset( $_POST['shortsbox_short_custom_thumb'] ) ) {
			$thumb = esc_url_raw( wp_unslash( $_POST['shortsbox_short_custom_thumb'] ) );
			update_post_meta( $post_id, '_shortsbox_short_custom_thumb', $thumb );
		}
	}

	/**
	 * Extract YouTube video ID from various link structures.
	 * Supports:
	 *  - https://www.youtube.com/shorts/dQw4w9WgXcQ
	 *  - https://youtube.com/shorts/dQw4w9WgXcQ?feature=share
	 *  - https://www.youtube.com/watch?v=dQw4w9WgXcQ
	 *  - https://youtu.be/dQw4w9WgXcQ
	 *  - https://youtube.com/embed/dQw4w9WgXcQ
	 *  - Raw 11-char ID
	 */
	public static function extract_video_id( $input ) {
		$input = trim( $input );
		if ( empty( $input ) ) {
			return '';
		}

		// Direct 11-char alphanumeric/dash/underscore ID.
		if ( preg_match( '/^[a-zA-Z0-9_-]{11}$/', $input ) ) {
			return $input;
		}

		// Match /shorts/{id}
		if ( preg_match( '/(?:shorts\/|v\/|watch\?v=|youtu\.be\/|embed\/)([a-zA-Z0-9_-]{11})/i', $input, $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	/**
	 * Get video thumbnail URL.
	 */
	public static function get_video_thumbnail( $post_id = 0, $video_id = '' ) {
		// 1. Check custom thumbnail meta.
		if ( $post_id ) {
			$custom_thumb = get_post_meta( $post_id, '_shortsbox_short_custom_thumb', true );
			if ( ! empty( $custom_thumb ) ) {
				return $custom_thumb;
			}

			// 2. Check WordPress featured image.
			$post_thumbnail = get_the_post_thumbnail_url( $post_id, 'large' );
			if ( ! empty( $post_thumbnail ) ) {
				return $post_thumbnail;
			}

			// If no video_id passed, get it from meta.
			if ( empty( $video_id ) ) {
				$video_id = get_post_meta( $post_id, '_shortsbox_short_video_id', true );
			}
		}

		// 3. Fallback to YouTube official thumbnail.
		if ( ! empty( $video_id ) ) {
			// YouTube high quality thumbnail.
			return 'https://i.ytimg.com/vi/' . esc_attr( $video_id ) . '/hqdefault.jpg';
		}

		return '';
	}

	/**
	 * Get formatted data for a post.
	 */
	public static function get_short_data( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}

		$video_id      = get_post_meta( $post_id, '_shortsbox_short_video_id', true );
		$views         = (int) get_post_meta( $post_id, '_shortsbox_short_views', true );
		$channel_title = get_post_meta( $post_id, '_shortsbox_short_channel_title', true );
		$thumb         = self::get_video_thumbnail( $post_id, $video_id );

		return array(
			'id'        => $post_id,
			'video_id'  => $video_id,
			'title'     => get_the_title( $post_id ),
			'url'       => 'https://www.youtube.com/shorts/' . $video_id,
			'views'     => $views,
			'channel'   => $channel_title,
			'thumbnail' => $thumb,
			'timestamp' => get_post_time( 'U', false, $post_id ),
			'date'      => get_the_date( 'c', $post_id ),
		);
	}

	/**
	 * Fetch shorts directly from a YouTube channel URL or @handle.
	 *
	 * @param string $channel_input Channel URL or handle (e.g., '@WordPress', 'WordPress', 'https://www.youtube.com/@WordPress/shorts').
	 * @param int    $limit         Maximum number of shorts to return.
	 * @return array
	 */
	public static function fetch_channel_shorts( $channel_input, $limit = 10 ) {
		$channel_input = trim( $channel_input );
		if ( empty( $channel_input ) ) {
			return array();
		}

		// Extract handle / username.
		$handle = '';
		if ( preg_match( '/(?:youtube\.com\/)?(?:@)?([a-zA-Z0-9_\-\.]+)(?:\/shorts|\/videos)?/i', $channel_input, $m ) ) {
			$handle = ltrim( $m[1], '@' );
		} else {
			$handle = ltrim( $channel_input, '@' );
		}

		if ( empty( $handle ) ) {
			return array();
		}

		// Check transient cache.
		$cache_key = 'shortsbox_ch_' . substr( md5( strtolower( $handle ) ), 0, 18 );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached ) ) {
			return array_slice( $cached, 0, (int) $limit );
		}

		$url = 'https://www.youtube.com/@' . $handle . '/shorts';

		// Request via wp_remote_get.
		$args = array(
			'timeout'    => 15,
			'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
			'headers'    => array(
				'Accept-Language' => 'en-US,en;q=0.9',
			),
		);

		$response = wp_remote_get( $url, $args );
		$html     = '';

		if ( ! is_wp_error( $response ) ) {
			$html = wp_remote_retrieve_body( $response );
		}

		if ( empty( $html ) ) {
			return array();
		}

		$items = array();

		// Parse ytInitialData.
		if ( preg_match( '/var ytInitialData\s*=\s*({.+?});<\/script>/s', $html, $matches ) ) {
			$json_data = json_decode( $matches[1], true );

			if ( is_array( $json_data ) ) {
				$find_reels = function ( $arr ) use ( &$find_reels, &$items, $handle ) {
					foreach ( $arr as $key => $val ) {
						if ( 'shortsLockupViewModel' === $key ) {
							$vid = '';
							if ( isset( $val['onTap']['innertubeCommand']['reelWatchEndpoint']['videoId'] ) ) {
								$vid = $val['onTap']['innertubeCommand']['reelWatchEndpoint']['videoId'];
							} elseif ( preg_match( '/([a-zA-Z0-9_-]{11})/', json_encode( $val ), $id_matches ) ) {
								$vid = $id_matches[1];
							}

							$title     = isset( $val['overlayMetadata']['primaryText']['content'] ) ? $val['overlayMetadata']['primaryText']['content'] : '';
							$views_str = isset( $val['overlayMetadata']['secondaryText']['content'] ) ? $val['overlayMetadata']['secondaryText']['content'] : '0';

							$views = 0;
							if ( preg_match( '/([0-9\.]+)\s*([KMBkmb])?/', $views_str, $vm ) ) {
								$num  = (float) $vm[1];
								$mult = isset( $vm[2] ) ? strtoupper( $vm[2] ) : '';
								if ( 'K' === $mult ) {
									$num *= 1000;
								} elseif ( 'M' === $mult ) {
									$num *= 1000000;
								} elseif ( 'B' === $mult ) {
									$num *= 1000000000;
								}
								$views = (int) $num;
							}

							$thumb = '';
							if ( isset( $val['thumbnailViewModel']['thumbnailViewModel']['image']['sources'][0]['url'] ) ) {
								$thumb = $val['thumbnailViewModel']['thumbnailViewModel']['image']['sources'][0]['url'];
							} elseif ( $vid ) {
								$thumb = 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg';
							}

							if ( $vid && ! isset( $items[ $vid ] ) ) {
								$items[ $vid ] = array(
									'id'        => 'ch-' . $vid,
									'video_id'  => $vid,
									/* translators: %s: YouTube channel handle. */
									'title'     => $title ? $title : sprintf(
										/* translators: %s: YouTube channel handle. */
										__( '%s Short', 'shortsbox-for-youtube' ),
										'@' . $handle
									),
									'url'       => 'https://www.youtube.com/shorts/' . $vid,
									'views'     => $views,
									'channel'   => '@' . $handle,
									'thumbnail' => $thumb,
									'timestamp' => time() - ( count( $items ) * 3600 ),
									'date'      => gmdate( 'c', time() - ( count( $items ) * 3600 ) ),
								);
							}
						} elseif ( 'reelItemRenderer' === $key ) {
							$vid       = isset( $val['videoId'] ) ? $val['videoId'] : '';
							$title     = isset( $val['headline']['simpleText'] ) ? $val['headline']['simpleText'] : '';
							$views_str = isset( $val['viewCountText']['simpleText'] ) ? $val['viewCountText']['simpleText'] : '0';
							$views     = (int) preg_replace( '/[^0-9]/', '', $views_str );
							$thumb     = isset( $val['thumbnail']['thumbnails'][0]['url'] ) ? $val['thumbnail']['thumbnails'][0]['url'] : ( $vid ? 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg' : '' );

							if ( $vid && ! isset( $items[ $vid ] ) ) {
								$items[ $vid ] = array(
									'id'        => 'ch-' . $vid,
									'video_id'  => $vid,
									/* translators: %s: YouTube channel handle. */
									'title'     => $title ? $title : sprintf(
										/* translators: %s: YouTube channel handle. */
										__( '%s Short', 'shortsbox-for-youtube' ),
										'@' . $handle
									),
									'url'       => 'https://www.youtube.com/shorts/' . $vid,
									'views'     => $views,
									'channel'   => '@' . $handle,
									'thumbnail' => $thumb,
									'timestamp' => time() - ( count( $items ) * 3600 ),
									'date'      => gmdate( 'c', time() - ( count( $items ) * 3600 ) ),
								);
							}
						} elseif ( is_array( $val ) ) {
							$find_reels( $val );
						}
					}
				};

				$find_reels( $json_data );
			}
		}

		// Fallback regex matching in case YouTube altered JSON structure.
		if ( empty( $items ) ) {
			preg_match_all( '/"videoId":"([a-zA-Z0-9_-]{11})"/', $html, $raw_matches );
			if ( ! empty( $raw_matches[1] ) ) {
				$unique_ids = array_values( array_unique( $raw_matches[1] ) );
				foreach ( $unique_ids as $idx => $vid ) {
					$items[ $vid ] = array(
						'id'        => 'ch-' . $vid,
						'video_id'  => $vid,
						/* translators: 1: YouTube channel handle, 2: Short index number. */
						'title'     => sprintf(
							/* translators: 1: YouTube channel handle, 2: Short index number. */
							__( '%1$s Short %2$d', 'shortsbox-for-youtube' ),
							'@' . $handle,
							$idx + 1
						),
						'url'       => 'https://www.youtube.com/shorts/' . $vid,
						'views'     => 1500 * ( $idx + 1 ),
						'channel'   => '@' . $handle,
						'thumbnail' => 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg',
						'timestamp' => time() - ( $idx * 3600 ),
						'date'      => gmdate( 'c', time() - ( $idx * 3600 ) ),
					);
				}
			}
		}

		$result = array_values( $items );

		// Cache for 2 hours if we found items.
		if ( ! empty( $result ) ) {
			set_transient( $cache_key, $result, 2 * HOUR_IN_SECONDS );
		}

		$limit = (int) $limit;
		if ( $limit > 0 ) {
			return array_slice( $result, 0, $limit );
		}

		return $result;
	}
}

new ShortsBox_Meta();
