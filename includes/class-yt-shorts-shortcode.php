<?php
/**
 * Shortcode Handler for [shortsbox_shorts].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShortsBox_Shortcode {

	/**
	 * Unique counter for multiple shortcodes on same page.
	 */
	private static $instance_count = 0;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_shortcode( 'shortsbox_shorts', array( $this, 'render_shortcode' ) );
		add_shortcode( 'shortsbox_shorts', array( $this, 'render_shortcode' ) );
		add_shortcode( 'shortsbox_short', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Render [shortsbox_shorts] shortcode.
	 */
	public function render_shortcode( $atts ) {
		self::$instance_count++;
		$instance_id = 'yt-shorts-wrap-' . self::$instance_count;

		$atts = shortcode_atts(
			array(
				'channel'             => '',           // YouTube Channel handle, URL or name (e.g. '@WordPress', 'WordPress', 'https://www.youtube.com/@WordPress/shorts')
				'ids'                 => '',           // Comma-separated YouTube IDs or URLs, or channel handle
				'title'               => '',           // Custom showcase header title (e.g. 'WordPress Shorts', 'Trending Shorts')
				'title_link'          => 'channel',    // Action on clicking showcase title: 'channel' (opens YouTube channel), 'none', or custom URL
				'channel_url'         => '',           // Custom YouTube Channel URL (optional, auto-detected from channel if empty)
				'title_action'        => 'modal',      // Action when clicking individual card titles: 'modal' (default), 'channel', or 'youtube'
				'dots_color'          => '',           // Custom color for carousel dots / active pill (e.g. '#ff0000', '#3b82f6', '#10b981')
				'dots_inactive_color' => '',           // Custom color for inactive carousel dots
				'category'            => '',           // Taxonomy slug
				'limit'               => '10',         // Number of items to show per batch (default: 10, use -1 for all)
				'infinite_scroll'     => 'yes',        // Enable seamless infinite scroll (yes or no, default: yes)
				'indicator'           => 'dots',       // Carousel indicator: dots (expanding pills), progress (bar), scrollbar, none
				'columns'             => '5',          // Desktop columns (1-6, default 5)
				'gap'                 => '16',         // Gap between cards in px
				'filter'              => 'yes',        // Show filter tabs (Latest, Popular, Oldest)
				'default_filter'      => 'latest',     // latest, popular, oldest
				'layout'              => 'grid',       // grid or carousel
				'theme'               => 'light',      // light or dark
				'show_title'          => 'yes',        // yes or no
				'show_menu'           => 'yes',        // yes or no (3-dots kebab menu)
				'autoplay'            => 'yes',        // autoplay when opened in modal
			),
			$atts,
			'shortsbox_shorts'
		);

		// Support aliases.
		if ( isset( $atts['infinite'] ) ) {
			$atts['infinite_scroll'] = $atts['infinite'];
		}
		if ( isset( $atts['dots'] ) ) {
			$atts['indicator'] = 'no' === strtolower( $atts['dots'] ) ? 'none' : 'dots';
		}
		if ( isset( $atts['dot_color'] ) && empty( $atts['dots_color'] ) ) {
			$atts['dots_color'] = $atts['dot_color'];
		}
		if ( isset( $atts['dots_bg_color'] ) && empty( $atts['dots_inactive_color'] ) ) {
			$atts['dots_inactive_color'] = $atts['dots_bg_color'];
		}
		if ( isset( $atts['header_title'] ) && empty( $atts['title'] ) ) {
			$atts['title'] = $atts['header_title'];
		}

		// Enqueue required scripts and styles.
		wp_enqueue_style( 'shortsbox-front-css' );
		wp_enqueue_script( 'shortsbox-front-js' );

		// Retrieve shorts list.
		$shorts = $this->get_shorts_data( $atts );

		if ( empty( $shorts ) ) {
			if ( current_user_can( 'edit_posts' ) ) {
				if ( ! empty( $atts['channel'] ) ) {
					$msg = sprintf(
						/* translators: %s: YouTube channel handle or URL. */
						esc_html__( 'No YouTube Shorts found for channel "%s". Please verify the channel handle/URL.', 'shortsbox-for-youtube' ),
						esc_html( $atts['channel'] )
					);
				} elseif ( ! empty( $atts['ids'] ) ) {
					$msg = sprintf(
						/* translators: %s: Comma-separated video IDs. */
						esc_html__( 'No YouTube Shorts found for "%s". Please verify the video IDs or channel handle.', 'shortsbox-for-youtube' ),
						esc_html( $atts['ids'] )
					);
				} else {
					$msg = sprintf(
						wp_kses(
							/* translators: %s: Admin URL to add new shorts. */
							__( 'No YouTube Shorts found. Please <a href="%s">add some shorts</a> in the dashboard, import demo shorts in Settings, or specify a channel in the shortcode (e.g. <code>[shortsbox_shorts channel="@WordPress"]</code>).', 'shortsbox-for-youtube' ),
							array(
								'a'    => array( 'href' => array() ),
								'code' => array(),
							)
						),
						esc_url( admin_url( 'post-new.php?post_type=shortsbox_short' ) )
					);
				}
				return '<div class="yt-shorts-empty-admin"><p>' . wp_kses(
					$msg,
					array(
						'a'    => array( 'href' => array() ),
						'code' => array(),
					)
				) . '</p></div>';
			}
			return '';
		}

		// Sort data initially based on default_filter.
		$shorts = $this->sort_shorts( $shorts, $atts['default_filter'] );

		// Strictly enforce initial limit (default: 10).
		$limit = (int) $atts['limit'];
		if ( $limit > 0 && count( $shorts ) > $limit ) {
			$shorts = array_slice( $shorts, 0, $limit );
		}

		ob_start();
		$this->render_html( $instance_id, $atts, $shorts );
		return ob_get_clean();
	}

	/**
	 * Resolve YouTube Channel URL from attributes.
	 */
	public static function resolve_channel_url( $atts ) {
		if ( ! empty( $atts['channel_url'] ) ) {
			return esc_url( $atts['channel_url'] );
		}

		$channel_input = ! empty( $atts['channel'] ) ? trim( $atts['channel'] ) : ( ! empty( $atts['ids'] ) ? trim( $atts['ids'] ) : '' );
		if ( empty( $channel_input ) ) {
			return '';
		}

		if ( strpos( $channel_input, 'youtube.com' ) !== false ) {
			return preg_replace( '#/shorts/?$#i', '', $channel_input );
		}

		if ( strpos( $channel_input, '@' ) === 0 ) {
			return 'https://www.youtube.com/' . $channel_input;
		}

		if ( ! empty( $atts['channel'] ) ) {
			return 'https://www.youtube.com/@' . ltrim( $channel_input, '@' );
		}

		return '';
	}

	/**
	 * Render single short card HTML.
	 */
	public static function render_card_html( $short, $index = 0, $show_title = true, $show_menu = true, $title_action = 'modal', $channel_url = '' ) {
		ob_start();
		?>
		<div class="yt-short-card"
			 role="listitem"
			 data-index="<?php echo esc_attr( $index ); ?>"
			 data-id="<?php echo esc_attr( $short['video_id'] ); ?>"
			 data-date="<?php echo esc_attr( $short['timestamp'] ); ?>"
			 data-views="<?php echo esc_attr( $short['views'] ); ?>"
			 data-url="<?php echo esc_url( $short['url'] ); ?>"
			 data-title="<?php echo esc_attr( $short['title'] ); ?>">

			<?php
			/* translators: %s: Video title. */
			$play_label = sprintf( __( 'Play %s', 'shortsbox-for-youtube' ), $short['title'] );
			?>
			<!-- Vertical Video Thumbnail Container (9:16) -->
			<div class="yt-card-poster" tabindex="0" role="button" aria-label="<?php echo esc_attr( $play_label ); ?>">
				<img src="<?php echo esc_url( $short['thumbnail'] ); ?>"
					 alt="<?php echo esc_attr( $short['title'] ); ?>"
					 loading="lazy"
					 class="yt-poster-img" />

				<!-- Shorts Icon Badge -->
				<div class="yt-badge-shorts">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="#ff0000">
						<path d="M17.77 10.32l-1.2-.5a3.9 3.9 0 0 0-4.9-1.92L6.8 9.98a3.9 3.9 0 0 0-2.3 4.96c.36 1.05 1.13 1.9 2.14 2.37l1.2.5a3.9 3.9 0 0 0 4.9 1.92l4.87-2.08a3.9 3.9 0 0 0 2.3-4.96 3.93 3.93 0 0 0-2.14-2.37zM10 14.5v-5l4.5 2.5-4.5 2.5z"/>
					</svg>
				</div>

				<!-- Hover Overlay with Play Button -->
				<div class="yt-poster-overlay">
					<div class="yt-play-btn-circle">
						<svg viewBox="0 0 24 24" width="28" height="28" fill="#ffffff">
							<path d="M8 5v14l11-7z"/>
						</svg>
					</div>
				</div>
			</div>

			<!-- Card Details (Title & 3-Dots Kebab Menu) -->
			<?php if ( $show_title || $show_menu ) : ?>
				<div class="yt-card-footer">
					<?php if ( $show_title ) : ?>
						<div class="yt-card-title-wrap">
							<?php if ( 'channel' === $title_action && ! empty( $channel_url ) ) : ?>
								<a href="<?php echo esc_url( $channel_url ); ?>" target="_blank" rel="noopener noreferrer" class="yt-card-title yt-card-title-link" title="<?php esc_attr_e( 'Go to YouTube Channel', 'shortsbox-for-youtube' ); ?>">
									<?php echo esc_html( $short['title'] ); ?>
								</a>
							<?php elseif ( 'youtube' === $title_action ) : ?>
								<a href="<?php echo esc_url( $short['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="yt-card-title yt-card-title-link" title="<?php esc_attr_e( 'Watch on YouTube', 'shortsbox-for-youtube' ); ?>">
									<?php echo esc_html( $short['title'] ); ?>
								</a>
							<?php else : ?>
								<h4 class="yt-card-title" title="<?php echo esc_attr( $short['title'] ); ?>">
									<?php echo esc_html( $short['title'] ); ?>
								</h4>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $show_menu ) : ?>
						<div class="yt-card-menu-wrap">
							<button type="button" class="yt-kebab-btn" aria-label="<?php esc_attr_e( 'More options', 'shortsbox-for-youtube' ); ?>" aria-haspopup="true">
								<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor">
									<path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
								</svg>
							</button>

							<!-- Kebab Dropdown Menu -->
							<div class="yt-kebab-dropdown" role="menu">
								<?php if ( ! empty( $channel_url ) ) : ?>
									<a href="<?php echo esc_url( $channel_url ); ?>" target="_blank" rel="noopener noreferrer" class="yt-menu-item yt-channel-link" role="menuitem">
										<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
											<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/>
										</svg>
										<span><?php esc_html_e( 'Go to Channel', 'shortsbox-for-youtube' ); ?></span>
									</a>
								<?php endif; ?>
								<button type="button" class="yt-menu-item yt-copy-link-btn" role="menuitem" data-url="<?php echo esc_url( $short['url'] ); ?>">
									<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
										<path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/>
									</svg>
									<span><?php esc_html_e( 'Copy link', 'shortsbox-for-youtube' ); ?></span>
								</button>
								<a href="<?php echo esc_url( $short['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="yt-menu-item" role="menuitem">
									<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
										<path d="M19 19H5V5h7V3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/>
									</svg>
									<span><?php esc_html_e( 'Open on YouTube', 'shortsbox-for-youtube' ); ?></span>
								</a>
								<button type="button" class="yt-menu-item yt-share-btn" role="menuitem" data-title="<?php echo esc_attr( $short['title'] ); ?>" data-url="<?php echo esc_url( $short['url'] ); ?>">
									<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
										<path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92 1.61 0 2.92-1.31 2.92-2.92s-1.31-2.92-2.92-2.92z"/>
									</svg>
									<span><?php esc_html_e( 'Share', 'shortsbox-for-youtube' ); ?></span>
								</button>
							</div>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Fetch shorts data from Channel, CPT, or directly provided IDs.
	 */
	private function get_shorts_data( $atts ) {
		$shorts = array();

		// Case 1: Channel specified directly in channel="" attribute.
		if ( ! empty( $atts['channel'] ) ) {
			$channel_shorts = ShortsBox_Meta::fetch_channel_shorts( $atts['channel'], $atts['limit'] );
			if ( ! empty( $channel_shorts ) ) {
				return $channel_shorts;
			}
		}

		// Case 2: Direct IDs/URLs or Channel handle provided in ids="" attribute.
		if ( ! empty( $atts['ids'] ) ) {
			$raw_input = trim( $atts['ids'] );

			// Check if ids input is actually a channel URL or handle (e.g., "WordPress", "@WordPress", "https://www.youtube.com/@WordPress/shorts")
			$is_channel = false;
			if ( strpos( $raw_input, '@' ) !== false || strpos( $raw_input, 'youtube.com/@' ) !== false || strpos( $raw_input, 'youtube.com/c/' ) !== false || strpos( $raw_input, 'youtube.com/channel/' ) !== false ) {
				$is_channel = true;
			} elseif ( strpos( $raw_input, ',' ) === false && ! ShortsBox_Meta::extract_video_id( $raw_input ) ) {
				// Single word/string that does NOT match an 11-char video ID (e.g. "WordPress")
				$is_channel = true;
			}

			if ( $is_channel ) {
				$channel_shorts = ShortsBox_Meta::fetch_channel_shorts( $raw_input, $atts['limit'] );
				if ( ! empty( $channel_shorts ) ) {
					return $channel_shorts;
				}
			}

			// Otherwise, treat as comma-separated video IDs / short URLs.
			$raw_items = array_map( 'trim', explode( ',', $raw_input ) );
			$index     = 0;
			foreach ( $raw_items as $item ) {
				if ( empty( $item ) ) {
					continue;
				}
				$video_id = ShortsBox_Meta::extract_video_id( $item );
				if ( ! $video_id ) {
					continue;
				}
				$index++;
				$shorts[] = array(
					'id'        => 'direct-' . $video_id,
					'video_id'  => $video_id,
					/* translators: %d: Short index number. */
					'title'     => sprintf(
						/* translators: %d: Short index number. */
						__( 'YouTube Short %d', 'shortsbox-for-youtube' ),
						$index
					),
					'url'       => 'https://www.youtube.com/shorts/' . $video_id,
					'views'     => 1000 * $index,
					'channel'   => '',
					'thumbnail' => 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg',
					'timestamp' => time() - ( $index * 3600 ),
					'date'      => gmdate( 'c', time() - ( $index * 3600 ) ),
				);
			}

			if ( ! empty( $shorts ) ) {
				return $shorts;
			}
		}

		// Case 2: Query from Custom Post Type 'shortsbox_short'.
		$query_args = array(
			'post_type'      => 'shortsbox_short',
			'post_status'    => 'publish',
			'posts_per_page' => (int) $atts['limit'],
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		// Category taxonomy filter.
		if ( ! empty( $atts['category'] ) ) {
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'shortsbox_category',
					'field'    => 'slug',
					'terms'    => sanitize_text_field( $atts['category'] ),
				),
			);
		}

		$query = new WP_Query( $query_args );

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$data = ShortsBox_Meta::get_short_data( get_the_ID() );
				if ( $data && ! empty( $data['video_id'] ) ) {
					$shorts[] = $data;
				}
			}
			wp_reset_postdata();
		}

		return $shorts;
	}

	/**
	 * Sort shorts according to filter.
	 */
	private function sort_shorts( $shorts, $filter ) {
		switch ( $filter ) {
			case 'popular':
				usort(
					$shorts,
					function ( $a, $b ) {
						return ( (int) $b['views'] ) - ( (int) $a['views'] );
					}
				);
				break;
			case 'oldest':
				usort(
					$shorts,
					function ( $a, $b ) {
						return ( (int) $a['timestamp'] ) - ( (int) $b['timestamp'] );
					}
				);
				break;
			case 'latest':
			default:
				usort(
					$shorts,
					function ( $a, $b ) {
						return ( (int) $b['timestamp'] ) - ( (int) $a['timestamp'] );
					}
				);
				break;
		}
		return $shorts;
	}

	/**
	 * Render HTML output.
	 */
	private function render_html( $instance_id, $atts, $shorts ) {
		$theme_class   = 'theme-' . sanitize_html_class( $atts['theme'] );
		$layout_class  = 'layout-' . sanitize_html_class( $atts['layout'] );
		$cols          = max( 1, min( 6, (int) $atts['columns'] ) );
		$gap           = absint( $atts['gap'] );
		$show_filter   = 'no' !== strtolower( $atts['filter'] );
		$show_title    = 'no' !== strtolower( $atts['show_title'] );
		$show_menu     = 'no' !== strtolower( $atts['show_menu'] );
		$active_filter = strtolower( $atts['default_filter'] );
		if ( ! in_array( $active_filter, array( 'latest', 'popular', 'oldest' ), true ) ) {
			$active_filter = 'latest';
		}
		$channel_url   = self::resolve_channel_url( $atts );
		$dots_color    = ! empty( $atts['dots_color'] ) ? sanitize_hex_color( $atts['dots_color'] ) : '';
		if ( empty( $dots_color ) && ! empty( $atts['dot_color'] ) ) {
			$dots_color = sanitize_hex_color( $atts['dot_color'] );
		}
		$dots_inactive = ! empty( $atts['dots_inactive_color'] ) ? sanitize_hex_color( $atts['dots_inactive_color'] ) : '';

		$container_style = "--yt-cols: {$cols}; --yt-gap: {$gap}px;";
		if ( ! empty( $dots_color ) ) {
			$container_style .= " --yt-dot-active: {$dots_color};";
		}
		if ( ! empty( $dots_inactive ) ) {
			$container_style .= " --yt-dot-inactive: {$dots_inactive};";
		}
		?>
		<div id="<?php echo esc_attr( $instance_id ); ?>"
			 class="yt-shorts-container <?php echo esc_attr( $theme_class . ' ' . $layout_class ); ?>"
			 data-columns="<?php echo esc_attr( $cols ); ?>"
			 data-gap="<?php echo esc_attr( $gap ); ?>"
			 data-autoplay="<?php echo esc_attr( $atts['autoplay'] ); ?>"
			 data-infinite="<?php echo esc_attr( $atts['infinite_scroll'] ); ?>"
			 data-indicator="<?php echo esc_attr( $atts['indicator'] ); ?>"
			 data-channel="<?php echo esc_attr( $atts['channel'] ); ?>"
			 data-ids="<?php echo esc_attr( $atts['ids'] ); ?>"
			 data-category="<?php echo esc_attr( $atts['category'] ); ?>"
			 data-limit="<?php echo esc_attr( $atts['limit'] ); ?>"
			 data-filter="<?php echo esc_attr( $active_filter ); ?>"
			 data-show-title="<?php echo esc_attr( $show_title ? 'yes' : 'no' ); ?>"
			 data-show-menu="<?php echo esc_attr( $show_menu ? 'yes' : 'no' ); ?>"
			 data-title-action="<?php echo esc_attr( $atts['title_action'] ); ?>"
			 data-channel-url="<?php echo esc_url( $channel_url ); ?>"
			 data-page="1"
			 style="<?php echo esc_attr( $container_style ); ?>">

			<?php if ( ! empty( $atts['title'] ) ) : ?>
				<!-- Showcase Header / Custom Title -->
				<div class="yt-shorts-header">
					<div class="yt-header-title-wrap">
						<?php if ( ! empty( $channel_url ) && 'none' !== strtolower( $atts['title_link'] ) ) : ?>
							<a href="<?php echo esc_url( $channel_url ); ?>" target="_blank" rel="noopener noreferrer" class="yt-header-title-link" title="<?php esc_attr_e( 'Visit YouTube Channel', 'shortsbox-for-youtube' ); ?>">
								<span class="yt-header-yt-icon">
									<svg viewBox="0 0 24 24" width="28" height="28" fill="#ff0000"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
								</span>
								<h2 class="yt-header-title"><?php echo esc_html( $atts['title'] ); ?></h2>
								<span class="yt-header-external-icon">
									<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 19H5V5h7V3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/></svg>
								</span>
							</a>
						<?php else : ?>
							<div class="yt-header-title-static">
								<span class="yt-header-yt-icon">
									<svg viewBox="0 0 24 24" width="28" height="28" fill="#ff0000"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
								</span>
								<h2 class="yt-header-title"><?php echo esc_html( $atts['title'] ); ?></h2>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( ! empty( $channel_url ) && 'none' !== strtolower( $atts['title_link'] ) ) : ?>
						<a href="<?php echo esc_url( $channel_url ); ?>" target="_blank" rel="noopener noreferrer" class="yt-header-channel-btn">
							<span><?php esc_html_e( 'Visit Channel', 'shortsbox-for-youtube' ); ?></span>
							<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $show_filter ) : ?>
				<!-- Filter Bar Matching User's Design -->
				<div class="yt-shorts-filter-bar">
					<button type="button" class="yt-filter-btn <?php echo ( 'latest' === $active_filter ) ? 'active' : ''; ?>" data-filter="latest">
						<?php esc_html_e( 'Latest', 'shortsbox-for-youtube' ); ?>
					</button>
					<button type="button" class="yt-filter-btn <?php echo ( 'popular' === $active_filter ) ? 'active' : ''; ?>" data-filter="popular">
						<?php esc_html_e( 'Popular', 'shortsbox-for-youtube' ); ?>
					</button>
					<button type="button" class="yt-filter-btn <?php echo ( 'oldest' === $active_filter ) ? 'active' : ''; ?>" data-filter="oldest">
						<?php esc_html_e( 'Oldest', 'shortsbox-for-youtube' ); ?>
					</button>
				</div>
			<?php endif; ?>

			<?php if ( 'carousel' === $atts['layout'] ) : ?>
				<div class="yt-carousel-nav">
					<button type="button" class="yt-carousel-prev" aria-label="<?php esc_attr_e( 'Scroll left', 'shortsbox-for-youtube' ); ?>">
						<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
					</button>
					<button type="button" class="yt-carousel-next" aria-label="<?php esc_attr_e( 'Scroll right', 'shortsbox-for-youtube' ); ?>">
						<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
					</button>
				</div>
			<?php endif; ?>

			<!-- Video Cards List -->
			<div class="yt-shorts-grid <?php echo ( 'carousel' === $atts['layout'] ) ? 'yt-shorts-carousel-track' : ''; ?>" role="list">
				<?php
				foreach ( $shorts as $index => $short ) {
					echo self::render_card_html( $short, $index, $show_title, $show_menu, $atts['title_action'], $channel_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</div>

			<?php if ( 'carousel' === $atts['layout'] ) : ?>
				<?php if ( 'dots' === $atts['indicator'] ) : ?>
					<div class="yt-carousel-dots" role="tablist" aria-label="<?php esc_attr_e( 'Shorts pagination', 'shortsbox-for-youtube' ); ?>"></div>
				<?php elseif ( 'progress' === $atts['indicator'] ) : ?>
					<div class="yt-carousel-progress" aria-hidden="true">
						<div class="yt-carousel-progress-bar"></div>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( 'no' !== strtolower( $atts['infinite_scroll'] ) && 'carousel' !== $atts['layout'] ) : ?>
				<!-- Infinite Scroll Sentinel & Loader -->
				<div class="yt-infinite-scroll-wrap">
					<div class="yt-infinite-sentinel"></div>
					<div class="yt-infinite-spinner" style="display: none;">
						<div class="yt-spinner-ring"></div>
					</div>
					<div class="yt-infinite-end" style="display: none;">
						<span><?php esc_html_e( "You've reached the end", 'shortsbox-for-youtube' ); ?></span>
					</div>
				</div>
			<?php endif; ?>

			<!-- Dynamic Lightbox / Modal Player Container -->
			<div class="yt-shorts-modal" id="<?php echo esc_attr( $instance_id ); ?>-modal" aria-hidden="true" role="dialog" aria-modal="true">
				<div class="yt-modal-backdrop"></div>
				<div class="yt-modal-content">
					<!-- Close Button -->
					<button type="button" class="yt-modal-close" aria-label="<?php esc_attr_e( 'Close', 'shortsbox-for-youtube' ); ?>">
						<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
							<path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
						</svg>
					</button>

					<!-- Navigation Buttons -->
					<button type="button" class="yt-modal-nav yt-modal-prev" aria-label="<?php esc_attr_e( 'Previous Short', 'shortsbox-for-youtube' ); ?>">
						<svg viewBox="0 0 24 24" width="30" height="30" fill="currentColor">
							<path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/>
						</svg>
					</button>
					<button type="button" class="yt-modal-nav yt-modal-next" aria-label="<?php esc_attr_e( 'Next Short', 'shortsbox-for-youtube' ); ?>">
						<svg viewBox="0 0 24 24" width="30" height="30" fill="currentColor">
							<path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/>
						</svg>
					</button>

					<!-- Vertical Video Player Frame (9:16) -->
					<div class="yt-modal-player-card">
						<div class="yt-modal-iframe-holder">
							<!-- Iframe injected via JS on open -->
						</div>
						<div class="yt-modal-footer">
							<h3 class="yt-modal-title"></h3>
							<div class="yt-modal-actions">
								<?php if ( ! empty( $channel_url ) ) : ?>
									<a href="<?php echo esc_url( $channel_url ); ?>" target="_blank" rel="noopener noreferrer" class="yt-modal-channel-link" title="<?php esc_attr_e( 'Go to YouTube Channel', 'shortsbox-for-youtube' ); ?>">
										<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
											<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/>
										</svg>
									</a>
								<?php endif; ?>
								<button type="button" class="yt-modal-copy-btn" title="<?php esc_attr_e( 'Copy link', 'shortsbox-for-youtube' ); ?>">
									<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
										<path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/>
									</svg>
								</button>
								<a href="#" target="_blank" rel="noopener noreferrer" class="yt-modal-open-link" title="<?php esc_attr_e( 'Watch on YouTube', 'shortsbox-for-youtube' ); ?>">
									<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
										<path d="M19 19H5V5h7V3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2v-7h-2v7zM14 3v2h3.59l-9.83 9.83 1.41 1.41L19 6.41V10h2V3h-7z"/>
									</svg>
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Toast alert for link copied notification -->
			<div class="yt-toast-notification" aria-live="polite"></div>

		</div>
		<?php
	}
}

new ShortsBox_Shortcode();
