<?php
/**
 * Automated Web Scraper Architecture for Job Portals.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TJAP_Scraper {

	public function __construct() {
	    // Hook into WordPress Cron Actions
		add_action( 'tjap_hourly_scraper_event', array( $this, 'run_all_scrapers' ) );
		
		// Add custom schedules if needed
		add_filter( 'cron_schedules', array( $this, 'add_custom_cron_schedules' ) );
		
		// Button Handle from Admin
		add_action( 'admin_post_tjap_run_scraper', array( $this, 'manual_scraper_trigger' ) );
	}

	public function add_custom_cron_schedules( $schedules ) {
		$schedules['every_six_hours'] = array(
			'interval' => 21600, // 6 * 60 * 60
			'display'  => __( 'Every Six Hours', 'tamoor-job-automation' )
		);
		return $schedules;
	}

	/**
	 * Run all configured scrapers
	 */
	public function run_all_scrapers() {
		$this->scrape_njp();
		$this->scrape_pjp();
		$this->scrape_fpsc();
		$this->scrape_ppsc();
		$this->scrape_spsc();
		$this->scrape_bpsc();
		$this->scrape_ajkpsc();
		$this->scrape_navy();
		$this->scrape_army();
		$this->scrape_paf();
		$this->scrape_fgei();
		$this->scrape_rangers();
		
		// Update option for last sync time
		update_option( 'tjap_last_sync_time', current_time('mysql') );
	}

	/**
	 * Manual Trigger from Admin Dashboard
	 */
	public function manual_scraper_trigger() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		
		check_admin_referer( 'tjap_run_scraper_nonce', 'tjap_scraper_nonce' );

		// Run scrapers
		$this->run_all_scrapers();
		
		wp_redirect( admin_url( 'admin.php?page=tjap-dashboard&scraped=1' ) );
		exit;
	}

	/**
	 * Scrape National Job Portal (NJP)
	 */
	private function scrape_njp() {
	    $url = 'https://njp.gov.pk/jobs/live';
	    
	    $response = wp_remote_get( $url, array(
	        'timeout' => 45,
	        'headers' => array(
	            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) width/1920 Chrome/122.0.0.0 Safari/537.36'
	        )
	    ) );

	    if ( is_wp_error( $response ) ) {
	        return;
	    }
	    
	    $body = wp_remote_retrieve_body( $response );
	    if ( empty( $body ) ) return;
	    
	    // Suppress DOM Warnings for invalid HTML tags
	    $dom = new DOMDocument();
	    @$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );
	    $xpath = new DOMXPath( $dom );
	    
	    // Find all job cards via class name
	    $job_nodes = $xpath->query( '//div[contains(@class, "job-card")]' );
	    
	    if ( $job_nodes->length > 0 ) {
	        foreach ( $job_nodes as $node ) {
                $data = array(
                    'title' => '',
                    'organization' => '',
                    'last_date' => '',
                    'apply_link' => '',
                    'source' => 'NJP',
                    'description' => 'This job was automatically imported from the National Job Portal (NJP) Pakistan.'
                );
                
                // Get Title and Apply Link
                $title_node = $xpath->query( './/h2/a', $node );
                if( $title_node->length > 0 ) {
                    $data['title'] = trim( $title_node->item(0)->nodeValue );
                    $data['apply_link'] = trim( $title_node->item(0)->getAttribute('href') );
                }
                
                // Get Organization
                $org_node = $xpath->query( './/p[contains(., "by ")]', $node );
                if( $org_node->length > 0 ) {
                    $org_text = trim( $org_node->item(0)->nodeValue );
                    // Remove the "by " prefix
                    $data['organization'] = trim( preg_replace('/^by\s+/i', '', $org_text) );
                }
                
                // Get Expiry Date (e.g. "Available till Mar 16 2026")
                $date_node = $xpath->query( './/span[contains(., "Available till")]', $node );
                if( $date_node->length > 0 ) {
                    $date_text = trim( $date_node->item(0)->nodeValue );
                    $raw_date = trim( str_ireplace( 'Available till', '', $date_text ) );
                    
                    // Convert to MySQL Format YYYY-MM-DD
                    $parsed_date = strtotime( $raw_date );
                    if ( $parsed_date ) {
                        $data['last_date'] = date( 'Y-m-d', $parsed_date );
                    }
                }
                
                // If we got minimum data, save it
                if ( ! empty( $data['title'] ) && ! empty( $data['apply_link'] ) ) {
                    $this->insert_job( $data );
                }
	        }
	    }
	}

	/**
	 * Scrape Punjab Job Portal
	 */
	private function scrape_pjp() {
	    // TODO: Implement actual cURL/DOMDocument scraping logic for jobs.punjab.gov.pk
	}

	/**
	 * Scrape FPSC (Federal Public Service Commission)
	 * Since FPSC uses PDFs for individual jobs, we scrape the "Consolidated Advertisement" 
	 * as a single job post, and link users to the FPSC portal.
	 */
	private function scrape_fpsc() {
	    $url = 'https://www.fpsc.gov.pk/category/advertisements';
	    
	    $response = wp_remote_get( $url, array(
	        'timeout' => 45,
	        'headers' => array(
	            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
	        )
	    ) );

	    if ( is_wp_error( $response ) ) {
	        return;
	    }
	    
	    $body = wp_remote_retrieve_body( $response );
	    if ( empty( $body ) ) return;
	    
	    $dom = new DOMDocument();
	    @$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );
	    $xpath = new DOMXPath( $dom );
	    
	    // The HTML from tests showed nodes with 'Advertisement No' inside an <a> tag encapsulating a contact_box_content
        $ad_nodes = $xpath->query( '//a[.//div[contains(@class, "contact_box_content")] and .//p[contains(text(), "Advertisement No")]]' );
        
        if ( $ad_nodes->length > 0 ) {
            foreach ( $ad_nodes as $node ) {
                $p_node = $xpath->query( './/p', $node );
                if( $p_node->length === 0 ) continue;
                
                $title = trim( $p_node->item(0)->nodeValue );
                
                // Usually linking to a PDF or sub-page, but for safety we send them to FPSC online to apply directly,
                // or we can use the exact href for the PDF details.
                $pdf_details_link = trim($node->getAttribute('href'));
                // Append base URL if relative
                if(strpos($pdf_details_link, 'http') === false) {
                    $pdf_details_link = 'https://www.fpsc.gov.pk' . $pdf_details_link;
                }
                
                $data = array(
                    'title' => 'FPSC ' . $title,
                    'organization' => 'Federal Public Service Commission (FPSC)',
                    'last_date' => '', // Hard to extract reliably from the list view without clicking in
                    'apply_link' => $pdf_details_link,
                    'source' => 'FPSC',
                    'description' => 'FPSC has announced a new ' . $title . '. Various vacancies are available. Click Apply Now to view the official FPSC advertisement details and instructions on how to submit your application online.'
                );
                
                $this->insert_job( $data );
            }
        }
	}

	/**
	 * Scrape PPSC (Punjab Public Service Commission)
	 * PPSC is built on ASP.NET with heavy ViewState protections.
	 * We scrape the active advertisement PDF links from their homepage and post them as one consolidated job.
	 */
	private function scrape_ppsc() {
	    $url = 'https://www.ppsc.gop.pk/'; // PPSC Homepage where active ads are listed
	    
	    $response = wp_remote_get( $url, array(
	        'timeout' => 45,
	        'headers' => array(
	            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
	        ),
	        'sslverify' => false // PPSC sometimes has SSL chain issues
	    ) );

	    if ( is_wp_error( $response ) ) {
	        return;
	    }
	    
	    $body = wp_remote_retrieve_body( $response );
	    if ( empty( $body ) ) return;
	    
	    $dom = new DOMDocument();
	    @$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );
	    $xpath = new DOMXPath( $dom );
	    
	    // PPSC lists their advertisements in a marquee or a specific unordered list with 'Advertisement No'
        $ad_nodes = $xpath->query( '//a[contains(translate(text(), "ADVERTISEMENT", "advertisement"), "advertisement no")]' );
        
        if ( $ad_nodes->length > 0 ) {
            foreach ( $ad_nodes as $node ) {
                $title = trim( $node->nodeValue );
                
                // Get the actual PDF link from the href
                $pdf_link = trim( $node->getAttribute('href') );
                if ( ! empty( $pdf_link ) && strpos( $pdf_link, 'http' ) === false ) {
                    // PPSC href might be somewhat like '/Files/1/1/Advertisement No.06-2026.pdf'
                    $pdf_link = ltrim( $pdf_link, '/' );
                    $pdf_link = 'https://www.ppsc.gop.pk/' . $pdf_link;
                }
                
                // Construct fallback apply link if no href
                $apply_link = ! empty( $pdf_link ) ? $pdf_link : 'https://www.ppsc.gop.pk/(S(z1oayomv1w4edx401lby4vsc))/Jobs.aspx'; 
                
                $data = array(
                    'title' => 'PPSC ' . $title,
                    'organization' => 'Punjab Public Service Commission (PPSC)',
                    'last_date' => '', 
                    'apply_link' => $apply_link,
                    'source' => 'PPSC',
                    'description' => 'PPSC has announced ' . $title . '. Various provincial government vacancies are available. Click Apply Now to view the official PDF Advertisement or submit your application online.'
                );
                
                $this->insert_job( $data );
            }
        }
	}
	
	/**
	 * Scrape KPPSC (Khyber Pakhtunkhwa Public Service Commission)
	 */
	private function scrape_kppsc() {
	    $url = 'https://www.kppsc.gov.pk/advertisement';
	    
	    $response = wp_remote_get( $url, array(
	        'timeout' => 45,
	        'headers' => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' ),
	        'sslverify' => false
	    ) );

	    if ( is_wp_error( $response ) ) return;
	    $body = wp_remote_retrieve_body( $response );
	    if ( empty( $body ) ) return;
	    
	    $dom = new DOMDocument();
	    @$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );
	    $xpath = new DOMXPath( $dom );
	    
	    // KPPSC active advertisements are usually placed in event-details main content area
        $ad_nodes = $xpath->query( '//div[contains(@class, "event-details")]//a' );
        
        if ( $ad_nodes->length > 0 ) {
            foreach ( $ad_nodes as $node ) {
                $title = trim( $node->nodeValue );
                $href = trim( $node->getAttribute('href') );
                
                if ( empty($title) || empty($href) ) continue;
                if ( strpos($href, 'http') === false ) {
                    $href = ltrim($href, '/');
                    $href = 'https://www.kppsc.gov.pk/' . $href;
                }
                
                $data = array(
                    'title' => 'KPPSC ' . $title,
                    'organization' => 'Khyber Pakhtunkhwa Public Service Commission (KPPSC)',
                    'last_date' => '', 
                    'apply_link' => $href,
                    'source' => 'KPPSC',
                    'description' => 'KPPSC has announced ' . $title . '. Click Apply Now to view the official PDF Advertisement or submit your application online on the KPPSC portal.'
                );
                
                $this->insert_job( $data );
            }
        }
	}

	/**
	 * Scrape SPSC (Sindh Public Service Commission)
	 */
	private function scrape_spsc() {
	    $url = 'https://spsc.gos.pk/';
	    
	    $response = wp_remote_get( $url, array(
	        'timeout' => 45,
	        'headers' => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' ),
	        'sslverify' => false
	    ) );

	    if ( is_wp_error( $response ) ) return;
	    $body = wp_remote_retrieve_body( $response );
	    if ( empty( $body ) ) return;
	    
	    $dom = new DOMDocument();
	    @$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );
	    $xpath = new DOMXPath( $dom );
	    
	    // SPSC lists ads in their sidebar with href containing advertisement/
        $ad_nodes = $xpath->query( '//a[contains(@href, "advertisement/") and contains(@href, ".pdf")]' );
        
        if ( $ad_nodes->length > 0 ) {
            foreach ( $ad_nodes as $node ) {
                $title = trim( wp_strip_all_tags( $node->nodeValue ) );
                $href = trim( $node->getAttribute('href') );
                
                // Ignore general dummy links
                if ( empty( $title ) || empty( $href ) ) continue;
                if ( in_array( strtolower($title), ['view all', 'others'] ) ) continue;
                
                if ( strpos($href, 'http') === false ) {
                    $href = ltrim($href, '/');
                    $href = 'https://spsc.gos.pk/' . $href;
                }
                
                // Extract last date if present (e.g. "Closing dt: 03.04.26")
                $last_date = '';
                if ( preg_match( '/closing dt:\s*(\d{2}\.\d{2}\.\d{2,4})/i', $title, $m ) ) {
                    $raw_date = str_replace('.', '-', $m[1]);
                    $parsed = strtotime($raw_date);
                    if ($parsed) $last_date = date('Y-m-d', $parsed);
                }
                
                // Keep only main title (stop at 'Closing dt' or 'Closed')
                $clean_title = preg_replace( '/(closing dt:|closed).*$/i', '', $title );
                $clean_title = trim( $clean_title );
                if ( empty( $clean_title ) ) $clean_title = 'Advertisement';
                
                $data = array(
                    'title' => 'SPSC ' . $clean_title,
                    'organization' => 'Sindh Public Service Commission (SPSC)',
                    'last_date' => $last_date, 
                    'apply_link' => $href,
                    'source' => 'SPSC',
                    'description' => 'SPSC has announced ' . $clean_title . '. Click Apply Now to view the official PDF Advertisement or submit your application online on the SPSC portal.'
                );
                
                $this->insert_job( $data );
            }
        }
	}

	/**
	 * Scrape BPSC (Balochistan Public Service Commission)
	 */
	private function scrape_bpsc() {
	    $url = 'https://bpsc.gob.pk/BPSC/pages?jobs';
	    
	    $response = wp_remote_get( $url, array(
	        'timeout' => 45,
	        'headers' => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' ),
	        'sslverify' => false
	    ) );

	    if ( is_wp_error( $response ) ) return;
	    $body = wp_remote_retrieve_body( $response );
	    if ( empty( $body ) ) return;
	    
	    $dom = new DOMDocument();
	    @$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );
	    $xpath = new DOMXPath( $dom );
	    
	    // BPSC lists ads in table rows where the first td is the title and the second td contains a pdf link
        $row_nodes = $xpath->query( '//table[contains(@class, "table")]/tbody/tr' );
        
        if ( $row_nodes->length > 0 ) {
            foreach ( $row_nodes as $row ) {
                $tds = $xpath->query( './td', $row );
                if ( $tds->length < 2 ) continue;
                
                $title = trim( wp_strip_all_tags( $tds->item(0)->nodeValue ) );
                $a_tag = $xpath->query( './/a', $tds->item(1) );
                
                if ( $a_tag->length === 0 ) continue;
                
                $href = trim( $a_tag->item(0)->getAttribute('href') );
                
                // Ignore incomplete rows
                if ( empty( $title ) || empty( $href ) ) continue;
                if ( strpos( strtolower($href), '.pdf') === false ) continue;
                
                if ( strpos($href, 'http') === false ) {
                    $href = ltrim($href, '/');
                    $href = 'https://bpsc.gob.pk/' . $href;
                }
                
                $data = array(
                    'title' => 'BPSC ' . $title,
                    'organization' => 'Balochistan Public Service Commission (BPSC)',
                    'last_date' => '', 
                    'apply_link' => $href,
                    'source' => 'BPSC',
                    'description' => 'BPSC has announced: ' . $title . '. Click Apply Now to view the official PDF Advertisement or submit your application online on the BPSC portal.'
                );
                
                $this->insert_job( $data );
            }
        }
	}

	/**
	 * Scrape AJKPSC (Azad Jammu & Kashmir Public Service Commission)
	 * Note: AJKPSC Jobs page currently returns a 404 on their server.
	 * This is a stub that will parse standard anchor tags if the page comes back online.
	 */
	private function scrape_ajkpsc() {
	    $url = 'https://www.ajkpsc.gov.pk/showpage.asp?OpeningsJobs';
	    
	    $response = wp_remote_get( $url, array(
	        'timeout' => 45,
	        'headers' => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' ),
	        'sslverify' => false
	    ) );

	    if ( is_wp_error( $response ) || wp_remote_retrieve_response_code($response) != 200 ) return;
	    $body = wp_remote_retrieve_body( $response );
	    if ( empty( $body ) || stripos($body, '404 Not Found') !== false ) return;
	    
	    $dom = new DOMDocument();
	    @$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );
	    $xpath = new DOMXPath( $dom );
	    
	    // Future-proof: if they fix it, look for advertisement links
        $ad_nodes = $xpath->query( '//a[contains(translate(., "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz"), "advertisement")]' );
        
        if ( $ad_nodes->length > 0 ) {
            foreach ( $ad_nodes as $node ) {
                $title = trim( wp_strip_all_tags( $node->nodeValue ) );
                $href = trim( $node->getAttribute('href') );
                
                if ( empty( $title ) || empty( $href ) ) continue;
                
                if ( strpos($href, 'http') === false ) {
                    $href = ltrim($href, '/');
                    $href = 'https://www.ajkpsc.gov.pk/' . $href;
                }
                
                $data = array(
                    'title' => 'AJKPSC ' . $title,
                    'organization' => 'Azad Jammu & Kashmir Public Service Commission (AJKPSC)',
                    'last_date' => '', 
                    'apply_link' => $href,
                    'source' => 'AJKPSC',
                    'description' => 'AJKPSC has announced ' . $title . '. Click Apply Now to view details.'
                );
                
                $this->insert_job( $data );
            }
        }
	}
	
	/**
	 * Scrape Pakistan Navy
	 */
	private function scrape_navy() {
	    $url = 'https://www.joinpaknavy.gov.pk/';
	    
	    $response = wp_remote_get( $url, array(
	        'timeout' => 45,
	        'headers' => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' ),
	        'sslverify' => false
	    ) );

	    if ( is_wp_error( $response ) ) return;
	    $body = wp_remote_retrieve_body( $response );
	    if ( empty( $body ) ) return;
	    
	    $dom = new DOMDocument();
	    @$dom->loadHTML( mb_convert_encoding( $body, 'HTML-ENTITIES', 'UTF-8' ) );
	    $xpath = new DOMXPath( $dom );
	    
	    // Navy usually lists active ads with href containing /storage/uploads/Ads/ or link text 'Register Now'
        $ad_nodes = $xpath->query( '//a[contains(@href, "/Ads/") or contains(@href, "register")]' );
        
        if ( $ad_nodes->length > 0 ) {
            foreach ( $ad_nodes as $node ) {
                $title = trim( wp_strip_all_tags( $node->nodeValue ) );
                $href = trim( $node->getAttribute('href') );
                
                if ( empty( $title ) || empty( $href ) ) continue;
                
                if ( strpos($href, 'http') === false ) {
                    $href = ltrim($href, '/');
                    $href = 'https://www.joinpaknavy.gov.pk/' . $href;
                }
                
                // For Navy, we combine the general recruitment text
                $job_title = 'Pakistan Navy Registration ' . date('Y');
                if ( stripos($title, 'Ad') !== false ) {
                    $job_title = 'Pakistan Navy Advertisement (' . basename($href) . ')';
                }
                
                $data = array(
                    'title' => $job_title,
                    'organization' => 'Pakistan Navy',
                    'last_date' => '', 
                    'apply_link' => 'https://www.joinpaknavy.gov.pk/',
                    'source' => 'Pakistan Navy',
                    'description' => 'Join Pakistan Navy online registration is open. Please click Apply Now to visit the official portal and register.'
                );
                
                $this->insert_job( $data );
            }
        }
	}

	/**
	 * Scrape Pakistan Army (Stub)
	 * Note: Pak Army uses a Vue.js Single Page Application.
	 * Dynamic content cannot be parsed via standard PHP DOMDocument without a headless browser like Puppeteer.
	 */
	private function scrape_army() {
        // Stub for future REST/API implementation or Headless integration.
        // Direct scraping not currently supported gracefully via PHP curl.
	}

	/**
	 * Scrape PAF - Pakistan Air Force (Stub)
	 * Note: PAF uses dynamic Angular/React frontend. Current inductions load via XHR/JSON.
	 */
	private function scrape_paf() {
        // Stub for future REST/API implementation or Headless integration.
	}

	/**
	 * Scrape FGEI (Stub)
	 * Note: FGEI domain is often down or uses strict cloudflare protection / internal VPN.
	 */
	private function scrape_fgei() {
        // Stub for future implementation when host is reachable publicly.
	}

	/**
	 * Scrape Pakistan Rangers (Stub)
	 * Note: Rangers job URLs change constantly, frequently returning 404 until a new batch is announced.
	 */
	private function scrape_rangers() {
        // Stub for future implementation when active jobs are listed on a stable URL.
	}
	
	/**
	 * Helper function to create a job post programmatically.
	 */
	protected function insert_job( $data ) {
	    $post_data = array(
			'post_title'    => wp_strip_all_tags( $data['title'] ),
			'post_content'  => $data['description'], // Assuming you have description
			'post_status'   => 'publish',
			'post_type'     => 'tjap_jobs',
		);
		
		// Check if job already exists (excluding trashed posts) safely
		$existing_posts = get_posts( array(
		    'post_type'      => 'tjap_jobs',
		    'title'          => $post_data['post_title'],
		    'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		    'posts_per_page' => 1,
		    'fields'         => 'ids' // Only get IDs for faster query
		) );
		
		if ( empty( $existing_posts ) ) {
		    $post_id = wp_insert_post( $post_data );
		    if ( $post_id ) {
		        update_post_meta( $post_id, '_tjap_organization', sanitize_text_field( $data['organization'] ) );
		        update_post_meta( $post_id, '_tjap_last_date', sanitize_text_field( $data['last_date'] ) );
		        update_post_meta( $post_id, '_tjap_apply_link', esc_url_raw( $data['apply_link'] ) );
		        update_post_meta( $post_id, '_tjap_source', sanitize_text_field( $data['source'] ) );
		    }
		}
	}
}

new TJAP_Scraper();

// Register Cron Event on activation
register_activation_hook( TJAP_PLUGIN_DIR . 'tamoor-job-automation.php', 'tjap_schedule_scraper' );
function tjap_schedule_scraper() {
	if ( ! wp_next_scheduled( 'tjap_hourly_scraper_event' ) ) {
		wp_schedule_event( time(), 'hourly', 'tjap_hourly_scraper_event' );
	}
}

// Clear Cron Event on deactivation
register_deactivation_hook( TJAP_PLUGIN_DIR . 'tamoor-job-automation.php', 'tjap_clear_scraper' );
function tjap_clear_scraper() {
	wp_clear_scheduled_hook( 'tjap_hourly_scraper_event' );
}
