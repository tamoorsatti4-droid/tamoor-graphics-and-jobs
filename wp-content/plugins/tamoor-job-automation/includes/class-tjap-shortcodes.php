<?php
/**
 * Shortcode for Displaying Jobs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TJAP_Shortcodes {

	public function __construct() {
		add_shortcode( 'tamoor_jobs', array( $this, 'render_jobs_shortcode' ) );
	}

	public function render_jobs_shortcode( $atts ) {
		ob_start();
		
		$search_query = isset( $_GET['tjap_search'] ) ? sanitize_text_field( $_GET['tjap_search'] ) : '';
		$paged = ( get_query_var( 'paged' ) ) ? get_query_var( 'paged' ) : 1;

		$args = array(
			'post_type'      => 'tjap_jobs',
			'posts_per_page' => 10,
			'paged'          => $paged,
			'post_status'    => 'publish',
		);

		if ( ! empty( $search_query ) ) {
			$args['s'] = $search_query;
		}

		$jobs_query = new WP_Query( $args );

		echo '<div class="tjap-jobs-container">';
		
		// Render Search Form
		echo '<form method="GET" class="tjap-search-form" action="">';
		echo '<div class="tjap-form-group">';
		echo '<input type="text" name="tjap_search" placeholder="' . esc_attr__( 'Search jobs by title or keyword...', 'tamoor-job-automation' ) . '" value="' . esc_attr( $search_query ) . '" />';
		echo '<button type="submit" class="tjap-btn tjap-btn-primary">' . esc_html__( 'Search', 'tamoor-job-automation' ) . '</button>';
		if ( ! empty( $search_query ) ) {
			echo '<a href="' . esc_url( remove_query_arg( 'tjap_search' ) ) . '" class="tjap-btn tjap-btn-clear">' . esc_html__( 'Clear', 'tamoor-job-automation' ) . '</a>';
		}
		echo '</div>';
		echo '</form>';

		// Render Jobs List
		echo '<div class="tjap-jobs-grid">';
		if ( $jobs_query->have_posts() ) {
			while ( $jobs_query->have_posts() ) {
				$jobs_query->the_post();
				
				$post_id = get_the_ID();
				$job_title = get_post_meta( $post_id, '_tjap_job_title', true );
				$display_title = !empty( $job_title ) ? $job_title : get_the_title();

				$organization = get_post_meta( $post_id, '_tjap_organization', true );
				$education = get_post_meta( $post_id, '_tjap_education', true );
				$last_date = get_post_meta( $post_id, '_tjap_last_date', true );
				$apply_link = get_post_meta( $post_id, '_tjap_apply_link', true );
				
				// Format WhatsApp link if needed
				if ( preg_match( '/^\+?[0-9]{10,15}$/', $apply_link ) ) {
					$apply_url = 'https://wa.me/' . ltrim( $apply_link, '+' );
				} else {
					$apply_url = esc_url( $apply_link );
				}

				echo '<div class="tjap-job-card">';
				if ( has_post_thumbnail() ) {
					echo '<div class="tjap-job-logo">' . get_the_post_thumbnail( $post_id, 'medium' ) . '</div>';
				} else {
					// Fallback icon
					echo '<div class="tjap-job-logo tjap-no-logo"><span class="dashicons dashicons-briefcase"></span></div>';
				}
				
				echo '<div class="tjap-job-content">';
				echo '<h3 class="tjap-job-title"><a href="' . get_permalink() . '">' . esc_html( $display_title ) . '</a></h3>';
				
				echo '<div class="tjap-job-meta-list">';
				if ( $organization ) {
					echo '<div class="tjap-job-meta"><strong>' . esc_html__( 'Organization:', 'tamoor-job-automation' ) . '</strong> ' . esc_html( $organization ) . '</div>';
				}
				if ( $education ) {
					echo '<div class="tjap-job-meta"><strong>' . esc_html__( 'Education:', 'tamoor-job-automation' ) . '</strong> ' . esc_html( $education ) . '</div>';
				}
				if ( $last_date ) {
					// Check if date is passed
					$is_expired = ( strtotime( $last_date ) < time() - 86400 );
					$date_class = $is_expired ? 'tjap-expired' : 'tjap-active';
					echo '<div class="tjap-job-meta ' . $date_class . '"><strong>' . esc_html__( 'Last Date:', 'tamoor-job-automation' ) . '</strong> ' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $last_date ) ) ) . '</div>';
				}
				echo '</div>'; // close meta-list
				echo '</div>'; // close content

				echo '<div class="tjap-job-actions">';
				if ( $apply_url && !(isset($is_expired) && $is_expired) ) {
					echo '<a href="' . $apply_url . '" target="_blank" rel="noopener noreferrer" class="tjap-btn tjap-btn-apply">' . esc_html__( 'Apply Now', 'tamoor-job-automation' ) . '</a>';
				} elseif ( isset($is_expired) && $is_expired ) {
					echo '<button class="tjap-btn tjap-btn-disabled" disabled>' . esc_html__( 'Closed', 'tamoor-job-automation' ) . '</button>';
				}
				echo '<a href="' . get_permalink() . '" class="tjap-btn tjap-btn-view">' . esc_html__( 'View Details', 'tamoor-job-automation' ) . '</a>';
				echo '</div>'; // close actions

				echo '</div>'; // close card
			}
			wp_reset_postdata();
		} else {
			echo '<div class="tjap-no-jobs"><p>' . esc_html__( 'No jobs found matching your criteria.', 'tamoor-job-automation' ) . '</p></div>';
		}
		echo '</div>'; // close grid

		// Pagination
		if ( $jobs_query->max_num_pages > 1 ) {
			echo '<div class="tjap-pagination">';
			echo paginate_links( array(
				'total'   => $jobs_query->max_num_pages,
				'current' => $paged,
				'format'  => '?paged=%#%',
				'prev_text' => '&laquo; ' . __( 'Prev', 'tamoor-job-automation' ),
				'next_text' => __( 'Next', 'tamoor-job-automation' ) . ' &raquo;',
			) );
			echo '</div>';
		}

		echo '</div>'; // close container

		return ob_get_clean();
	}
}

new TJAP_Shortcodes();
