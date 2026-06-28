<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/inc/cpt
 */

/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/inc/cpt
 * @author    Kings Crest Global <info@kingscrestglobal.com>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Custom post type arguments, which can be filtered if needed.
if(!function_exists('kcgform_create_posttype_forms')):
    function kcgform_create_posttype_forms() {
		$args = apply_filters(
			'kcgform_post_type_args',
			[
				'label'               => 'KCG Forms',
				'public'              => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_admin_bar'   => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => false,
				'supports'            => [ 'title' ],
				'capability_type'     => 'kcgforms_form', // Not using 'capability_type' anywhere. It just has to be custom for security reasons.
				'map_meta_cap'        => false, // Don't let WP to map meta caps to have a granular control over this process via 'map_meta_cap' filter.
			]
		);
		
		register_post_type( 'kcgforms', $args );
	}
endif;