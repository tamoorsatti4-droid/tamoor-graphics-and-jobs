<?php
/**
 * Register Custom Post Type for Jobs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TJAP_CPT {

	public function __construct() {
		add_action( 'init', array( $this, 'register_job_cpt' ) );
        add_filter( 'manage_tjap_jobs_posts_columns', array($this, 'set_custom_edit_jobs_columns') );
        add_action( 'manage_tjap_jobs_posts_custom_column', array($this, 'custom_jobs_column'), 10, 2 );
	}

	/**
	 * Register 'Jobs' Custom Post Type.
	 */
	public function register_job_cpt() {
		$labels = array(
			'name'                  => _x( 'Jobs', 'Post type general name', 'tamoor-job-automation' ),
			'singular_name'         => _x( 'Job', 'Post type singular name', 'tamoor-job-automation' ),
			'menu_name'             => _x( 'Jobs', 'Admin Menu text', 'tamoor-job-automation' ),
			'name_admin_bar'        => _x( 'Job', 'Add New on Toolbar', 'tamoor-job-automation' ),
			'add_new'               => __( 'Add New', 'tamoor-job-automation' ),
			'add_new_item'          => __( 'Add New Job', 'tamoor-job-automation' ),
			'new_item'              => __( 'New Job', 'tamoor-job-automation' ),
			'edit_item'             => __( 'Edit Job', 'tamoor-job-automation' ),
			'view_item'             => __( 'View Job', 'tamoor-job-automation' ),
			'all_items'             => __( 'All Jobs', 'tamoor-job-automation' ),
			'search_items'          => __( 'Search Jobs', 'tamoor-job-automation' ),
			'parent_item_colon'     => __( 'Parent Jobs:', 'tamoor-job-automation' ),
			'not_found'             => __( 'No jobs found.', 'tamoor-job-automation' ),
			'not_found_in_trash'    => __( 'No jobs found in Trash.', 'tamoor-job-automation' ),
			'featured_image'        => _x( 'Organization Logo', 'Overrides the "Featured Image" phrase for this post type.', 'tamoor-job-automation' ),
			'set_featured_image'    => _x( 'Set organization logo', 'Overrides the "Set featured image" phrase for this post type.', 'tamoor-job-automation' ),
			'remove_featured_image' => _x( 'Remove organization logo', 'Overrides the "Remove featured image" phrase for this post type.', 'tamoor-job-automation' ),
			'use_featured_image'    => _x( 'Use as organization logo', 'Overrides the "Use as featured image" phrase for this post type.', 'tamoor-job-automation' ),
			'archives'              => _x( 'Job archives', 'The post type archive label used in nav menus.', 'tamoor-job-automation' ),
			'insert_into_item'      => _x( 'Insert into job', 'Overrides the "Insert into post" phrase.', 'tamoor-job-automation' ),
			'uploaded_to_this_item' => _x( 'Uploaded to this job', 'Overrides the "Uploaded to this post" phrase.', 'tamoor-job-automation' ),
			'filter_items_list'     => _x( 'Filter jobs list', 'Screen reader text for the filter links.', 'tamoor-job-automation' ),
			'items_list_navigation' => _x( 'Jobs list navigation', 'Screen reader text for the pagination.', 'tamoor-job-automation' ),
			'items_list'            => _x( 'Jobs list', 'Screen reader text for the items list.', 'tamoor-job-automation' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => 'jobs' ),
			'capability_type'    => 'post',
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => 20,
			'menu_icon'          => 'dashicons-briefcase',
			'supports'           => array( 'title', 'editor', 'thumbnail', 'revisions' ),
			'show_in_rest'       => true, // Support Gutenberg
		);

		register_post_type( 'tjap_jobs', $args );
	}

    /**
     * Add custom columns to admin jobs list
     */
    public function set_custom_edit_jobs_columns($columns) {
        $columns['organization'] = __( 'Organization', 'tamoor-job-automation' );
        $columns['last_date'] = __( 'Last Date', 'tamoor-job-automation' );
        return $columns;
    }

    /**
     * Populate custom columns in admin jobs list
     */
    public function custom_jobs_column( $column, $post_id ) {
        switch ( $column ) {
            case 'organization' :
                echo get_post_meta( $post_id , '_tjap_organization', true ); 
                break;
            case 'last_date' :
                echo get_post_meta( $post_id , '_tjap_last_date', true ); 
                break;
        }
    }
}

new TJAP_CPT();
