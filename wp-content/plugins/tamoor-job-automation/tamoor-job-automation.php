<?php
/**
 * Plugin Name: Tamoor Job Automation Plugin
 * Plugin URI:  #
 * Description: A professional and advanced WordPress plugin for a job updates website with automated job listings, custom fields, and modern UI.
 * Version:     1.0.0
 * Author:      Tamoor
 * Author URI:  #
 * Text Domain: tamoor-job-automation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Define plugin constants
define( 'TJAP_VERSION', '1.0.0' );
define( 'TJAP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TJAP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class.
 */
class Tamoor_Job_Automation_Plugin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Include necessary files.
	 */
	private function includes() {
		require_once TJAP_PLUGIN_DIR . 'includes/class-tjap-cpt.php';
		require_once TJAP_PLUGIN_DIR . 'includes/class-tjap-meta-boxes.php';
		require_once TJAP_PLUGIN_DIR . 'includes/class-tjap-shortcodes.php';
        if ( is_admin() ) {
            require_once TJAP_PLUGIN_DIR . 'includes/class-tjap-admin.php';
        }
        require_once TJAP_PLUGIN_DIR . 'includes/class-tjap-scraper.php';
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'wp_footer', array( $this, 'render_news_ticker' ) );
	}

	/**
	 * Enqueue frontend scripts and styles.
	 */
	public function enqueue_scripts() {
		wp_enqueue_style( 'tjap-public-style', TJAP_PLUGIN_URL . 'assets/css/tjap-public.css', array(), TJAP_VERSION, 'all' );
		wp_enqueue_script( 'tjap-public-script', TJAP_PLUGIN_URL . 'assets/js/tjap-public.js', array( 'jquery' ), TJAP_VERSION, true );
        
        // Localize script for ajax url
        wp_localize_script( 'tjap-public-script', 'tjap_ajax', array(
            'ajax_url' => admin_url( 'admin-ajax.php' )
        ) );
	}

	/**
	 * Render News Ticker in Footer
	 */
	public function render_news_ticker() {
		$ticker_text = get_option( 'tjap_news_ticker_text' );
		if ( ! empty( $ticker_text ) ) {
			echo '<div class="tjap-news-ticker-wrapper" dir="rtl">';
			echo '<div class="tjap-news-ticker-label">' . esc_html__( 'اہم خبریں', 'tamoor-job-automation' ) . '</div>';
			echo '<div class="tjap-news-ticker-content"><marquee direction="right" scrollamount="5" onmouseover="this.stop();" onmouseout="this.start();">' . esc_html( $ticker_text ) . '</marquee></div>';
			echo '</div>';
		}
	}
}

// Initialize the plugin
function tjap_init() {
	new Tamoor_Job_Automation_Plugin();
}
add_action( 'plugins_loaded', 'tjap_init' );

// Registration hook for basic rewrite flush
register_activation_hook( __FILE__, 'tjap_activation' );
function tjap_activation() {
    require_once TJAP_PLUGIN_DIR . 'includes/class-tjap-cpt.php';
    $cpt = new TJAP_CPT();
    $cpt->register_job_cpt();
    flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'tjap_deactivation' );
function tjap_deactivation() {
    flush_rewrite_rules();
}
