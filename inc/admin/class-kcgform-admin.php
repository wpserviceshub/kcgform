<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/admin/inc
 */

/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/admin/inc
 * @author    Kings Crest Global <info@kingscrestglobal.com>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

 class kcgform_admin{

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.2.5
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.2.5
	 * @access   private
	 * @var      string    $plugin_version    The current version of this plugin.
	 */
	private $plugin_version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.2.5
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $plugin_version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $plugin_version ) {

		$this->plugin_name = $plugin_name;
		$this->plugin_version = $plugin_version;

	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.2.5
	 */
	public function kcgform_enqueue_styles() {
		$captcha_enable = sanitize_text_field(get_option('kcgform-enable-recaptcha'));
		$sitekey = sanitize_text_field(get_option('kcgform-recaptha-site-key'));

		/**
	    * This function is provided for demonstration purposes only.
	    *
	    * An instance of this class should be passed to the run() function
	    * defined in kcgform_loader as all of the hooks are defined
	    * in that particular class.
	    *
	    * The kcgform_loader will then create the relationship
	    * between the defined hooks and the functions defined in this
	    * class.
	    */
	    wp_enqueue_style( $this->plugin_name, KCGFORM_URL . 'assets/css/admin-style.css', array(), $this->plugin_version, 'all' );
		wp_enqueue_script( 'jquery-ui-draggable' );
   		wp_enqueue_script( 'jquery-ui-droppable' );
   		wp_enqueue_script( 'jquery-ui-sortable' );
   		wp_enqueue_script( 'jquery-ui-datepicker' );
		wp_enqueue_script('kcgform-admin', KCGFORM_URL . 'assets/js/admin-main.js', array( 'jquery' ), $this->plugin_version, false);

	    // RECAPTHA API
		if(!empty($sitekey) && isset($sitekey) && ($captcha_enable == 'yes')) {
			wp_enqueue_script('recaptcha', 'https://www.google.com/recaptcha/api.js', array( 'jquery' ), $this->plugin_version, false);
		}
		// Localize the script with new data
	    $siteurl = array(
	        'siteurl' 	=> admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('ajax-nonce')
	    );
	    wp_localize_script( 'kcgform-admin', 'object_kcgform', $siteurl );
		if ( ! did_action( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}

	}



	/**
	 * KCG form admin page setup
	 *
	 * @since    1.2.5
	 */
	public function kcgform_add_admin_pages() {
        add_menu_page('KCG Form', 'KCG Form', 'manage_options', 'kcgform', [$this, 'kcgform_settings'], KCGFORM_URL .'/assets/img/logo.png' );
		add_submenu_page('kcgform', 'Add New', 'Add New', 'manage_options', 'add-new-kcgform', [$this, 'kcgform_add_new_form_init']);
		add_submenu_page('kcgform', 'Entries', 'Entries', 'manage_options', 'kcgform-entries', [$this, 'kcgform_entries_function_init']);
		add_submenu_page('kcgform', 'All Entries', 'All Entries', 'manage_options', 'kcgform-all-entries', [$this, 'kcgform_all_entries_function_init']);
		// add_submenu_page('kcgform', 'SMTP', 'SMTP', 'manage_options', 'kcgform-smtp', [$this, 'kcgform_smtp_configure_init']);
		add_submenu_page('kcgform', 'Settings', 'Settings', 'manage_options', 'kcgform-settings', [$this, 'kcgform_settings_function_init']);
		add_submenu_page('kcgform-settings', 'Features', 'Features', 'manage_options', 'kcgform-features', [$this, 'kcgform_features_settings_function_init']);
		add_submenu_page('kcgform-settings', 'Mailchimp', 'Mailchimp', 'manage_options', 'kcgform-mailchimp', [$this, 'kcgform_mailchimp_settings_function_init']);
		add_submenu_page( 'kcgform-edit', 'KCG Form Edit', 'KCG Form Edit', 'manage_options' , 'kcgform-edit', [$this, 'kcgform_edit_init']);
	}


	// KCG screen options
	public function kcgform_screen_options() {

		$screen = get_current_screen();

		if ( null === $screen || 'toplevel_page_kcgform' !== $screen->id ) {
			return;
		}

		add_screen_option(
			'per_page',
			array(
				'label'   => esc_html__( 'Number of forms per page:', 'kcgform' ),
				'option'  => 'kcgform_forms_per_page',
				'default' => apply_filters( 'kcgform_overview_per_page', 20 ),
			)
		);
	}


	// KCG forms per page
	public function kcgform_screen_options_set( $keep, $option, $value ) {
		if ( 'kcgform_forms_per_page' === $option ) {
			return $value;
		}

		return $keep;
	}

	// KCG Form page
	public function kcgform_settings() {
		$createLink = admin_url( 'admin.php?page=add-new-kcgform');
		$formcount = $this->kcgform_get_form_count();
		$overview_table = new kcgform_table_overview();
		$overview_table->prepare_items();
	?>
	<div class="kcgform-form-list-wrapper">
		<div class="kcgform-heading-wrapper">
			<h2>Forms <a href="<?php echo esc_url($createLink); ?>">Add New</a></h2>
		</div>
		<div class="kcgform-list">
			<ul class="subsubsub">
				<li class="all">
					<a href="<?php echo esc_url(admin_url( 'admin.php?page=kcgform' )); ?>">All <span class="count">(<?php echo esc_html($formcount['total']); ?>)</span></a> |
				</li>
				<li class="draft">
					<?php 
					echo sprintf(
						'<a href="%s" title="%s">%s <span class="count">('.esc_html($formcount['draft']).')</span></a>',
						esc_url(
							add_query_arg(
								array(
									'post_status'    => 'draft',
									'post_type' => 'kcgforms',
								),
								admin_url( 'admin.php?page=kcgform' )
							)
						),
						esc_attr__( 'Draft', 'kcgform' ),
						esc_html( 'Draft' )
					);
					?> |
				</li>
				<li class="trash">
					<?php 
					echo sprintf(
						'<a href="%s" title="%s">%s <span class="count">('.esc_html($formcount['trash']).')</span></a>',
						esc_url(
							add_query_arg(
								array(
									'post_status'    => 'trash',
									'post_type' => 'kcgforms',
								),
								admin_url( 'admin.php?page=kcgform' )
							)
						),
						esc_attr__( 'Trash', 'kcgform' ),
						esc_html( 'Trash' )
					);
					?>
				</li>
			</ul>
			<form id="kcgform-overview-table" method="post">
				<?php $overview_table->views(); ?>
				<?php $overview_table->display(); ?>
			</form>
		</div>
	</div>
	<?php
	}

	// KCG GET FORM COUNT BY STATUS
	public static function kcgform_get_form_count() {
		global $wpdb;
		$tablename = $wpdb->prefix . 'posts';
		$results = $wpdb->get_results(
			"
            SELECT
            (SELECT COUNT(*) FROM $tablename WHERE post_type = 'kcgforms' AND post_status IN ('publish', 'draft')) as total,
            (SELECT COUNT(*) FROM $tablename WHERE post_type = 'kcgforms' AND post_status = 'draft' ) as draft,
            (SELECT COUNT(*) FROM $tablename WHERE post_type = 'kcgforms' AND post_status = 'trash' ) as trash
            "
		);

		return array(
			'total'    => intval( $results[0]->total ),
			'draft'   => intval( $results[0]->draft ),
			'trash'    => intval( $results[0]->trash ),
		);
	}

	// KCG GET FORM COUNT BY STATUS
	public static function kcgform_get_entry_count( $formid ) {
		global $wpdb;
		$tablename = $wpdb->prefix . 'kcgform_entries';
		if(!empty($formid)) {
			$results = $wpdb->get_results(
				"
	            SELECT
	            (SELECT COUNT(*) FROM $tablename WHERE form_id = $formid and status = 'publish' ) as total,
	            (SELECT COUNT(*) FROM $tablename WHERE form_id = $formid and status = 'trash' ) as trash
	            "
			);

			return array(
				'total'    => isset( $results[0]->total ) ? intval( $results[0]->total ) : 0,
				'trash'    => isset( $results[0]->trash ) ? intval( $results[0]->trash ) : 0,
			);
		} else {
			$results = $wpdb->get_results(
				"
	            SELECT
	            ( SELECT COUNT(*) FROM $tablename WHERE status = 'publish' ) as total,
	            ( SELECT COUNT(*) FROM $tablename WHERE status = 'trash' ) as trash
	            "
			);

			return array(
				'total'    => isset( $results[0]->total ) ? intval( $results[0]->total ) : 0,
				'trash'    => isset( $results[0]->trash ) ? intval( $results[0]->trash ) : 0,
			);
		}
	}

	// Update KCG form
	public function kcgform_update_form_init() {
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		global $wpdb;
		$formID = isset($_REQUEST['form-id']) ? $_REQUEST['form-id'] : '';
		if($formID) {
			$formdata = isset($_REQUEST['form-data']) ? $_REQUEST['form-data'] : '';
			$formName = isset($formdata['name']) ? esc_html($formdata['name']) : esc_html(get_the_title($formID));
			$formContent = get_post_field('post_content', $formID);
			$fieldData = json_decode($formContent, true);
			if(!empty($fieldData['form-fields'])) {
				unset($fieldData['form-fields']);
				$datpacket = json_encode(array_replace_recursive(array('name' => $formName), $fieldData, $formdata));
			} else {
				$datpacket = json_encode($formdata);
			}

			// $postData = array(
		 //      	'ID'           => esc_html($formID),
		 //      	'post_title'   => wp_strip_all_tags($formName),
		 //      	'post_content' => $datpacket,
		 //  	);
		  	// $postID = wp_update_post( $postData );

			$postData = array(
		      	'post_title'   	=> wp_strip_all_tags($formName),
				'post_content' 	=> $datpacket,
			);

			$updated = $wpdb->update( $wpdb->prefix . 'posts', $postData, array('ID' => esc_html($formID)) );

			if($updated !== false){
				$redirect = add_query_arg(
								array(
									'view'    => 'fields',
									'form_id' => esc_html($formID),
								),
								admin_url( 'admin.php?page=kcgform-edit' )
							);
				$args = array(
					'status'	=> true,
					'form-id'  	=> esc_html($formID),
					'redirect'	=> $redirect,
				);
			}else{
				$args = array(
					'status'	=> false,
					'message'  	=> esc_html($updated),
				);
			}
		} else {
			$args = array(
				'status'	=> false,
				'message'  	=> 'Can not find form ID.',
			);
		}
		wp_send_json($args);
		wp_die();
	}

	// Export KCG form entries
	public function kcgform_export_form_entries() {
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		global $wpdb;
		$formID = isset($_REQUEST['form-id']) ? $_REQUEST['form-id'] : '';
		if($formID) {
        	$table_name = $wpdb->prefix . 'kcgform_entries';
			$query = "SELECT form_id, form_fields, visitor_ip, created_time FROM $table_name where status = 'publish' and form_id = '$formID'";
			$forms = array(
				'p'         	=> esc_html($formID),
				'fields' 		=> 'post_title',
				'post_type'    	=> 'kcgforms',
				'post_status'  	=> 'publish',
			);
			$result = $wpdb->get_results("$query ORDER BY created_time DESC");
		
			header('Content-Description: File Transfer');
    		header('Content-Type: application/csv');
			header( 'Content-Disposition: attachment;filename=' . $formName );
			header('Cache-Control: must-revalidate, post-check=0, pre-check=0');

			// Create a file pointer 
			$file = fopen('php://output', 'w');
			ob_clean(); // clean slate
			
			$count = 1;
			$columns = array();
			foreach($result as $entry){
				$entrylists = array();
				$entryData = json_decode($entry->form_fields, true);
				$sys_data = json_decode($entry->visitor_ip, true);
				if($count == 1) {
					$fieldIDs = array_keys($entryData);
					for($i = 0; $i < count($fieldIDs); $i++) {
						if($fieldIDs[$i] == 'page-id'){
							$columns[] = 'Page ID';
						} else {
							$columns[] = esc_html($this->kcgform_get_field_name_by_fieldid_formid($fieldIDs[$i], $formID));
						}
					}
					$columns[] = 'Source';
					$columns[] = 'IP';
					$columns[] = 'Submitted';
					fputcsv($file, $columns); // $columns Set column headers 	
					$count++;
				}
				
				foreach($entryData as $data) {
					$entrylists[] = $data;
				}
				$entrylists[] = $sys_data['source'];
				$entrylists[] = $sys_data['id_address'];
				$entrylists[] = esc_html(date( 'F j, Y g:i a', strtotime($entry->created_time) ));

				fputcsv($file, $entrylists);  // $entrylists Set data list	
			}
			
			
			ob_flush(); // dump buffer
			fclose($file);
			wp_die();
		} else {
			echo esc_html('Nothing found.');
			wp_die();
		}
	}
	 
	//	Get KCG Form slug
    public function kcgform_get_the_slug($id = null) {
        if (empty($id)):
            global $post;
            if (empty($post))
                return ''; // No global $post var available.
            $id = $post->ID;
        endif;
        $slug = basename(get_permalink($id));
        return $slug;
    }

	// Get KCG FORM FIELDS LIST
	public function kcgform_get_fields_list() {
		$captcha_enable = sanitize_text_field(get_option('kcgform-enable-recaptcha'));
		?>
		<div class="kcgform-form-add-fields-wrapper">
			<h3>KCG Form Fields</h3>
			<ul class="kcgform-field kcgform-draggable-fields">
				<li class="kcgform-field-drop-label" data-field="kcgform-name">Name</li>
				<li class="kcgform-field-drop-label" data-field="text">Text</li>
				<li class="kcgform-field-drop-label" data-field="hidden">Hidden</li>
				<li class="kcgform-field-drop-label" data-field="email">Email</li>
				<li class="kcgform-field-drop-label" data-field="phone">Phone</li>
				<li class="kcgform-field-drop-label" data-field="textarea">TextArea</li>
				<li class="kcgform-field-drop-label" data-field="dropdown">Drop Down</li>
				<li class="kcgform-field-drop-label" data-field="checkbox">Checkboxes</li>
				<li class="kcgform-field-drop-label" data-field="radiobuttons">Radio Buttons</li>
				<li class="kcgform-field-drop-label" data-field="file">File</li>
				<li class="kcgform-field-drop-label" data-field="url">URL</li>
				<?php if($captcha_enable == 'yes'): ?>
				<li class="kcgform-field-drop-label" data-field="recaptcha"><span class="dashicons dashicons-google"></span> reCAPTCHA</li>
				<?php endif; ?>
			</ul>
		</div>
		<?php
	}

	// Add New KCG Form page
	public function kcgform_add_new_form_init() {
		?>
		<div class="kcgform-create-wrapper">
			<div class="add-kcgform-field">
				<?php $this->kcgform_get_fields_list(); ?>
			</div>
			<div class="kcgform-build-wrapper">
				<form method="POST">
					<div class="kcgform-build-header">
						<div class="kcgform-form-title">
							<label for="kcgform-title">Form Title *</label>
							<input type="input" name="kcgform-form-title" name="kcgform-form-title" value="" placeholder="Please write form name">
						</div>
						<button type="button" class="btn kcgform-btn kcgform-create-button">Create</button>
					</div>
					<div class="kcgform-fields-area kcgform-fields-dropable-area"></div>
				</form>
			</div>
			<div class="kcgform-fields-popup">
				<button type="button" class="kcgform-close-bulkpopup">X</button>
				<h3>Bulk Add</h3>
				<p>customize the predefined choices separated by (,) coma.</p>
				<div class="kcgform-field-popup-bulk-content"></div>
				<div class="kcgform-field" style="margin-top: 15px;">
					<label for="kcgform-dropdown-null">Blank Options</label>
					<input type="text" name="kcgform-dropdown-null" id="kcgform-dropdown-null" value="">
				</div>
				<button type="button" class="btn kcgform-btn kcgform-add-bulk-dropdown">Insert Choices</button>
			</div>
		</div>
		<?php
	}

	// Edit KCG Form
	public function kcgform_edit_init() {
		$formID = isset($_GET['form_id']) ? esc_html($_GET['form_id']) : '';
		$action = isset($_GET['view']) ?  esc_html($_GET['view']) : '';
		if( empty($formID) ):
			return;
		endif;
		// Import form fields
		if( !empty($formID) && ($action == 'fields') ) {
			echo $this->kcgform_get_update_forms_fields($formID);
		}

		// Import form settings
		if( !empty($formID) && ($action == 'settings') ) {
			echo $this->kcgform_get_form_settings($formID);
		}

	}

	// Get notifications conditions
	public function kcgform_notifications_conditions() {
		$conditions = array( 'client-not-exist' => 'If client not exist', 'client-exist' => 'If client already exist', 'login-client' => 'If client login' );
		return $conditions;
	}


	// Get form settings
	public function kcgform_get_form_settings($formID){
		$plugin_frontend = new kcgform_frontend( $this->plugin_name, $this->plugin_version );
		$formContent = get_post_field('post_content', $formID);
		$kcgFields = json_decode($formContent, true);
		$kcgSettings = isset($kcgFields['settings']) ? $kcgFields['settings'] : '';
		$kcgNotification = isset($kcgFields['notifications']) ? $kcgFields['notifications'] : '';
		$kcgConfirm = isset($kcgFields['confirmations']) ? $kcgFields['confirmations'] : '';
		$mailchimpData = isset($kcgFields['mailchimps']) ? $kcgFields['mailchimps'] : '';
		$formFields = isset($kcgFields['form-fields']) ? $kcgFields['form-fields'] : '';
		$mailchimpApi = sanitize_text_field(get_option('kcgform-mailchimp-api-key'));
		?>
		<div class="kcgform-settings-area">
			<div class="kcgform-settings-wrapper">
				<div class="kcgform-heading-wrapper">
					<h2>Form Name : <?php echo esc_html(get_the_title($formID)); ?></h2>
				</div>
				<ul>
					<li>
						<?php
						echo sprintf(
							'<a href="%s" title="%s">%s</a>',
							esc_url(
								add_query_arg(
									array(
										'view'    => 'fields',
										'form_id' => esc_html($formID),
									),
									admin_url( 'admin.php?page=kcgform-edit' )
								)
							),
							esc_attr__( 'Edit Form', 'kcgform' ),
							esc_html__( 'Edit', 'kcgform' )
						);
						?>
					</li>
					<li>
						<?php 
						echo sprintf(
							'<a href="%s" title="%s">%s</a>',
							esc_url(
								add_query_arg(
									array(
										'view'    => 'settings',
										'form_id' => esc_html($formID),
									),
									admin_url( 'admin.php?page=kcgform-edit' )
								)
							),
							esc_attr__( 'Settings', 'kcgform' ),
							esc_html__( 'Settings', 'kcgform' )
						);
						?>
					</li>
				</ul>
				<p>Use this "KCGFormCustomEvent" trigger after successfully submition form using javascript.</p>
				<p>Use kcgform_submit_button_text hook and $string parameter to change submit button inner text and html.</p>
			</div>
		</div>
		<div class="kcgform-settings-content">
			<div class="kcgform-settings-sidebar">
				<ul>
					<li><a class="active" href="#general">General</a></li>
					<li><a href="#notifications">Notifications</a></li>
					<li><a href="#confirmation">Confirmation</a></li>
					<?php if(!empty($mailchimpApi)): ?>
					<li><a href="#mailchimp-settings">MailChimp</a></li>
					<?php endif; ?>
				</ul>
			</div>
			<form action="POST">
				<input type="hidden" name="kcgform-id" value="<?php echo esc_html($formID); ?>">
				<div class="kcgform-settings-content-wrapper">
					<div id="general" class="kcgform-settings-content-panel">
						<div class="kcgform-settings-field-wrapper">
							<label>Submit Button Text</label>
							<input type="text" name="kcgform-submit-button-text" value="<?php echo !empty($kcgSettings) && ($kcgSettings['submit-button-text']) ? esc_html($kcgSettings['submit-button-text']) : 'Submit'; ?>">
						</div>
						<div class="kcgform-settings-field-wrapper">
							<label>Submit Button Processing Text</label>
							<input type="text" name="kcgform-submit-processing-text" value="<?php echo !empty($kcgSettings) && ($kcgSettings['submit-processing-text']) ? esc_html($kcgSettings['submit-processing-text']) : 'Sending...'; ?>">
						</div>
						<div class="kcgform-settings-field-wrapper">
							<label>Form CSS Class</label>
							<input type="text" name="kcgform-form-class" value="<?php echo !empty($kcgSettings) && ($kcgSettings['form-class']) ? esc_html($kcgSettings['form-class']) : ''; ?>">
						</div>
						<div class="kcgform-settings-field-wrapper">
							<label>Submit Button CSS Class</label>
							<input type="text" name="kcgform-submit-button-class" value="<?php echo !empty($kcgSettings) && ($kcgSettings['submit-button-class']) ? esc_html($kcgSettings['submit-button-class']) : ''; ?>">
						</div>
						<?php 
						$cusBtnSettings = isset($kcgSettings['custom-button-settings']) ? $kcgSettings['custom-button-settings'] : '';
						$cusBtnSettings = !empty($cusBtnSettings) ? $cusBtnSettings[0] : '';
						?>
						<div class="kcgform-settings-field-wrapper">
							<div class="kcgform-switch-field-slider-wrapper">
								<label>Enable Custom Button</label>
								<div class="kcgform-switch-field-wrapper">
									<label class="kcgform-switch-checkbox" for="kcgform-custom-button-enable">
										<input type="checkbox" <?php echo !empty($cusBtnSettings) && ($cusBtnSettings['custom-button-status'] == 'yes') ? esc_html('checked') : ''; ?> id="kcgform-custom-button-enable" name="kcgform-custom-button-enable" value="yes">
										<div class="kcgform-switch-field-slider"></div>
									</label>
								</div>
								<div class="kcgform-custom-button-settings-wrapper <?php echo !empty($cusBtnSettings) && ($cusBtnSettings['custom-button-status'] == 'yes') ? esc_html('active') : ''; ?>">
									<div class="kcgform-custom-button-field">
										<label>Button Label</label>
										<input type="text" name="kcgform-custom-button-label" value="<?php echo !empty($cusBtnSettings) && isset($cusBtnSettings['custom-button-label']) ? esc_html($cusBtnSettings['custom-button-label']) : ''; ?>">
									</div>
									<div class="kcgform-custom-button-field">
										<label>Button Class</label>
										<input type="text" name="kcgform-custom-button-class" value="<?php echo !empty($cusBtnSettings) && isset($cusBtnSettings['custom-button-class']) ? esc_html($cusBtnSettings['custom-button-class']) : ''; ?>">
									</div>
									<div class="kcgform-custom-button-field">
										<label>After Submission Redirect</label>
										<input type="text" name="kcgform-custom-button-redirect" value="<?php echo !empty($cusBtnSettings) && isset($cusBtnSettings['custom-button-redirect']) ? esc_html($cusBtnSettings['custom-button-redirect']) : ''; ?>">
									</div>
								</div>
							</div>
						</div>
					</div>
					<div id="notifications" class="kcgform-settings-content-panel">
						<div class="kcgform-settings-content-panel-headings">
							<div class="kcgform-notification-add">
								<button type="button" class="btn kcgform-btn kcgform-new-notification">Add New Notification</button>
							</div>
							<p>Some useful shortcode: [admin_email] for admin email, [field_*] replace start with field ID to get field value, [all_fields] for all field value in email message, [current_year] for current year, [page_title] for page title, [page_url] for page URL, [source_url] for source URL.</p>
						</div>
						<div class="kcgform-notification-settings-tab">
							<?php 
							$emailFields = $this->kcgform_get_email_fields_list($formID);
							if(!empty($kcgNotification)):
								for($i = 0; $i < count($kcgNotification); $i++) {
									$notEnable = isset($kcgNotification[$i]['notification-enable']) ? esc_html($kcgNotification[$i]['notification-enable']) : '';
									$sendType = isset($kcgNotification[$i]['send-email-type']) ? esc_html($kcgNotification[$i]['send-email-type']) : '';
									$sendEmail = isset($kcgNotification[$i]['send-email']) ? esc_html($kcgNotification[$i]['send-email']) : '';
									$sendField = isset($kcgNotification[$i]['send-field-email']) ? esc_html($kcgNotification[$i]['send-field-email']) : '';
									$btn_condition = isset($kcgNotification[$i]['btn-condition-enable']) ? esc_html($kcgNotification[$i]['btn-condition-enable']) : '';
									$notification_condition = isset($kcgNotification[$i]['notification-conditions']) ? $kcgNotification[$i]['notification-conditions'] : '';
								?>
								<div class="kcgform-notification-settings-tab-content">
									<div class="kcgform-notification-title-wrapper">
										<div class="kcgform-notification-enable">
											<input type="checkbox" id="kcgform-notification-enable-<?php echo esc_html($i.'-'.$formID); ?>" name="kcgform-notification-enable" value="yes" <?php echo ($notEnable == 'yes') ? 'checked' : ''; ?>>
											<label for="kcgform-notification-enable-<?php echo esc_html($i.'-'.$formID); ?>">Enable</label>
										</div>
										<h3><?php echo ($kcgNotification[$i]['noditication-title']) ? esc_html($kcgNotification[$i]['noditication-title']) : 'Admin Notification'; ?></h3>
										<?php if($kcgNotification[$i]['noditication-title'] != 'Admin Notification'): ?>
										<button type="button" class="kcgform-remove-notification">Remove</button>
										<?php endif; ?>
									</div>
									<div class="kcgform-notification-setitngs-contents-wrapper">
										<div class="kcgform-settings-field-wrapper">
											<label>Send To Type</label>
											<div class="kcgform-sendto-type-wrapper">
												<div class="kcgform-sendto-type-item">
													<input type="radio" class="kcgform-sendto-type" name="kcgform-sendto-type-<?php echo esc_html($i); ?>" value="email" <?php echo ($sendType == 'email') ? 'checked' : ''; ?>>
													<label>Email</label>
												</div>
												<div class="kcgform-sendto-type-item">
													<input type="radio" class="kcgform-sendto-type" name="kcgform-sendto-type-<?php echo esc_html($i); ?>" value="field" <?php echo ($sendType == 'field') ? 'checked' : ''; ?>>
													<label>Fields</label>
												</div>
											</div>
										</div>
										<div class="kcgform-settings-field-wrapper kcgfom-send-to-type <?php echo ($sendType == 'email') ? 'active' : ''; ?>" data-to-type="email">
											<label>Send To Email</label>
											<input type="text" name="kcgform-send-email" value="<?php echo ($kcgNotification[$i]['send-email']) ? $kcgNotification[$i]['send-email'] : ''; ?>" placeholder="You can add multiple email bye (,) coma">
										</div>
										<div class="kcgform-settings-field-wrapper kcgfom-send-to-type <?php echo ($sendType == 'field') ? 'active' : ''; ?>" data-to-type="field">
											<label>Send To Email Field</label>
											<!-- <input type="text" list="countrydata" name="kcgform-send-email-field" autocomplete="off" /> -->
											<select name="kcgform-send-email-field">
												<option value="">Please Select Email Field</option>
												<?php 
												if(!empty($emailFields)){
													foreach($emailFields as $key => $emfield) {
														$choosen = ($sendField == $key) ? 'selected' : '';
														echo '<option value="'.esc_html($key).'" '.$choosen.'>'.esc_html(wp_unslash($emfield)).'</option>';
													}
												}
												?>
											</select>
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Email Subject Line</label>
											<input type="text" name="kcgform-email-subject" value="<?php echo ($kcgNotification[$i]['email-subject']) ? $kcgNotification[$i]['email-subject'] : ''; ?>">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>From Name</label>
											<input type="text" name="kcgform-from-name" value="<?php echo ($kcgNotification[$i]['from-name']) ? $kcgNotification[$i]['from-name'] : ''; ?>">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>From Email</label>
											<input type="text" name="kcgform-from-email" value="<?php echo ($kcgNotification[$i]['from-email']) ? $kcgNotification[$i]['from-email'] : ''; ?>">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Reply-To Email Address</label>
											<input type="text" name="kcgform-reply-email" value="<?php echo ($kcgNotification[$i]['email-reply']) ? $kcgNotification[$i]['email-reply'] : ''; ?>">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Email Message</label>
											<?php 
											$description = ($kcgNotification[$i]['email-message']) ? $kcgNotification[$i]['email-message'] : '';
											$description =  stripslashes($description);
								            $description_args   = array( 
								            	'media_buttons' => false, 
								            	'textarea_rows' => 12, 
								            	'textarea_name' => 'kcgform-notification-message-'.esc_html($i),
								            	'editor_class' 	=> 'notification-editor widefat', 
								            	'wpautop' 		=> true 
							        		);
								            wp_editor( $description, 'kcgform-notification-message-'.esc_html($i), $description_args );
											?>
										</div>
										<?php if( $kcgNotification[$i]['noditication-title'] != esc_html('Admin Notification') ): ?>
										<div class="kcgform-switch-field-slider-wrapper <?php echo !empty($btn_condition) && ($btn_condition == 'yes') ? esc_html('active') : ''; ?>">
											<label>Enable Condition</label>
											<div class="kcgform-switch-field-wrapper">
												<label class="kcgform-switch-checkbox" for="kcgform-form-condition-enable-<?php echo esc_html($i); ?>">
													<input type="checkbox" <?php echo !empty($btn_condition) && ($btn_condition == 'yes') ? esc_html('checked') : ''; ?> id="kcgform-form-condition-enable-<?php echo esc_html($i); ?>" name="kcgform-form-condition-enable" value="yes">
													<div class="kcgform-switch-field-slider"></div>
												</label>
											</div>
											<div class="kcgform-settings-field-wrapper">
												<label>Condition</label>
												<select name="kcgform-notification-conditions" multiple>
													<option value="">Please Select Condition</option>
													<?php 
													$conditions_lists = $this->kcgform_notifications_conditions();
													if(!empty($conditions_lists)) {
														foreach( $conditions_lists as $con_key => $con_title ) {
															$con_select = is_array($notification_condition) && in_array($con_key, $notification_condition) ? 'selected' : '';
															echo '<option value="'.esc_html($con_key).'" '.esc_html($con_select).'>'.esc_html($con_title).'</option>';
														}
													}
													?>
												</select>
											</div>
										</div>
										<?php endif; ?>
									</div>
								</div>
							<?php
								}
							else:
								?>
								<div class="kcgform-notification-settings-tab-content">
									<div class="kcgform-notification-title-wrapper">
										<div class="kcgform-notification-enable">
											<input type="checkbox" id="kcgform-notification-enable-admin" name="kcgform-notification-enable-admin" value="yes" checked>
											<label for="kcgform-notification-enable-admin">Enable</label>
										</div>
										<h3>Admin Notification</h3>
									</div>
									<div class="kcgform-notification-setitngs-contents-wrapper">
										<div class="kcgform-settings-field-wrapper">
											<label>Send To Type</label>
											<div class="kcgform-sendto-type-wrapper">
												<div class="kcgform-sendto-type-item">
													<input type="radio" class="kcgform-sendto-type" name="kcgform-sendto-type-admin" value="email" checked="">
													<label>Email</label>
												</div>
												<div class="kcgform-sendto-type-item">
													<input type="radio" class="kcgform-sendto-type" name="kcgform-sendto-type-admin" value="field">
													<label>Fields</label>
												</div>
											</div>
										</div>
										<div class="kcgform-settings-field-wrapper kcgfom-send-to-type active" data-to-type="email">
											<label>Send To Email</label>
											<input type="text" name="kcgform-send-email" value="" placeholder="You can add multiple email bye (,) coma">
										</div>
										<div class="kcgform-settings-field-wrapper kcgfom-send-to-type" data-to-type="field">
											<label>Send To Email</label>
											<select name="kcgform-send-email-field">
												<option value="">Please Select Email Field</option>
											</select>
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Email Subject Line</label>
											<input type="text" name="kcgform-email-subject" value="">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>From Name</label>
											<input type="text" name="kcgform-from-name" value="">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>From Email</label>
											<input type="text" name="kcgform-from-email" value="">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Reply-To Email Address</label>
											<input type="text" name="kcgform-reply-email" value="">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Email Message</label>
											<?php 
											$description = '';
								            $description_args   = array( 
								            	'media_buttons' => false, 
								            	'textarea_rows' => 12, 
								            	'textarea_name' => 'kcgform-notification-message-admin',
								            	'editor_class' 	=> 'notification-editor widefat', 
								            	'wpautop' 		=> true 
							        		);
								            wp_editor( $description, 'kcgform-notification-message-admin', $description_args );
											?>
										</div>
									</div>
								</div>
								<div class="kcgform-notification-settings-tab-content">
									<div class="kcgform-notification-title-wrapper">
										<div class="kcgform-notification-enable">
											<input type="checkbox" id="kcgform-notification-enable-client" name="kcgform-notification-enable-client" value="yes">
											<label for="kcgform-notification-enable-client">Enable</label>
										</div>
										<h3>Client Notification</h3>
									</div>
									<div class="kcgform-notification-setitngs-contents-wrapper">
										<div class="kcgform-settings-field-wrapper">
											<label>Send To Type</label>
											<div class="kcgform-sendto-type-wrapper">
												<div class="kcgform-sendto-type-item">
													<input type="radio" class="kcgform-sendto-type" name="kcgform-sendto-type-client" value="email" checked="">
													<label>Email</label>
												</div>
												<div class="kcgform-sendto-type-item">
													<input type="radio" class="kcgform-sendto-type" name="kcgform-sendto-type-client" value="field">
													<label>Fields</label>
												</div>
											</div>
										</div>
										<div class="kcgform-settings-field-wrapper kcgfom-send-to-type active" data-to-type="email">
											<label>Send To Email</label>
											<input type="text" name="kcgform-send-email" value="" placeholder="You can add multiple email bye (,) coma">
										</div>
										<div class="kcgform-settings-field-wrapper kcgfom-send-to-type" data-to-type="field">
											<label>Send To Email</label>
											<select name="kcgform-send-email-field">
												<option value="">Please Select Email Field</option>
											</select>
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Email Subject Line</label>
											<input type="text" name="kcgform-email-subject" value="">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>From Name</label>
											<input type="text" name="kcgform-from-name" value="">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>From Email</label>
											<input type="text" name="kcgform-from-email" value="">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Reply-To Email Address</label>
											<input type="text" name="kcgform-reply-email" value="">
										</div>
										<div class="kcgform-settings-field-wrapper">
											<label>Email Message</label>
											<?php 
											$description = '';
								            $description_args   = array( 
								            	'media_buttons' => false, 
								            	'textarea_rows' => 12, 
								            	'textarea_name' => 'kcgform-notification-message-client',
								            	'editor_class' 	=> 'notification-editor widefat', 
								            	'wpautop' 		=> true 
							        		);
								            wp_editor( $description, 'kcgform-notification-message-client', $description_args );
											?>
										</div>
										<div class="kcgform-switch-field-slider-wrapper">
											<label>Enable Condition</label>
											<div class="kcgform-switch-field-wrapper">
												<label class="kcgform-switch-checkbox" for="kcgform-form-condition-enable-<?php echo esc_html($i); ?>">
													<input type="checkbox" <?php echo !empty($btn_condition) && ($btn_condition == 'yes') ? esc_html('checked') : ''; ?> id="kcgform-form-condition-enable-<?php echo esc_html($i); ?>" name="kcgform-form-condition-enable" value="yes">
													<div class="kcgform-switch-field-slider"></div>
												</label>
											</div>
											<div class="kcgform-settings-field-wrapper">
												<label>Condition</label>
												<select name="kcgform-notification-conditions" multiple>
													<option value="">Please Select Condition</option>
													<?php 
													$conditions_lists = $this->kcgform_notifications_conditions();
													if(!empty($conditions_lists)) {
														foreach( $conditions_lists as $con_key => $con_title ) {
															echo '<option value="'.esc_html($con_key).'">'.esc_html($con_title).'</option>';
														}
													}
													?>
												</select>
											</div>
										</div>
									</div>
								</div>
								<?php
							endif;
							?>
						</div>
					</div>
					<div id="confirmation" class="kcgform-settings-content-panel">
						<?php if(!empty($kcgConfirm['confirmation-type'])): ?>
						<div class="kcgform-settings-field-wrapper">
							<label>Confirmation Type</label>
							<select name="kcgform-confirmation-type">
								<option value="message" <?php echo ($kcgConfirm['confirmation-type'] == 'message') ? 'selected' : ''; ?>>Message</option>
								<option value="page" <?php echo ($kcgConfirm['confirmation-type'] == 'page') ? 'selected' : ''; ?>>Page</option>
								<option value="custom-url" <?php echo ($kcgConfirm['confirmation-type'] == 'custom-url') ? 'selected' : ''; ?>>Custom URL</option>
							</select>
						</div>
						<div class="kcgform-confirmation-wrapper">
							<div class="kcgform-settings-field-wrapper kcgform-confirmation-types <?php echo ($kcgConfirm['confirmation-type'] == 'message' || empty($kcgConfirm['confirmation-type'])) ? 'active' : ''; ?>" data-type="message">
								<label>Confirmation Message</label>
								<?php 
								$conMesValue = $kcgConfirm['confirmation-value'];
								$conMesContent = isset($conMesValue['confirmations-message']) ? $conMesValue['confirmations-message'] : '';
								$conMessage = ($kcgConfirm['confirmation-type'] == 'message') ? wp_kses_post($conMesContent) : '';
					            $conArgs   = array( 
					            	'media_buttons' => false, 
					            	'textarea_rows' => 12, 
					            	'textarea_name' => 'kcgform-confirmation-message',
					            	'editor_class' 	=> 'confirmation-message widefat', 
					            	'wpautop' 		=> true 
				        		);
					            wp_editor( $conMessage, 'kcgform-confirmation-message', $conArgs );
								?>
							</div>
							<div class="kcgform-settings-field-wrapper kcgform-confirmation-types <?php echo ($kcgConfirm['confirmation-type'] == 'message' || empty($kcgConfirm['confirmation-type'])) ? 'active' : ''; ?>" data-type="message">
								<label>File Attachment</label>
								<button type="button" class="btn kcgform-btn kcgform-upload-confirm-attachment">Upload File</button>
								<div class="kcgform-confirmation-attachment-preview <?php echo isset($conMesValue['confirmations-download']) && !empty($conMesValue['confirmations-download']) ? 'active' : ''; ?>">
									<button type="button" class="kcgform-remove-attachment-confirm">X</button>
									<span class="dashicons dashicons-media-document"></span>
								</div>
								<input type="hidden" name="kcgform-confirmation-download-file" value="<?php echo isset($conMesValue['confirmations-download']) && ($kcgConfirm['confirmation-type'] == 'message') ? esc_html($conMesValue['confirmations-download']) : ''; ?>">
							</div>
							<div class="kcgform-settings-field-wrapper kcgform-confirmation-types <?php echo ($kcgConfirm['confirmation-type'] == 'page') ? 'active' : ''; ?>" data-type="page">
								<label>Confirmation Page</label>
								<select name="kcgform-confirmation-page">
									<?php 
									$pagelists = $this->kcgform_get_pages_lists();
									if(!empty($pagelists)):
										foreach($pagelists as $page) {
											if($kcgConfirm['confirmation-type'] == 'page' && $kcgConfirm['confirmation-value'] == esc_html($page->ID)) {
												echo '<option value="'.esc_html($page->ID).'" selected>'.esc_html($page->post_title).'</option>';
											} else {
												echo '<option value="'.esc_html($page->ID).'">'.esc_html($page->post_title).'</option>';
											}
										}
									else:
										echo '<option value="">No page found</option>';
									endif;
									?>
								</select>
							</div>
							<div class="kcgform-settings-field-wrapper kcgform-confirmation-types <?php echo ($kcgConfirm['confirmation-type'] == 'custom-url') ? 'active' : ''; ?>" data-type="custom-url">
								<label>Confirmation Redirect URL</label>
								<input type="text" name="kcgform-confirmation-custom-url" value="<?php echo ($kcgConfirm['confirmation-type'] == 'custom-url') ? esc_url($kcgConfirm['confirmation-value']) : ''; ?>">
							</div>
						</div>
						<?php else: ?>
						<div class="kcgform-settings-field-wrapper">
							<label>Confirmation Type</label>
							<select name="kcgform-confirmation-type">
								<option value="message">Message</option>
								<option value="page">Page</option>
								<option value="custom-url">Custom URL</option>
							</select>
						</div>
						<div class=" kcgform-confirmation-wrapper">
							<div class="kcgform-settings-field-wrapper kcgform-confirmation-types active" data-type="message">
								<label>Confirmation Message</label>
								<?php 
								$conMessage = '';
					            $conArgs   = array( 
					            	'media_buttons' => false, 
					            	'textarea_rows' => 12, 
					            	'textarea_name' => 'kcgform-confirmation-message',
					            	'editor_class' 	=> 'confirmation-message widefat', 
					            	'wpautop' 		=> true 
				        		);
					            wp_editor( $conMessage, 'kcgform-confirmation-message', $conArgs );
								?>
							</div>
							<div class="kcgform-settings-field-wrapper kcgform-confirmation-types active" data-type="message">
								<label>File Attachment</label>
								<button type="button" class="btn kcgform-btn kcgform-upload-confirm-attachment">Upload File</button>
								<input type="hidden" name="kcgform-confirmation-download-file" value="">
							</div>
							<div class="kcgform-settings-field-wrapper kcgform-confirmation-types" data-type="page">
								<label>Confirmation Page</label>
								<select name="kcgform-confirmation-page">
									<?php 
									$pagelists = $this->kcgform_get_pages_lists();
									if(!empty($pagelists)):
										foreach($pagelists as $page) {
											echo '<option value="'.esc_html($page->ID).'">'.esc_html($page->post_title).'</option>';
										}
									else:
										echo '<option value="">No page found</option>';
									endif;
									?>
								</select>
							</div>
							<div class="kcgform-settings-field-wrapper kcgform-confirmation-types" data-type="custom-url">
								<label>Confirmation Redirect URL</label>
								<input type="text" name="kcgform-confirmation-custom-url" value="">
							</div>
						</div>
						<?php endif; ?>
					</div>
					<div id="mailchimp-settings" class="kcgform-settings-content-panel">
						<?php 
							if(!empty($mailchimpApi)): 
								$mailchimpStatus = is_array($mailchimpData) && array_key_exists('mailchimp-enable', $mailchimpData) ? $mailchimpData['mailchimp-enable'] : '';
						?>
						<div class="kcgform-mailchimp-field-wrapper kcgform-mailchimp-activation">
							<div class="kcgform-settings-field-wrapper">
								<label>Enable MailChimp</label>
								<div class="kcgform-switch-field-wrapper">
									<label class="kcgform-switch-checkbox" for="kcgform-switch-checkbox">
										<input type="checkbox" id="kcgform-switch-checkbox" name="kcgform-switch-input-field" value="yes" <?php echo ($mailchimpStatus == 'yes') ? esc_html('checked') : ''; ?>>
										<div class="kcgform-switch-field-slider"></div>
									</label>
								</div>
							</div>
							<div class="kcgform-mailchimp-settings-wrapper <?php echo ($mailchimpStatus == 'yes') ? esc_html('active') : ''; ?>">
								<?php 
									$data = array(
										'fields' => 'lists', 
									);
									$url = 'https://' . substr($mailchimpApi,strpos($mailchimpApi,'-')+1) . '.api.mailchimp.com/3.0/lists/';
									$result = json_decode( $this->kcgform_render_mailchimp_curl_connect( $url, 'GET', $mailchimpApi, $data) );
									if ( is_array($mailchimpData) && array_key_exists('mailchimp-list', $mailchimpData) ) {
										$mailchimpList = $mailchimpData['mailchimp-list'];
									} else {
										$mailchimpList = '';
									}
								?>
								<div class="kcgform-settings-field-wrapper">
									<label>Select List</label>
									<select name="kcgform-mailchimp-list">
										<?php 
										if(!empty($result->lists)):
											foreach($result->lists as $list) {
												$selected = !empty($mailchimpList) && ($mailchimpList == $list->id) ? 'selected' : '';
												echo '<option value="'.esc_html($list->id).'" '.esc_html($selected).'>'.esc_html($list->name).'</option>';
											}
										else:
											echo '<option value="">No list found</option>';
										endif;
										?>
									</select>
								</div>
								<?php 
								if(!empty($formFields)):
									if ( is_array($mailchimpData) && array_key_exists('mailchimps-data', $mailchimpData) ) {
										$mailchimpData = $mailchimpData['mailchimps-data'];
									} else {
										$mailchimpData = '';
									}
									foreach($formFields as $fieldKey => $fieldValue) {
										$findValue = !empty($mailchimpData) && is_array($mailchimpData) ? $this->kcgform_find_multidimensional_array_value(base64_encode($fieldValue['field-id']), 'field-id', $mailchimpData) : '';
										if($fieldValue['field-label'] != '') {
											$fieldLabel = $fieldValue['field-label'];
										} else if(array_key_exists('field-placeholder', $fieldValue) && $fieldValue['field-placeholder'] != '') {
											$fieldLabel = $fieldValue['field-placeholder'];
										} else {
											$fieldLabel = esc_html('Field ID '. $fieldValue['field-id']);
										}
										if(is_array($findValue) && !empty($findValue)) {
											$mailDataID = esc_html(base64_decode($findValue['field-id']));
											$mailchimpField = (esc_html($fieldValue['field-id']) == $mailDataID) ? $findValue['mailchimp-field-name'] : '';
										} else {
											$mailchimpField = '';
										}
										if($fieldValue['field-type'] == 'kcgform-name') {
											$fnameLable = ($fieldValue['field-fname-label'] != '') ? esc_html($fieldValue['field-fname-label']) : 'First Name';
											$lnameLable = ($fieldValue['field-lname-label'] != '') ? esc_html($fieldValue['field-lname-label']) : 'Last Name';
											$fullnameLable = ($fieldValue['field-full-name-label'] != '') ? esc_html($fieldValue['field-full-name-label']) : 'Full Name';
											echo '<div class="kcgform-settings-field-wrapper">';
												echo '<label>'.esc_html($fnameLable).'</label>';
												echo '<input type="text" name="kcgform-mailchimp-field-name" data-field-id="'.esc_html(base64_encode($fieldValue['field-id'])).'" value="'.esc_html($mailchimpField).'" placeholder="Add Mailchimp field name">';
											echo '</div>';
											echo '<div class="kcgform-settings-field-wrapper">';
												echo '<label>'.esc_html($lnameLable).'</label>';
												echo '<input type="text" name="kcgform-mailchimp-field-name" data-field-id="'.esc_html(base64_encode($fieldValue['field-id'])).'" value="'.esc_html($mailchimpField).'" placeholder="Add Mailchimp field name">';
											echo '</div>';
											echo '<div class="kcgform-settings-field-wrapper">';
												echo '<label>'.esc_html($fullnameLable).'</label>';
												echo '<input type="text" name="kcgform-mailchimp-field-name" data-field-id="'.esc_html(base64_encode($fieldValue['field-id'])).'" value="'.esc_html($mailchimpField).'" placeholder="Add Mailchimp field name">';
											echo '</div>';
										} else {
											echo '<div class="kcgform-settings-field-wrapper">';
												echo '<label>'.esc_html($fieldLabel).'</label>';
												echo '<input type="text" name="kcgform-mailchimp-field-name" data-field-id="'.esc_html(base64_encode($fieldValue['field-id'])).'" value="'.esc_html($mailchimpField).'" placeholder="Add Mailchimp field name">';
											echo '</div>';
										}
									}
								endif;
								?>
								<div class="kcgform-mailchimp-instructions-wrapper">
									<blockquote>
										<p><strong>1. To add tags on mailchimp write 'tags' as the name of the field</strong></p>
									</blockquote>
								</div>
							</div>
						</div>
						<?php endif; ?>
					</div>
				</div>
				<div class="kcgform-settings-field-wrapper">
					<button type="button" class="btn kcgform-btn kcgform-settings-update">Update Form Settings</button>
				</div>
			</form>
		</div>
		<?php
	}

	// KCGFORM ADD NEW NOTIFICATION
	public function kcgform_add_new_notification_function(){
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$formID = isset($_REQUEST['form-id']) ? esc_html($_REQUEST['form-id']) : '';
		$emailFields = $this->kcgform_get_email_fields_list($formID);
		$rand_number = rand(999,100);
		$conditions_lists = $this->kcgform_notifications_conditions();
		$html = '';
		$html .= '<div class="kcgform-notification-settings-tab-content">';
			$html .= '<div class="kcgform-notification-title-wrapper">';
				$html .= '<div class="kcgform-notification-enable">';
					$html .= '<input type="checkbox" id="kcgform-notification-enable-client" name="kcgform-notification-enable-client" value="yes">';
					$html .= '<label for="kcgform-notification-enable-client">Enable</label>';
				$html .= '</div>';
				$html .= '<h3>Client Notification</h3>';
				$html .= '<button type="button" class="kcgform-remove-notification">Remove</button>';
			$html .= '</div>';
			$html .= '<div class="kcgform-notification-setitngs-contents-wrapper">';
				$html .= '<div class="kcgform-settings-field-wrapper">';
					$html .= '<label>Send To Type</label>';
					$html .= '<div class="kcgform-sendto-type-wrapper">';
						$html .= '<div class="kcgform-sendto-type-item">';
							$html .= '<input type="radio" class="kcgform-sendto-type" name="kcgform-sendto-type-client" value="email" checked="">';
							$html .= '<label>Email</label>';
						$html .= '</div>';
						$html .= '<div class="kcgform-sendto-type-item">';
							$html .= '<input type="radio" class="kcgform-sendto-type" name="kcgform-sendto-type-client" value="field">';
							$html .= '<label>Fields</label>';
						$html .= '</div>';
					$html .= '</div>';
				$html .= '</div>';
				$html .= '<div class="kcgform-settings-field-wrapper kcgfom-send-to-type active" data-to-type="email">';
					$html .= '<label>Send To Email</label>';
					$html .= '<input type="text" name="kcgform-send-email" value="" placeholder="You can add multiple email bye (,) coma">';
				$html .= '</div>';
				$html .= '<div class="kcgform-settings-field-wrapper kcgfom-send-to-type" data-to-type="field">';
					$html .= '<label>Send To Email</label>';
					$html .= '<select name="kcgform-send-email-field">';
						$html .= '<option value="">Please Select Email Field</option>';
							if(!empty($emailFields)){
								foreach($emailFields as $key => $emfield) {
									$html .= '<option value="'.esc_html($key).'">'.esc_html(wp_unslash($emfield)).'</option>';
								}
							}
					$html .= '</select>';
				$html .= '</div>';
				$html .= '<div class="kcgform-settings-field-wrapper">';
					$html .= '<label>Email Subject Line</label>';
					$html .= '<input type="text" name="kcgform-email-subject" value="">';
				$html .= '</div>';
				$html .= '<div class="kcgform-settings-field-wrapper">';
					$html .= '<label>From Name</label>';
					$html .= '<input type="text" name="kcgform-from-name" value="">';
				$html .= '</div>';
				$html .= '<div class="kcgform-settings-field-wrapper">';
					$html .= '<label>From Email</label>';
					$html .= '<input type="text" name="kcgform-from-email" value="">';
				$html .= '</div>';
				$html .= '<div class="kcgform-settings-field-wrapper">';
					$html .= '<label>Reply-To Email Address</label>';
					$html .= '<input type="text" name="kcgform-reply-email" value="">';
				$html .= '</div>';
				$html .= '<div class="kcgform-settings-field-wrapper">';
					$html .= '<label>Email Message</label>';
					$html .= '<div class="kcgform-notification-editor-wrapper">';
						$html .= '<textarea class="notification-editor" name="kcgform-notification-message" id="kcgform-notification-message"></textarea>';
					$html .= '</div>';
				$html .= '</div>';
				$html .= '<div class="kcgform-switch-field-slider-wrapper">';
					$html .= '<label>Enable Condition</label>';
					$html .= '<div class="kcgform-switch-field-wrapper">';
						$html .= '<label class="kcgform-switch-checkbox" for="kcgform-form-condition-enable-'.esc_html($rand_number).'">';
							$html .= '<input type="checkbox" id="kcgform-form-condition-enable-'.esc_html($rand_number).'" name="kcgform-form-condition-enable" value="yes">';
							$html .= '<div class="kcgform-switch-field-slider"></div>';
						$html .= '</label>';
					$html .= '</div>';
					$html .= '<div class="kcgform-settings-field-wrapper">';
						$html .= '<label>Condition</label>';
						$html .= '<select name="kcgform-notification-conditions" multiple>';
							$html .= '<option value="">Please Select Condition</option>';
							if(!empty($conditions_lists)) {
								foreach( $conditions_lists as $con_key => $con_title ) {
									$html .= '<option value="'.esc_html($con_key).'">'.esc_html($con_title).'</option>';
								}
							}
						$html .= '</select>';
					$html .= '</div>';
				$html .= '</div>';
			$html .= '</div>';
		$html .= '</div>';

		$args = array(
			'html'			=> $html,
			'form-id'		=> $formID,
			'wp-editor-id'	=> 'kcgform-notification-message'
		);
		wp_send_json($args);
		wp_die();
	}

	// KCGFORM FIND MULTIDIMENSIONAL ARRAY BY VALUE AND COLUMN
	public function kcgform_find_multidimensional_array_value($id, $column, $array) {
	   foreach ($array as $key => $val) {
	       if ($val[$column] === $id) {
	           return $val;
	       }
	   }
	   return null;
	}


	// KCG form get email field lists
	protected function kcgform_get_email_fields_list($formID) {
		if(empty($formID)) {
			return;
		}
		$formContent = get_post_field('post_content', $formID);
		$kcgFields = json_decode($formContent, true);
		$kcgFieldLists = isset($kcgFields['form-fields']) ? $kcgFields['form-fields'] : '';
		$emails = array();
		if(!empty($kcgFieldLists)):
			foreach( $kcgFieldLists as $key => $field ){
				if( (isset($field['field-type']) && $field['field-type'] == 'email') ) {
					$emails[$field['field-id']] = ($field['field-label']) ? $field['field-label'] : $field['field-type'].' '.$field['field-id'];
				}
			} 
		endif;
		return $emails;
	}


	// KCG CONNECT WITH MAILCHIMP
	public function kcgform_render_mailchimp_curl_connect( $url, $request_type, $api_key, $data = array() ) {
		if( $request_type == 'GET' )
			$url .= '?' . http_build_query($data);
		
		$mch = curl_init();
		$headers = array(
			'Content-Type: application/json',
			'Authorization: Basic '.base64_encode( 'user:'. $api_key )
		);
		curl_setopt($mch, CURLOPT_URL, $url );
		curl_setopt($mch, CURLOPT_HTTPHEADER, $headers);
		//curl_setopt($mch, CURLOPT_USERAGENT, 'PHP-MCAPI/2.0');
		curl_setopt($mch, CURLOPT_RETURNTRANSFER, true); // do not echo the result, write it into variable
		curl_setopt($mch, CURLOPT_CUSTOMREQUEST, $request_type); // according to MailChimp API: POST/GET/PATCH/PUT/DELETE
		curl_setopt($mch, CURLOPT_TIMEOUT, 10);
		curl_setopt($mch, CURLOPT_SSL_VERIFYPEER, false); // certificate verification for TLS/SSL connection
		
		if( $request_type != 'GET' ) {
			curl_setopt($mch, CURLOPT_POST, true);
			curl_setopt($mch, CURLOPT_POSTFIELDS, json_encode($data) ); // send data in json
		}
	 
		return curl_exec($mch);
	}


	// KCG form get field lists
	protected function kcgform_get_registered_fields_list($formID) {
		if(empty($formID)) {
			return;
		}
		$formContent = get_post_field('post_content', $formID);
		$kcgFields = json_decode($formContent, true);
		$kcgFieldLists = isset($kcgFields['form-fields']) ? $kcgFields['form-fields'] : '';
		$kcgFields = array();
		if(!empty($kcgFieldLists)):
			foreach( $kcgFieldLists as $key => $field ){
				$kcgFields[$field['field-id']] = ($field['field-label']) ? $field['field-label'] : $field['field-type'].' '.$field['field-id'];
			} 
		endif;
		return $kcgFields;
	}


	// Get update form fields
	public function kcgform_get_update_forms_fields($formID){
		$formContent = get_post_field('post_content', $formID);
		$kcgFields = json_decode($formContent, true);
		$kcgFieldLists = !empty($kcgFields['form-fields']) ? $kcgFields['form-fields'] : '';
		?>
		<div class="kcgform-create-wrapper">
			<div class="kcgform-settings-wrapper">
				<ul>
					<li>
						<?php
						echo sprintf(
							'<a href="%s" title="%s">%s</a>',
							esc_url(
								add_query_arg(
									array(
										'view'    => 'fields',
										'form_id' => esc_html($formID),
									),
									admin_url( 'admin.php?page=kcgform-edit' )
								)
							),
							esc_attr__( 'Edit Form', 'kcgform' ),
							esc_html__( 'Edit', 'kcgform' )
						);
						?>
					</li>
					<li>
						<?php 
						echo sprintf(
							'<a href="%s" title="%s">%s</a>',
							esc_url(
								add_query_arg(
									array(
										'view'    => 'settings',
										'form_id' => esc_html($formID),
									),
									admin_url( 'admin.php?page=kcgform-edit' )
								)
							),
							esc_attr__( 'Settings', 'kcgform' ),
							esc_html__( 'Settings', 'kcgform' )
						);
						?>
					</li>
				</ul>
			</div>
			<div class="add-kcgform-field">
				<?php $this->kcgform_get_fields_list(); ?>
			</div>
			<div class="kcgform-build-wrapper">
				<form method="POST">
					<input type="hidden" name="kcgform-id" value="<?php echo isset($formID) ? esc_html($formID) : ''; ?>">
					<div class="kcgform-build-header">
						<div class="kcgform-form-title">
							<label for="kcgform-title">Form Title *</label>
							<input type="input" name="kcgform-form-title" name="kcgform-form-title" value="<?php echo esc_html(get_the_title($formID)); ?>" placeholder="Please write form name">
						</div>
						<button type="button" class="btn kcgform-btn kcgform-update-button">Update</button>
					</div>
					<div class="kcgform-fields-area kcgform-fields-dropable-area">
						<?php 
						if(!empty($kcgFieldLists)):
							foreach( $kcgFieldLists as $key => $field ){
								if( ( isset($field['field-type']) && !empty($field['field-type']) ) && ( isset($field['field-id']) && !empty($field['field-id']) ) ) {
									echo $this->kcgform_get_fields_by_type_ID($field, esc_html($field['field-type']), esc_html($field['field-id']));
								}
							} 
						endif;
						?>
					</div>
				</form>
			</div>
			<div class="kcgform-fields-popup">
				<button type="button" class="kcgform-close-bulkpopup">X</button>
				<h3>Bulk Add</h3>
				<p>customize the predefined choices separated by (,) coma.</p>
				<div class="kcgform-field-popup-bulk-content"></div>
				<div class="kcgform-field" style="margin-top: 15px;">
					<label for="kcgform-dropdown-null">Blank Options</label>
					<input type="text" name="kcgform-dropdown-null" id="kcgform-dropdown-null" value="">
				</div>
				<button type="button" class="btn kcgform-btn kcgform-add-bulk-dropdown">Insert Choices</button>
			</div>
		</div>
		<?php
	}

	// Add bulk list dropdown
	public function kcgform_add_bulk_dropdown_lists(){
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$html = '';
		$blankOption = isset($_REQUEST['black-options']) ? sanitize_text_field($_REQUEST['black-options']) : '';
		$dropdown = sanitize_text_field($_REQUEST['bulk-lists']);
		$dropdownArray = explode(',', $dropdown);
		$html .= !empty($blankOption) ? '<option value="">'.esc_html($blankOption).'</option>' : '';
		if(!empty($dropdownArray)) {
			foreach ($dropdownArray as $key => $value) {
				$html .= '<option value="'.esc_html(trim($value, ' ')).'">'.esc_html(trim($value, ' ')).'</option>';
			}
		}
		$args = array(
			'html'  		=> $html,
			'placeholder' 	=> esc_html($blankOption),
		);
		wp_send_json($args);
		wp_die();
	}

	// Add bulk list checkbox and radio button
	public function kcgform_add_bulk_lists(){
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$html = '';
		$inputType = sanitize_text_field($_REQUEST['input-type']);
		$bulkLists = sanitize_text_field($_REQUEST['bulk-lists']);
		$fieldID = sanitize_text_field($_REQUEST['field-id']);
		$bulkArray = explode(',', $bulkLists);
		if(!empty($bulkArray)) {
			$count = 1;
			foreach ($bulkArray as $key => $value) {
				if($inputType == 'checkbox') {
					$html .= '<div class="kcgform-checkbox-wrapper">';
					$html .= '<label for="kcgform-checkbox-'.esc_html($count).'">'.esc_html(trim($value, ' ')).'</label>';
					$html .= '<input class="kcgform-field-input" type="checkbox" id="kcgform-checkbox-'.esc_html($count).'" name="kcgform-checkbox-'.esc_html($fieldID).'" value="'.esc_html(trim($value, ' ')).'">';
					$html .= '</div>';
				} else {
					$html .= '<div class="kcgform-radio-wrapper">';
					$html .= '<label for="kcgform-radio-'.esc_html($count).'">'.esc_html(trim($value, ' ')).'</label>';
					$html .= '<input class="kcgform-field-input" type="radio" id="kcgform-radio-'.esc_html($count).'" name="kcgform-radio-'.esc_html($fieldID).'" value="'.esc_html(trim($value, ' ')).'">';
					$html .= '</div>';
				}
				$count++;
			}
		}
		$args = array(
			'html'  => $html,
		);
		wp_send_json($args);
		wp_die();
	}


	// Get field using filed type and field ID
	public function kcgform_get_fields_by_type_ID($data, $type, $fieldID){
		$required = (isset($data['field-required']) && $data['field-required'] == 'yes') ? esc_html('checked') : '';
		$reqpoint = (isset($data['field-required']) && $data['field-required'] == 'yes') ? ' <span class="kcgform-required">*</span>' : '';
		$defaultVal = isset($data['default-value']) ? esc_html($data['default-value']) : '';
		$field_label = isset($data['field-label']) ? esc_html(stripslashes($data['field-label'])) : esc_html(ucfirst($type));
		$fClass = isset($data['kcgform-field-custom-class']) ?  esc_html($data['kcgform-field-custom-class']) : '';
		$sitekey = sanitize_text_field(get_option('kcgform-recaptha-site-key'));
		$captcha_type = sanitize_text_field(get_option('kcgform-recaptcha-type'));
		$invisible = sanitize_text_field(get_option('kcgform-invisible-recaptcha'));
		$captcha_enable = sanitize_text_field(get_option('kcgform-enable-recaptcha'));
  		$setLink = admin_url( 'admin.php?page=kcgform-settings');
		switch ($type) {
			case 'kcgform-name':
				$fieldTabs = '<div class="kcgform-field-tabs">
						<span>Field ID '.esc_html($fieldID).'</span>
						<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
					</div>';
				$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-name-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
				$field  = '<div class="kcgform-field-area">';
					$field .= '<div class="kcgform-name-wrapper" id="kcgform-name-'.esc_html($fieldID).'">';
						$field .= '<div class="kcgform-fname-field">';
							$field .= '<input type="text" class="kcgform-field-input" name="kcgform-fname-'.esc_html($fieldID).'" id="kcgform-fname-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-fname-placeholder']).'">';
							$field .= '<div class="kcgform-fname-label"><label for="kcgform-fname-'.esc_html($fieldID).'">'.esc_html($data['field-fname-label']).'</label></div>';
						$field .= '</div>';
						$field .= '<div class="kcgform-lname-field">';
							$field .= '<input type="text" class="kcgform-field-input" name="kcgform-lname-'.esc_html($fieldID).'" id="kcgform-lname-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-lname-placeholder']).'">';
							$field .= '<div class="kcgform-lname-label"><label for="kcgform-lname-'.esc_html($fieldID).'">'.esc_html($data['field-lname-label']).'</label></div>';
						$field .= '</div>';
						$field .= '<div class="kcgform-full-name-field">';
							$field .= '<input type="text" class="kcgform-field-input" name="kcgform-full-name-'.esc_html($fieldID).'" id="kcgform-full-name-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-full-name-placeholder']).'">';
							$field .= '<div class="kcgform-full-name-label"><label for="kcgform-full-name-'.esc_html($fieldID).'">'.esc_html($data['field-full-name-label']).'</label></div>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
			  	$field .= '<div class="kcgform-inner-wrapper">';
			  	$field .= '<label>Field Title</label>';
			  	$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>First Name Title</label>';
				$field .= '<input type="text" class="kcgform-name-label" name="kcgform-fname-label" id="kcgform-fname-label" value="'.esc_html($data['field-fname-label']).'" placeholder="First Name Label">';
			  	$field .= '<label>First Name Placeholder</label>';
			  	$field .= '<input type="text" name="kcgform-fname-placeholder" id="kcgform-fname-placeholder" value="'.esc_html($data['field-fname-placeholder']).'" placeholder="First Name Placeholder">';
				$field .= '<label>Last Name Title</label>';
				$field .= '<input type="text" class="kcgform-name-label" name="kcgform-lname-label" id="kcgform-lname-label" value="'.esc_html($data['field-lname-label']).'" placeholder="Last Name Label">';
			  	$field .= '<label>Last Name Placeholder</label>';
			  	$field .= '<input type="text" name="kcgform-lname-placeholder" id="kcgform-lname-placeholder" value="'.esc_html($data['field-lname-placeholder']).'" placeholder="Last Name Placeholder">';
				$field .= '<label>Full Name Title</label>';
				$field .= '<input type="text" class="kcgform-name-label" name="kcgform-full-name-label" id="kcgform-full-name-label" value="'.esc_html($data['field-full-name-label']).'" placeholder="Full Name Label">';
			  	$field .= '<label>Full Name Placeholder</label>';
			  	$field .= '<input type="text" name="kcgform-full-name-placeholder" id="kcgform-full-name-placeholder" value="'.esc_html($data['field-full-name-placeholder']).'" placeholder="Full Name Placeholder">';
			  $field .= '<label>Field ID</label>';
			  $field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
			  $field .= '<div class="kcgform-layout-wrapper">';
				  $field .= '<label>Field Custom Class</label>';
				  $field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
				  $field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
				  $field .= '<div class="kcgform-layout-class">';
					  $field .= '<div class="kcgform-layout-item">';
						  $field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
						  $field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
					  $field .= '</div>';
					  $field .= '<div class="kcgform-layout-item">';
						  $field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
						  $field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
						  $field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
					  $field .= '</div>';
					  $field .= '<div class="kcgform-layout-item">';
						  $field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
						  $field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
						  $field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
						  $field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
					  $field .= '</div>';
					  $field .= '<div class="kcgform-layout-item">';
						  $field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
						  $field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
					  $field .= '</div>';
					  $field .= '<div class="kcgform-layout-item">';
						  $field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
						  $field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
					  $field .= '</div>';
				  $field .= '</div>';
			  $field .= '</div>';
			  $field .= '<p>';
			  $field .= '<input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required';
			  $field .= '</p>';
			  $field .= '</div>';
			  break;
			case 'hidden':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-hidden-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="text" class="kcgform-field-input" name="kcgform-hidden-'.esc_html($fieldID).'" id="kcgform-hidden-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-placeholder']).'">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="'.esc_html($data['field-placeholder']).'" placeholder="Field Placeholder">';
				$field .= '<label>Field ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<p>';
				$field .= '<input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required';
				$field .= '</p>';
				$field .= '</div>';
				break;
	  		case 'text':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-text-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="text" class="kcgform-field-input" name="kcgform-text-'.esc_html($fieldID).'" id="kcgform-text-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-placeholder']).'">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="'.esc_html($data['field-placeholder']).'" placeholder="Field Placeholder">';
				$field .= '<label>Field ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p>';
				$field .= '<input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required';
				$field .= '</p>';
				$field .= '</div>';
			    break;
		  	case 'email':
				$exclude_domain = isset($data['excludes-domain']) ?  esc_html($data['excludes-domain']) : '';
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-email-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="email" class="kcgform-field-input" name="kcgform-email-'.esc_html($fieldID).'" id="kcgform-email-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-placeholder']).'">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="'.esc_html($data['field-placeholder']).'" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				
				$switchChecked = array_key_exists('email-noduplicate', $data) && ($data['email-noduplicate'] == 'yes') ? 'checked' : '';
				$domainChecked = array_key_exists('validate-domain', $data) && ($data['validate-domain'] == 'yes') ? 'checked' : '';
				$field .= '<label>No Duplicate Email</label>';
				$field .= '<div class="kcgform-switch-field-wrapper">';
					$field .= '<label class="kcgform-switch-checkbox" for="kcgform-email-noduplicate-'.esc_html($fieldID).'">';
						$field .= '<input type="checkbox" id="kcgform-email-noduplicate-'.esc_html($fieldID).'" name="kcgform-email-noduplicate" value="yes" '.esc_html($switchChecked).'>';
						$field .= '<div class="kcgform-switch-field-slider"></div>';
					$field .= '</label>';
				$field .= '</div>';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<label>Validate Domain</label>';
				$field .= '<div class="kcgform-switch-field-wrapper">';
					$field .= '<label class="kcgform-switch-checkbox" for="kcgform-validate-domain-'.esc_html($fieldID).'">';
						$field .= '<input type="checkbox" id="kcgform-validate-domain-'.esc_html($fieldID).'" name="kcgform-validate-domain" value="yes" '.esc_html($domainChecked).'>';
						$field .= '<div class="kcgform-switch-field-slider"></div>';
					$field .= '</label>';
				$field .= '</div>';
				$dom_active = ($domainChecked == 'checked') ? esc_html('active') :'';
				$field .= '<div class="kcgform-validate-domain-wrapper '.esc_html($dom_active).'">';
					$field .= '<label>Exclude Domain</label>';
					$field .= '<textarea name="kcgform-email-exclude-domain" id="kcgform-email-exclude-domain" placeholder="Add domain separated by (,) i.e: gmail.com, hotmail.com">'.esc_html($exclude_domain).'</textarea>';
				$field .= '</div>';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.$fieldID.'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'phone':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-phone-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="tel" class="kcgform-field-input" name="kcgform-phone-'.esc_html($fieldID).'" id="kcgform-phone-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-placeholder']).'">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="'.esc_html($data['field-placeholder']).'" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'url':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-phone-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="url" class="kcgform-field-input" name="kcgform-url-'.esc_html($fieldID).'" id="kcgform-url-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-placeholder']).'">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="'.esc_html($data['field-placeholder']).'" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'textarea':
		  		$message = isset($data['default-value']) ? $data['default-value'] : '';
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-message-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<textarea class="kcgform-field-input" name="kcgform-message-'.esc_html($fieldID).'" id="kcgform-message-'.esc_html($fieldID).'" placeholder="'.esc_html($data['field-placeholder']).'">'.esc_html($message).'</textarea>';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="'.esc_html($data['field-placeholder']).'" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'dropdown':
		  		$optLists = isset($data['dropdowns']) ? $data['dropdowns'] : '';
		  		$placeholder = isset($data['field-placeholder']) ? $data['field-placeholder'] : '';
		  		$options = '';
		  		if(!empty($optLists)){
		  			for($d = 0; $d < count($optLists); $d++) {
	  					$selected = ($optLists[$d]['option-value'] == esc_html($defaultVal)) ? 'selected="selected"' : '';
		  				$options .= '<option value="'.esc_html($optLists[$d]['option-value']).'" '.$selected.'>'.esc_html($optLists[$d]['option-text']).'</option>';
		  			}
		  		}
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-select-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
			    $field = '<div class="kcgform-field-area">';
			    $field .= '<select class="kcgform-field-input" name="kcgform-select-'.esc_html($fieldID).'" id="kcgform-select-'.esc_html($fieldID).'">'.$options.'</select>';
			    $field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<div class="kcgform-another-dropdown-option"><button type="button">Buld Add</button></div>';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="hidden" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="'.esc_html($placeholder).'">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'checkbox':
		  		$defCheck = isset($data['default-value']) ? $data['default-value'] : '';
		  		$chooses = isset($data['choices']) ? $data['choices'] : '';
		  		$checkLists = '';
		  		if(!empty($chooses)){
		  			for($c = 0; $c < count($chooses); $c++) {
		  				if(!empty($defCheck) && (array_search($chooses[$c]['check-value'], array_column($defCheck, 'check-value')) !== false) ){
		  					$checked = 'checked';
		  				} else {
		  					$checked = '';
		  				}
		  				$checkLists .= '<div class="kcgform-checkbox-wrapper">';
		  				$checkLists .= '<label for="kcgform-checkbox-'.esc_html($c).'">'.esc_html($chooses[$c]['check-label']).'</label>';
			    		$checkLists .= '<input class="kcgform-field-input" type="checkbox" id="kcgform-checkbox-'.esc_html($c).'" name="kcgform-checkbox-'.esc_html($fieldID).'" value="'.esc_html($chooses[$c]['check-value']).'" '.esc_html($checked).'>';
			    		$checkLists .= '</div>';
		  			}
		  		}
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label>'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">'.$checkLists.'</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<div class="kcgform-another-checkbox-options"><button type="button">Buld Add</button></div>';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'radiobuttons':
		  		$defCheck = isset($data['default-value']) ? $data['default-value'] : '';
		  		$chooses = isset($data['options']) ? $data['options'] : '';
		  		$radioLists = '';
		  		if(!empty($chooses)){
		  			for($c = 0; $c < count($chooses); $c++) {
	  					$checked = ($chooses[$c]['radio-value'] == $defCheck) ? 'checked' : '';
		  				$radioLists .= '<div class="kcgform-radio-wrapper">';
		  				$radioLists .= '<label for="kcgform-radio-'.esc_html($c).'">'.esc_html($chooses[$c]['radio-label']).'</label>';
			    		$radioLists .= '<input class="kcgform-field-input" type="radio" id="kcgform-radio-'.esc_html($c).'" name="kcgform-radio-'.esc_html($fieldID).'" value="'.esc_html($chooses[$c]['radio-value']).'" '.esc_html($checked).'>';
			    		$radioLists .= '</div>';
		  			}
		  		}
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label>'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">'.$radioLists.'</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<div class="kcgform-another-options"><button type="button">Buld Add</button></div>';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'file':
				$fileLimit = isset($data['file-size']) ? esc_html($data['file-size']) : 2;
				$fileType = isset($data['file-type']) ? esc_html($data['file-type']) : '';
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="text-'.esc_html($fieldID).'">'.esc_html($data['field-label']).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input class="kcgform-field-input" type="file" name="kcgform-field-'.esc_html($fieldID).'" id="kcgform-field-'.esc_html($fieldID).'" value="">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>File Size</label>';
				$field .= '<input type="number" name="kcgform-field-file-size" id="kcgform-field-file-size" value="'.esc_html($fileLimit).'" placeholder="Add file upload limit by MB">';
				$field .= '<label>File Type</label>';
				$field .= '<input type="text" name="kcgform-field-file-type" id="kcgform-field-file-type" value="'.esc_html($fileType).'" placeholder="Add file type and separated by (,) coma.">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'recaptcha':
		  		if(isset($captcha_type) && ($captcha_type != 'captcha-3')):
		  			$fieldTabs = '<div class="kcgform-field-tabs">
			  				<span>Field ID '.esc_html($fieldID).'</span>
			  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
			  			</div>';
			  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-text-'.esc_html($fieldID).'">'.esc_html($data['field-label']).'</label></div>';
			  		$field  = '<div class="kcgform-field-area">';
			  		if( (isset($invisible) && $invisible == 'yes') ) {
			  			$field .= '<div id="kcgform-g-recaptcha" class="g-recaptcha brochure__form__captcha" data-sitekey="'.$sitekey.'"  data-badge="inline" data-size="invisible"></div>';
			  		} else {
			  			$field .= '<div id="kcgform-g-recaptcha" class="g-recaptcha brochure__form__captcha" data-sitekey="'.$sitekey.'"></div>';
			  		}
			  		if(empty($sitekey)) {
			  		$field .= '<div class="kcgform-recaptcha-notice">';
				  		$field .= '<p>To use the reCAPTCHA field you must do the following:</p>';
						$field .= '<p>1 - <a target="_blank" href="https://www.google.com/recaptcha/admin">Sign up</a> for an API key pair for your site.</a>';
						$field .= '<p>2 - Enter your reCAPTCHA site and secret keys in the reCAPTCHA Settings section of the <a href="'.esc_url($setLink).'">Settings page</a></p>';
					$field .= '</div>';
			  		}
			  		$field .= '</div>';
					$field .= '<div class="kcgform-inner-wrapper">';
					$field .= '<label>Field Title</label>';
					$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
					$field .= '<label>Field Custom ID</label>';
					$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
					$field .= '<div class="kcgform-layout-wrapper">';
						$field .= '<label>Field Custom Class</label>';
						$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
						$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
						$field .= '<div class="kcgform-layout-class">';
							$field .= '<div class="kcgform-layout-item">';
								$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
								$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
							$field .= '</div>';
							$field .= '<div class="kcgform-layout-item">';
								$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
								$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
								$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
							$field .= '</div>';
							$field .= '<div class="kcgform-layout-item">';
								$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
								$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
								$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
								$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
							$field .= '</div>';
							$field .= '<div class="kcgform-layout-item">';
								$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
								$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
							$field .= '</div>';
							$field .= '<div class="kcgform-layout-item">';
								$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
								$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
							$field .= '</div>';
						$field .= '</div>';
					$field .= '</div>';
					$field .= '</div>';
				endif;
			    break;
	  		default:
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($fieldID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-text-'.esc_html($fieldID).'">'.esc_html($field_label).$reqpoint.'</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input class="kcgform-field-input" type="text" name="kcgform-text-'.esc_html($fieldID).'" id="kcgform-text-'.esc_html($fieldID).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($data['field-placeholder']).'">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="'.esc_html(stripslashes($data['field-label'])).'" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="'.esc_html($data['field-placeholder']).'" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="'.esc_html($data['field-custom-id']).'" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="'.esc_html($fClass).'" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" list="kcgform-class-lists" value="'.esc_html($data['field-custom-class']).'" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($fieldID).'" id="kcgform-field-required-'.esc_html($fieldID).'" value="yes" '.$required.'> Required</p>';
				$field .= '</div>';
		}
		if( isset($captcha_type) && ($captcha_type == 'captcha-3') && ($type == 'recaptcha') ):
			$html = '';
		else:
			$html = '<div class="kcgform-field-wrapper" id="kcgform-field-'.esc_html($fieldID).'" data-type="'.esc_html($type).'" data-id="'.esc_html($fieldID).'">';
				$html .= $fieldTabs;
				$html .= $filedLabel;
				$html .= $field;
			$html .= '</div>';
		endif;
		return $html;
	}

	// Add field on new form function
	public function kcgform_add_field_init() {
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$inputType = sanitize_text_field($_REQUEST['input-type']);
		$filedID = isset($_REQUEST['field-id']) ? sanitize_text_field($_REQUEST['field-id']) + 1 : 1;
		$sitekey = sanitize_text_field(get_option('kcgform-recaptha-site-key'));
		$captcha_type = sanitize_text_field(get_option('kcgform-recaptcha-type'));
		switch ($inputType) {
	  		case 'kcgform-name':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-name-'.esc_html($filedID).'">Name</label></div>';
		  		$field  = '<div class="kcgform-field-area kcgform-name-wrapper">';
			  		$field .= '<div class="kcgform-fname-field">';
				  		$field .= '<input type="text" class="kcgform-field-input" name="kcgform-fname-'.esc_html($filedID).'" id="kcgform-fname-'.esc_html($filedID).'" value="">';
				  		$field .= '<div class="kcgform-fname-label"><label for="kcgform-fname-'.esc_html($filedID).'">First Name</label></div>';
			  		$field .= '</div>';
			  		$field .= '<div class="kcgform-lname-field">';
				  		$field .= '<input type="text" class="kcgform-field-input" name="kcgform-lname-'.esc_html($filedID).'" id="kcgform-lname-'.esc_html($filedID).'" value="">';
				  		$field .= '<div class="kcgform-lname-label"><label for="kcgform-lname-'.esc_html($filedID).'">Last Name</label></div>';
			  		$field .= '</div>';
			  		$field .= '<div class="kcgform-full-name-field">';
				  		$field .= '<input type="text" class="kcgform-field-input" name="kcgform-full-name-'.esc_html($filedID).'" id="kcgform-full-name-'.esc_html($filedID).'" value="">';
				  		$field .= '<div class="kcgform-full-name-label"><label for="kcgform-full-name-'.esc_html($filedID).'">Full Name</label></div>';
			  		$field .= '</div>';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>First Name Title</label>';
				$field .= '<input type="text" class="kcgform-name-label" name="kcgform-fname-label" id="kcgform-fname-label" value="" placeholder="First Name Label">';
			  	$field .= '<label>First Name Placeholder</label>';
			  	$field .= '<input type="text" name="kcgform-fname-placeholder" id="kcgform-fname-placeholder" value="" placeholder="First Name Placeholder">';
				$field .= '<label>Last Name Title</label>';
				$field .= '<input type="text" class="kcgform-name-label" name="kcgform-lname-label" id="kcgform-lname-label" value="" placeholder="Last Name Label">';
			  	$field .= '<label>Last Name Placeholder</label>';
			  	$field .= '<input type="text" name="kcgform-lname-placeholder" id="kcgform-lname-placeholder" value="" placeholder="Last Name Placeholder">';
				$field .= '<label>Full Name Title</label>';
				$field .= '<input type="text" class="kcgform-name-label" name="kcgform-full-name-label" id="kcgform-full-name-label" value="" placeholder="Full Name Label">';
			  	$field .= '<label>Full Name Placeholder</label>';
			  	$field .= '<input type="text" name="kcgform-full-name-placeholder" id="kcgform-full-name-placeholder" value="" placeholder="Full Name Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
			case 'hidden':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = isset($data['field-label']) ? '<div class="kcgform-field-label-area"><label for="kcgform-hidden-'.esc_html($filedID).'">Hidden Field</label></div>' : '';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="text" class="kcgform-field-input" name="kcgform-hidden-'.esc_html($filedID).'" id="kcgform-hidden-'.esc_html($filedID).'" value="" placeholder="">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="" placeholder="Field Placeholder">';
				$field .= '<label>Field ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<p>';
				$field .= '<input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required';
				$field .= '</p>';
				$field .= '</div>';
				break;
	  		case 'text':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-text-'.esc_html($filedID).'">Title</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="text" class="kcgform-field-input" name="kcgform-text-'.esc_html($filedID).'" id="kcgform-text-'.esc_html($filedID).'" value="">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'email':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-email-'.esc_html($filedID).'">Email</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="email" class="kcgform-field-input" name="kcgform-email-'.esc_html($filedID).'" id="kcgform-email-'.esc_html($filedID).'" value="">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>No Duplicate Email</label>';
				$field .= '<div class="kcgform-switch-field-wrapper">';
					$field .= '<label class="kcgform-switch-checkbox" for="kcgform-email-noduplicate-'.esc_html($filedID).'">';
						$field .= '<input type="checkbox" id="kcgform-email-noduplicate-'.esc_html($filedID).'" name="kcgform-email-noduplicate" value="yes">';
						$field .= '<div class="kcgform-switch-field-slider"></div>';
					$field .= '</label>';
				$field .= '</div>';
				$field .= '<label>Validate Domain</label>';
				$field .= '<div class="kcgform-switch-field-wrapper">';
					$field .= '<label class="kcgform-switch-checkbox" for="kcgform-validate-domain-'.esc_html($filedID).'">';
						$field .= '<input type="checkbox" id="kcgform-validate-domain-'.esc_html($filedID).'" name="kcgform-validate-domain" value="yes">';
						$field .= '<div class="kcgform-switch-field-slider"></div>';
					$field .= '</label>';
				$field .= '</div>';
				$field .= '<div class="kcgform-validate-domain-wrapper">';
					$field .= '<label>Exclude Domain</label>';
					$field .= '<textarea name="kcgform-email-exclude-domain" id="kcgform-email-exclude-domain" placeholder="Add domain separated by (,) i.e: gmail.com, hotmail.com"></textarea>';
				$field .= '</div>';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.$filedID.'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'phone':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-phone-'.esc_html($filedID).'">Phone</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="tel" class="kcgform-field-input" name="kcgform-phone-'.esc_html($filedID).'" id="kcgform-phone-'.esc_html($filedID).'" value="">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'url':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-url-'.esc_html($filedID).'">URL</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input type="url" class="kcgform-field-input" name="kcgform-url-'.esc_html($filedID).'" id="kcgform-url-'.esc_html($filedID).'" value="">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'textarea':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-message-'.esc_html($filedID).'">Message</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<textarea class="kcgform-field-input" name="kcgform-message-'.esc_html($filedID).'" id="kcgform-message-'.esc_html($filedID).'"></textarea>';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'dropdown':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-select-'.esc_html($filedID).'">Select</label></div>';
			    $field = '<div class="kcgform-field-area">';
			    $field .= '<select class="kcgform-field-input" name="kcgform-select-'.esc_html($filedID).'" id="kcgform-select-'.esc_html($filedID).'">
					    <option value="Option 1">Option 1</option>
					    <option value="Option 2">Option 2</option>
					    <option value="Option 3">Option 3</option>
					    </select>';
			    $field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<div class="kcgform-another-dropdown-option"><button type="button">Buld Add</button></div>';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<input type="hidden" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'checkbox':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label>Checkbox</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
			    $field .= '<div class="kcgform-checkbox-wrapper"><label for="kcgform-checkbox-1">Checkbox 1</label>
			    		<input class="kcgform-field-input" type="checkbox" id="kcgform-checkbox-1" name="kcgform-checkbox-'.esc_html($filedID).'" value="Checkbox 1"></div>';
			    $field .= '<div class="kcgform-checkbox-wrapper"><label for="kcgform-checkbox-2">Checkbox 2</label>
			    		<input class="kcgform-field-input" type="checkbox" id="kcgform-checkbox-2" name="kcgform-checkbox-'.esc_html($filedID).'" value="Checkbox 2"></div>';
				$field .= '<div class="kcgform-checkbox-wrapper"><label for="kcgform-checkbox-3">Checkbox 3</label>
			    		<input class="kcgform-field-input" type="checkbox" id="kcgform-checkbox-3" name="kcgform-checkbox-'.esc_html($filedID).'" value="Checkbox 3"></div>';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<div class="kcgform-another-checkbox-options"><button type="button">Buld Add</button></div>';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'radiobuttons':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label>Radio</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
			    $field .= '<div class="kcgform-radio-wrapper"><label for="kcgform-radio-1">Radio 1</label>
			    		<input class="kcgform-field-input" type="radio" id="kcgform-radio-1" name="kcgform-radio-'.esc_html($filedID).'" value="Radio 1"></div>';
			    $field .= '<div class="kcgform-radio-wrapper"><label for="kcgform-radio-2">Radio 2</label>
			    		<input class="kcgform-field-input" type="radio" id="kcgform-radio-2" name="kcgform-radio-'.esc_html($filedID).'" value="Radio 2"></div>';
				$field .= '<div class="kcgform-radio-wrapper"><label for="kcgform-radio-3">Radio 3</label>
			    		<input class="kcgform-field-input" type="radio" id="kcgform-radio-3" name="kcgform-radio-'.esc_html($filedID).'" value="Radio 3"></div>';
				$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<div class="kcgform-another-options"><button type="button">Buld Add</button></div>';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'file':
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="text-'.esc_html($filedID).'">File</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input class="kcgform-field-input" type="file" name="kcgform-field-'.esc_html($filedID).'" id="kcgform-field-'.esc_html($filedID).'" value="">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>File Size</label>';
				$field .= '<input type="number" name="kcgform-field-file-size" id="kcgform-field-file-size" value="2" placeholder="Add file upload limit by MB">';
				$field .= '<label>File Type</label>';
				$field .= '<input type="text" name="kcgform-field-file-type" id="kcgform-field-file-type" value="" placeholder="Add file type and separated by (,) coma.">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
			    break;
		  	case 'recaptcha':
				if(isset($captcha_type) && ($captcha_type != 'captcha-3')):
		  		$setLink = admin_url( 'admin.php?page=kcgform-settings');
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';
		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="text-'.esc_html($filedID).'">reCaptha</label></div>';
		  		$field  = '<div class="kcgform-field-area">';
		  		if(empty($sitekey)) {
		  		$field .= '<div class="kcgform-recaptcha-notice">';
			  		$field .= '<p>To use the reCAPTCHA field you must do the following:</p>';
					$field .= '<p>1 - <a target="_blank" href="https://www.google.com/recaptcha/admin">Sign up</a> for an API key pair for your site.</a>';
					$field .= '<p>2 - Enter your reCAPTCHA site and secret keys in the reCAPTCHA Settings section of the <a href="'.esc_url($setLink).'">Settings page</a></p>';
				$field .= '</div>';
		  		} else {
		  			$field .= '<div id="kcgform-g-recaptcha" class="g-recaptcha brochure__form__captcha" data-sitekey="'.$sitekey.'"></div>';
		  		}
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '</div>';
				endif;
			    break;
	  		default:
	  			$fieldTabs = '<div class="kcgform-field-tabs">
		  				<span>Field ID '.esc_html($filedID).'</span>
		  				<span><a class="kcgform-delete-field" href="#"><i class="dashicons dashicons-trash"></i></a></span>
		  			</div>';

		  		$filedLabel = '<div class="kcgform-field-label-area"><label for="kcgform-text-'.esc_html($filedID).'">Title</label></div>';

		  		$field  = '<div class="kcgform-field-area">';
		  		$field .= '<input class="kcgform-field-input" type="text" name="kcgform-text-'.esc_html($filedID).'" id="kcgform-text-'.esc_html($filedID).'" value="">';
		  		$field .= '</div>';
				$field .= '<div class="kcgform-inner-wrapper">';
				$field .= '<label>Field Title</label>';
				$field .= '<input type="text" name="kcgform-field-label" id="kcgform-field-label" value="" placeholder="Field Label">';
				$field .= '<label>Field Placeholder</label>';
				$field .= '<input type="text" name="kcgform-field-placeholder" id="kcgform-field-placeholder" value="" placeholder="Field Placeholder">';
				$field .= '<label>Field Custom ID</label>';
				$field .= '<input type="text" name="kcgform-field-custom-id" id="kcgform-field-custom-id" value="" placeholder="Field Custom ID">';
				$field .= '<label>Field Class</label>';
				$field .= '<input type="text" name="kcgform-field-custom-class" id="kcgform-field-custom-class" value="" placeholder="Field Class">';
				$field .= '<div class="kcgform-layout-wrapper">';
					$field .= '<label>Field Custom Class</label>';
					$field .= '<a class="kcgform-predefine-layout" href="#"><span class="dashicons dashicons-grid-view"></span> Pre-define Class</a>';
					$field .= '<input type="text" name="kcgform-field-class" id="kcgform-field-class" value="" placeholder="Field Custom Class">';
					$field .= '<div class="kcgform-layout-class">';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-first"></span>';
							$field .= '<span class="one-half" data-classes="kcgform-one-half kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-third"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-first"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-second"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-third"></span>';
							$field .= '<span class="one-fourth" data-classes="kcgform-one-fourth kcgform-fourth"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-first"></span>';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-second"></span>';
						$field .= '</div>';
						$field .= '<div class="kcgform-layout-item">';
							$field .= '<span class="two-third" data-classes="kcgform-two-third kcgform-first reverse"></span>';
							$field .= '<span class="one-third" data-classes="kcgform-one-third kcgform-second reverse"></span>';
						$field .= '</div>';
					$field .= '</div>';
				$field .= '</div>';
				$field .= '<p><input type="checkbox" class="kcgform-required-set" name="kcgform-field-required-'.esc_html($filedID).'" id="kcgform-field-required-'.esc_html($filedID).'" value="yes"> Required</p>';
				$field .= '</div>';
		}

		if( isset($captcha_type) && ($captcha_type == 'captcha-3') && ($inputType == 'recaptcha') ):
			$html = '';
		else:
		$html = '<div class="kcgform-field-wrapper" id="kcgform-field-'.esc_html($filedID).'" data-type="'.esc_html($inputType).'" data-id="'.esc_html($filedID).'">';
			$html .= $fieldTabs;
			$html .= $filedLabel;
			$html .= $field;
		$html .= '</div>';
		endif;
		$args = array(
			'html'  => $html,
			'field-id'=> esc_html($filedID)
		);
		wp_send_json($args);
		wp_die();
	}

	// CREATE KCG FORM
	public function kcgform_create_form() {
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$countForm = wp_count_posts('kcgforms');
		$formnumber = ($countForm->publish != null) ? $countForm->publish + 1 : 1;
		$formdata = isset($_REQUEST['form-data']) ? $_REQUEST['form-data'] : '';
		$formName = isset($formdata['name']) ? esc_html($formdata['name']) : 'kcgform '.$formnumber;
		$settings = array(
            'submit-button-text' 		=> 'Submit',
            'submit-button-class' 		=> '',
            'submit-processing-text' 	=> 'Sending...',
            'form-class' 				=> '',
		);
		$notifications = array(
			array(
				'noditication-title'  => 'Admin Notification',
				'send-email-type'	  => 'email',
				'send-email' 		  => '[admin_email]', 
				'send-field-email' 	  => '', 
				'email-subject' 	  => 'New email from [form_title]', 
				'from-name' 		  => '', 
				'from-email' 		  => '[admin_email]', 
				'email-reply' 		  => '', 
				'email-message' 	  => '[all_fields]', 
				'notification-enable' => 'yes',
			),
			array(
				'noditication-title'  => 'Client Notification',
				'send-email-type'	  => 'field',
				'send-email' 		  => '', 
				'send-field-email' 	  => '', 
				'email-subject' 	  => '', 
				'from-name' 	 	  => '', 
				'from-email' 		  => '', 
				'email-reply' 		  => '', 
				'email-message' 	  => '', 
				'notification-enable' => '',
			),
		);
		$confirmation = array(
            'confirmation-type' 	=> 'message',
            'confirmation-value' 	=> 'Your message send successfully.',
		);
		$formdata['settings'] = $settings;
		$formdata['notifications'] = $notifications;
		$formdata['confirmations'] = $confirmation;
		$datpacket = json_encode($formdata);
		$post_data = array(
		    'post_title' 	=> wp_strip_all_tags($formName),
		    'post_content' 	=> $datpacket,
		    'post_status'   => 'publish',
		    'post_type' 	=> 'kcgforms',
		);
		$formID = wp_insert_post( $post_data );
		if(!is_wp_error($formID)){
			$redirect = add_query_arg(
							array(
								'view'    => 'fields',
								'form_id' => $formID,
							),
							admin_url( 'admin.php?page=kcgform-edit' )
						);
			$args = array(
				'status'	=> true,
				'form-id'  	=> esc_html($formID),
				'redirect'	=> $redirect,
			);
		}else{
			$args = array(
				'status'	=> false,
				'message'  	=> esc_html($formID->get_error_message()),
			);
		}
		wp_send_json($args);
		wp_die();
	}


	// KCG get IP client IP Address
	public function kcgform_get_visitor_ip_address() {
	  	if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
		    //check ip from share internet
		    $ip = $_SERVER['HTTP_CLIENT_IP'];
	  	} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
		  //to check ip is pass from proxy
		    $ip = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : '';
	  	} else {
		    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
	  	}
	  	return apply_filters( 'wpb_get_ip', $ip );
	}

	// KCG form get field name by id and form id
	protected function kcgform_get_field_name_by_fieldid_formid($fieldID, $formid){
		$args = array(
			'post__in'		=> array($formid),
			'post_type'		=> 'kcgforms',
			'post_status'	=> array('publish', 'draft'),
		);
		$formfields = $this->kcgform_get_custom_post_lists($args);
		$formfields = json_decode($formfields[0]->post_content, true);
		$fieldsData = $formfields['form-fields'];
		if( $fieldID != 'attachments' ) {
			$arrayKey = !empty($fieldsData) ? array_search($fieldID, array_column($fieldsData, 'field-id')) : '';
			if( isset($arrayKey) ){
				if( !empty($fieldsData[$arrayKey]['field-label']) ){
					return $fieldsData[$arrayKey]['field-label'];
				} else if( !empty($fieldsData[$arrayKey]['field-placeholder']) ) {
					return $fieldsData[$arrayKey]['field-placeholder'];
				} else {
					return isset($fieldsData[$arrayKey]['field-type']) ? $fieldsData[$arrayKey]['field-type'] : '';
				}
			} else {
				return '';
			}
		} else {
			return '';
		}
	}

	// KCG form get field type by id and form id
	protected function kcgform_get_field_type_by_fieldid_formid($fieldID, $formid){
		$args = array(
			'post__in'		=> array($formid),
			'post_type'		=> 'kcgforms',
			'post_status'	=> array('publish', 'draft'),
		);
		$formfields = $this->kcgform_get_custom_post_lists($args);
		$formfields = isset($formfields[0]) && !empty($formfields[0]) ? json_decode($formfields[0]->post_content, true) : '';
		$fieldsData = !empty($formfields) ? $formfields['form-fields'] : '';
		if( $fieldID != 'attachments' ) {
			$arrayKey = !empty($fieldsData) ? array_search($fieldID, array_column($fieldsData, 'field-id')) : '';
			if( isset($arrayKey) && isset($fieldsData[$arrayKey]['field-type']) ){
				return $fieldsData[$arrayKey]['field-type'];
			} else {
				return '';
			}
		} else {
			return '';
		}
	}


	// KCG All Entries function
	public function kcgform_all_entries_function_init(){
        global $wpdb;
        $table_name = $wpdb->prefix . 'kcgform_entries';
        // In our file that handles the request, verify the nonce.
        $nonce = isset($_REQUEST['_wpnonce']) ? esc_attr($_REQUEST['_wpnonce']) : '';

        if (wp_verify_nonce(sanitize_key($nonce), 'kcgform_entry_trash_nonce')) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
        	$entryID = isset($_REQUEST['entry_id']) ? sanitize_text_field($_REQUEST['entry_id']) : '';
        	$status = isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '';
        	$action = $_REQUEST['action'];
        	$this->kcgform_entry_trash($formid, $entryID, $action);
	    	if($status == 'trash') {
	        	wp_redirect(admin_url('admin.php?page=kcgform-all-entries&status=trash'));
	    	} else {
	        	wp_redirect(admin_url('admin.php?page=kcgform-all-entries'));
	    	}
	        exit();
        }
        if (wp_verify_nonce(sanitize_key($nonce), 'kcgform_entry_publish_nonce')) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
        	$entryID = isset($_REQUEST['entry_id']) ? sanitize_text_field($_REQUEST['entry_id']) : '';
        	$status = isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '';
        	$action = $_REQUEST['action'];
        	$this->kcgform_entry_trash($formid, $entryID, $action);
	    	if($status == 'trash') {
	        	wp_redirect(admin_url('admin.php?page=kcgform-all-entries&status=trash'));
	    	} else {
	        	wp_redirect(admin_url('admin.php?page=kcgform-all-entries'));
	    	}
	        exit();
        }
        if (wp_verify_nonce(sanitize_key($nonce), 'kcgform_entry_delete_nonce')) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
        	$entryID = $_REQUEST['entry_id'];
			$status = isset($_REQUEST['status']) ?  esc_html($_REQUEST['status']) : 'list';
        	// $publish = $_REQUEST['action'];
        	$this->kcgform_entry_delete($formid, $entryID);
	        if($status == 'trash') {
	        	wp_redirect(admin_url('admin.php?page=kcgform-all-entries&status=trash'));
	        } else {
	        	wp_redirect(admin_url('admin.php?page=kcgform-all-entries'));
	        }
	        exit();
        }

		if(isset($_REQUEST['action']) && ($_REQUEST['action'] == 'publish') && check_admin_referer( 'kcgform_update_entries', 'kcgform_update_entries' )) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
			$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
            $entries = isset($_REQUEST['post']) ? $_REQUEST['post'] : '';
			$ref = isset($_REQUEST['_wp_http_referer']) ? $_REQUEST['_wp_http_referer'] : '';
            if(!empty($entries)) {
                foreach ( $entries as $entry_id ) {
        			$this->kcgform_entry_trash($formid, $entry_id, $action);
                }
            }
        	wp_redirect($ref);
	        exit();
		}

		if(isset($_REQUEST['action']) && ($_REQUEST['action'] == 'trash') && check_admin_referer( 'kcgform_update_entries', 'kcgform_update_entries' )) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
			$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
            $entries = isset($_REQUEST['post']) ? $_REQUEST['post'] : '';
			$ref = isset($_REQUEST['_wp_http_referer']) ? $_REQUEST['_wp_http_referer'] : '';
            if(!empty($entries)) {
                foreach ( $entries as $entry_id ) {
        			$this->kcgform_entry_trash($formid, $entry_id, $action);
                }
            }
        	wp_redirect($ref);
	        exit();
		}
		if(isset($_REQUEST['action']) && ($_REQUEST['action'] == 'delete') && check_admin_referer( 'kcgform_update_entries', 'kcgform_update_entries' )) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
            $entries = isset($_REQUEST['post']) ? $_REQUEST['post'] : '';
			$ref = isset($_REQUEST['_wp_http_referer']) ? $_REQUEST['_wp_http_referer'] : '';
            if(!empty($entries)) {
                foreach ( $entries as $entry_id ) {
        			$this->kcgform_entry_delete($formid, $entry_id);
                }
            }
        	wp_redirect($ref);
	        exit();
		}
		
		$status = isset($_REQUEST['status']) ?  esc_html($_REQUEST['status']) : 'publish';
		$view = isset($_REQUEST['view']) ?  esc_html($_REQUEST['view']) : '';
        $query = "SELECT * FROM $table_name";
        $query .= " where status = '$status'";
        $items_per_page = 10;
        $page = isset( $_REQUEST['cpage'] ) ? abs( (int) $_REQUEST['cpage'] ) : 1;
        $offset = ( $page * $items_per_page ) - $items_per_page;
        $result = $wpdb->get_results("$query ORDER BY created_time DESC LIMIT $offset, $items_per_page");
        $entryAction = wp_verify_nonce(sanitize_key($nonce), 'kcgform_entry_view_nonce');
	?>
	<div class="kcgform-entries-list-wrapper">
		<?php 
		if($entryAction): 
        	$entry_id = isset($_REQUEST['entry_id']) ?  esc_html($_REQUEST['entry_id']) : '';
        	$entryData = $wpdb->get_results("SELECT * FROM $table_name where id = $entry_id");
	        $trashlink = sprintf(
	            '<a href="%s" title="%s">%s</a>',
	            esc_url(
	                wp_nonce_url(
	                    add_query_arg(
	                        array(
	                            'action'  => 'trash',
	                            'entry_id' => esc_html($entry_id),
	                        ),
	                        admin_url( 'admin.php?page=kcgform-all-entries' )
	                    ),
	                    'kcgform_entry_trash_nonce'
	                )
	            ),
	            esc_attr__( 'Trash this entry', 'kcgform' ),
	            esc_html__( 'Move to Trash', 'kcgform' )
	        );
        	?>
        	<div class="kcgform-entry-view-wrapper">
        		<div class="kcgform-entry-view-fields">
        			<table cellspacing="0" cellpadding="10" class="kcgform-entry-view entry-detail-view">
						<thead>
							<tr>
								<th align="left" width="200">Entry #  <?php echo esc_html($_REQUEST['entry_id']); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<?php 
							if(!empty($entryData)):
								$fieldData = json_decode($entryData[0]->form_fields, true);
								foreach($fieldData as $fieldKey => $fieldValue){
									if( ($fieldKey != 'attachments') && ($fieldKey != 'page-id') ):
										$fieldName = esc_html($this->kcgform_get_field_name_by_fieldid_formid($fieldKey, $entryData[0]->form_id));
							?>
	                            <tr>
	                                <td class="entry-view-field-name" width="200"><?php echo esc_html(wp_unslash($fieldName)); ?></td>
	                                <td class="entry-view-field-value"><?php echo is_array($fieldValue) ?  implode(', ', $fieldValue) : esc_html($fieldValue); ?></td>
	                            </tr>	
                            	<?php 
                            		else:
                            			if( is_array($fieldValue) && !empty($fieldValue)){
                            				foreach($fieldValue as $attKey => $attach){
												$fieldName = esc_html($this->kcgform_get_field_name_by_fieldid_formid($attach['field-id'], $entryData[0]->form_id));
												$attName = explode('/', $attach['url']);
								?>
		                            <tr>
		                                <td class="entry-view-field-name" width="200"><?php echo esc_html(wp_unslash($fieldName)); ?></td>
		                                <td class="entry-view-field-value"><a href="<?php echo esc_url($attach['url']); ?>" target="_blank"><?php echo esc_html(end($attName)); ?></a></td>
		                            </tr>	
	                            <?php 
	                            			}
	                            		}
                        			endif;
                        			if($fieldKey == 'page-id') {
									?>
			                            <tr>
			                                <td class="entry-view-field-name">Source</td>
			                                <td class="entry-view-field-value"><a href="<?php echo esc_url(get_the_permalink($fieldValue)); ?>" target="_blank"><?php echo esc_html(get_the_title($fieldValue)); ?></a></td>
			                            </tr>	
		                            <?php 
                        			}
                        		}
                        	endif;
                            ?>		
                        </tbody>
					</table>
        		</div>
        		<div class="kcgform-view-sidebar-area">
        			<div id="side-sortables" class="meta-box-sortables ui-sortable">
	        			<div class="postbox">
		        			<div class="postbox-header">
		        				<h2 class="hndle">Entry</h2>
							</div>
							<div class="inside">
								<div id="submitcomment" class="submitbox">
									<div id="minor-publishing">
										<?php 
										if(!empty($entryData)){
											$system_info = json_decode($entryData[0]->visitor_ip, true);
										?>
										<div class="kcgform-system-item">
											<label><strong>Entry Id</strong></label>
											<label><?php echo esc_html($entryData[0]->id); ?></label>
										</div>
										<div class="kcgform-system-item">
											<label><strong>Submitted</strong></label>
											<label><?php echo esc_html(date( 'F j, Y g:i a', strtotime($entryData[0]->created_time) )); ?></label>
										</div>
										<div class="kcgform-system-item">
											<label><strong>Source</strong></label>
											<label><a href="<?php echo isset($system_info['source']) ? esc_url($system_info['source']) : ''; ?>"><?php echo isset($system_info['source']) ? esc_url($system_info['source']) : ''; ?></a></label>
										</div>
										<div class="kcgform-system-item">
											<label><strong>System</strong></label>
											<label><?php echo isset($system_info['browser']) || isset($system_info['system']) ? esc_html($system_info['browser'].', '.$system_info['system']) : ''; ?></label>
										</div>
										<div class="kcgform-system-item">
											<label><strong>IP</strong></label>
											<label><?php echo isset($system_info['id_address']) ? esc_html($system_info['id_address']) : ''; ?></label>
										</div>
										<?php
										}
										?>
									</div>
								</div>
							</div>
							<div id="major-publishing-actions">
								<div id="delete-action">
									<?php echo $trashlink; ?>
								</div>
								<div id="publishing-action">
									<!-- <button class="button button-large" type="submit">Edit</button>			 -->
								</div>
								<div class="clear"></div>
							</div>
	        			</div>
        			</div>
        		</div>
        	</div>
        <?php 
		else: 
			$entry_data = !empty($result) ? $result[0] : '';
			$formcount = $this->kcgform_get_entry_count($form_id = '');
    	?>
			<div class="kcgform-heading-wrapper">
				<h2>All Entries</h2>
			</div>
			<div class="kcgform-entries-list">
				<ul class="subsubsub">
					<li class="all">
						<a href="<?php echo esc_url(admin_url( 'admin.php?page=kcgform-all-entries')); ?>">All <span class="count">(<?php echo esc_html($formcount['total']); ?>)</span></a> |
					</li>
					<li class="trash">
						<?php 
						echo sprintf(
							'<a href="%s" title="%s">%s <span class="count">('.esc_html($formcount['trash']).')</span></a>',
							esc_url(
								add_query_arg(
									array(
										'status'    => 'trash',
									),
									admin_url( 'admin.php?page=kcgform-all-entries' )
								)
							),
							esc_attr__( 'Trash', 'kcgform' ),
							esc_html( 'Trash' )
						);
						?>
					</li>
				</ul>
				<?php 
				$viewTable_column = array(
					'<th id="cb" class="manage-column column-primary column-cb check-column" width="50"><input id="cb-select-all-1" type="checkbox" /></th>',
					'<th scope="col" class="manage-column" width="100">Form Name</th>',
				);
				$viewTabble_data = array();
				if(!empty($result)):
					if(isset($_REQUEST['status']) && ($_REQUEST['status'] == 'trash')) {
						$admin_url = admin_url( 'admin.php?page=kcgform-all-entries&status=trash' );
					} else {
						$admin_url = admin_url( 'admin.php?page=kcgform-all-entries' );
					}
		
					$cpage = isset($_REQUEST['cpage']) ? esc_html($_REQUEST['cpage']) : 1;
					$count = ($cpage == 1) ? esc_html(1) : esc_html( (($cpage - 1) * $items_per_page) + 1 );

					// Insert View Table Column Name in array
					$form_data = $result[0];
					$_formid = $form_data->form_id;
					$_formfields = $form_data->form_fields;
					$_encodeData = json_decode($_formfields, true);
					$count_column = 1;
					if(!empty($_encodeData)) {
						if(!array_key_exists('page-id', $_encodeData)) {
							$_encodeData['page-id'] = '';
						}
						foreach($_encodeData as $key => $data){
							$_field_type = esc_html($this->kcgform_get_field_type_by_fieldid_formid($key, $_formid));
							$fieldName = esc_html($this->kcgform_get_field_name_by_fieldid_formid($key, $_formid));
							
							if( ($key != 'page-id') && ($_field_type == 'text' || $_field_type == 'kcgform-name') && ($count_column == 1) ) {
								$viewTable_column[] = '<th scope="col" class="manage-column"><span>'.esc_html(wp_unslash($fieldName)).'</span></th>';
								$count_column++;
							}
							if( ($key != 'page-id') && ($_field_type == 'email') && ($count_column <= 2) ) {
								$viewTable_column[] = '<th scope="col" class="manage-column"><span>'.esc_html(wp_unslash($fieldName)).'</span></th>';
								$count_column++;
							}
							if($key == 'page-id') {
								$viewTable_column[] = '<th scope="col" class="manage-column"><span>Source</span></th>';
							}
						}
					}
					$viewTable_column[] = '<th scope="col" class="manage-column" width="150"><span>Created</span></th>';

					// Insert View Table data in array
					$id_count = 0;
					for($i = 0; $i < count($result); $i++) {
						$viewTabble_data[] = '<tr>';
						$viewTabble_data[] = '<td class="column-form_sl check-column" scope="row" data-colname="sl" width="50" align="center">'.sprintf('<input id="cb-select-'.absint($result[$i]->id).'" type="checkbox" name="post[]" value="%d" />', absint($result[$i]->id)).'</td>';
						$viewTabble_data[] = '<td class="column-form_id" data-colname="ID" width="100">'.esc_html(get_the_title($result[$i]->form_id)).'</td>';
		                $viewLink = sprintf(
		                    '<a href="%s" title="%s">%s</a>',
		                    esc_url(
		                        wp_nonce_url(
		                            add_query_arg(
		                                array(
		                                    'view'  	=> 'entry',
		                                    'form_id'	=> esc_html($result[$i]->form_id),
		                                    'entry_id' 	=> esc_html($result[$i]->id),
		                                ),
		                                $admin_url
		                            ),
		                            'kcgform_entry_view_nonce'
		                        )
		                    ),
		                    esc_attr__( 'View entry', 'kcgform' ),
		                    esc_html__( 'View', 'kcgform' )
		                );
		                if($result[$i]->status == 'publish') {
			                $action_status = sprintf(
			                    '<a href="%s" title="%s">%s</a>',
			                    esc_url(
			                        wp_nonce_url(
			                            add_query_arg(
			                                array(
			                                    'action'  => 'trash',
			                                    'entry_id' => esc_html($result[$i]->id),
			                                    'form_id' => esc_html($result[$i]->form_id),
			                                ),
			                                $admin_url
			                            ),
			                            'kcgform_entry_trash_nonce'
			                        )
			                    ),
			                    esc_attr__( 'Trash this entry', 'kcgform' ),
			                    esc_html__( 'Trash', 'kcgform' )
			                );
		                } else {
			                $action_status = sprintf(
			                    '<a href="%s" title="%s">%s</a>',
			                    esc_url(
			                        wp_nonce_url(
			                            add_query_arg(
			                                array(
			                                    'action'  => 'publish',
			                                    'entry_id' => esc_html($result[$i]->id),
			                                    'form_id' => esc_html($result[$i]->form_id),
			                                ),
			                                $admin_url
			                            ),
			                            'kcgform_entry_publish_nonce'
			                        )
			                    ),
			                    esc_attr__( 'Publish this entry', 'kcgform' ),
			                    esc_html__( 'Publish', 'kcgform' )
			                );
		                }
						if($status == 'trash') {
							$delStatus = $status;
						} else {
							$delStatus = $view;
						}
		                $deleteLink = sprintf(
		                    '<a href="%s" title="%s">%s</a>',
		                    esc_url(
		                        wp_nonce_url(
		                            add_query_arg(
		                                array(
		                                    'action'  => 'delete',
		                                    'form_id' => esc_html($result[$i]->form_id),
		                                    'entry_id' => esc_html($result[$i]->id),
		                                    'status'	=> $delStatus,
		                                ),
		                                $admin_url
		                            ),
		                            'kcgform_entry_delete_nonce'
		                        )
		                    ),
		                    esc_attr__( 'Delete this entry', 'kcgform' ),
		                    esc_html__( 'Permanent Delete', 'kcgform' )
		                );
						$checked = ($result[$i]->status == 'publish') ? esc_html('checked') : '';
						$editLink = esc_url(
		                        wp_nonce_url(
		                            add_query_arg(
		                                array(
		                                    'view'  => 'entry',
		                                    'entry_id' => esc_html($result[$i]->id),
		                                ),
		                                $admin_url
		                            ),
		                            'kcgform_entry_view_nonce'
		                        )
		                    );

						$_entry_data = $result[$i]->form_fields;

						$_entry_data_array = json_decode($_entry_data, true);
						$data_count = 1;
						if(!array_key_exists('page-id', $_entry_data_array)) {
							$_entry_data_array['page-id'] = '';
						}
						foreach($_entry_data_array as $entry_key => $entry_data){
							$_entry_field_type = esc_html($this->kcgform_get_field_type_by_fieldid_formid($entry_key, $result[$i]->form_id));

							if( ($entry_key != 'page-id') && ($_entry_field_type == 'email' || $_entry_field_type == 'text' || $_entry_field_type == 'kcgform-name') && ($data_count == 1) ) {
								if($_entry_field_type == 'kcgform-name') {
									$entry_data = is_array($entry_data) && !empty($entry_data['fname']) ? esc_html($entry_data['fname']) : esc_html($entry_data['lname']);
								}
								$viewTabble_data[] = '<td class="form_name column-form_name" data-colname="Name">
										<p><strong>'.esc_html($entry_data).'</strong></p>
										<div class="row-actions">
											<span class="view">'.$viewLink.' | </span>
											<span class="publish">'.$action_status.' | </span>
											<span class="delete">'.$deleteLink.'</span>
										</div>
									</td>';
								$data_count++;
							}
							if( ($entry_key != 'page-id') && ($_entry_field_type == 'email') && ($data_count <= 2) ) {
								$viewTabble_data[] = '<td class="form_field_value">'.esc_html($entry_data).'</td>';
								$data_count++;
							}

							if($entry_key == 'page-id') {
								$system_data = json_decode($result[$i]->visitor_ip, true);
								$source_link = isset($system_data['source']) ? esc_url($system_data['source']) : '';
								$viewTabble_data[] = '<td class="form_field_value"><a href="'.esc_url($source_link).'" target="_blank">'.esc_url($source_link).'</a></td>';
							}
						}
						$viewTabble_data[] = '<td class="column-created" data-colname="Created" width="150">'.esc_html(date( 'F j, Y g:i a', strtotime($result[$i]->created_time) )).'</td>';
						$viewTabble_data[] = '</tr>';
						$count++;
					}
				else:
					$viewTable_column[] = '<th scope="col" class="manage-column">Name</th>';
					$viewTable_column[] = '<th scope="col" class="manage-column">Email</th>';
					$viewTable_column[] = '<th scope="col" class="manage-column" width="150"><span>Created</span></th>';
				endif;
				?>
				<form id="kcgform-entries-overview-table" method="post">
					<?php 
						wp_nonce_field( 'kcgform_update_entries', 'kcgform_update_entries' );
						// wp_referer_field(); 
					?>
					<div class="tablenav top">
						<div class="alignleft actions bulkactions">
							<label for="bulk-action-selector-top" class="screen-reader-text">Select bulk action</label>
							<select name="action" id="bulk-action-selector-top">
								<option value="">Bulk actions</option>
								<?php if($status == 'trash'): ?>
								<option value="publish">Publish</option>
								<?php else: ?>
								<option value="trash">Move to trash</option>
								<?php endif; ?>
								<option value="delete">Permanently Delete Entries</option>
							</select>
							<input type="submit" id="doaction" class="button action" value="Apply">
						</div>
						<div class="tablenav-pages one-page">
							<span class="displaying-num"><?php echo esc_html($formcount['total']); ?> items</span>
						</div>
					</div>
					<table class="wp-list-table widefat fixed striped table-view-list kcgforms">
						<thead>
							<tr><?php echo implode('', $viewTable_column); ?></tr>
						</thead>
						<tbody id="the-list"><?php echo implode('', $viewTabble_data); ?></tbody>
						<tfoot>
							<tr><?php echo implode('', $viewTable_column); ?></tr>
						</tfoot>
					</table>
					<?php 
					if( ($formcount['total'] > $items_per_page) && ($status != 'trash') ) {
						echo '<div class="kcgform-entries-pagination-wrapper">';
							echo paginate_links(array(
							    'base' => add_query_arg('cpage', '%#%'),
							    'format' => '',
							    'prev_text' => __('&laquo;'),
							    'next_text' => __('&raquo;'),
							    'total' => ceil(esc_html($formcount['total']) / esc_html($items_per_page)),
							    'current' => $page
							));
						echo '</div>';
					} else {
						if($formcount['trash'] > $items_per_page){
							echo '<div class="kcgform-entries-pagination-wrapper">';
								echo paginate_links(array(
								    'base' => add_query_arg('cpage', '%#%'),
								    'format' => '',
								    'prev_text' => __('&laquo;'),
								    'next_text' => __('&raquo;'),
								    'total' => ceil(esc_html($formcount['trash']) / esc_html($items_per_page)),
								    'current' => $page
								));
							echo '</div>';
						}
					}
					?>
				</form>
			</div>
		<?php endif; ?>
	</div>
	<?php
	}


	// KCG Entries function
	public function kcgform_entries_function_init(){
        global $wpdb;
        $table_name = $wpdb->prefix . 'kcgform_entries';
        // In our file that handles the request, verify the nonce.
        $nonce = isset($_REQUEST['_wpnonce']) ? esc_attr($_REQUEST['_wpnonce']) : '';

        if (wp_verify_nonce(sanitize_key($nonce), 'kcgform_entry_trash_nonce')) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
        	$entryID = isset($_REQUEST['entry_id']) ? sanitize_text_field($_REQUEST['entry_id']) : '';
        	$status = isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '';
        	$action = $_REQUEST['action'];
        	$this->kcgform_entry_trash($formid, $entryID, $action);
	    	if($status == 'trash') {
	        	wp_redirect(admin_url('admin.php?page=kcgform-entries&status=trash&form_id='.esc_html($formid)));
	    	} else {
	        	wp_redirect(admin_url('admin.php?page=kcgform-entries&view=list&form_id='.esc_html($formid)));
	    	}
	        exit();
        }
        if (wp_verify_nonce(sanitize_key($nonce), 'kcgform_entry_publish_nonce')) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
        	$entryID = isset($_REQUEST['entry_id']) ? sanitize_text_field($_REQUEST['entry_id']) : '';
        	$status = isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : '';
        	$action = $_REQUEST['action'];
        	$this->kcgform_entry_trash($formid, $entryID, $action);
	    	if($status == 'trash') {
	        	wp_redirect(admin_url('admin.php?page=kcgform-entries&status=trash&form_id='.esc_html($formid)));
	    	} else {
	        	wp_redirect(admin_url('admin.php?page=kcgform-entries&view=list&form_id='.esc_html($formid)));
	    	}
	        exit();
        }
        if (wp_verify_nonce(sanitize_key($nonce), 'kcgform_entry_delete_nonce')) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
        	$entryID = $_REQUEST['entry_id'];
			$status = isset($_REQUEST['status']) ?  esc_html($_REQUEST['status']) : '';
        	// $publish = $_REQUEST['action'];
        	$this->kcgform_entry_delete($formid, $entryID);
	        if($status == 'trash') {
	        	wp_redirect(admin_url('admin.php?page=kcgform-entries&status='.esc_html($status).'&form_id='.esc_html($formid)));
	        } else {
	        	wp_redirect(admin_url('admin.php?page=kcgform-entries&view=list&form_id='.esc_html($formid)));
	        }
	        exit();
        }

		if(isset($_REQUEST['action']) && ($_REQUEST['action'] == 'publish') && check_admin_referer( 'kcgform_update_entries', 'kcgform_update_entries' )) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
			$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
            $entries = isset($_REQUEST['post']) ? $_REQUEST['post'] : '';
			$ref = isset($_REQUEST['_wp_http_referer']) ? $_REQUEST['_wp_http_referer'] : '';
            if(!empty($entries)) {
                foreach ( $entries as $entry_id ) {
        			$this->kcgform_entry_trash($formid, $entry_id, $action);
                }
            }
        	wp_redirect($ref);
	        exit();
		}
		if(isset($_REQUEST['action']) && ($_REQUEST['action'] == 'trash') && check_admin_referer( 'kcgform_update_entries', 'kcgform_update_entries' )) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
			$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
            $entries = isset($_REQUEST['post']) ? $_REQUEST['post'] : '';
			$ref = isset($_REQUEST['_wp_http_referer']) ? $_REQUEST['_wp_http_referer'] : '';
            if(!empty($entries)) {
                foreach ( $entries as $entry_id ) {
        			$this->kcgform_entry_trash($formid, $entry_id, $action);
                }
            }
        	wp_redirect($ref);
	        exit();
		}
		if(isset($_REQUEST['action']) && ($_REQUEST['action'] == 'delete') && check_admin_referer( 'kcgform_update_entries', 'kcgform_update_entries' )) {
        	$formid = isset($_REQUEST['form_id']) ? sanitize_text_field($_REQUEST['form_id']) : '';
            $entries = isset($_REQUEST['post']) ? $_REQUEST['post'] : '';
			$ref = isset($_REQUEST['_wp_http_referer']) ? $_REQUEST['_wp_http_referer'] : '';
            if(!empty($entries)) {
                foreach ( $entries as $entry_id ) {
        			$this->kcgform_entry_delete($formid, $entry_id);
                }
            }
        	wp_redirect($ref);
	        exit();
		}
		$status = isset($_REQUEST['status']) ?  esc_html($_REQUEST['status']) : 'publish';
		$view = isset($_REQUEST['view']) ?  esc_html($_REQUEST['view']) : '';
		$formID = isset($_REQUEST['form_id']) ?  esc_html($_REQUEST['form_id']) : '';
		$formcount = $this->kcgform_get_entry_count($formID);
        $query = "SELECT * FROM $table_name";
        $query .= " where status = '$status'";
        if( !empty($formID) ) {
        	$query .= " and form_id = '$formID'";
        }
        $items_per_page = 10;
        $page = isset( $_REQUEST['cpage'] ) ? abs( (int) $_REQUEST['cpage'] ) : 1;
        $offset = ( $page * $items_per_page ) - $items_per_page;
        $result = $wpdb->get_results("$query ORDER BY created_time DESC LIMIT $offset, $items_per_page");
		$forms = array(
	        'post_type'    		=> 'kcgforms',
	        'post_status'  		=> 'publish',
	        'posts_per_page'	=> -1,
	    );
        $formLists = $this->kcgform_get_custom_post_lists($forms);
        $entryAction = wp_verify_nonce(sanitize_key($nonce), 'kcgform_entry_view_nonce');
	?>
	<div class="kcgform-entries-list-wrapper">
		<?php if(empty($formID)): ?>
		<div class="kcgform-popup-form-lists">
			<div class="kcgform-heading-wrapper">
				<h2>Select Form</h2>
				<select name="kcgform-form-entry">
					<option value="">Select Form</option>
					<?php 
					if(!empty($formLists)) {
						foreach($formLists as $form) {
				            // Entries.
				            $entryLink = esc_url(
				                    add_query_arg(
				                        array(
				                            'view'    => 'list',
				                            'form_id' => $form->ID,
				                        ),
				                        admin_url( 'admin.php?page=kcgform-entries' )
				                    )
				                );
							$selected = !empty($formID) && ($formID == $form->ID) ? 'selected' : '';
							echo '<option value="'.esc_url($entryLink).'" '.esc_html($selected).'>'.esc_html(get_the_title($form->ID)).'</option>';
						}
					}
					?>
				</select>
			</div>
        	<div class="kcgform-entries-list">
        		<table class="wp-list-table widefat fixed striped table-view-list kcgforms">
					<thead>
						<tr>
							<th scope="col" class="manage-column column-primary" width="50"><input type="checkbox" /></th>
							<th scope="col" class="manage-column" width="100">ID</th>
							<th scope="col" class="manage-column"><span>Name</span></th>
							<th scope="col" class="manage-column"><span>Email</span></th>
							<th scope="col" class="manage-column" width="150"><span>Created</span></th>	
						</tr>
					</thead>
					<tbody id="the-list"></tbody>
					<tfoot>
						<tr>
							<th scope="col" class="manage-column column-primary" width="50"><input type="checkbox" /></th>
							<th scope="col" class="manage-column" width="100">ID</th>
							<th scope="col" class="manage-column"><span>Name</span></th>
							<th scope="col" class="manage-column"><span>Email</span></th>
							<th scope="col" class="manage-column" width="150"><span>Created</span></th>	
						</tr>
					</tfoot>
				</table>
        	</div>
		</div>
		<?php endif; ?>
		<?php 
		if($entryAction): 
        	$entry_id = isset($_REQUEST['entry_id']) ?  esc_html($_REQUEST['entry_id']) : '';
        	$form_id = isset($_REQUEST['form_id']) ?  esc_html($_REQUEST['form_id']) : '';
        	$entryData = $wpdb->get_results("SELECT * FROM $table_name where id = $entry_id AND form_id = $form_id");
	        $trashlink = sprintf(
	            '<a href="%s" title="%s">%s</a>',
	            esc_url(
	                wp_nonce_url(
	                    add_query_arg(
	                        array(
	                            'action'  => 'trash',
	                            'entry_id' => esc_html($entry_id),
	                            'form_id'  => esc_html($form_id),
	                        ),
	                        admin_url( 'admin.php?page=kcgform-entries' )
	                    ),
	                    'kcgform_entry_trash_nonce'
	                )
	            ),
	            esc_attr__( 'Trash this entry', 'kcgform' ),
	            esc_html__( 'Move to Trash', 'kcgform' )
	        );
        	?>
        	<div class="kcgform-entry-view-wrapper">
        		<div class="kcgform-entry-view-fields">
        			<table cellspacing="0" cellpadding="10" class="kcgform-entry-view entry-detail-view">
						<thead>
							<tr>
								<th align="left" width="200"><?php echo esc_html(get_the_title($_REQUEST['form_id'])); ?> : Entry #  <?php echo esc_html($_REQUEST['entry_id']); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<?php 
							if(!empty($entryData)):
								$fieldData = json_decode($entryData[0]->form_fields, true);
								foreach($fieldData as $fieldKey => $fieldValue){
									if( ($fieldKey != 'attachments') && ($fieldKey != 'page-id') ):
										$fieldName = esc_html($this->kcgform_get_field_name_by_fieldid_formid($fieldKey, $form_id));
							?>
	                            <tr>
	                                <td class="entry-view-field-name" width="200"><?php echo esc_html($fieldName); ?></td>
	                                <td class="entry-view-field-value"><?php echo is_array($fieldValue) ?  implode(', ', $fieldValue) : esc_html($fieldValue); ?></td>
	                            </tr>	
                            	<?php 
                            		else:
                            			if( is_array($fieldValue) && !empty($fieldValue)){
                            				foreach($fieldValue as $attKey => $attach){
												$fieldName = esc_html($this->kcgform_get_field_name_by_fieldid_formid($attach['field-id'], $form_id));
												$attName = explode('/', $attach['url']);
								?>
		                            <tr>
		                                <td class="entry-view-field-name" width="200"><?php echo esc_html($fieldName); ?></td>
		                                <td class="entry-view-field-value"><a href="<?php echo esc_url($attach['url']); ?>" target="_blank"><?php echo esc_html(end($attName)); ?></a></td>
		                            </tr>	
	                            <?php 
	                            			}
	                            		}
                        			endif;
                        			if($fieldKey == 'page-id') {
									?>
			                            <tr>
			                                <td class="entry-view-field-name">Source</td>
			                                <td class="entry-view-field-value"><a href="<?php echo esc_url(get_the_permalink($fieldValue)); ?>" target="_blank"><?php echo esc_html(get_the_title($fieldValue)); ?></a></td>
			                            </tr>	
		                            <?php 
                        			}
                        		}
                        	endif;
                            ?>		
                        </tbody>
					</table>
        		</div>
        		<div class="kcgform-view-sidebar-area">
        			<div id="side-sortables" class="meta-box-sortables ui-sortable">
	        			<div class="postbox">
		        			<div class="postbox-header">
		        				<h2 class="hndle">Entry</h2>
							</div>
							<div class="inside">
								<div id="submitcomment" class="submitbox">
									<div id="minor-publishing">
										<?php 
										if(!empty($entryData)){
											$system_info = json_decode($entryData[0]->visitor_ip, true);
										?>
										<div class="kcgform-system-item">
											<label><strong>Entry Id</strong></label>
											<label><?php echo esc_html($entryData[0]->id); ?></label>
										</div>
										<div class="kcgform-system-item">
											<label><strong>Submitted</strong></label>
											<label><?php echo esc_html(date( 'F j, Y g:i a', strtotime($entryData[0]->created_time) )); ?></label>
										</div>
										<div class="kcgform-system-item">
											<label><strong>Source</strong></label>
											<label><a href="<?php echo isset($system_info['source']) ? esc_url($system_info['source']) : ''; ?>"><?php echo isset($system_info['source']) ? esc_url($system_info['source']) : ''; ?></a></label>
										</div>
										<div class="kcgform-system-item">
											<label><strong>System</strong></label>
											<label><?php echo isset($system_info['browser']) || isset($system_info['system']) ? esc_html($system_info['browser'].', '.$system_info['system']) : ''; ?></label>
										</div>
										<div class="kcgform-system-item">
											<label><strong>IP</strong></label>
											<label><?php echo isset($system_info['id_address']) ? esc_html($system_info['id_address']) : ''; ?></label>
										</div>
										<?php
										}
										?>
									</div>
								</div>
							</div>
							<div id="major-publishing-actions">
								<div id="delete-action">
									<?php echo $trashlink; ?>
								</div>
								<div id="publishing-action">
									<!-- <button class="button button-large" type="submit">Edit</button>			 -->
								</div>
								<div class="clear"></div>
							</div>
	        			</div>
	        			<!-- <div id="notifications" class="postbox">
							<div class="postbox-header">
								<h2 class="hndle">Notifications</h2>
							</div>
							<div class="inside">
								<input type="checkbox" value="admin" id="notification_admin">
								<label for="notification_admin">Admin Notification</label>		
							</div>
						</div> -->
        			</div>
        		</div>
        	</div>
        <?php else: ?>
			<?php if(!empty($formID)): ?>
			<div class="kcgform-heading-wrapper">
				<h2>Select Form</h2>
				<select name="kcgform-form-entry">
					<option value="">Select Form</option>
					<?php 
					if(!empty($formLists)) {
						foreach($formLists as $form) {
				            // Entries.
				            $entryLink = esc_url(
				                    add_query_arg(
				                        array(
				                            'view'    => 'list',
				                            'form_id' => $form->ID,
				                        ),
				                        admin_url( 'admin.php?page=kcgform-entries' )
				                    )
				                );
							$selected = !empty($formID) && ($formID == $form->ID) ? 'selected' : '';
							echo '<option value="'.esc_url($entryLink).'" '.esc_html($selected).'>'.esc_html(get_the_title($form->ID)).'</option>';
						}
					}
					?>
				</select>
			</div>
			<div class="kcgform-entries-list">
				<ul class="subsubsub">
					<li class="all">
						<a href="<?php echo esc_url(admin_url( 'admin.php?page=kcgform-entries&view=list&form_id='.esc_html($formID) )); ?>">All <span class="count">(<?php echo esc_html($formcount['total']); ?>)</span></a> |
					</li>
					<li class="trash">
						<?php 
						echo sprintf(
							'<a href="%s" title="%s">%s <span class="count">('.esc_html($formcount['trash']).')</span></a>',
							esc_url(
								add_query_arg(
									array(
										'status'    => 'trash',
			                            'form_id' 	=> $formID,
									),
									admin_url( 'admin.php?page=kcgform-entries' )
								)
							),
							esc_attr__( 'Trash', 'kcgform' ),
							esc_html( 'Trash' )
						);
						?>
					</li>
					<?php 
					if(!empty($formID)): 
						$fileName = strtolower(str_replace(' ', '-', get_the_title($formID)));
						$fileName = $fileName .'-'. date('Y-m-d') . '.csv'; 
					?>
					<li class="export">
						<button type="button" class="kcgform-export-entries-button" data-form="<?php echo esc_html($formID); ?>" data-name="<?php echo esc_html($fileName); ?>">Export Entries</button>
					</li>
					<?php endif; ?>
				</ul>
				<?php 
				$viewTable_column = array(
					'<th id="cb" class="manage-column column-primary column-cb check-column" width="50"><input id="cb-select-all-1" type="checkbox" /></th>',
					'<th scope="col" class="manage-column" width="100">ID</th>',
				);
				$viewTabble_data = array();
				if(!empty($result)):
					$cpage = isset($_REQUEST['cpage']) ? esc_html($_REQUEST['cpage']) : 1;
					$count = ($cpage == 1) ? esc_html(1) : esc_html( (($cpage - 1) * $items_per_page) + 1 );
					if( isset($_REQUEST['status']) && ($_REQUEST['status'] == 'trash') ) {
						$admin_url = admin_url( 'admin.php?page=kcgform-entries&status=trash' );
					} else {
						$admin_url = admin_url( 'admin.php?page=kcgform-entries' );
					}

					// Insert View Table Column Name in array
					$form_data = $result[0];
					$_formid = $form_data->form_id;
					$_formfields = $form_data->form_fields;
					$_encodeData = json_decode($_formfields, true);
					$count_column = 1;
					if(!empty($_encodeData)) {
						if(!array_key_exists('page-id', $_encodeData)) {
							$_encodeData['page-id'] = '';
						}
						foreach($_encodeData as $key => $data){
							$_field_type = esc_html($this->kcgform_get_field_type_by_fieldid_formid($key, $_formid));
							$fieldName = esc_html($this->kcgform_get_field_name_by_fieldid_formid($key, $_formid));
							
							if( ($key != 'page-id') && ($_field_type == 'text' || $_field_type == 'kcgform-name') && ($count_column == 1) ) {
								$viewTable_column[] = '<th scope="col" class="manage-column"><span>'.esc_html($fieldName).'</span></th>';
								$count_column++;
							}
							if( ($key != 'page-id') && ($_field_type == 'email') && ($count_column <= 2) ) {
								$viewTable_column[] = '<th scope="col" class="manage-column"><span>'.esc_html($fieldName).'</span></th>';
								$count_column++;
							}
							if($key == 'page-id') {
								$viewTable_column[] = '<th scope="col" class="manage-column"><span>Source</span></th>';
							}
						}
					}
					$viewTable_column[] = '<th scope="col" class="manage-column" width="150"><span>Created</span></th>';

					// Insert View Table data in array
					for($i = 0; $i < count($result);$i++) {
						$viewTabble_data[] = '<tr>';
						$viewTabble_data[] = '<td class="column-form_sl check-column" scope="row" data-colname="sl" width="50" align="center">'.sprintf('<input id="cb-select-'.absint($result[$i]->id).'" type="checkbox" name="post[]" value="%d" />', absint($result[$i]->id)).'</td>';
						$viewTabble_data[] = '<td class="column-form_id" data-colname="ID" width="100">'.esc_html($result[$i]->form_id).'</td>';

		                $viewLink = sprintf(
		                    '<a href="%s" title="%s">%s</a>',
		                    esc_url(
		                        wp_nonce_url(
		                            add_query_arg(
		                                array(
		                                    'view'  	=> 'entry',
		                                    'form_id'	=> esc_html($result[$i]->form_id),
		                                    'entry_id' 	=> esc_html($result[$i]->id),
		                                ),
		                                $admin_url
		                            ),
		                            'kcgform_entry_view_nonce'
		                        )
		                    ),
		                    esc_attr__( 'View entry', 'kcgform' ),
		                    esc_html__( 'View', 'kcgform' )
		                );
		                if($result[$i]->status == 'publish') {
			                $action_status = sprintf(
			                    '<a href="%s" title="%s">%s</a>',
			                    esc_url(
			                        wp_nonce_url(
			                            add_query_arg(
			                                array(
			                                    'action'  => 'trash',
			                                    'entry_id' => esc_html($result[$i]->id),
			                                    'form_id' => esc_html($result[$i]->form_id),
			                                ),
			                                $admin_url
			                            ),
			                            'kcgform_entry_trash_nonce'
			                        )
			                    ),
			                    esc_attr__( 'Trash this entry', 'kcgform' ),
			                    esc_html__( 'Trash', 'kcgform' )
			                );
		                } else {
			                $action_status = sprintf(
			                    '<a href="%s" title="%s">%s</a>',
			                    esc_url(
			                        wp_nonce_url(
			                            add_query_arg(
			                                array(
			                                    'action'  => 'publish',
			                                    'entry_id' => esc_html($result[$i]->id),
			                                    'form_id' => esc_html($result[$i]->form_id),
			                                ),
			                                $admin_url
			                            ),
			                            'kcgform_entry_publish_nonce'
			                        )
			                    ),
			                    esc_attr__( 'Publish this entry', 'kcgform' ),
			                    esc_html__( 'Publish', 'kcgform' )
			                );
		                }
						if($status == 'trash') {
							$delStatus = $status;
						} else {
							$delStatus = $view;
						}
		                $deleteLink = sprintf(
		                    '<a href="%s" title="%s">%s</a>',
		                    esc_url(
		                        wp_nonce_url(
		                            add_query_arg(
		                                array(
		                                    'action'  => 'delete',
		                                    'form_id' => esc_html($result[$i]->form_id),
		                                    'entry_id' => esc_html($result[$i]->id),
		                                    'status'	=> $delStatus,
		                                ),
		                                $admin_url
		                            ),
		                            'kcgform_entry_delete_nonce'
		                        )
		                    ),
		                    esc_attr__( 'Delete this entry', 'kcgform' ),
		                    esc_html__( 'Permanent Delete', 'kcgform' )
		                );
						$checked = ($result[$i]->status == 'publish') ? esc_html('checked') : '';
						$editLink = esc_url(
		                        wp_nonce_url(
		                            add_query_arg(
		                                array(
		                                    'view'  => 'entry',
		                                    'entry_id' => esc_html($result[$i]->id),
		                                ),
		                                $admin_url
		                            ),
		                            'kcgform_entry_view_nonce'
		                        )
		                    );

						$_entry_data = $result[$i]->form_fields;
						$_entry_data_array = json_decode($_entry_data, true);
						$data_count = 1;
						if(!array_key_exists('page-id', $_entry_data_array)) {
							$_entry_data_array['page-id'] = '';
						}
						foreach($_entry_data_array as $entry_key => $entry_data){
							$_entry_field_type = esc_html($this->kcgform_get_field_type_by_fieldid_formid($entry_key, $result[$i]->form_id));

							if( ($entry_key != 'page-id') && ($_entry_field_type == 'email' || $_entry_field_type == 'text' || $_entry_field_type == 'kcgform-name') && ($data_count == 1) ) {
								if($_entry_field_type == 'kcgform-name') {
									$entry_data = is_array($entry_data) && !empty($entry_data['fname']) ? esc_html($entry_data['fname']) : esc_html($entry_data['lname']);
								}
								$viewTabble_data[] = '<td class="form_name column-form_name" data-colname="Name">
										<p><strong>'.esc_html($entry_data).'</strong></p>
										<div class="row-actions">
											<span class="view">'.$viewLink.' | </span>
											<span class="publish">'.$action_status.' | </span>
											<span class="delete">'.$deleteLink.'</span>
										</div>
									</td>';
								$data_count++;
							}
							if( ($entry_key != 'page-id') && ($_entry_field_type == 'email') && ($data_count <= 2) ) {
								$viewTabble_data[] = '<td class="form_field_value">'.esc_html($entry_data).'</td>';
								$data_count++;
							}

							if($entry_key == 'page-id') {
								$system_data = json_decode($result[$i]->visitor_ip, true);
								$source_link = isset($system_data['source']) ? esc_url($system_data['source']) : '';
								$viewTabble_data[] = '<td class="form_field_value"><a href="'.esc_url($source_link).'" target="_blank">'.esc_url($source_link).'</a></td>';
							}
						}
						$viewTabble_data[] = '<td class="column-created" data-colname="Created" width="150">'.esc_html(date( 'F j, Y g:i a', strtotime($result[$i]->created_time) )).'</td>';
						$viewTabble_data[] = '</tr>';
						$count++;
					}
				else:
					$viewTable_column[] = '<th scope="col" class="manage-column">Name</th>';
					$viewTable_column[] = '<th scope="col" class="manage-column">Email</th>';
					$viewTable_column[] = '<th scope="col" class="manage-column" width="150"><span>Created</span></th>';
				endif;
				?>
				<form id="kcgform-entries-overview-table" method="post">
					<?php 
						wp_nonce_field( 'kcgform_update_entries', 'kcgform_update_entries' );
						wp_referer_field(); 
					?>
					<div class="tablenav top">
						<div class="alignleft actions bulkactions">
							<label for="bulk-action-selector-top" class="screen-reader-text">Select bulk action</label>
							<select name="action" id="bulk-action-selector-top">
								<option value="">Bulk actions</option>
								<?php if($status == 'trash'): ?>
								<option value="publish">Publish</option>
								<?php else: ?>
								<option value="trash">Move to trash</option>
								<?php endif; ?>
								<option value="delete">Permanently Delete Entries</option>
							</select>
							<input type="submit" id="doaction" class="button action" value="Apply">
						</div>
						<div class="tablenav-pages one-page">
							<span class="displaying-num"><?php echo esc_html($formcount['total']); ?> items</span>
						</div>
					</div>
					<table class="wp-list-table widefat fixed striped table-view-list kcgforms">
						<thead>
							<tr><?php echo implode('', $viewTable_column); ?></tr>
						</thead>
						<tbody id="the-list"><?php echo implode('', $viewTabble_data); ?></tbody>
						<tfoot>
							<tr><?php echo implode('', $viewTable_column); ?></tr>
						</tfoot>
					</table>
					<?php 
					if( ($formcount['total'] > $items_per_page) && ($status != 'trash') ) {
						echo '<div class="kcgform-entries-pagination-wrapper">';
							echo paginate_links(array(
							    'base' => add_query_arg('cpage', '%#%'),
							    'format' => '',
							    'prev_text' => __('&laquo;'),
							    'next_text' => __('&raquo;'),
							    'total' => ceil(esc_html($formcount['total']) / esc_html($items_per_page)),
							    'current' => $page
							));
						echo '</div>';
					} else {
						if($formcount['trash'] > $items_per_page){
							echo '<div class="kcgform-entries-pagination-wrapper">';
								echo paginate_links(array(
								    'base' => add_query_arg('cpage', '%#%'),
								    'format' => '',
								    'prev_text' => __('&laquo;'),
								    'next_text' => __('&raquo;'),
								    'total' => ceil(esc_html($formcount['trash']) / esc_html($items_per_page)),
								    'current' => $page
								));
							echo '</div>';
						}
					}
					?>
				</form>
			</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
	}


    /** 
    * Trash a entry. 
    * * @param int $id entry ID 
    */
    public static function kcgform_entry_trash($formID, $id, $status) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'kcgform_entries';
    	$wpdb->update($table_name, ['status' => $status], ['id' => absint($id)], ['%s', '%d']);
    }

    /** 
    * Delete a entry. 
    * * @param int $id entry ID 
    */
    public static function kcgform_entry_delete($formID, $id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'kcgform_entries';
        $wpdb->delete($table_name, ['id' => $id], ['%d']);
    }

	// KCG form output buffer
	public function kcgform_output_buffer(){
		ob_start();
		copy(KCGFORM_DIR.'assets/.htaccess', KCGFORM_ATTACHMENT. '.htaccess');
	}


	// KCG update form function
	public function kcgform_update_form_settings(){
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		global $wpdb;
		$formID = isset($_REQUEST['form-id']) ? sanitize_text_field($_REQUEST['form-id']) : '';
		if($formID) {
			$formData = isset($_REQUEST['form-settings']) ? $_REQUEST['form-settings'] : '';
			$formContent = get_post_field('post_content', $formID);
			$fieldData = json_decode($formContent, true);
			$mailchimpApi = sanitize_text_field(get_option('kcgform-mailchimp-api-key'));
			if(empty($mailchimpApi) && array_key_exists('mailchimps', $fieldData)) {
				unset($fieldData['mailchimps']);
			}
			if(array_key_exists('settings', $fieldData) || array_key_exists('notifications', $fieldData) || array_key_exists('confirmations', $fieldData) || array_key_exists('mailchimps', $fieldData)) {
				unset($fieldData['settings']);
				unset($fieldData['notifications']);
				unset($fieldData['confirmations']);
				unset($fieldData['mailchimps']);
				$datpacket = json_encode(array_replace_recursive($fieldData, $formData));
			} else {
				$datpacket = json_encode(array_replace_recursive($fieldData, $formData));
			}

			// $postData = array(
		 	//      'ID'           	=> esc_html($formID),
		 	//      'post_content' 	=> $datpacket,
		 	//      'edit_date'     => true,
		 	// );
		 	// $postID = wp_update_post( $postData, true );

			$postData = array(
				'post_content' 	=> $datpacket,
			);

			$updated = $wpdb->update( $wpdb->prefix . 'posts', $postData, array('ID' => esc_html($formID)) );

			if($updated !== false){
				$redirect = add_query_arg(
								array(
									'view'    => 'settings',
									'form_id' => esc_html($formID),
								),
								admin_url( 'admin.php?page=kcgform-edit' )
							);
				$args = array(
					'status'	=> true,
					'form-id'  	=> esc_html($formID),
					'redirect'	=> $redirect,
				);
			}else{
				$args = array(
					'status'	=> false,
					// 'message'  	=> esc_html($postID->get_error_message()),
					'message'  	=> esc_html($updated),
				);
			}

		} else {
			$args = array(
				'status'	=> false,
				'message'  	=> 'Can not find form ID.',
			);
		}

		wp_send_json($args);
		wp_die();
	}

	// KCG SMTP CONFIGURE SETUP
	public function kcgform_smtp_configure_init() {
		?>
		<div class="kcgform-smtp-setup-wrapper">
			
		</div>
		<?php
	}


	// KCG FORM SETTINGS
	public function kcgform_settings_function_init() {
		$settingLink = admin_url( 'admin.php?page=kcgform-settings');
		$formFeature = admin_url( 'admin.php?page=kcgform-features');
		$mailchimpLink = admin_url( 'admin.php?page=kcgform-mailchimp');
		$sitekey = sanitize_text_field(get_option('kcgform-recaptha-site-key'));
		$secrestKey = sanitize_text_field(get_option('kcgform-recaptha-secret-key'));
		$captcha_version = sanitize_text_field(get_option('kcgform-recaptcha-type'));
		$invisible = sanitize_text_field(get_option('kcgform-invisible-recaptcha'));
		$captcha_enable = sanitize_text_field(get_option('kcgform-enable-recaptcha'));
		?>
		<div class="kcgform-form-list-wrapper">
			<div class="kcgform-form-settings-wrapper">
				<div class="kcgform-form-settings-tabs">
					<ul>
						<li><a class="active" href="<?php echo !empty($settingLink) ? esc_url($settingLink) : '#'; ?>">reCaptha</a></li>
						<li><a href="<?php echo !empty($formFeature) ? esc_url($formFeature) : '#'; ?>">Features</a></li>
						<li><a href="<?php echo !empty($mailchimpLink) ? esc_url($mailchimpLink) : '#'; ?>">MailChimp Integration</a></li>
					</ul>
				</div>
				<div class="kcgform-form-tabs-content">
					<div class="kcgform-form-recaptha-integration">
						<form method="post">
							<div class="kcgform-field-area">
								<label>Enable Recaptcha</label>
								<div class="kcgform-switch-field-wrapper">
									<label class="kcgform-switch-checkbox" for="kcgform-enable-recaptcha">
										<input type="checkbox" id="kcgform-enable-recaptcha" name="kcgform-enable-recaptcha" value="yes" <?php echo ($captcha_enable == 'yes') ? esc_html('checked') : ''; ?>>
										<div class="kcgform-switch-field-slider"></div>
									</label>
								</div>
							</div>
							<div class="kcgform-field-area">
								<div class="kcgform-group-radio-buttons">
									<div class="kcgform-radio-button-item">
										<label for="kcgform-recaptcha-type-v2">reCaptha V2</label>
										<input type="radio" id="kcgform-recaptcha-type-v2" name="kcgform-recaptcha-type" value="captcha-2" <?php echo ($captcha_version == 'captcha-2') ? esc_html('checked') : ''; ?>>
										<div class="kcgform-invisible-settings">
											<input type="checkbox" name="kcgform-invisible-recaptcha" value="yes" <?php echo ($invisible == 'yes') ? esc_html('checked') : ''; ?>> Invisible
										</div>
									</div>
									<div class="kcgform-radio-button-item">
										<label for="kcgform-recaptcha-type-v3">reCaptha V3</label>
										<input type="radio" id="kcgform-recaptcha-type-v3" name="kcgform-recaptcha-type" value="captcha-3" <?php echo ($captcha_version == 'captcha-3') ? esc_html('checked') : ''; ?>>
									</div>
								</div>
							</div>
							<div class="kcgform-field-area">
								<label for="kcgform-recaptha-site-key">Site Key</label>
								<input type="text" class="kcgform-field-input" name="kcgform-recaptha-site-key" id="kcgform-recaptha-site-key" value="<?php echo isset($sitekey) ? $sitekey : ''; ?>" placeholder="Site Key">
							</div>
							<div class="kcgform-field-area">
								<label for="kcgform-recaptha-secret-key">Secret Key</label>
								<input type="text" class="kcgform-field-input" name="kcgform-recaptha-secret-key" id="kcgform-recaptha-secret-key" value="<?php echo isset($secrestKey) ? $secrestKey : ''; ?>" placeholder="Secret Key">
							</div>
							<button type="button" class="btn kcgform-btn kcgform-captcha-integration">Submit</button>
						</form>
					</div>
				</div>
			</div>
		</div>
		<?php
	}


	// INTEGRATION GOOGLE RECAPTCHA
	public function kcgform_integrate_recaptcha_function(){
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$formdata = isset($_REQUEST['data']) ? sanitize_post($_REQUEST['data']) : '';
		if(!empty($formdata)) {
			$redirect = admin_url( 'admin.php?page=kcgform-settings');
			if(!in_array('kcgform-recaptcha-type', array_column($formdata, 'name'))) {
				$formdata[] = array('name' => 'kcgform-recaptcha-type', 'value'	=> 'captcha-2');
			}
			foreach($formdata as $key => $value) {
				if(!empty($value['name'])) {
					delete_option($value['name']);
					add_option( $value['name'], $value['value'] );
				}
			}
			$args = array(
				'status'		=> true,
				'message'  		=> 'Successfully save.',
				'redirect'		=> $redirect,
			);
		} else {
			$args = array(
				'status'		=> false,
				'message'  		=> 'Something is wrong.',
			);
		}
		wp_send_json($args);
		wp_die();
	}

	// KCG FORM FEATURES SETTINGS
	public function kcgform_features_settings_function_init(){
		$settingLink = admin_url( 'admin.php?page=kcgform-settings');
		$formFeature = admin_url( 'admin.php?page=kcgform-features');
		$mailchimpLink = admin_url( 'admin.php?page=kcgform-mailchimp');
		$countryCode = sanitize_text_field(get_option('kcgform-phone-country-code'));
		$timing = sanitize_text_field(get_option('kcgform-success-message-time'));
		?>
		<div class="kcgform-form-list-wrapper">
			<div class="kcgform-form-settings-wrapper">
				<div class="kcgform-form-settings-tabs">
					<ul>
						<li><a href="<?php echo !empty($settingLink) ? esc_url($settingLink) : '#'; ?>">reCaptha</a></li>
						<li><a class="active" href="<?php echo !empty($formFeature) ? esc_url($formFeature) : '#'; ?>">Features</a></li>
						<li><a href="<?php echo !empty($mailchimpLink) ? esc_url($mailchimpLink) : '#'; ?>">MailChimp Integration</a></li>
					</ul>
				</div>
				<div class="kcgform-form-tabs-content">
					<div class="kcgform-form-features-integration">
						<form method="post">
							<div class="kcgform-field-area">
								<label>Enable Country Code</label>
								<div class="kcgform-switch-field-wrapper">
									<label class="kcgform-switch-checkbox" for="kcgform-phone-country-code">
										<input type="checkbox" <?php echo ($countryCode == 'yes') ? esc_html('checked') : ''; ?> id="kcgform-phone-country-code" name="kcgform-phone-country-code" value="yes">
										<div class="kcgform-switch-field-slider"></div>
									</label>
								</div>
							</div>
							<div class="kcgform-field-area">
								<label>Success Message Visible Time</label>
								<input type="text" class="kcgform-field-input" name="kcgform-success-message-time" id="kcgform-success-message-time" value="<?php echo isset($timing) ? sanitize_text_field($timing) : ''; ?>" placeholder="Timing will use in second">
							</div>
							<button type="button" class="btn kcgform-btn kcgform-features-integration">Submit</button>
						</form>
					</div>
				</div>
			</div>
		</div>
		<?php
	}


	// INTEGRATION GOOGLE RECAPTCHA
	public function kcgform_integrate_features_function(){
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$formdata = isset($_REQUEST['data']) ? sanitize_post($_REQUEST['data']) : '';
		if(!empty($formdata)) {
			$redirect = admin_url( 'admin.php?page=kcgform-features');
			foreach($formdata as $key => $value) {
				if(!empty($value['name'])) {
					delete_option($value['name']);
					add_option( $value['name'], $value['value'] );
				}
			}
			$args = array(
				'status'		=> true,
				'message'  		=> 'Successfully save.',
				'redirect'		=> $redirect,
			);
		} else {
			$args = array(
				'status'		=> false,
				'message'  		=> 'Something is wrong.',
			);
		}
		wp_send_json($args);
		wp_die();
	}

	// KCG FORM MAILCHIMP INTEGRATION
	public function kcgform_mailchimp_settings_function_init() {
		$settingLink = admin_url( 'admin.php?page=kcgform-settings');
		$formFeature = admin_url( 'admin.php?page=kcgform-features');
		$mailchimpLink = admin_url( 'admin.php?page=kcgform-mailchimp');
		$apiKey = sanitize_text_field(get_option('kcgform-mailchimp-api-key'));
		// $duplicate_entry = sanitize_text_field(get_option('kcgform-duplicate-email-submission'));
		?>
		<div class="kcgform-form-list-wrapper">
			<div class="kcgform-form-settings-wrapper">
				<div class="kcgform-form-settings-tabs">
					<ul>
						<li><a href="<?php echo !empty($settingLink) ? esc_url($settingLink) : '#'; ?>">reCaptha</a></li>
						<li><a href="<?php echo !empty($formFeature) ? esc_url($formFeature) : '#'; ?>">Features</a></li>
						<li><a class="active" href="<?php echo !empty($mailchimpLink) ? esc_url($mailchimpLink) : '#'; ?>">MailChimp Integration</a></li>
					</ul>
				</div>
				<div class="kcgform-form-tabs-content">
					<div class="kcgform-form-mailchimp-integration">
						<form method="post">
							<div class="kcgform-field-area">
								<label for="kcgform-mailchimp-api-key">API Key</label>
								<input type="text" class="kcgform-field-input" name="kcgform-mailchimp-api-key" id="kcgform-mailchimp-api-key" value="<?php echo isset($apiKey) ? sanitize_key($apiKey) : ''; ?>" placeholder="Api Key">
							</div>
							<!-- <div class="kcgform-field-area">
								<label>Enable Duplicate Email Submission</label>
								<div class="kcgform-switch-field-wrapper">
									<label class="kcgform-switch-checkbox" for="kcgform-duplicate-email-submission">
										<input type="checkbox" <?php //echo ($duplicate_entry == 'yes') ? esc_html('checked') : ''; ?> id="kcgform-duplicate-email-submission" name="kcgform-duplicate-email-submission" value="yes">
										<div class="kcgform-switch-field-slider"></div>
									</label>
								</div>
							</div> -->
							<button type="button" class="btn kcgform-btn kcgform-mailchimp-integration">Submit</button>
						</form>
					</div>
				</div>
			</div>
		</div>
		<?php
	}


	// INTEGRATION MAILCHIMP CALLBACK FUNCTION
	public function kcgform_integrate_mailchimp_function(){
		// Check for nonce security      
		if ( ! wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$formdata = isset($_REQUEST['data']) ? sanitize_post($_REQUEST['data']) : '';
		if(!empty($formdata)) {
			$redirect = admin_url( 'admin.php?page=kcgform-mailchimp');
			foreach($formdata as $key => $value) {
				if(!empty($value['name'])) {
					delete_option($value['name']);
					add_option( $value['name'], $value['value'] );
				} else {

				}
			}
			$args = array(
				'status'		=> true,
				'message'  		=> 'Successfully save.',
				'redirect'		=> $redirect,
			);
		} else {
			$args = array(
				'status'		=> false,
				'message'  		=> 'Something is wrong.',
			);
		}
		wp_send_json($args);
		wp_die();
	}



	// GET ALL PAGE LIST AS ARRAY
	public function kcgform_get_pages_lists($args = '') {
		$pages = get_pages( $args );
		return $pages;
	} 



	// KCG GET FORM LIST AS ARRAY
	public function kcgform_get_custom_post_lists($args = '') {
		$posts = get_posts( $args );
		return $posts;
	} 


	// CREATE TABLE FOR FORM ENTRIES
	public function kcgform_form_entries_table() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'kcgform_entries'; 
		if($this->kcgform_check_table_exists($table_name) !== true) {
			$charset_collate = $wpdb->get_charset_collate();
		 	$sql = "CREATE TABLE $table_name (
			  id mediumint(9) NOT NULL AUTO_INCREMENT,
			  form_id tinytext NOT NULL,
			  form_fields longtext NOT NULL,
			  status varchar(100),
			  visitor_ip longtext NOT NULL,
			  created_time datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
			  PRIMARY KEY (id)
			) $charset_collate";
			require_once( ABSPATH .'wp-admin/includes/upgrade.php' );
			dbDelta( $sql );
		}
	}

	// // CHECK TABLE EXISTS
	public function kcgform_check_table_exists ($tablename){
		global $wpdb;
		if($wpdb->get_var("SHOW TABLES LIKE '$tablename'") == esc_html($tablename)) {
			return true;
		} else {
			return false;
		}
	}

 }