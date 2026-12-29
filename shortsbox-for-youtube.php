<?php
/**
 * Plugin Name:       ShortsBox for YouTube
 * Plugin URI:        https://wordpress.org/plugins/shortsbox-for-youtube/
 * Description:       Display beautiful, responsive YouTube Shorts galleries and infinite carousels on any page with shortcode [shortsbox_shorts], lightbox popup player, filters, and channel sync.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Jigar Kahar
 * Author URI:        https://profiles.wordpress.org/jigarkahar/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       shortsbox-for-youtube
 * Domain Path:       /languages
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'SHORTSBOX_VERSION', '1.2.0' );
define( 'SHORTSBOX_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SHORTSBOX_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SHORTSBOX_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );


// Include core classes.
require_once SHORTSBOX_PLUGIN_DIR . 'includes/class-yt-shorts-cpt.php';
require_once SHORTSBOX_PLUGIN_DIR . 'includes/class-yt-shorts-meta.php';
require_once SHORTSBOX_PLUGIN_DIR . 'includes/class-yt-shorts-shortcode.php';
require_once SHORTSBOX_PLUGIN_DIR . 'includes/class-yt-shorts-admin.php';
require_once SHORTSBOX_PLUGIN_DIR . 'includes/class-yt-shorts-ajax.php';

/**
 * Main plugin initialization class.
 */
class ShortsBox_Plugin {

	/**
	 * Single instance of the class.
	 */
	private static $instance = null;

	/**
	 * Main instance getter.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Hook registrations.
	 */
	private function init_hooks() {
		// Enqueue scripts and styles.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Add settings link on plugins page.
		add_filter( 'plugin_action_links_' . SHORTSBOX_PLUGIN_BASENAME, array( $this, 'add_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_plugin_row_meta' ), 10, 2 );
	}

	/**
	 * Enqueue front-end CSS and JavaScript.
	 */
	public function enqueue_frontend_assets() {
		wp_register_style(
			'shortsbox-front-css',
			SHORTSBOX_PLUGIN_URL . 'assets/css/yt-shorts-front.css',
			array(),
			SHORTSBOX_VERSION
		);

		wp_register_script(
			'shortsbox-front-js',
			SHORTSBOX_PLUGIN_URL . 'assets/js/yt-shorts-front.js',
			array(),
			SHORTSBOX_VERSION,
			true
		);

		wp_localize_script(
			'shortsbox-front-js',
			'shortsboxData',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'shortsbox_front_nonce' ),
				'i18n'      => array(
					'copied'     => __( 'Link copied to clipboard!', 'shortsbox-for-youtube' ),
					'copyError'  => __( 'Could not copy link.', 'shortsbox-for-youtube' ),
					'prev'       => __( 'Previous Short', 'shortsbox-for-youtube' ),
					'next'       => __( 'Next Short', 'shortsbox-for-youtube' ),
					'close'      => __( 'Close Player', 'shortsbox-for-youtube' ),
					'shareTitle' => __( 'Check out this YouTube Short', 'shortsbox-for-youtube' ),
				),
			)
		);
	}

	/**
	 * Enqueue admin CSS and JavaScript.
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only enqueue on our CPT or admin pages.
		$screen = get_current_screen();
		if ( ! $screen || ( 'shortsbox_short' !== $screen->post_type && strpos( $screen->id, 'yt-shorts' ) === false ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'shortsbox-admin-css',
			SHORTSBOX_PLUGIN_URL . 'assets/css/yt-shorts-admin.css',
			array(),
			SHORTSBOX_VERSION
		);

		wp_enqueue_script(
			'shortsbox-admin-js',
			SHORTSBOX_PLUGIN_URL . 'assets/js/yt-shorts-admin.js',
			array( 'jquery' ),
			SHORTSBOX_VERSION,
			true
		);

		wp_localize_script(
			'shortsbox-admin-js',
			'ytShortsAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'shortsbox_admin_nonce' ),
				'i18n'    => array(
					'fetching'   => __( 'Fetching video info...', 'shortsbox-for-youtube' ),
					'fetchSuccess' => __( 'Details loaded successfully!', 'shortsbox-for-youtube' ),
					'fetchFailed'  => __( 'Could not load details. Please verify the URL.', 'shortsbox-for-youtube' ),
					'copied'     => __( 'Shortcode copied!', 'shortsbox-for-youtube' ),
					'importing'  => __( 'Importing sample shorts...', 'shortsbox-for-youtube' ),
					'importDone' => __( 'Demo shorts imported successfully!', 'shortsbox-for-youtube' ),
				),
			)
		);
	}

	/**
	 * Action links in plugins list.
	 */
	public function add_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'edit.php?post_type=shortsbox_short&page=yt-shorts-settings' ) ) . '">' . __( 'Settings & Generator', 'shortsbox-for-youtube' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Customize row meta links on the Plugins list table.
	 *
	 * Replaces "Visit plugin site" with "View details" (modal/WordPress.org)
	 * and adds a direct "Settings" link.
	 *
	 * @param array  $plugin_meta Existing array of meta links.
	 * @param string $plugin_file Path to plugin file relative to plugins directory.
	 * @return array
	 */
	public function add_plugin_row_meta( $plugin_meta, $plugin_file ) {
		if ( $plugin_file === SHORTSBOX_PLUGIN_BASENAME ) {
			// Replace "Visit plugin site" link with "View details"
			foreach ( $plugin_meta as $index => $link ) {
				if ( false !== strpos( $link, 'Visit plugin site' ) || false !== strpos( $link, 'PluginURI' ) ) {
					$details_url = current_user_can( 'install_plugins' )
						? network_admin_url( 'plugin-install.php?tab=plugin-information&plugin=shortsbox-for-youtube&TB_iframe=true&width=600&height=550' )
						: 'https://wordpress.org/plugins/shortsbox-for-youtube/';

					$plugin_meta[ $index ] = sprintf(
						'<a href="%s" class="thickbox open-plugin-details-modal" aria-label="%s" data-title="%s">%s</a>',
						esc_url( $details_url ),
						esc_attr__( 'More information about ShortsBox for YouTube', 'shortsbox-for-youtube' ),
						esc_attr__( 'ShortsBox for YouTube', 'shortsbox-for-youtube' ),
						__( 'View details', 'shortsbox-for-youtube' )
					);
				}
			}

			// Add direct Settings link to the meta row
			$settings_url = admin_url( 'edit.php?post_type=shortsbox_short&page=yt-shorts-settings' );
			$plugin_meta[] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $settings_url ),
				__( 'Settings', 'shortsbox-for-youtube' )
			);
		}
		return $plugin_meta;
	}

	/**
	 * Plugin activation.
	 */
	public static function on_activation() {
		// Register post type and flush rewrite rules.
		ShortsBox_CPT::register_cpt();
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation.
	 */
	public static function on_deactivation() {
		flush_rewrite_rules();
	}
}

// Register activation and deactivation hooks at file scope (WordPress requirement).
register_activation_hook( __FILE__, array( 'ShortsBox_Plugin', 'on_activation' ) );
register_deactivation_hook( __FILE__, array( 'ShortsBox_Plugin', 'on_deactivation' ) );

// Bootstrap plugin.
add_action( 'plugins_loaded', array( 'ShortsBox_Plugin', 'get_instance' ) );
