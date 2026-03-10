<?php
/**
 * Admin Dashboard functions and UI.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TJAP_Admin {

	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_admin_settings' ) );
		add_action( 'admin_menu', array( $this, 'add_plugin_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
	}

	/**
	 * Register Admin Settings.
	 */
	public function register_admin_settings() {
		register_setting( 'tjap_options_group', 'tjap_news_ticker_text' );
	}

	/**
	 * Register the administration menu for this plugin into the WordPress Dashboard menu.
	 */
	public function add_plugin_admin_menu() {
		add_menu_page(
			__( 'جاب بورڈ مینجر پرو', 'tamoor-job-automation' ), // Job Board Manager Pro in Urdu
			__( 'Job Manager Pro', 'tamoor-job-automation' ),
			'manage_options',
			'tjap-dashboard',
			array( $this, 'display_plugin_admin_page' ),
			'dashicons-chart-line',
			'20.5' // Right after Jobs
		);
		
		add_submenu_page(
		    'tjap-dashboard',
		    __( 'Scraper Settings', 'tamoor-job-automation' ),
		    __( 'Scraper Settings', 'tamoor-job-automation' ),
		    'manage_options',
		    'tjap-scraper-settings',
		    array( $this, 'display_scraper_settings_page' )
		);
	}

	/**
	 * Enqueue admin scripts and styles.
	 */
	public function enqueue_admin_scripts( $hook ) {
		// Only load on our plugin pages
		if ( strpos( $hook, 'tjap-dashboard' ) === false ) {
			return;
		}

		// Use time() during development to bypass browser caching of the CSS file
		wp_enqueue_style( 'tjap-admin-style', TJAP_PLUGIN_URL . 'assets/css/tjap-admin.css', array(), time(), 'all' );
		// Since Urdu is right-to-left, ensure we load any specific RTL styles or handled in tjap-admin.css natively.
	}

	/**
	 * Render the main dashboard page.
	 */
	public function display_plugin_admin_page() {
	    // Calculate stats
	    $total_jobs = wp_count_posts( 'tjap_jobs' )->publish;
	    
	    // Placeholder calculation for Govt and Private (we can add a taxonomy/meta for this later)
	    $govt_jobs = 0;
	    $private_jobs = 0;
	    
		?>
		<div class="wrap tjap-admin-wrap" dir="rtl">
			<div class="tjap-admin-header">
			    <div class="tjap-header-logo">
			        <span class="dashicons dashicons-chart-area"></span>
			        <h1><?php _e( 'جاب بورڈ مینجر پرو', 'tamoor-job-automation' ); ?></h1>
			    </div>
			    <div class="tjap-header-actions">
			        <span>herdy_admin <span class="dashicons dashicons-admin-users"></span></span>
			    </div>
			</div>
			
			<div class="tjap-dashboard-stats">
			    <div class="tjap-stat-card">
			        <div class="tjap-stat-info">
			            <h3><?php _e('نئی درخواستیں', 'tamoor-job-automation'); ?></h3> <!-- New Applications -->
			            <div class="tjap-stat-value">₹ 0</div>
			        </div>
			        <div class="tjap-stat-icon"><span class="dashicons dashicons-tickets-alt"></span></div>
			    </div>
			    
			    <div class="tjap-stat-card">
			        <div class="tjap-stat-info">
			            <h3><?php _e('نجی ملازمتیں', 'tamoor-job-automation'); ?></h3> <!-- Private Jobs -->
			            <div class="tjap-stat-value"><?php echo esc_html($private_jobs); ?></div>
			        </div>
			        <div class="tjap-stat-icon"><span class="dashicons dashicons-portfolio"></span></div>
			    </div>
			    
			    <div class="tjap-stat-card">
			        <div class="tjap-stat-info">
			            <h3><?php _e('سرکاری ملازمتیں', 'tamoor-job-automation'); ?></h3> <!-- Govt Jobs -->
			            <div class="tjap-stat-value"><?php echo esc_html($govt_jobs); ?></div>
			        </div>
			        <div class="tjap-stat-icon"><span class="dashicons dashicons-building"></span></div>
			    </div>
			    
			    <div class="tjap-stat-card">
			        <div class="tjap-stat-info">
			            <h3><?php _e('کل ملازمتیں', 'tamoor-job-automation'); ?></h3> <!-- Total Jobs -->
			            <div class="tjap-stat-value"><?php echo esc_html($total_jobs); ?></div>
			        </div>
			        <div class="tjap-stat-icon"><span class="dashicons dashicons-briefcase"></span></div>
			    </div>
			</div>

            <!-- Scraper Control Section -->
            <div class="tjap-scraper-section">
                <div class="tjap-scraper-header">
                    <h2><?php _e('خودکار جاب اسکریپنگ اور لسٹنگ', 'tamoor-job-automation'); ?></h2> <!-- Automated scraping -->
                    <div class="tjap-supported-portals">
                        <span><?php _e('سپورٹڈ پورٹلز:', 'tamoor-job-automation'); ?></span>
                        <span class="portal-badge njp">NJP</span>
                        <span class="portal-badge pjp">Punjab Job Portal</span>
                        <span class="portal-badge fpsc">FPSC</span>
                        <span class="portal-badge ppsc">PPSC</span>
                    </div>
                </div>
                
                <div class="tjap-scraper-controls">
                    <div class="tjap-status-bar">
                        <span class="dashicons dashicons-yes-alt status-icon"></span>
                        <span class="status-text"><?php _e('آخری مطابقت پذیری: 5 منٹ پہلے، کامیاب', 'tamoor-job-automation'); ?></span> <!-- Last sync 5 mins, success -->
                    </div>
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                        <input type="hidden" name="action" value="tjap_run_scraper">
                        <?php wp_nonce_field('tjap_run_scraper_nonce', 'tjap_scraper_nonce'); ?>
                        <button type="submit" class="tjap-btn-start btn-gold"><?php _e('اسکریپنگ شروع کریں', 'tamoor-job-automation'); ?></button> <!-- Start Scraping -->
                    </form>
                </div>
                
                <div class="tjap-portals-grid">
                    <?php 
                    $portals = array(
                        array('name' => 'نیشنل جاب پورٹل', 'status' => 'Active', 'icon' => 'dashicons-admin-site-alt3', 'last' => ''),
                        array('name' => 'پنجاب جاب پورٹل', 'status' => 'Active', 'icon' => 'dashicons-admin-site-alt3', 'last' => ''),
                        array('name' => 'FPSC', 'status' => 'Pending', 'icon' => 'dashicons-admin-site-alt3', 'last' => 'آخری بار ہم آہنگ کیا گیا'),
                        array('name' => 'PPSC', 'status' => 'Pending', 'icon' => 'dashicons-admin-site-alt3', 'last' => 'آخری بار ہم آہنگ کیا گیا'),
                        array('name' => 'SPSC', 'status' => 'Pending', 'icon' => 'dashicons-admin-site-alt3', 'last' => 'آخری بار ہم آہنگ کیا گیا'),
                    );
                    
                    foreach($portals as $portal) : ?>
                    <div class="tjap-portal-card">
                        <div class="tjap-portal-icon"><span class="dashicons <?php echo $portal['icon']; ?>"></span></div>
                        <div class="tjap-portal-details">
                            <h4><?php echo esc_html($portal['name']); ?></h4>
                            <?php if($portal['status'] == 'Active') : ?>
                                <span class="tjap-status active"><span class="status-dot"></span> Active</span>
                            <?php else : ?>
                                <span class="tjap-status inactive"><?php echo esc_html($portal['last']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="tjap-main-columns">
                
                <div class="tjap-left-column">
                    <!-- Pro Account Manager -->
                    <div class="tjap-pro-box">
                        <h3><?php _e('پرو اکاؤنٹ مینجر', 'tamoor-job-automation'); ?></h3>
                        <div class="tjap-pro-profile">
                            <span class="dashicons dashicons-admin-users profile-icon"></span>
                            <div class="tjap-pro-status">
                                <span class="status-text"><span class="dashicons dashicons-yes"></span> Complete</span>
                                <span><?php _e('پروفائل مکمل ہے', 'tamoor-job-automation'); ?></span>
                            </div>
                        </div>
                        <button class="tjap-btn-info"><?php _e('معلومات درج کریں', 'tamoor-job-automation'); ?></button>
                    </div>
                    
                    <!-- Pro Features -->
                    <div class="tjap-pro-features">
                        <h3><?php _e('پرو اپ گریڈ کریں', 'tamoor-job-automation'); ?></h3>
                        <ul class="tjap-feature-list">
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('تمام پورٹلز تک رسائی', 'tamoor-job-automation'); ?></li>
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('ون ٹائم اپلائی', 'tamoor-job-automation'); ?></li>
                            <li><span class="dashicons dashicons-yes"></span> <?php _e('پریمیم سپورٹ', 'tamoor-job-automation'); ?></li>
                        </ul>
                        <div class="tjap-pricing">
                            <div class="price-tier">PKR 500/month</div>
                            <div class="price-tier">PKR 5000/year</div>
                        </div>
                        <button class="tjap-btn-upgrade btn-gold"><?php _e('اپ گریڈ کریں', 'tamoor-job-automation'); ?></button>
                    </div>

                    <!-- AI Recommendations Box -->
                    <div class="tjap-widget-box ai-recommendations">
                        <h3><span class="dashicons dashicons-lightbulb"></span> <?php _e('اے آئی جاب ریکمینڈیشن', 'tamoor-job-automation'); ?></h3>
                        <p><?php _e('ہماری مصنوعی ذہانت (AI) آپ کے پروفائل کے لحاظ سے بہترین نوکریاں تلاش کر رہی ہے۔', 'tamoor-job-automation'); ?></p>
                        <div class="ai-job-match">
                            <strong><span class="dashicons dashicons-admin-site-alt3"></span> FBR (Inspector)</strong>
                            <span class="match-score">98% Match</span>
                        </div>
                        <div class="ai-job-match">
                            <strong><span class="dashicons dashicons-building"></span> FPSC (Asst. Director)</strong>
                            <span class="match-score">92% Match</span>
                        </div>
                        <div class="ai-job-match">
                            <strong><span class="dashicons dashicons-portfolio"></span> FIA (Sub Inspector)</strong>
                            <span class="match-score">88% Match</span>
                        </div>
                        <button class="tjap-btn-info btn-gold"><?php _e('مزید سفارشات دیکھیں', 'tamoor-job-automation'); ?></button>
                    </div>

                    <!-- News Ticker Settings -->
                    <div class="tjap-widget-box">
                        <h3><?php _e('نیوز ٹکر کی ترتیبات', 'tamoor-job-automation'); ?> (News Ticker)</h3>
                        <form method="post" action="options.php">
                            <?php settings_fields('tjap_options_group'); ?>
                            <textarea name="tjap_news_ticker_text" rows="3" style="width:100%;" placeholder="<?php _e('اپنے خدمات کے بارے میں یہاں لکھیں...', 'tamoor-job-automation'); ?>"><?php echo esc_textarea(get_option('tjap_news_ticker_text')); ?></textarea>
                            <p class="description">یہ پیغام آپ کی ویب سائٹ پر چلتی ہوئی پٹی (ticker) کی صورت میں ظاہر ہوگا۔</p>
                            <?php submit_button(__('محفوظ کریں', 'tamoor-job-automation')); ?>
                        </form>
                    </div>
                </div>

                <div class="tjap-right-column">
                    <!-- Filter Bar -->
                    <div class="tjap-filter-bar">
                        <select><option><?php _e('شہر', 'tamoor-job-automation'); ?></option></select>
                        <select><option><?php _e('صلاحیت', 'tamoor-job-automation'); ?></option></select>
                        <div class="actions">
                            <button class="view-btn">View</button>
                            <button class="edit-btn">Edit</button>
                        </div>
                    </div>
                    
                    <!-- Jobs Grid Demo from DB -->
                    <div class="tjap-admin-jobs-grid">
                        <?php
                        $args = array(
                            'post_type' => 'tjap_jobs',
                            'posts_per_page' => 6,
                        );
                        $jobs = new WP_Query($args);
                        
                        if($jobs->have_posts()) :
                            while($jobs->have_posts()) : $jobs->the_post();
                            $org = get_post_meta(get_the_ID(), '_tjap_organization', true);
                            $date = get_post_meta(get_the_ID(), '_tjap_last_date', true);
                        ?>
                        <div class="tjap-admin-job-card">
                            <div class="card-header">
                                <span class="dashicons dashicons-admin-site-alt3 org-logo"></span>
                                <div class="job-title-org">
                                    <h4><?php the_title(); ?></h4>
                                    <p><?php echo esc_html($org); ?></p>
                                    <p class="location"><span class="dashicons dashicons-location"></span> اسلام آباد</p>
                                </div>
                            </div>
                            <div class="card-meta">
                                <p>Date posted: <?php echo get_the_date(); ?></p>
                                <p>ڈرافٹ دینے کی آخری تاریخ: <?php echo esc_html($date); ?> <span class="dashicons dashicons-calendar-alt"></span></p>
                            </div>
                            <div class="card-actions">
                                <span class="source-badge NJP">NJP ذریعہ: فعال</span>
                                <button class="apply-btn btn-gold" onclick="alert('پرو آٹو اپلائی فیچر کے لیے Tamoor Auto Apply Chrome Extension درکار ہے۔ یہ فیچر جلد آ رہا ہے۔')">پرو اکاؤنٹ کے ذریعے اپلائی کریں</button>
                            </div>
                        </div>
                        <?php 
                            endwhile;
                            wp_reset_postdata();
                        else :
                            echo '<p>No jobs found.</p>';
                        endif;
                        ?>
                    </div>
                </div>

            </div>
		</div>
		<?php
	}
	
	public function display_scraper_settings_page() {
	    ?>
	    <div class="wrap" dir="rtl">
	        <h1><?php _e('Scraper Settings', 'tamoor-job-automation'); ?></h1>
	        <p>This is where technical settings for FPSC, PPSC, NJP scrapers will reside.</p>
	    </div>
	    <?php
	}
}

new TJAP_Admin();
