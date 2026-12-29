<?php
/**
 * Admin Settings, Shortcode Generator & Importer UI.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShortsBox_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
	}

	/**
	 * Register Admin Submenus.
	 */
	public function register_admin_menu() {
		add_submenu_page(
			'edit.php?post_type=shortsbox_short',
			__( 'Shortcode Generator & Settings', 'shortsbox-for-youtube' ),
			__( 'Settings & Generator', 'shortsbox-for-youtube' ),
			'manage_options',
			'yt-shorts-settings',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Render settings & shortcode generator page.
	 */
	public function render_admin_page() {
		$categories = get_terms(
			array(
				'taxonomy'   => 'shortsbox_category',
				'hide_empty' => false,
			)
		);
		?>
		<div class="wrap yt-shorts-admin-wrap">
			<!-- Header Banner -->
			<div class="yt-admin-header">
				<div class="yt-admin-title-area">
					<div class="yt-admin-badge-wrap">
						<span class="yt-brand-icon">
							<svg viewBox="0 0 24 24" width="32" height="32" fill="#ff0000"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
						</span>
						<h1><?php esc_html_e( 'ShortsBox for YouTube', 'shortsbox-for-youtube' ); ?></h1>
						<span class="yt-version-badge">v<?php echo esc_html( SHORTSBOX_VERSION ); ?></span>
					</div>
					<p class="yt-admin-subtitle">
						<?php esc_html_e( 'Create beautiful YouTube Shorts carousels & video grids easily without writing code.', 'shortsbox-for-youtube' ); ?>
					</p>
				</div>

				<div class="yt-admin-header-actions">
					<button type="button" id="yt_import_demo_btn" class="button button-secondary yt-import-hero-btn">
						<span class="dashicons dashicons-download"></span>
						<span><?php esc_html_e( 'Import Demo Shorts (1-Click)', 'shortsbox-for-youtube' ); ?></span>
					</button>
				</div>
			</div>

			<!-- AJAX Notice Box -->
			<div id="yt_import_status_box" class="notice notice-info" style="display: none; margin: 0 0 20px 0;">
				<p id="yt_import_status_text"></p>
			</div>

			<!-- Top Nav Tabs -->
			<nav class="yt-admin-nav-tabs" role="tablist">
				<button type="button" class="yt-nav-tab active" data-tab="#yt-tab-builder">
					<span class="dashicons dashicons-forms"></span>
					<?php esc_html_e( 'Shortcode Builder', 'shortsbox-for-youtube' ); ?>
				</button>
				<button type="button" class="yt-nav-tab" data-tab="#yt-tab-recipes">
					<span class="dashicons dashicons-star-filled"></span>
					<?php esc_html_e( 'Ready-to-Use Presets', 'shortsbox-for-youtube' ); ?>
				</button>
				<button type="button" class="yt-nav-tab" data-tab="#yt-tab-docs">
					<span class="dashicons dashicons-book"></span>
					<?php esc_html_e( 'Attributes Reference', 'shortsbox-for-youtube' ); ?>
				</button>
				<button type="button" class="yt-nav-tab" data-tab="#yt-tab-help">
					<span class="dashicons dashicons-editor-help"></span>
					<?php esc_html_e( 'How to Use', 'shortsbox-for-youtube' ); ?>
				</button>
			</nav>

			<!-- TAB 1: Visual Shortcode Builder -->
			<div id="yt-tab-builder" class="yt-tab-panel active">
				<div class="yt-admin-layout">
					<!-- Left Column: The 5-Step Visual Wizard -->
					<div class="yt-wizard-column">

						<!-- STEP 1: Video Source -->
						<div class="yt-step-card">
							<div class="yt-step-header">
								<span class="yt-step-number">1</span>
								<div class="yt-step-title-group">
									<h3><?php esc_html_e( 'Select Video Source', 'shortsbox-for-youtube' ); ?></h3>
									<p><?php esc_html_e( 'Where should the videos be loaded from?', 'shortsbox-for-youtube' ); ?></p>
								</div>
								<span class="yt-step-badge popular"><?php esc_html_e( 'Recommended', 'shortsbox-for-youtube' ); ?></span>
							</div>

							<div class="yt-step-body">
								<!-- Channel Input with Suggestion Chips -->
								<div class="yt-field-group">
									<label for="yt_gen_channel">
										<strong><?php esc_html_e( 'YouTube Channel Handle or Shorts URL', 'shortsbox-for-youtube' ); ?></strong>
									</label>
									<div class="yt-input-with-icon">
										<span class="yt-input-prefix">@</span>
										<input type="text" id="yt_gen_channel" class="yt-gen-control yt-input-styled" placeholder="WordPress or https://www.youtube.com/@WordPress/shorts" value="@WordPress" />
									</div>
									<div class="yt-chip-list">
										<span class="yt-chip-label"><?php esc_html_e( 'Try example channels:', 'shortsbox-for-youtube' ); ?></span>
										<button type="button" class="yt-chip-btn" data-channel="@WordPress">@WordPress</button>
										<button type="button" class="yt-chip-btn" data-channel="@YouTube">@YouTube</button>
										<button type="button" class="yt-chip-btn" data-channel="@Google">@Google</button>
									</div>
									<span class="yt-helper-text">
										<?php esc_html_e( 'Type any public YouTube handle (e.g. @WordPress). Shorts will be fetched and cached automatically.', 'shortsbox-for-youtube' ); ?>
									</span>
									<div class="yt-notice-inline">
										<span class="dashicons dashicons-info"></span>
										<span><strong><?php esc_html_e( 'Note:', 'shortsbox-for-youtube' ); ?></strong> <?php esc_html_e( 'The channels above are only examples. Please replace "@WordPress" with your own YouTube channel handle (e.g. @YourChannel) to display your videos.', 'shortsbox-for-youtube' ); ?></span>
									</div>
								</div>

								<!-- Collapsible Advanced: Direct IDs & Categories -->
								<details class="yt-advanced-details">
									<summary class="yt-advanced-toggle">
										<span class="dashicons dashicons-admin-generic"></span>
										<span><?php esc_html_e( 'Alternative Sources (Specific Video IDs or Dashboard Shorts)', 'shortsbox-for-youtube' ); ?></span>
										<span class="dashicons dashicons-arrow-down-alt2 yt-chevron"></span>
									</summary>
									<div class="yt-advanced-body">
										<div class="yt-field-group">
											<label for="yt_gen_ids"><strong><?php esc_html_e( 'Handpicked Video IDs (Optional)', 'shortsbox-for-youtube' ); ?></strong></label>
											<input type="text" id="yt_gen_ids" class="yt-gen-control yt-input-styled" placeholder="e.g. kJQP7kiw5Fk, 9bZkp7q19f0, 3jZ_aK3o2kY" />
											<span class="yt-helper-text"><?php esc_html_e( 'Display exact video IDs separated by commas. Overrides channel when specified.', 'shortsbox-for-youtube' ); ?></span>
										</div>

										<?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
											<div class="yt-field-group">
												<label for="yt_gen_category"><strong><?php esc_html_e( 'Filter by Category (Optional)', 'shortsbox-for-youtube' ); ?></strong></label>
												<select id="yt_gen_category" class="yt-gen-control yt-select-styled">
													<option value=""><?php esc_html_e( 'All Categories', 'shortsbox-for-youtube' ); ?></option>
													<?php foreach ( $categories as $cat ) : ?>
														<option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
													<?php endforeach; ?>
												</select>
											</div>
										<?php endif; ?>
									</div>
								</details>
							</div>
						</div>

						<!-- STEP 2: Choose Layout Mode -->
						<div class="yt-step-card">
							<div class="yt-step-header">
								<span class="yt-step-number">2</span>
								<div class="yt-step-title-group">
									<h3><?php esc_html_e( 'Choose Layout & Size', 'shortsbox-for-youtube' ); ?></h3>
									<p><?php esc_html_e( 'Pick how videos should look on your page.', 'shortsbox-for-youtube' ); ?></p>
								</div>
							</div>

							<div class="yt-step-body">
								<!-- Visual Layout Cards -->
								<div class="yt-visual-cards" data-target="#yt_gen_layout">
									<div class="yt-visual-card active" data-value="grid">
										<div class="yt-card-check"><span class="dashicons dashicons-yes"></span></div>
										<div class="yt-visual-icon"><span class="dashicons dashicons-grid-view"></span></div>
										<h4><?php esc_html_e( 'Responsive Grid', 'shortsbox-for-youtube' ); ?></h4>
										<p><?php esc_html_e( 'Standard rows & columns. Best for video archives & galleries.', 'shortsbox-for-youtube' ); ?></p>
									</div>

									<div class="yt-visual-card" data-value="carousel">
										<div class="yt-card-check"><span class="dashicons dashicons-yes"></span></div>
										<div class="yt-visual-icon"><span class="dashicons dashicons-slides"></span></div>
										<h4><?php esc_html_e( 'Horizontal Carousel', 'shortsbox-for-youtube' ); ?></h4>
										<p><?php esc_html_e( 'Infinite sliding shelf with arrows & dots. Best for homepages & heroes.', 'shortsbox-for-youtube' ); ?></p>
									</div>
								</div>
								<!-- Hidden input backing the visual cards -->
								<input type="hidden" id="yt_gen_layout" class="yt-gen-control" value="grid" />

								<!-- Desktop Columns Pill Buttons -->
								<div class="yt-field-group" style="margin-top: 18px;">
									<label><strong><?php esc_html_e( 'Columns on Desktop Screen', 'shortsbox-for-youtube' ); ?></strong></label>
									<div class="yt-pill-group" data-target="#yt_gen_columns">
										<button type="button" class="yt-pill-btn" data-value="2">2</button>
										<button type="button" class="yt-pill-btn" data-value="3">3</button>
										<button type="button" class="yt-pill-btn" data-value="4">4</button>
										<button type="button" class="yt-pill-btn active" data-value="5">5 (Recommended)</button>
										<button type="button" class="yt-pill-btn" data-value="6">6</button>
									</div>
									<input type="hidden" id="yt_gen_columns" class="yt-gen-control" value="5" />
									<span class="yt-helper-text"><?php esc_html_e( '5 columns matches YouTube standard desktop view. Mobile automatically scales down.', 'shortsbox-for-youtube' ); ?></span>
								</div>

								<!-- Limit & Gap Row -->
								<div class="yt-form-row" style="margin-top: 14px;">
									<div class="yt-field-group half">
										<label for="yt_gen_limit"><strong><?php esc_html_e( 'Shorts per Page / Batch', 'shortsbox-for-youtube' ); ?></strong></label>
										<input type="number" id="yt_gen_limit" class="yt-gen-control yt-input-styled" value="10" min="1" max="100" />
										<span class="yt-helper-text"><?php esc_html_e( 'Default is 10.', 'shortsbox-for-youtube' ); ?></span>
									</div>

									<div class="yt-field-group half">
										<label for="yt_gen_gap"><strong><?php esc_html_e( 'Card Spacing Gap (px)', 'shortsbox-for-youtube' ); ?></strong></label>
										<input type="number" id="yt_gen_gap" class="yt-gen-control yt-input-styled" value="16" min="4" max="40" />
										<span class="yt-helper-text"><?php esc_html_e( 'Default is 16px.', 'shortsbox-for-youtube' ); ?></span>
									</div>
								</div>
							</div>
						</div>

						<!-- STEP 3: Appearance & Filtering -->
						<div class="yt-step-card">
							<div class="yt-step-header">
								<span class="yt-step-number">3</span>
								<div class="yt-step-title-group">
									<h3><?php esc_html_e( 'Appearance & Filtering', 'shortsbox-for-youtube' ); ?></h3>
									<p><?php esc_html_e( 'Match your website theme and visitor preferences.', 'shortsbox-for-youtube' ); ?></p>
								</div>
							</div>

							<div class="yt-step-body">
								<!-- Visual Theme Cards -->
								<label><strong><?php esc_html_e( 'Color Theme', 'shortsbox-for-youtube' ); ?></strong></label>
								<div class="yt-visual-cards compact" data-target="#yt_gen_theme" style="margin-top: 6px;">
									<div class="yt-visual-card active theme-preview-light" data-value="light">
										<div class="yt-card-check"><span class="dashicons dashicons-yes"></span></div>
										<span class="yt-theme-swatch light"></span>
										<div class="yt-theme-label">
											<strong><?php esc_html_e( 'Light Theme', 'shortsbox-for-youtube' ); ?></strong>
											<span><?php esc_html_e( 'Clean white & YouTube red', 'shortsbox-for-youtube' ); ?></span>
										</div>
									</div>

									<div class="yt-visual-card theme-preview-dark" data-value="dark">
										<div class="yt-card-check"><span class="dashicons dashicons-yes"></span></div>
										<span class="yt-theme-swatch dark"></span>
										<div class="yt-theme-label">
											<strong><?php esc_html_e( 'Dark Theme', 'shortsbox-for-youtube' ); ?></strong>
											<span><?php esc_html_e( 'Sleek black & high contrast', 'shortsbox-for-youtube' ); ?></span>
										</div>
									</div>
								</div>
								<input type="hidden" id="yt_gen_theme" class="yt-gen-control" value="light" />

								<!-- Filter Tabs & Infinite Scroll Row -->
								<div class="yt-form-row" style="margin-top: 18px;">
									<div class="yt-field-group half">
										<label for="yt_gen_filter"><strong><?php esc_html_e( 'Show Filter Tabs (Latest / Popular / Oldest)', 'shortsbox-for-youtube' ); ?></strong></label>
										<select id="yt_gen_filter" class="yt-gen-control yt-select-styled">
											<option value="yes" selected><?php esc_html_e( 'Yes — Show filter buttons', 'shortsbox-for-youtube' ); ?></option>
											<option value="no"><?php esc_html_e( 'No — Hide filter buttons', 'shortsbox-for-youtube' ); ?></option>
										</select>
									</div>

									<div class="yt-field-group half">
										<label for="yt_gen_default_filter"><strong><?php esc_html_e( 'Default Active Filter', 'shortsbox-for-youtube' ); ?></strong></label>
										<select id="yt_gen_default_filter" class="yt-gen-control yt-select-styled">
											<option value="latest" selected><?php esc_html_e( 'Latest (Newest first)', 'shortsbox-for-youtube' ); ?></option>
											<option value="popular"><?php esc_html_e( 'Popular (Highest views)', 'shortsbox-for-youtube' ); ?></option>
											<option value="oldest"><?php esc_html_e( 'Oldest', 'shortsbox-for-youtube' ); ?></option>
										</select>
									</div>
								</div>

								<div class="yt-field-group" style="margin-top: 14px;">
									<label for="yt_gen_infinite"><strong><?php esc_html_e( 'Seamless Infinite Scroll', 'shortsbox-for-youtube' ); ?></strong></label>
									<select id="yt_gen_infinite" class="yt-gen-control yt-select-styled">
										<option value="yes" selected><?php esc_html_e( 'Yes — Auto-load more shorts as user scrolls (Infinite)', 'shortsbox-for-youtube' ); ?></option>
										<option value="no"><?php esc_html_e( 'No — Only show fixed initial batch', 'shortsbox-for-youtube' ); ?></option>
									</select>
								</div>
							</div>
						</div>

						<!-- STEP 4: Title & Channel Navigation -->
						<div class="yt-step-card">
							<div class="yt-step-header">
								<span class="yt-step-number">4</span>
								<div class="yt-step-title-group">
									<h3><?php esc_html_e( 'Title & Channel Navigation', 'shortsbox-for-youtube' ); ?></h3>
									<p><?php esc_html_e( 'Add a custom heading and send visitors directly to your YouTube channel.', 'shortsbox-for-youtube' ); ?></p>
								</div>
							</div>

							<div class="yt-step-body">
								<div class="yt-field-group">
									<label for="yt_gen_title"><strong><?php esc_html_e( 'Showcase Heading Title (Optional)', 'shortsbox-for-youtube' ); ?></strong></label>
									<input type="text" id="yt_gen_title" class="yt-gen-control yt-input-styled" placeholder="e.g. WordPress Shorts or Trending Shorts" />
									<span class="yt-helper-text"><?php esc_html_e( 'Leave blank if you don\'t want a section heading.', 'shortsbox-for-youtube' ); ?></span>
								</div>

								<div class="yt-form-row" style="margin-top: 14px;">
									<div class="yt-field-group half">
										<label for="yt_gen_title_link"><strong><?php esc_html_e( 'When Heading is Clicked', 'shortsbox-for-youtube' ); ?></strong></label>
										<select id="yt_gen_title_link" class="yt-gen-control yt-select-styled">
											<option value="channel" selected><?php esc_html_e( 'Go to YouTube Channel (Opens new tab)', 'shortsbox-for-youtube' ); ?></option>
											<option value="none"><?php esc_html_e( 'Plain Text (Not clickable)', 'shortsbox-for-youtube' ); ?></option>
										</select>
									</div>

									<div class="yt-field-group half">
										<label for="yt_gen_title_action"><strong><?php esc_html_e( 'When Video Card Title is Clicked', 'shortsbox-for-youtube' ); ?></strong></label>
										<select id="yt_gen_title_action" class="yt-gen-control yt-select-styled">
											<option value="modal" selected><?php esc_html_e( 'Open Popup Video Player (Default)', 'shortsbox-for-youtube' ); ?></option>
											<option value="channel"><?php esc_html_e( 'Go to YouTube Channel Directly', 'shortsbox-for-youtube' ); ?></option>
											<option value="youtube"><?php esc_html_e( 'Watch Video on YouTube', 'shortsbox-for-youtube' ); ?></option>
										</select>
									</div>
								</div>
							</div>
						</div>

						<!-- STEP 5: Carousel Navigation & Dots (Contextual: Shows when Carousel layout is chosen) -->
						<div id="yt_step_carousel_card" class="yt-step-card yt-carousel-step-card" style="display: none;">
							<div class="yt-step-header">
								<span class="yt-step-number">5</span>
								<div class="yt-step-title-group">
									<h3><?php esc_html_e( 'Carousel Indicator & Dots Color', 'shortsbox-for-youtube' ); ?></h3>
									<p><?php esc_html_e( 'Customize how the slider pagination and dots appear.', 'shortsbox-for-youtube' ); ?></p>
								</div>
								<span class="yt-step-badge"><?php esc_html_e( 'Carousel Only', 'shortsbox-for-youtube' ); ?></span>
							</div>

							<div class="yt-step-body">
								<!-- Visual Indicator Cards -->
								<label><strong><?php esc_html_e( 'Indicator Style', 'shortsbox-for-youtube' ); ?></strong></label>
								<div class="yt-visual-cards compact" data-target="#yt_gen_indicator" style="margin-top: 6px;">
									<div class="yt-visual-card active" data-value="dots">
										<div class="yt-card-check"><span class="dashicons dashicons-yes"></span></div>
										<span class="yt-indicator-preview dots">● ▬ ●</span>
										<div class="yt-theme-label">
											<strong><?php esc_html_e( 'Expanding Dots', 'shortsbox-for-youtube' ); ?></strong>
											<span><?php esc_html_e( 'Smooth pill dots (Recommended)', 'shortsbox-for-youtube' ); ?></span>
										</div>
									</div>

									<div class="yt-visual-card" data-value="progress">
										<div class="yt-card-check"><span class="dashicons dashicons-yes"></span></div>
										<span class="yt-indicator-preview progress">━━━</span>
										<div class="yt-theme-label">
											<strong><?php esc_html_e( 'Slim Progress Bar', 'shortsbox-for-youtube' ); ?></strong>
											<span><?php esc_html_e( 'Netflix / YouTube progress line', 'shortsbox-for-youtube' ); ?></span>
										</div>
									</div>

									<div class="yt-visual-card" data-value="none">
										<div class="yt-card-check"><span class="dashicons dashicons-yes"></span></div>
										<span class="yt-indicator-preview none">‹ ›</span>
										<div class="yt-theme-label">
											<strong><?php esc_html_e( 'Arrows Only', 'shortsbox-for-youtube' ); ?></strong>
											<span><?php esc_html_e( 'Clean with no bottom indicator', 'shortsbox-for-youtube' ); ?></span>
										</div>
									</div>
								</div>
								<input type="hidden" id="yt_gen_indicator" class="yt-gen-control" value="dots" />

								<!-- Dots Accent Color with Presets -->
								<div class="yt-field-group" style="margin-top: 18px;">
									<label for="yt_gen_dots_color"><strong><?php esc_html_e( 'Dots & Indicator Accent Color', 'shortsbox-for-youtube' ); ?></strong></label>
									<div class="yt-color-picker-box">
										<input type="color" id="yt_gen_dots_color" class="yt-gen-control yt-native-color" value="#ff0000" />
										<input type="text" id="yt_gen_dots_color_text" class="yt-gen-control yt-input-styled yt-hex-input" value="#ff0000" placeholder="#ff0000" />
										<div class="yt-color-swatches">
											<span class="yt-swatch-label"><?php esc_html_e( 'Quick presets:', 'shortsbox-for-youtube' ); ?></span>
											<button type="button" class="yt-swatch-btn active" data-color="#ff0000" style="background:#ff0000;" title="YouTube Red"></button>
											<button type="button" class="yt-swatch-btn" data-color="#2563eb" style="background:#2563eb;" title="Ocean Blue"></button>
											<button type="button" class="yt-swatch-btn" data-color="#059669" style="background:#059669;" title="Emerald Green"></button>
											<button type="button" class="yt-swatch-btn" data-color="#7c3aed" style="background:#7c3aed;" title="Royal Purple"></button>
											<button type="button" class="yt-swatch-btn" data-color="#ea580c" style="background:#ea580c;" title="Sunset Orange"></button>
											<button type="button" class="yt-swatch-btn" data-color="#0f0f0f" style="background:#0f0f0f;" title="Midnight Dark"></button>
										</div>
									</div>
									<span class="yt-helper-text"><?php esc_html_e( 'Select the active dot glow color or pick from popular presets.', 'shortsbox-for-youtube' ); ?></span>
								</div>
							</div>
						</div>

					</div>

					<!-- Right Column: Live Sticky Shortcode & Quick Actions -->
					<div class="yt-sticky-column">
						<div class="yt-sticky-card">
							<div class="yt-output-header">
								<div class="yt-live-dot"></div>
								<h4><?php esc_html_e( 'Your Generated Shortcode', 'shortsbox-for-youtube' ); ?></h4>
							</div>
							<p class="yt-output-desc"><?php esc_html_e( 'Updates automatically as you make changes:', 'shortsbox-for-youtube' ); ?></p>

							<!-- Code Box -->
							<div class="yt-code-display-wrap">
								<code id="yt_generated_code">[shortsbox_shorts channel="@WordPress"]</code>
							</div>

							<!-- Big Copy Button -->
							<button type="button" id="yt_copy_shortcode_btn" class="button button-primary yt-big-copy-btn">
								<span class="dashicons dashicons-admin-page"></span>
								<span class="yt-btn-text"><?php esc_html_e( 'Copy Shortcode', 'shortsbox-for-youtube' ); ?></span>
							</button>

							<!-- Copy Toast Notification -->
							<div id="yt_copy_toast" class="yt-copy-toast" style="display: none;">
								<span class="dashicons dashicons-yes-alt"></span>
								<span><?php esc_html_e( 'Copied to clipboard! Ready to paste.', 'shortsbox-for-youtube' ); ?></span>
							</div>

							<!-- Live Config Summary -->
							<div class="yt-config-summary">
								<h5><?php esc_html_e( 'Current Configuration', 'shortsbox-for-youtube' ); ?></h5>
								<div class="yt-summary-badges">
									<span class="yt-badge" id="yt_sum_source">Source: <strong>@WordPress</strong></span>
									<span class="yt-badge" id="yt_sum_layout">Layout: <strong>Grid (5 Cols)</strong></span>
									<span class="yt-badge" id="yt_sum_theme">Theme: <strong>Light</strong></span>
								</div>
							</div>

							<!-- Where to Paste Instructions -->
							<div class="yt-usage-guide">
								<h5><?php esc_html_e( 'Where can I paste this?', 'shortsbox-for-youtube' ); ?></h5>
								<ul class="yt-usage-list">
									<li>
										<span class="dashicons dashicons-block-default"></span>
										<span><strong>Block Editor (Gutenberg):</strong> Add a <em>Shortcode</em> block.</span>
									</li>
									<li>
										<span class="dashicons dashicons-layout"></span>
										<span><strong>Elementor:</strong> Drag & drop the <em>Shortcode</em> widget.</span>
									</li>
									<li>
										<span class="dashicons dashicons-editor-paste-text"></span>
										<span><strong>Classic Editor:</strong> Paste directly into page content.</span>
									</li>
								</ul>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- TAB 2: Ready-to-Use Recipes -->
			<div id="yt-tab-recipes" class="yt-tab-panel">
				<div class="yt-panel-container">
					<div class="yt-recipes-header">
						<h2><?php esc_html_e( 'Ready-to-Use Shortcode Recipes', 'shortsbox-for-youtube' ); ?></h2>
						<p><?php esc_html_e( 'Copy any of these pre-configured templates in one click.', 'shortsbox-for-youtube' ); ?></p>
					</div>

					<div class="yt-recipes-grid">
						<!-- Recipe 1 -->
						<div class="yt-recipe-card">
							<div class="yt-recipe-badge"><?php esc_html_e( 'Most Popular', 'shortsbox-for-youtube' ); ?></div>
							<h3><?php esc_html_e( 'YouTube Channel Carousel Shelf', 'shortsbox-for-youtube' ); ?></h3>
							<p><?php esc_html_e( 'Infinite sliding shelf with glowing expanding pill dots, smooth drag and continuous looping.', 'shortsbox-for-youtube' ); ?></p>
							<code>[shortsbox_shorts channel="@WordPress" layout="carousel"]</code>
							<button type="button" class="button yt-recipe-copy-btn" data-code='[shortsbox_shorts channel="@WordPress" layout="carousel"]'>
								<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy Shortcode', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>

						<!-- Recipe 2 -->
						<div class="yt-recipe-card">
							<h3><?php esc_html_e( 'Branded Header with Channel Link', 'shortsbox-for-youtube' ); ?></h3>
							<p><?php esc_html_e( 'Includes custom section heading with a clickable "Visit Channel" badge that opens YouTube.', 'shortsbox-for-youtube' ); ?></p>
							<code>[shortsbox_shorts channel="@WordPress" layout="carousel" title="WordPress Shorts" title_link="channel"]</code>
							<button type="button" class="button yt-recipe-copy-btn" data-code='[shortsbox_shorts channel="@WordPress" layout="carousel" title="WordPress Shorts" title_link="channel"]'>
								<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy Shortcode', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>

						<!-- Recipe 3 -->
						<div class="yt-recipe-card">
							<h3><?php esc_html_e( '5-Column Responsive Gallery Grid', 'shortsbox-for-youtube' ); ?></h3>
							<p><?php esc_html_e( 'Standard vertical gallery with Latest, Popular, and Oldest sorting filter tabs.', 'shortsbox-for-youtube' ); ?></p>
							<code>[shortsbox_shorts channel="@WordPress" columns="5"]</code>
							<button type="button" class="button yt-recipe-copy-btn" data-code='[shortsbox_shorts channel="@WordPress" columns="5"]'>
								<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy Shortcode', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>

						<!-- Recipe 4 -->
						<div class="yt-recipe-card">
							<h3><?php esc_html_e( 'Custom Emerald Green Dots Carousel', 'shortsbox-for-youtube' ); ?></h3>
							<p><?php esc_html_e( 'Horizontal carousel with custom brand color (#10b981 emerald green) active indicator.', 'shortsbox-for-youtube' ); ?></p>
							<code>[shortsbox_shorts channel="@WordPress" layout="carousel" dots_color="#10b981"]</code>
							<button type="button" class="button yt-recipe-copy-btn" data-code='[shortsbox_shorts channel="@WordPress" layout="carousel" dots_color="#10b981"]'>
								<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy Shortcode', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>

						<!-- Recipe 5 -->
						<div class="yt-recipe-card">
							<h3><?php esc_html_e( 'Dark Mode 4-Column Showcase', 'shortsbox-for-youtube' ); ?></h3>
							<p><?php esc_html_e( 'Sleek dark theme with black cards and high contrast, perfect for dark website headers.', 'shortsbox-for-youtube' ); ?></p>
							<code>[shortsbox_shorts columns="4" theme="dark"]</code>
							<button type="button" class="button yt-recipe-copy-btn" data-code='[shortsbox_shorts columns="4" theme="dark"]'>
								<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy Shortcode', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>

						<!-- Recipe 6 -->
						<div class="yt-recipe-card">
							<h3><?php esc_html_e( 'Slim Progress Bar Carousel', 'shortsbox-for-youtube' ); ?></h3>
							<p><?php esc_html_e( 'Minimalist slider with Netflix/YouTube-style slim red line indicator instead of dots.', 'shortsbox-for-youtube' ); ?></p>
							<code>[shortsbox_shorts channel="@WordPress" layout="carousel" indicator="progress"]</code>
							<button type="button" class="button yt-recipe-copy-btn" data-code='[shortsbox_shorts channel="@WordPress" layout="carousel" indicator="progress"]'>
								<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy Shortcode', 'shortsbox-for-youtube' ); ?>
							</button>
						</div>
					</div>
				</div>
			</div>

			<!-- TAB 3: Attributes Reference -->
			<div id="yt-tab-docs" class="yt-tab-panel">
				<div class="yt-panel-container">
					<div class="yt-recipes-header">
						<h2><?php esc_html_e( 'Shortcode Attributes Documentation', 'shortsbox-for-youtube' ); ?></h2>
						<p><?php esc_html_e( 'All available parameters you can pass into [shortsbox_shorts ...].', 'shortsbox-for-youtube' ); ?></p>
					</div>

					<table class="yt-docs-table-modern">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Parameter', 'shortsbox-for-youtube' ); ?></th>
								<th><?php esc_html_e( 'Options / Values', 'shortsbox-for-youtube' ); ?></th>
								<th><?php esc_html_e( 'Default', 'shortsbox-for-youtube' ); ?></th>
								<th><?php esc_html_e( 'Description', 'shortsbox-for-youtube' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><code>channel</code></td>
								<td>Channel handle or URL</td>
								<td><em>empty</em></td>
								<td>Auto-fetches shorts feed from any YouTube channel (e.g. <code>channel="@WordPress"</code>).</td>
							</tr>
							<tr>
								<td><code>layout</code></td>
								<td><code>grid</code>, <code>carousel</code></td>
								<td><code>grid</code></td>
								<td>Display mode: responsive grid or horizontal infinite slider shelf.</td>
							</tr>
							<tr>
								<td><code>title</code></td>
								<td>Text string</td>
								<td><em>empty</em></td>
								<td>Custom heading title displayed above the showcase (e.g. <code>title="WordPress Shorts"</code>).</td>
							</tr>
							<tr>
								<td><code>title_link</code></td>
								<td><code>channel</code>, <code>none</code>, or URL</td>
								<td><code>channel</code></td>
								<td>Action on clicking heading title: visits YouTube channel in new tab or plain text.</td>
							</tr>
							<tr>
								<td><code>title_action</code></td>
								<td><code>modal</code>, <code>channel</code>, <code>youtube</code></td>
								<td><code>modal</code></td>
								<td>Action when clicking video card titles: opens popup player, opens channel, or opens on YouTube.</td>
							</tr>
							<tr>
								<td><code>dots_color</code></td>
								<td>Hex color code (e.g. <code>#3b82f6</code>)</td>
								<td><code>#ff0000</code></td>
								<td>Custom accent color for carousel active pill dot and progress line.</td>
							</tr>
							<tr>
								<td><code>indicator</code></td>
								<td><code>dots</code>, <code>progress</code>, <code>none</code>, <code>scrollbar</code></td>
								<td><code>dots</code></td>
								<td>Carousel indicator: expanding pill dots, slim line, arrows only, or scrollbar.</td>
							</tr>
							<tr>
								<td><code>columns</code></td>
								<td><code>1</code> to <code>6</code></td>
								<td><code>5</code></td>
								<td>Number of columns on desktop screens.</td>
							</tr>
							<tr>
								<td><code>limit</code></td>
								<td>Number (e.g. <code>10</code>, <code>20</code>, <code>-1</code>)</td>
								<td><code>10</code></td>
								<td>Number of shorts to load per batch. Use <code>-1</code> for all available.</td>
							</tr>
							<tr>
								<td><code>theme</code></td>
								<td><code>light</code>, <code>dark</code></td>
								<td><code>light</code></td>
								<td>Color theme aesthetic.</td>
							</tr>
							<tr>
								<td><code>filter</code></td>
								<td><code>yes</code>, <code>no</code></td>
								<td><code>yes</code></td>
								<td>Show or hide the "Latest / Popular / Oldest" filter tabs.</td>
							</tr>
							<tr>
								<td><code>infinite_scroll</code></td>
								<td><code>yes</code>, <code>no</code></td>
								<td><code>yes</code></td>
								<td>Enable auto-loading seamless infinite scroll as visitor scrolls.</td>
							</tr>
							<tr>
								<td><code>ids</code></td>
								<td>Comma-separated IDs</td>
								<td><em>empty</em></td>
								<td>Specific YouTube video IDs (e.g. <code>ids="kJQP7kiw5Fk, 9bZkp7q19f0"</code>).</td>
							</tr>
							<tr>
								<td><code>gap</code></td>
								<td>Number in pixels</td>
								<td><code>16</code></td>
								<td>Space in pixels between cards.</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>

			<!-- TAB 4: How to Use & Help -->
			<div id="yt-tab-help" class="yt-tab-panel">
				<div class="yt-panel-container">
					<div class="yt-recipes-header">
						<h2><?php esc_html_e( 'How to Use YouTube Shorts on Your Website', 'shortsbox-for-youtube' ); ?></h2>
						<p><?php esc_html_e( 'Follow these simple 3 steps to show shorts anywhere on your site.', 'shortsbox-for-youtube' ); ?></p>
					</div>

					<div class="yt-help-steps">
						<div class="yt-help-card">
							<span class="yt-help-step-num">Step 1</span>
							<h4><?php esc_html_e( 'Configure in Builder', 'shortsbox-for-youtube' ); ?></h4>
							<p><?php esc_html_e( 'Use the Shortcode Builder tab to select your channel handle (e.g. @WordPress), choose your layout (Grid or Carousel), and pick your colors.', 'shortsbox-for-youtube' ); ?></p>
						</div>

						<div class="yt-help-card">
							<span class="yt-help-step-num">Step 2</span>
							<h4><?php esc_html_e( 'Copy the Code', 'shortsbox-for-youtube' ); ?></h4>
							<p><?php esc_html_e( 'Click the blue "Copy Shortcode" button on the right column to copy the live shortcode to your clipboard.', 'shortsbox-for-youtube' ); ?></p>
						</div>

						<div class="yt-help-card">
							<span class="yt-help-step-num">Step 3</span>
							<h4><?php esc_html_e( 'Paste on Any Page', 'shortsbox-for-youtube' ); ?></h4>
							<p><?php esc_html_e( 'Open any WordPress Page or Post. Paste the shortcode into an Elementor Shortcode widget, Gutenberg Shortcode block, or text editor.', 'shortsbox-for-youtube' ); ?></p>
						</div>
					</div>

					<!-- Demo Import Section -->
					<div class="yt-demo-import-box">
						<div class="yt-demo-info">
							<h3><?php esc_html_e( 'Want to test with sample data first?', 'shortsbox-for-youtube' ); ?></h3>
							<p><?php esc_html_e( 'Import 6 realistic WordPress & tech demo shorts with views and metadata in one click.', 'shortsbox-for-youtube' ); ?></p>
						</div>
						<button type="button" class="button button-primary yt-import-demo-trigger">
							<span class="dashicons dashicons-download"></span>
							<?php esc_html_e( 'Import 6 Sample Shorts', 'shortsbox-for-youtube' ); ?>
						</button>
					</div>
				</div>
			</div>

		</div>
		<?php
	}
}

new ShortsBox_Admin();
