<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/inc
 */

/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/inc
 * @author     Kings Crest Global <info@kingscrestglobal.com>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}
 
class kcgform_features_init {
	protected $loader;
	protected $plugin_name;
	protected $plugin_version;

	public function __construct() {
		if ( defined( 'KCGFORM_VERSION' ) ) {
			$this->plugin_version = KCGFORM_VERSION;
		} else {
			$this->plugin_version = '1.2.5';
		}
		$this->plugin_name = 'kcgform';
		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_frontend_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - kcgform_loader. Orchestrates the hooks of the plugin.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.2.5
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once KCGFORM_DIR . 'inc/class-kcgform-loader.php';

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		// require_once KCGFORM_DIR . 'inc/updater/loader.php';

		/**
		 * KCG form custom post type define
		 */
	    require_once KCGFORM_DIR . 'inc/cpt/class-kcgform-cpt.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
	    require_once KCGFORM_DIR . 'inc/admin/class-kcgform-table-overview.php';

		/**
		 * The class responsible for defining SMTP configure.
		 */
	    // require_once KCGFORM_DIR . 'inc/smtp/kcgform-smtp-setup.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once KCGFORM_DIR . 'inc/admin/class-kcgform-admin.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
	    require_once KCGFORM_DIR . 'inc/frontend/class-kcgform-frontend.php';

		$this->loader = new kcgform_loader();

	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.2.5
	 * @access   private
	 */
	private function define_admin_hooks() {
		$plugin_admin = new kcgform_admin( $this->get_plugin_name(), $this->get_version() );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'kcgform_enqueue_styles' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'kcgform_add_admin_pages');
		// $this->loader->add_action( 'init', $plugin_admin, 'kcgform_create_form_table');
		$this->loader->add_action( 'init', $plugin_admin, 'kcgform_form_entries_table');
		$this->loader->add_action( 'init', $plugin_admin, 'kcgform_output_buffer');
		$this->loader->add_action( 'wp_ajax_kcgform_add_field_init', $plugin_admin, 'kcgform_add_field_init' );
		$this->loader->add_action( 'wp_ajax_kcgform_add_bulk_dropdown_lists', $plugin_admin, 'kcgform_add_bulk_dropdown_lists' );
		$this->loader->add_action( 'wp_ajax_kcgform_add_bulk_lists', $plugin_admin, 'kcgform_add_bulk_lists' );
		$this->loader->add_action( 'wp_ajax_kcgform_create_form', $plugin_admin, 'kcgform_create_form' );
		$this->loader->add_action( 'wp_ajax_kcgform_update_form_init', $plugin_admin, 'kcgform_update_form_init' );
		$this->loader->add_action( 'wp_ajax_kcgform_update_form_settings', $plugin_admin, 'kcgform_update_form_settings');
		$this->loader->add_action( 'wp_ajax_kcgform_export_form_entries', $plugin_admin, 'kcgform_export_form_entries' );
		$this->loader->add_action( 'load-toplevel_page_kcgform', $plugin_admin, 'kcgform_screen_options');
		$this->loader->add_action( 'set-screen-option', $plugin_admin, 'kcgform_screen_options_set', 10, 3);
		$this->loader->add_action( 'set_screen_option_kcgform_screen_options_set', $plugin_admin, 'kcgform_screen_options_set', 10, 3);
		$this->loader->add_action( 'wp_ajax_kcgform_integrate_recaptcha_function', $plugin_admin, 'kcgform_integrate_recaptcha_function' );
		$this->loader->add_action( 'wp_ajax_kcgform_integrate_mailchimp_function', $plugin_admin, 'kcgform_integrate_mailchimp_function' );
		$this->loader->add_action( 'wp_ajax_kcgform_integrate_features_function', $plugin_admin, 'kcgform_integrate_features_function' );
		$this->loader->add_action( 'wp_ajax_kcgform_add_new_notification_function', $plugin_admin, 'kcgform_add_new_notification_function' );
	}


	/**
	 * Register all of the hooks related to the frontend functionality
	 * of the plugin.
	 *
	 * @since    1.2.5
	 * @access   private
	 */
	private function define_frontend_hooks(){
		$plugin_frontend = new kcgform_frontend( $this->get_plugin_name(), $this->get_version() );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_frontend, 'kcgform_frontend_enqueue_styles' );
		$this->loader->add_action( 'init', $plugin_frontend, 'kcgform_add_shortcode_view_form' );
		$this->loader->add_action( 'wp_ajax_nopriv_kcgform_submission_callback_function', $plugin_frontend, 'kcgform_submission_callback_function' );
		$this->loader->add_action( 'wp_ajax_kcgform_submission_callback_function', $plugin_frontend, 'kcgform_submission_callback_function' );
		$this->loader->add_action( 'wp_ajax_nopriv_kcgform_duplicate_email_check', $plugin_frontend, 'kcgform_duplicate_email_check' );
		$this->loader->add_action( 'wp_ajax_kcgform_duplicate_email_check', $plugin_frontend, 'kcgform_duplicate_email_check' );
		$this->loader->add_action( 'wp_ajax_nopriv_kcgform_validate_email_domain_callback', $plugin_frontend, 'kcgform_validate_email_domain_callback' );
		$this->loader->add_action( 'wp_ajax_kcgform_validate_email_domain_callback', $plugin_frontend, 'kcgform_validate_email_domain_callback' );
		$this->loader->add_action( 'wp_ajax_nopriv_kcgform_verify_recaptcha', $plugin_frontend, 'kcgform_verify_recaptcha' );
		$this->loader->add_action( 'wp_ajax_kcgform_verify_recaptcha', $plugin_frontend, 'kcgform_verify_recaptcha' );
		// $this->loader->add_action('phpmailer_init', $plugin_frontend, 'mailtrap');
	}
	
	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 * @since    1.2.5
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.2.5
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.2.5
	 * @return    kcgform_loader Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.2.5
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->plugin_version;
	}
}