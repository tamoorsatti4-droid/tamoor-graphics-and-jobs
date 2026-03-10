<?php
/**
 * Custom Meta Boxes for Jobs Custom Post Type.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TJAP_Meta_Boxes {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_job_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save_job_meta_data' ) );
	}

	/**
	 * Add Meta Box.
	 */
	public function add_job_meta_boxes() {
		add_meta_box(
			'tjap_job_details',
			__( 'Job Details', 'tamoor-job-automation' ),
			array( $this, 'render_job_meta_box' ),
			'tjap_jobs',
			'normal',
			'high'
		);
	}

	/**
	 * Render Meta Box Content.
	 *
	 * @param WP_Post $post The post object.
	 */
	public function render_job_meta_box( $post ) {
		// Add a nonce field so we can check for it later.
		wp_nonce_field( 'tjap_save_job_details', 'tjap_job_details_nonce' );

		// Retrieve existing values.
		$job_title = get_post_meta( $post->ID, '_tjap_job_title', true );
		$organization = get_post_meta( $post->ID, '_tjap_organization', true );
		$education = get_post_meta( $post->ID, '_tjap_education', true );
		$last_date = get_post_meta( $post->ID, '_tjap_last_date', true );
		$apply_link = get_post_meta( $post->ID, '_tjap_apply_link', true );

		?>
		<style>
			.tjap-admin-field { width: 100%; margin-bottom: 15px; }
			.tjap-admin-field label { display: block; font-weight: bold; margin-bottom: 5px; }
			.tjap-admin-field input[type="text"], .tjap-admin-field input[type="date"], .tjap-admin-field input[type="url"] { width: 100%; max-width: 400px; }
			.tjap-admin-field p.description { margin-top: 2px; font-size: 13px; color: #666; }
		</style>
		<div class="tjap-admin-field">
			<label for="tjap_job_title"><?php _e( 'Job Job Title (optional, override post title)', 'tamoor-job-automation' ); ?></label>
			<input type="text" id="tjap_job_title" name="tjap_job_title" value="<?php echo esc_attr( $job_title ); ?>" />
		</div>

		<div class="tjap-admin-field">
			<label for="tjap_organization"><?php _e( 'Organization', 'tamoor-job-automation' ); ?></label>
			<input type="text" id="tjap_organization" name="tjap_organization" value="<?php echo esc_attr( $organization ); ?>" required />
		</div>

		<div class="tjap-admin-field">
			<label for="tjap_education"><?php _e( 'Education Required', 'tamoor-job-automation' ); ?></label>
			<input type="text" id="tjap_education" name="tjap_education" value="<?php echo esc_attr( $education ); ?>" />
		</div>

		<div class="tjap-admin-field">
			<label for="tjap_last_date"><?php _e( 'Last Date to Apply', 'tamoor-job-automation' ); ?></label>
			<input type="date" id="tjap_last_date" name="tjap_last_date" value="<?php echo esc_attr( $last_date ); ?>" required />
		</div>

		<div class="tjap-admin-field">
			<label for="tjap_apply_link"><?php _e( 'Apply Link / WhatsApp Number', 'tamoor-job-automation' ); ?></label>
			<input type="text" id="tjap_apply_link" name="tjap_apply_link" value="<?php echo esc_attr( $apply_link ); ?>" />
			<p class="description"><?php _e( 'Enter a full URL (e.g., https://example.com/apply) or a WhatsApp number with country code (e.g., +1234567890).', 'tamoor-job-automation' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Save Meta Box Data.
	 *
	 * @param int $post_id The post ID.
	 */
	public function save_job_meta_data( $post_id ) {
		// Check if our nonce is set.
		if ( ! isset( $_POST['tjap_job_details_nonce'] ) ) {
			return;
		}

		// Verify that the nonce is valid.
		if ( ! wp_verify_nonce( $_POST['tjap_job_details_nonce'], 'tjap_save_job_details' ) ) {
			return;
		}

		// If this is an autosave, our form has not been submitted, so we don't want to do anything.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check the user's permissions.
		if ( isset( $_POST['post_type'] ) && 'tjap_jobs' == $_POST['post_type'] ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return;
			}
		}

		// Sanitize and save data.
		$fields = array(
			'tjap_job_title'    => 'sanitize_text_field',
			'tjap_organization' => 'sanitize_text_field',
			'tjap_education'    => 'sanitize_text_field',
			'tjap_last_date'    => 'sanitize_text_field',
			'tjap_apply_link'   => 'sanitize_text_field',
		);

		foreach ( $fields as $field => $callback ) {
			if ( isset( $_POST[ $field ] ) ) {
				$value = call_user_func( $callback, $_POST[ $field ] );
				update_post_meta( $post_id, '_' . $field, $value );
			}
		}
	}
}

new TJAP_Meta_Boxes();
