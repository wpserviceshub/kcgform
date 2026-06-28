<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/frontend/inc
 */

/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/frontend/inc
 * @author    Kings Crest Global <info@kingscrestglobal.com>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

 class kcgform_frontend {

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
	 * Register the stylesheets for the front-end area.
	 *
	 * @since    1.2.5
	 */
	public function kcgform_frontend_enqueue_styles() {
		$captcha_enable = sanitize_text_field(get_option('kcgform-enable-recaptcha'));
		$sitekey = sanitize_text_field(get_option('kcgform-recaptha-site-key'));
		$captcha_type = sanitize_text_field(get_option('kcgform-recaptcha-type'));
	    wp_enqueue_style( 'kcgform-main', KCGFORM_URL . 'assets/css/main.css', array(), $this->plugin_version, 'all' );
	    wp_enqueue_script('kcgform-validation', KCGFORM_URL . 'assets/js/jquery.validate.min.js', array( 'jquery' ), '', false);

	    // RECAPTHA API
	    if($captcha_enable == 'yes') {
			if(!empty($sitekey) && isset($sitekey) && ($captcha_type != 'captcha-3')) {
				wp_enqueue_script('grecaptcha', 'https://www.google.com/recaptcha/api.js', array( 'jquery' ), null, false);
			}
			
			if(!empty($sitekey) && isset($sitekey) && ($captcha_type === 'captcha-3')) {
				wp_enqueue_script('grecaptcha', 'https://www.google.com/recaptcha/api.js?render='.$sitekey, array( 'jquery' ), null, false);
			}
	    }

		$countryCode = sanitize_text_field(get_option('kcgform-phone-country-code'));
		if($countryCode == 'yes') {
	    	wp_enqueue_style( 'intlTelInput', KCGFORM_URL . 'assets/css/intlTelInput.min.css', array(), $this->plugin_version, 'all' );
	    	wp_enqueue_script('intlTelInput-jquery', KCGFORM_URL . 'assets/js/intlTelInput-jquery.min.js', array( 'jquery' ), $this->plugin_version, false);
		}

	    wp_enqueue_script('kcgform-main', KCGFORM_URL . 'assets/js/main.js', array( 'jquery' ), $this->plugin_version, false);

	    $siteurl = array(
	        'pluginroot' 	=> KCGFORM_URL,
	        'siteroot' 		=> site_url(),
	        'siteurl' 		=> admin_url('admin-ajax.php'),
			'nonce' 		=> wp_create_nonce('ajax-nonce')
	    );
	    wp_localize_script( 'kcgform-main', 'object_kcgform', $siteurl );
	}

	// KCG FORM VIEW FOR INIT SHOTCODE
	public function kcgform_add_shortcode_view_form(){
		add_shortcode( 'kcgform', array($this, 'kcgform_shortcode_function') );
	}

	// KCG FORM SHORTCODE GENERATE
	public function kcgform_shortcode_function( $atts ) {
		$attributes = shortcode_atts( array(
	        'id' => '',
	    ), $atts );
	    $formID = esc_html($attributes['id']);
		$formContent = get_post_field('post_content', $formID);
		$fieldData = json_decode($formContent, true);
	    if(empty($formID) || (get_post_status($formID) != 'publish') ) {
	    	return '<div class="kcgform-notice">Please check form ID there is something wrong.</div>';
	    }
		$timing = sanitize_text_field(get_option('kcgform-success-message-time'));
		$timing = !empty($timing) ? esc_html($timing*1000) : esc_html(5000);

	    $formName = isset($fieldData['name']) ? esc_html($fieldData['name']) : '';
	    $kcgFields = isset($fieldData['form-fields']) ? $fieldData['form-fields'] : '';
	    $settings = isset($fieldData['settings']) ? $fieldData['settings'] : '';
	    $submitText = (isset($settings['submit-button-text']) && $settings['submit-button-text'] != '') ? esc_html($settings['submit-button-text']) : 'Submit';
	    $submitClass = (isset($settings['submit-button-class']) && $settings['submit-button-class'] != '') ? esc_html($settings['submit-button-class']) : '';
	    $formClass = (isset($settings['form-class']) && $settings['form-class'] != '') ? esc_html($settings['form-class']) : '';
	    $processing = (isset($settings['submit-processing-text']) && $settings['submit-processing-text'] != '') ? esc_html($settings['submit-processing-text']) : 'Sending...';
		$cusBtnSettings = isset($settings['custom-button-settings']) ? $settings['custom-button-settings'] : '';
		$cusBtnSettings = !empty($cusBtnSettings) ? $cusBtnSettings[0] : '';
		$btnWrapClass = !empty($cusBtnSettings) && ($cusBtnSettings['custom-button-status'] == 'yes') ? esc_html('kcgform-custom-button-enable') : '';
		$source = (empty($_SERVER['HTTPS']) ? 'http' : 'https') . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
		$captcha_enable = sanitize_text_field(get_option('kcgform-enable-recaptcha'));
		$captcha_enable = isset($captcha_enable) && !empty($captcha_enable) ? esc_html($captcha_enable) : esc_html('no');
		$sitekey = sanitize_text_field(get_option('kcgform-recaptha-site-key'));
		$captcha_type = sanitize_text_field(get_option('kcgform-recaptcha-type'));
		$invisible = sanitize_text_field(get_option('kcgform-invisible-recaptcha'));

	    $html = '<div class="kcgform-wrapper">';
		 $html = '<div class="kcgform-wrapper">';
	    	$html .= '<form id="kcgform-form-'.esc_html($formID).'" class="kcgform-form '.esc_html($formClass).'" method="post" enctype="multipart/form-data">';
	    		$html .= '<div class="kcgform-fields-area-wrapper">';
		    		if(!empty($kcgFields)):
		    			foreach($kcgFields as $field) {
		    				if(!empty($field['field-id'])) {
		    					$html .= self::kcgform_get_shortcode_fields($field, $formID);
		    				}
		    			}
		    		endif;
	    		$html .= '</div>';
	    		$html .= '<div class="kcgform-submit">';
	    			$html .= '<input type="hidden" name="kcgform-id" aria-label="Form ID" value="'.base64_encode(esc_html($formID)).'">';
	    			$html .= '<input type="hidden" name="kcgform-page-id" aria-label="Page ID" value="'.base64_encode(esc_html(get_the_ID())).'">';
	    			$html .= '<input type="hidden" name="kcgform-processing-text" aria-label="Processing Text" value="'.esc_html($processing).'">';
	    			$html .= '<input type="hidden" name="kcgform-source-url" aria-label="Source URL" value="'.urlencode($source).'">'; 
	    			$html .= '<input type="hidden" name="kcgform-captcha-enable" aria-label="Captcha Status" value="'.esc_html($captcha_enable).'">'; 
	    			$html .= '<input type="hidden" name="kcgform-captcha-type" aria-label="Captcha Type" value="'.esc_html($captcha_type).'">'; 
	    			$html .= '<div class="kcgform-submit-button-wrappers '.esc_html($btnWrapClass).'">';
	    				if( !empty($cusBtnSettings) && ($cusBtnSettings['custom-button-status'] == 'yes') ) {
	    					$cusBtnLabel = !empty($cusBtnSettings['custom-button-label']) ? esc_html($cusBtnSettings['custom-button-label']) : '';
	    					$html .= '<button type="button" aria-label="User Define Button" class="btn g-recaptcha kcgform-btn kcgform-custom-button-submission '.esc_html($cusBtnSettings['custom-button-class']).'" data-sitekey="'.$sitekey.'">'.esc_html($cusBtnLabel).'</button>';
	    				}
	    				$html .= $this->kcgform_get_submit_button($formID, $submitText, $submitClass, $timing);
	    			$html .= '</div>';
	    		$html .= '</div>';
	    		if($captcha_type == 'captcha-3'):
	    			$html .= '<input type="hidden" aria-label="Captcha Token" class="kcgform-captcha-token" value="'.$sitekey.'" name="recaptcha_token">';
					$html .= '<input type="hidden" aria-label="Captcha Response" class="kcgform-captcha-response" name="recaptcha_response">';
	    			$html .= '<input type="hidden" aria-label="Captcha Action" name="kcgform_recaptcha_action" value="kcgform_recaptcha_action_'.esc_html($formID).'">';
					$html .= '<div class="captch-error error" style="display:none;color:red">Error Captcha</div>';
	    		endif;
	    	$html .= '</form>';
	    $html .= '</div>';
	    return $html;
	}


	// KCGFORM Verify Recaptcha
	public function kcgform_verify_recaptcha() {
		$token = $_POST['token'];
		$secrestKey = sanitize_text_field(get_option('kcgform-recaptha-secret-key'));

		// Example code using cURL
		$response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', array(
			'body' => array(
			'secret' => $secrestKey,
			'response' => $token
			)
		));

		$body = wp_remote_retrieve_body($response);
		$result = json_decode($body);

		// Return the result (including score) as JSON
		wp_send_json($result);
	}


	// Get KCG Form footer
	public static function kcgform_get_submit_button($form_id, $submit_text, $btn_class, $timing){
		$sitekey = sanitize_text_field(get_option('kcgform-recaptha-site-key'));
		$submit_button = '';
		$btn_text = $submit_text;
		$btn_text = kcgform_apply_filters( array( 'kcgform_submit_button_text', $form_id ), $btn_text );
		$submit_button .= '<button type="submit" aria-label="'.esc_html($btn_text).'" data-submit-text="'.$submit_text.'" data-success-time="'.esc_html($timing).'" class="btn kcgform-btn kcgform-submit-button '.esc_html($btn_class).'" data-sitekey="'.$sitekey.'">'.wp_kses_post($btn_text).'</button>';
		return $submit_button;
	}


	// Get KCG form field for front-end
	public function kcgform_get_shortcode_fields($field, $formID) {
		$type = esc_html($field['field-type']);
		$fClass = isset($field['kcgform-field-custom-class']) ?  esc_html($field['kcgform-field-custom-class']) : '';
		$sitekey = sanitize_text_field(get_option('kcgform-recaptha-site-key'));
		$captcha_type = sanitize_text_field(get_option('kcgform-recaptcha-type'));
		$invisible = sanitize_text_field(get_option('kcgform-invisible-recaptcha'));
		$html = '';
		switch ($type) {
	  		case 'kcgform-name':
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$fNamePlaceholder = isset($field['field-fname-placeholder']) ? esc_html($field['field-fname-placeholder']) : '';
				$lNamePlaceholder = isset($field['field-lname-placeholder']) ? esc_html($field['field-lname-placeholder']) : '';
				$fullNamePlaceholder = isset($field['field-full-name-placeholder']) ? esc_html($field['field-full-name-placeholder']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html($field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$defaultVal = isset($field['default-value']) ? $field['default-value'] : '';
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html(base64_encode($field['field-id']).$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-name-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					$html .= '<div class="kcgform-name-wrapper" id="kcgform-name-'.esc_html($field['field-id'].$uniqid).'">';
						$html .= '<div class="kcgform-fname-field">';
							$html .= '<input type="text" class="kcgform-field-input" aria-label="First Name" name="kcgform[fields]['.esc_html($field['field-id']).'][fname]" id="kcgform-fname-'.esc_html($field['field-id'].$uniqid).'" value="'.esc_html($value).'" placeholder="'.esc_html($fNamePlaceholder).'" '.esc_html($required).'>';
							$html .= '<label for="kcgform-fname-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($field['field-fname-label']).'</label>';
						$html .= '</div>';
						$html .= '<div class="kcgform-lname-field">';
							$html .= '<input type="text" class="kcgform-field-input" aria-label="Last Name" name="kcgform[fields]['.esc_html($field['field-id']).'][lname]" id="kcgform-lname-'.esc_html($field['field-id'].$uniqid).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($lNamePlaceholder).'" '.esc_html($required).'>';
							$html .= '<label for="kcgform-lname-'.esc_html($field['field-id'].$uniqid).'">'.esc_html($field['field-lname-label']).'</label>';
						$html .= '</div>';
						$html .= '<div class="kcgform-full-name-field">';
							$html .= '<input type="text" class="kcgform-field-input" aria-label="Full Name" name="kcgform[fields]['.esc_html($field['field-id']).'][fullname]" id="kcgform-full-name-'.esc_html($field['field-id'].$uniqid).'" value="'.esc_html($defaultVal).'" placeholder="'.esc_html($fullNamePlaceholder).'" '.esc_html($required).'>';
							$html .= '<label for="kcgform-full-name-'.esc_html($field['field-id'].$uniqid).'">'.esc_html($field['field-full-name-label']).'</label>';
						$html .= '</div>';
					$html .= '</div>';
				$html .= '</div>';
			    break;
	  		case 'hidden':
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper kcgform-hidden-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= '<input type="hidden" aria-label="Hidden Field" class="kcgform-field-input '.esc_html($fClass).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-hidden-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" value="'.esc_html($value).'" '.esc_html($required).'>';
				$html .= '</div>';
			    break;
	  		case 'text':
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$placeholder = isset($field['field-placeholder']) ? esc_html($field['field-placeholder']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$aria_label = !empty($label) ? esc_html($label) : esc_html($placeholder);
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-text-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					$html .= '<input type="text" aria-label="'.esc_html($aria_label).'" class="kcgform-field-input '.esc_html($fClass).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-text-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" value="'.esc_html($value).'" placeholder="'.esc_html($placeholder).'" '.esc_html($required).'>';
				$html .= '</div>';
			    break;
		  	case 'email':
				$noDuplicate = array_key_exists('email-noduplicate', $field) && ($field['email-noduplicate'] == 'yes') ? 'data-unique="true"' : '';
				$valDomain = array_key_exists('validate-domain', $field) && ($field['validate-domain'] == 'yes') ? 'data-validate-domain="true"' : 'data-validate-domain="false"';
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$placeholder = isset($field['field-placeholder']) ? esc_html($field['field-placeholder']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$exclude_domain = isset($field['excludes-domain']) ?  esc_html($field['excludes-domain']) : '';
				$exclude_domain = isset($field['validate-domain']) && ($field['validate-domain'] == 'yes') ? esc_html(str_replace(' ', '', $exclude_domain)) : '';
				$aria_label = !empty($label) ? esc_html($label) : esc_html($placeholder);
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-email-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					$html .= '<input type="email" aria-label="'.esc_html($aria_label).'" '.$noDuplicate.$valDomain.' class="kcgform-field-input '.esc_html($fClass).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-email-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" value="'.esc_html($value).'" placeholder="'.esc_html($placeholder).'" '.esc_html($required).'>';
					$html .= '<input type="hidden" name="kcgform-email-domain-validation" value="'.esc_html($exclude_domain).'">';
				$html .= '</div>';
			    break;
		  	case 'phone':
		  		$countryCode = sanitize_text_field(get_option('kcgform-phone-country-code'));
		  		$phnClass = ($countryCode == 'yes') ? esc_html('kcgform-phone-with-country-code-flag') : '';
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$placeholder = isset($field['field-placeholder']) ? esc_html($field['field-placeholder']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$aria_label = !empty($label) ? esc_html($label) : esc_html($placeholder);
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-phone-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					$html .= '<input type="tel" aria-label="'.esc_html($aria_label).'" class="kcgform-field-input '.esc_html($phnClass.' '.$fClass).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-phone-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" value="'.esc_html($value).'" placeholder="'.esc_html($placeholder).'" '.esc_html($required).'>';
				$html .= '</div>';
			    break;
		  	case 'url':
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$placeholder = isset($field['field-placeholder']) ? esc_html($field['field-placeholder']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$aria_label = !empty($label) ? esc_html($label) : esc_html($placeholder);
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-url-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					$html .= '<input type="url" aria-label="'.esc_html($aria_label).'" class="kcgform-field-input '.esc_html($fClass).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-url-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" value="'.esc_html($value).'" placeholder="'.esc_html($placeholder).'" '.esc_html($required).'>';
				$html .= '</div>';
			    break;
		  	case 'textarea':
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$placeholder = isset($field['field-placeholder']) ? esc_html($field['field-placeholder']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$aria_label = !empty($label) ? esc_html($label) : esc_html($placeholder);
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-message-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					$html .= '<textarea aria-label="'.esc_html($aria_label).'" class="kcgform-field-input '.esc_html($fClass).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-message-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" placeholder="'.esc_html($placeholder).'" '.esc_html($required).'>'.esc_html($value).'</textarea>';
				$html .= '</div>';
			    break;
		  	case 'dropdown':
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$dropdowns = isset($field['dropdowns']) ? $field['dropdowns'] : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$aria_label = !empty($label) ? esc_html($label) : esc_html($type);
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-select-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					if(!empty($dropdowns)) {
						$html .= '<select aria-label="'.esc_html($aria_label).'" class="kcgform-field-input '.esc_html($fClass).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-select-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" '.esc_html($required).'>';
						foreach($dropdowns as $options) {
							$selected = ($value == $options['option-value']) ? 'selected' : '';
							$html .= '<option '.esc_html($selected).' value="'.esc_html($options['option-value']).'">'.esc_html($options['option-text']).'</option>';
						}
						$html .= '</select>';
					}

				$html .= '</div>';
			    break;
		  	case 'checkbox':
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? $field['default-value'] : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$checkboxes = isset($field['choices']) ? $field['choices'] : '';
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-checkbox-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					if(!empty($checkboxes)){
						$html .= '<div class="kcgform-checkbox-wrapper" id="kcgform-checkbox-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'">';
						$count = 1;
						foreach($checkboxes as $box) {
							// $checked = ($value == $box['check-value']) ? 'checked' : '';
			  				if(!empty($value) && (array_search($box['check-value'], array_column($value, 'check-value')) !== false) ){
			  					$checked = 'checked';
			  				} else {
			  					$checked = '';
			  				}
							$aria_label = !empty($box['check-label']) ? esc_html($box['check-label']) : '';
							$html .= '<div class="kcgform-checkbox-item">';
								$html .= '<label for="kcgform-checkbox-'.$uniqid.esc_html($count).'">'.esc_html($box['check-label']).'</label>';
								$html .= '<input class="kcgform-field-input" type="checkbox" aria-label="'.esc_html($aria_label).'" id="kcgform-checkbox-'.$uniqid.esc_html($count).'" name="kcgform[fields]['.esc_html($field['field-id']).'][]" value="'.esc_html($box['check-value']).'" '.esc_html($checked).' '.esc_html($required).'>';
							$html .= '</div>';
							$count++;
						}
						$html .= '</div>';
					}
				$html .= '</div>';
			    break;
		  	case 'radiobuttons':
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$radiobuttons = isset($field['options']) ? $field['options'] : '';
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-radiobuttons-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					if(!empty($radiobuttons)){
						$html .= '<div class="kcgform-radio-wrapper" id="kcgform-radiobuttons-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'">';
						$count = 1;
						foreach($radiobuttons as $button) {
							$checked = ($value == $button['radio-value']) ? 'checked' : '';
							$aria_label = !empty($box['check-label']) ? esc_html($box['check-label']) : '';
							$html .= '<div class="kcgform-radiobutton">';
								$html .= '<label for="kcgform-radio-'.$uniqid.esc_html($count).'">'.esc_html($button['radio-label']).'</label>';
								$html .= '<input class="kcgform-field-input" type="radio" aria-label="'.esc_html($aria_label).'" id="kcgform-radio-'.$uniqid.esc_html($count).'" name="kcgform[fields]['.esc_html($field['field-id']).']" value="'.esc_html($button['radio-value']).'" '.esc_html($checked).' '.esc_html($required).'>';
							$html .= '</div>';
							$count++;
						}
						$html .= '</div>';
					}
				$html .= '</div>';
			    break;
		  	case 'file':
				$fileLimit = isset($field['file-size']) ? esc_html($field['file-size']) : 2;
				$fileType = isset($field['file-type']) ? esc_html($field['file-type']) : '';
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$aria_label = !empty($label) ? esc_html($label) : esc_html('Document Upload');
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-file-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					$html .= '<input class="kcgform-field-input '.esc_html($fClass).'" type="file" aria-label="'.esc_html($aria_label).'" data-file-size="'.esc_html($fileLimit).'" data-file-type="'.esc_html($fileType).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-file-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" '.esc_html($required).'>';
				$html .= '</div>';
			    break;
		  	case 'recaptcha':
		  		if(!empty($sitekey) && isset($captcha_type) && ($captcha_type != 'captcha-3')):
					$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
					$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
					$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
					$required = (isset($field['field-required']) && $field['field-required'] == 'yes') ? esc_html('required') : '';
					$reqpoint = (isset($field['field-required']) && $field['field-required'] == 'yes') ? esc_html('*') : '';
					$aria_label = !empty($label) ? esc_html($label) : esc_html('Google Recatcha');
					$uniqid = uniqid();
					$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
						$html .= !empty($label) ? '<label for="kcgform-recaptcha-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
						if($invisible == 'yes') {
							$html .= '<div id="kcgform-recaptcha-'.esc_html($formID).'" class="g-recaptcha brochure__form__captcha" data-sitekey="'.esc_html($sitekey).'" data-badge="inline" data-size="invisible" data-callback="onSubmit'.esc_html($formID).'"></div>';
							$html .= '<input type="hidden" aria-label="'.esc_html($aria_label).'" id="kcgform-captcha-response-'.esc_html($formID).'" name="kcgform-captcha-response-'.esc_html($formID).'" />';
						} else {
							$html .= '<div id="kcgform-recaptcha-'.esc_html(base64_encode($field['field-id']).$uniqid).'" class="g-recaptcha brochure__form__captcha" data-sitekey="'.esc_html($sitekey).'"></div>';
						}
					$html .= '</div>';
				else:
					$html .= '';
				endif;
			    break;
	  		default:
				$label = isset($field['field-label']) ? esc_html(stripslashes($field['field-label'])) : '';
				$value = isset($field['default-value']) ? esc_html($field['default-value']) : '';
				$placeholder = isset($field['field-placeholder']) ? esc_html($field['field-placeholder']) : '';
				$customID = isset($field['field-custom-id']) && !empty($field['field-custom-id']) ? esc_html(' '.$field['field-custom-id']) : '';
				$customClass = isset($field['field-custom-class']) ? esc_html($field['field-custom-class']) : '';
				$required = ($field['field-required'] == 'yes') ? esc_html('required') : '';
				$reqpoint = ($field['field-required'] == 'yes') ? esc_html('*') : '';
				$aria_label = !empty($label) ? esc_html($label) : esc_html($placeholder);
				$uniqid = uniqid();
				$html .= '<div id="kcgform-field-wrapper-'.esc_html($field['field-id'].$uniqid).'" class="kcgform-field-wrapper '.esc_html($customClass).' '.esc_html($required).'" data-field-id="'.esc_html($field['field-id']).'">';
					$html .= !empty($label) ? '<label for="kcgform-text-'.esc_html(base64_encode($field['field-id']).$uniqid).'">'.esc_html($label).' <span>'.esc_html($reqpoint).'</span></label>' : '';
					$html .= '<input class="kcgform-field-input '.esc_html($fClass).'" type="text" aria-label="'.esc_html($aria_label).'" name="kcgform[fields]['.esc_html($field['field-id']).']" id="kcgform-text-'.esc_html(base64_encode($field['field-id']).$uniqid).esc_html($customID).'" value="'.esc_html($value).'" placeholder="'.esc_html($placeholder).'" '.esc_html($required).'>';
				$html .= '</div>';
		}
		return $html;
	}


	// KCG form check duplicate email callback function
	public function kcgform_duplicate_email_check() {
		// Check for nonce security      
		if ( !wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		global $wpdb;
		$table_name = $wpdb->prefix . 'kcgform_entries'; 
		$email = isset($_REQUEST['email-address']) ? $_REQUEST['email-address'] : '';
		$formID = isset($_REQUEST['kcgform-id']) ? base64_decode($_REQUEST['kcgform-id']) : '';
		$result = $wpdb->get_results ( "SELECT form_fields FROM  $table_name WHERE form_id = $formID and form_fields Like '%$email%' LIMIT 1" );
		if(count($result) > 0) {
			$status = true;
		} else {
			$status = false;
		}
		$response = array(
			'status'		=> $status,
			'field-data'	=> $result,
		);
		wp_send_json($response);
		wp_die();
	}


	// KCG form check email domain callback function
	public function kcgform_validate_email_domain_callback() {
		// Check for nonce security      
		if ( !wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$email = isset($_REQUEST['email-address']) ? $_REQUEST['email-address'] : '';
		$email = !empty($email) ? explode('@', $email) : '';
		$formID = isset($_REQUEST['kcgform-id']) ? base64_decode($_REQUEST['kcgform-id']) : '';
		$fieldID = isset($_REQUEST['field-id']) ?  esc_html($_REQUEST['field-id']) : '';
		$formContent = get_post_field('post_content', $formID);
		$kcgFields = json_decode($formContent, true);
		$kcgFieldLists = !empty($kcgFields['form-fields']) ? $kcgFields['form-fields'] : '';
		$key = array_search($fieldID, array_column($kcgFieldLists, 'field-id'));  
		$field_data = $kcgFieldLists[$key]['excludes-domain'];
		if(!empty($field_data) && !empty($email)) {
			$exclude_domain = explode(',', $field_data);
			$exclude_domain = array_map('trim', $exclude_domain);
			$email_ext = $email[1];
			if(in_array($email_ext, $exclude_domain)) {
				$status = true;
			} else {
				$status = false;
			}
		} else{
			$status = false;
		}
		$response = array(
			'status'		=> $status,
		);
		wp_send_json($response);
		wp_die();
	}


	// KCG form submission callback function
	public function kcgform_submission_callback_function() {
		// Check for nonce security      
		if ( !wp_verify_nonce( $_REQUEST['nonce'], 'ajax-nonce' ) ) {
			die ( 'Wrong!');
		}
		$mailchimpApi = sanitize_text_field(get_option('kcgform-mailchimp-api-key'));
		// $duplicate_entry = sanitize_text_field(get_option('kcgform-duplicate-email-submission'));
		$formdata = isset($_REQUEST['kcgform']) ? $_REQUEST['kcgform'] : '';
		$formID = isset($_REQUEST['kcgform-id']) ? base64_decode($_REQUEST['kcgform-id']) : '';
		$pageID = isset($_REQUEST['pageid']) ? base64_decode($_REQUEST['pageid']) : '';
		$cusBtnSub = isset($_REQUEST['custom-button-submission']) ? $_REQUEST['custom-button-submission'] : false;
		$fields = $formdata['fields'];

		$fields['page-id'] = $pageID;
		if(!empty($_FILES['kcgform'])) {
			$fields['files'] = $_FILES['kcgform'];
		}
		$source = isset($_REQUEST['source']) ? urldecode($_REQUEST['source']) : '';

		$error = $this->kcgform_submision_complete( $formID, $fields, $source );

		if($error['status'] == true) {
			$response = array(
				'status'	 => false,
				'type'		 => esc_html('message'),
				'message'	 => esc_html($error['message']),
			);
			wp_send_json_error($response);
			wp_die();
		}
		$response['error'] = $error;
		if( $error['status'] != true ) {
			$insertID = $this->kcgform_insert_entries($formID, $fields, $source);
		}
		if( !empty($mailchimpApi) && ($error['mailchimp-status'] == 'yes') && !empty($insertID) ) {
			$mailchimpStatus = $this->KCGFORM_add_mailchimp_subscription( $mailchimpApi, $formID, $fields );
		}

		$cusBtnOptions = $error['custom-button-settings'];
		if(!empty($cusBtnOptions) && $cusBtnOptions['custom-button-status'] == 'yes') {
			$cusRedirect = $cusBtnOptions['custom-button-redirect'];
		} else {
			$cusRedirect = '';
		}
		if( !empty($insertID) ) {
			$response = array(
				'status'	=> true,
				'type'		=> esc_html($error['type']),
				'message'	=> ($error['type'] == 'message') ? wp_kses_post($error['message']) : esc_url($error['message']),
				'download-file'	=> ($error['type'] == 'message') ? esc_url($error['download-file']) : '',
				'send-email'=> $error['send-email'],
				'insert-id' => $insertID,
				'page-id' => $pageID,
				'custom-button-settings' => (!empty($cusBtnOptions) && $cusBtnOptions['custom-button-status'] == 'yes') ? esc_url($cusRedirect) : '',
			);
		} else {
			$response = array(
				'status'	 => false,
				'type'		 => esc_html('message'),
				'message'	 => esc_html('Something is wrong to insert entry.'),
			);
		}
		wp_send_json_success($response);
		wp_die();
	}

	// KCG form submission validation
	protected function kcgform_submision_complete( $formid, $fields, $source ) {
		// $plugin_admin = new kcgform_admin( $this->plugin_name, $this->plugin_version );
		// $notification_condition_list = $plugin_admin->kcgform_notifications_conditions();
		$error = array();
		$formContent = get_post_field('post_content', $formid);
		$fieldData = json_decode($formContent, true);
		$formName = $fieldData['name'];
		$notification = $fieldData['notifications'];
		$confirmation = $fieldData['confirmations'];
		$cusSubmittion = isset($fieldData['settings']['custom-button-settings']) ? $fieldData['settings']['custom-button-settings'] : '';
		$cusSubmittion = !empty($cusSubmittion) ? $cusSubmittion[0] : '';
		$mailchimpSettings = isset($fieldData['mailchimps']) ? $fieldData['mailchimps'] : '';
		$mailchimpStatus = !empty($mailchimpSettings) ? $mailchimpSettings['mailchimp-enable'] : 'no';
		$formFields = $fieldData['form-fields'];
		$email_field_key = array_search('email', array_column($formFields, 'field-type'));

		if(!empty($email_field_key)) {
			$email_fields = $formFields[$email_field_key];
			if( isset($email_fields['validate-domain']) && $email_fields['validate-domain'] == 'yes') {
				$ex_domain_list = explode(',', $email_fields['excludes-domain']);
				$ex_domain_list = array_map('trim', $ex_domain_list);
				$email_extract = implode(',', $fields);
				$pattern = '/[a-z0-9_\-\+\.]+@[a-z0-9\-]+\.([a-z]{2,4})(?:\.[a-z]{2})?/i';
    			preg_match_all($pattern, $email_extract, $matches);
    			if(is_array($matches[0]) && !empty($matches[0])) {
	    			foreach($matches[0] as $mail){
	    				$email_domain = explode('@', $mail);
						if(!empty($mail) && in_array($email_domain[1], $ex_domain_list)) {
							$error['status'] = true;
							$error['type'] = 'message';
							$error['message'] = 'This email is not supported. Please use a business email.';
							return $error;
						}
					}
    			}
			}
		}

		if(!empty($notification) && empty($error)) {
			foreach($notification as $notify) {
				if($notify['notification-enable'] == 'yes') {
					$headers = array();
					$notificationi_status = true;
					$condition = isset($notify['btn-condition-enable']) ? esc_html($notify['btn-condition-enable']) : '';
					$notification_condition = isset($notify['notification-conditions']) ? $notify['notification-conditions'] : '';

					if($notify['send-email-type'] == 'email') {
						$tomail = $this->kcgform_get_send_email($notify['send-email'], $fields);
					} else {
						$tomail = $this->kcgform_get_field_email_by_id($notify['send-field-email'], $fields);
					}

					if($condition == 'yes' && ($notify['noditication-title'] != 'Admin Notification') ) {
						if( in_array( 'client-not-exist', $notification_condition ) ) {
							$entry_exist = $this->kcgform_check_client_existance( $tomail );
							if($entry_exist == true) {
								$notificationi_status = false;
							}
						} 

						if ( in_array( 'client-exist', $notification_condition ) ) {
							$entry_exist = $this->kcgform_check_client_existance( $tomail );
							if($entry_exist != true) {
								$notificationi_status = false;
							}
						} 

						if ( in_array( 'login-client', $notification_condition ) ) {
							if(!is_user_logged_in()) {
								$notificationi_status = false;
							}
						}
					}

					if( $notificationi_status == false ) {
						continue;
					}

					$subject = $this->kcgform_get_email_subject($notify['email-subject'], $fields, $formName);
					$fromname = $this->kcgform_get_from_name($notify['from-name'], $fields);
					$fromemail = $this->kcgform_get_from_email($notify['from-email'], $fields);
					$attachments = array();
					if(!empty($fields['files'])){
						$files = $fields['files']['name']['fields'];
						$filesPath = $fields['files']['tmp_name']['fields'];
						foreach($filesPath as $key => $path){
							if($path != '') {
								move_uploaded_file( $path, KCGFORM_ATTACHMENT.basename( $files[$key] ) );
								$attachments[$key] = KCGFORM_ATTACHMENT.basename( $files[$key] );
							}
						}
					}
					$headers[] = 'Content-Type: text/html; charset=UTF-8';
					$headers[] = 'From: '.esc_html($fromname).' <'.sanitize_email($fromemail).'>';
					$replyEmail = is_email($notify['email-reply']) ? $notify['email-reply'] : $this->kcgform_get_reply_email($notify['email-reply'], $fields);
					if(!empty($replyEmail)) {
						$headers[] = 'Reply-To: '.sanitize_email($replyEmail);
					}
					$emailMessage = isset($notify['email-message']) ? $notify['email-message'] : '';
					$emailMessage = stripslashes($emailMessage);
					$emailMessage = str_replace('[current_year]', date('Y'), $emailMessage);

					if( strpos($emailMessage, '[page_title]') !== false ){
						$page_ID = (int) $fields['page-id'];
						$pageName = $this->kcgform_get_page_title_by_id($page_ID);
						$emailMessage = str_replace('[page_title]', $pageName, $emailMessage);
					}

					if( strpos($emailMessage, '[page_url]') !== false ){
						$page_ID = (int) $fields['page-id'];
						$pageName = $this->kcgform_get_page_link_by_id($page_ID);
						$emailMessage = str_replace('[page_url]', $pageName, $emailMessage);
					}

					if( strpos($emailMessage, '[source_url]') !== false ){
						$source_url = '<a href="'.esc_url($source).'">'.esc_url($source).'</a>';
						$emailMessage = str_replace('[source_url]', $source_url, $emailMessage);
					}

					preg_match_all( '@\[([^<>&/\[\]\x00-\x20=]++)\]@', $emailMessage, $shortcodes );
					$shortcodes = $shortcodes[0];
					$message = '';
					if(!empty($shortcodes)){
						foreach($shortcodes as $short => $shortcode) {
							if($shortcode !=  '[all_fields]' && $shortcode !=  '[form_title]') {
								$shortID = explode('_', $shortcode);
								$shortID = end($shortID);
								$shortID = filter_var($shortID, FILTER_SANITIZE_NUMBER_INT);
								$emailMessage = str_replace($shortcode, isset($fields[$shortID]) ? $fields[$shortID] : esc_html($shortcode), $emailMessage);
							}
						}
						$emailMessage = str_replace('[form_title]', $formName, $emailMessage);
					}
					if (strpos($emailMessage, '[all_fields]') !== false) {
						unset($fields["page-id"]);
						foreach($fields as $fieldKey => $value) {
							$fieldName = $this->kcgform_submision_field_name($fieldKey, $formFields);
							if($fieldName['field-label'] != '') {
								$fieldLabel = $fieldName['field-label'];
							} else if(array_key_exists('field-placeholder', $fieldName) && $fieldName['field-placeholder'] != '') {
								$fieldLabel = $fieldName['field-placeholder'];
							} else {
								$fieldLabel = esc_html('Field ID '. $fieldName['field-id']);
							}
							if( $fieldKey != 'files' ){
								if($fieldName['field-type'] == 'kcgform-name') {
									$message .= '<p>First Name : '.$value['fname'].'</p>';
									$message .= '<p>Last Name : '.$value['lname'].'</p>';
									$message .= '<p>Full Name : '.$value['fullname'].'</p>';
								} else {
									$fieldContent = (is_array($value)) ? esc_html(implode(', ', $value)) : esc_html($value);
									$message .= '<p>'.esc_html(wp_unslash($fieldLabel)).' : '.$fieldContent.'</p>';
								}
							} else {
								foreach($files as $attKey => $attch) {
									$message .= '<p>'.esc_html(wp_unslash($fieldLabel)).' : <a href="'.esc_url(KCGFORM_ATTACHMENT_URL.esc_html(basename( $files[$attKey] ))).'">'.esc_html(basename( $files[$attKey] )).'</a></p>';
								}
							}
						}
						$emailMessage = str_replace('[all_fields]', $message, $emailMessage);
					}
					if($notify['noditication-title'] == 'Admin Notification') {
						$sendNotification = wp_mail( $tomail, $subject, wp_kses_post($emailMessage), $headers, $attachments );
					} else {
						$sendNotification = wp_mail( $tomail, $subject, wp_kses_post($emailMessage), $headers );
					}
				}
			}
			// foreach($attachments as $attach) {
			// 	unlink($attach);
			// }
			if($confirmation['confirmation-type'] == 'message'){
				$conValue = $confirmation['confirmation-value']['confirmations-message'];
			} else if($confirmation['confirmation-type'] == 'page') {
				$redirect = get_the_permalink($confirmation['confirmation-value']);
				$conValue = esc_url($redirect);
			} else {
				$conValue = esc_url($confirmation['confirmation-value']);
			}
			if($sendNotification) {
				$error['status'] = false;
				$error['type'] = esc_html($confirmation['confirmation-type']);
				$error['message'] = ($confirmation['confirmation-type'] == 'message') ? wp_kses_post($conValue) : esc_url($conValue);
				if($confirmation['confirmation-type'] == 'message') {
					$confAttachment = esc_html($confirmation['confirmation-value']['confirmations-download']);
					$error['download-file'] = !empty($confAttachment) ? esc_url(wp_get_attachment_url($confAttachment)) : '';
				}
				$error['send-email'] = $tomail;
				$error['mailchimp-status'] = $mailchimpStatus;
				$error['custom-button-settings'] = $cusSubmittion;
			} else {
				$error['status'] = true;
				$error['type'] = 'message';
				$error['message'] = ($sendNotification == false) ? 'Email not send. Something is wrong with SMTP.' : '';
			}
		} else {
			$error['status'] = true;
			$error['type'] = 'message';
			$error['message'] = 'No email notification setup.';
		}
		return $error;
	}


	// KCG form check client exist or not function
	public function kcgform_check_client_existance( $email ) {
		global $wpdb;
		// $email = is_array($email) ? implode('', $email) : $email;
		$table_name = $wpdb->prefix . 'kcgform_entries'; 
		$result = $wpdb->get_results ( "SELECT form_fields FROM  $table_name WHERE form_fields Like '%$email%' LIMIT 1" );
		if(count($result) > 0) {
			$status = true;
		} else {
			$status = false;
		}
		
		return $status;
	}


	// KCG MAILCHIMP SUBSCRIPTION ADD
	public function KCGFORM_add_mailchimp_subscription( $mailchimpApi, $formid, $fields ) {
		$postContent = get_post_field('post_content', $formid);
		$postData = json_decode($postContent, true);
		$mailchimpData = $postData['mailchimps'];
		$listID = $mailchimpData['mailchimp-list'];
		$mailchimpFields = $mailchimpData['mailchimps-data'];
		if(!empty($mailchimpFields)) {
			$mergeField = array();
			$email = '';
			foreach($mailchimpFields as $value) {
				$fieldID = base64_decode($value['field-id']);
				if($value['mailchimp-field-name'] == 'tags') {
					$tags = explode(',', $fields[$fieldID]);
				}
				if (!filter_var($fields[$fieldID], FILTER_VALIDATE_EMAIL)) {
					$mergeField[$value['mailchimp-field-name']] = $fields[$fieldID];
				} else if(filter_var($fields[$fieldID], FILTER_VALIDATE_EMAIL)) {
					$email = $fields[$fieldID];
				}
			}

			if( !empty($email) && !empty($mailchimpApi) && !empty($listID) ) {
				$data_center = substr($mailchimpApi, strpos($mailchimpApi,'-')+1);
				$url = 'https://'. $data_center .'.api.mailchimp.com/3.0/lists/'. $listID .'/members';
				$tags = isset($tags) ? $tags : array();

				$json = json_encode([
				    'email_address' => $email,
				    'tags'			=> $tags,
				    'merge_fields'  => $mergeField,
				    'status'        => 'subscribed', //pass 'subscribed' or 'pending'
				]);
				try {
				    $ch = curl_init($url);
				    curl_setopt($ch, CURLOPT_USERPWD, 'user:' . $mailchimpApi);
				    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
				    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
				    curl_setopt($ch, CURLOPT_POST, 1);
				    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
				    curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
				    $result = curl_exec($ch);
				    $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
				    curl_close($ch);
				 
				    if (200 == $status_code) {
						$args = array (
							'status'		=> true,
							'status-code'	=> $status_code,
							'message'		=> 'Successfully added on mailchimp list'
						);
				    }
				    if (400 == $status_code) {
						$args = array (
							'status'		=> false,
							'status-code'	=> $status_code,
							'message'		=> 'Invalid format or already used email address.'
						);
				    }
				    if (401 == $status_code) {
						$args = array (
							'status'		=> false,
							'status-code'	=> $status_code,
							'message'		=> 'API Key Invalid.'
						);
				    }
				} catch(Exception $e) {
					$args = array (
						'status'	=> false,
						'message'	=> $e->getMessage()
					);
				}
			} else {
				$args = array (
					'status'	=> false,
					'message'	=> 'Something is wrong in api or list or form email field.'
				);
			}
		} else {
			$args = array (
				'status'	=> false,
				'message'	=> 'No merge fields found with mailchimp.'
			);
		}
		return $args;
	}


	// KCG form insert entries
	protected function kcgform_insert_entries($formid, $fields, $source){
		global $wpdb;
		
		$ipaddress = $_SERVER['REMOTE_ADDR'];
		if ($_SERVER['HTTP_HOST'] == 'localhost' || $_SERVER['HTTP_HOST'] == '127.0.0.1') {
			$ipaddress = '127.0.0.1';
		}
		$browser = $_SERVER['HTTP_USER_AGENT'];
		
		// if(!empty($ipaddress)) {
		// 	$details = unserialize(file_get_contents('http://www.geoplugin.net/php.gp?ip='.$ipaddress));
		// }
				
		$sys_info = array(
			'id_address'			=> $ipaddress,
			'source'		=> $source,
			'browser'		=> $this->kcgform_get_browser_name($browser),
			'system'		=> $this->kcgform_get_operating_system_name($browser),
		);
		$sys_data = json_encode($sys_info);
		
		$table_name = $wpdb->prefix . 'kcgform_entries'; 
		if(empty($formid)) {
			return;
		}
		if(!empty($fields['files'])) {
			$attachments = array();
			$files = $fields['files']['name']['fields'];
			if(!empty($files)) {
				foreach($files as $key => $name){
					if($name != '') {
						$tempName = explode('.', $files[$key]);
						$newfilename = esc_html($tempName[0]).'-'. rand() . '.' . end($tempName);
						rename(KCGFORM_ATTACHMENT.esc_html($files[$key]), KCGFORM_ATTACHMENT.esc_html($newfilename));
						$attachments[$key] = array('path' => KCGFORM_ATTACHMENT.esc_html($newfilename), 'url' => esc_url(KCGFORM_ATTACHMENT_URL.esc_html($newfilename)), 'field-id' => $key);
					}
				}
			}
		} else {
			$attachments = '';
		}
		unset($fields['files']);
		if(!empty($attachments)) {
			$fields['attachments'] = $attachments;
		}
		$fieldData = json_encode($fields);
		$data = array('form_id' => esc_html($formid), 'form_fields' => $fieldData, 'status' => 'publish', 'visitor_ip' => $sys_data, 'created_time' => date('Y-m-d h:i:s') );
		$wpdb->insert($table_name, $data);
		$insertid = $wpdb->insert_id;
		return $insertid;
	}


	// KCG get field email by field ID
	protected function kcgform_get_field_email_by_id($fieldID, $fields) {
		if(empty($fieldID)) {
			return;
		}
		$email = $fields[$fieldID];
		return $email;
	}

	// KCG form send notification to email
	protected function kcgform_get_send_email($sendto, $fields){
		if(empty($sendto)){
			return;
		}
		if( isset($sendto) && strpos($sendto, '[admin_email]') !== false ) {
			$email = sanitize_email(str_replace($sendto, get_option( 'admin_email' ), $sendto));
		} else {
			$email = explode(',', $sendto);
		}
		return $email;
	}


	// KCG form get notification subject
	protected function kcgform_get_email_subject($subject, $fields, $title){
		if( strpos($subject, '[form_title]') !== false ){
			$subject = esc_html(str_replace('[form_title]', $title, $subject));
		} else if( strpos($subject, '[page_title]') !== false ){
			$pageID = (int) $fields['page-id'];
			$title = $this->kcgform_get_page_title_by_id($pageID);
			$subject = esc_html(str_replace('[page_title]', $title, $subject));
		} else if( isset($subject) && strpos($subject, '[field') !== false ) {
			$subject = esc_html($this->kcgform_get_field_value_by_id($subject, $fields));
		} else if( isset($subject) && strpos($subject, '[form_title]') === false ) {
			$subject = esc_html($subject); 
		} else {
			$subject = esc_html('New email from '.$title);
		}
		return $subject;
	}

	// KCG Form get page title by ID
	protected function kcgform_get_page_title_by_id($id) {
	    $yoast_title = get_post_meta($id, '_yoast_wpseo_title', true);
	    $title = strstr($yoast_title, '%%', true);
	    if (empty($title)) {
	        $title = esc_html(get_the_title($id));
	    }
	    return $title;
	}

	// KCG Form get page Link by ID
	protected function kcgform_get_page_link_by_id($id){
		$url = esc_url(get_the_permalink($id));
		$url = '<a href="'.esc_url($url).'">'.esc_url($url).'</a>';
		return $url;
	}

	// KCG form get notification from name
	protected function kcgform_get_from_name($fromname, $fields){
		if( isset($fromname) && strpos($fromname, '[field') !== false ){
			$fromname = esc_html($this->kcgform_get_field_value_by_id($fromname, $fields));
		} else if( isset($fromname) && strpos($fromname, '[field') === false ){
			$fromname = esc_html($fromname);
		} else {
			$fromname = esc_html(get_bloginfo( 'name' ));
		}
		return $fromname;
	}

	// KCG form get notification from email
	protected function kcgform_get_from_email($from, $fields){
		if( strpos($from, '[admin_email]') !== false ){
			$from = sanitize_email(str_replace($from, get_option( 'admin_email' ), $from));
		} else if( isset($from) && !filter_var($from, FILTER_VALIDATE_EMAIL) && strpos($from, '[field') !== false ){
			$from = sanitize_email($this->kcgform_get_field_value_by_id($from, $fields));
		} else if( isset($from) && filter_var($from, FILTER_VALIDATE_EMAIL) ){
			$from = sanitize_email($from);
		} else {
			$from = sanitize_email(get_option( 'admin_email' ));
		}
		return $from;
	}

	// KCG form get reply email
	protected function kcgform_get_reply_email($reply, $fields){
		if( isset($reply) && filter_var($reply, FILTER_VALIDATE_EMAIL) ) {
			$reply = sanitize_email($reply);
		} else if( strpos($reply, '[admin_email]') !== false ){
			$replyTo = esc_html(str_replace('[admin_email]', get_option( 'admin_email' ), $reply));
			$reply = sanitize_email($replyTo);
		} else {
			$replyTo = $this->kcgform_get_field_value_by_id($reply, $fields);
			$reply = sanitize_email($replyTo);
		}
		return $reply;
	}

	// KCG form get field name by id
	protected function kcgform_submision_field_name($fieldID, $formFields){
		$arrayKey = array_search($fieldID, array_column($formFields, 'field-id'));
		if(array_key_exists($arrayKey, $formFields)) {
			return $formFields[$arrayKey];
		} else {
			return '';
		}
	}


	// KCG form field value by field id
	protected function kcgform_get_field_value_by_id($str, $fields){
		if(!empty($str) && strpos($str, '[field') !== false) {
			$fieldID = explode('_', $str);
			$fieldID = end($fieldID);
			$fieldID = filter_var($fieldID, FILTER_SANITIZE_NUMBER_INT);
			$reply = $fields[$fieldID];
		} else {
			$reply = $str;
		}
		return $reply;
	}
	 
	// GET BROWSER NAME
	public function kcgform_get_browser_name($info){
		$browser = 'N/A';
		$browsers = [
			'/msie/i' => 'Internet explorer',
			'/firefox/i' => 'Firefox',
			'/safari/i' => 'Safari',
			'/chrome/i' => 'Chrome',
			'/edge/i' => 'Edge',
			'/opera/i' => 'Opera',
			'/mobile/i' => 'Mobile browser',
		];

		foreach ($browsers as $regex => $value) {
			if (preg_match($regex, $info)) {
				$browser = $value;
			}
		}

		return $browser;
	}
	 
	// GET OPERATING SYSTEM NAME
	public function kcgform_get_operating_system_name($info) {
		$system = 'Unknown Operating System';

		//Get the operating_system name
		if($info) {
			if (preg_match('/linux/i', $info)) {
				$system = 'Linux';
			} elseif (preg_match('/macintosh|mac os x|mac_powerpc/i', $info)) {
				$system = 'Mac';
			} elseif (preg_match('/windows|win32|win98|win95|win16/i', $info)) {
				$system = 'Windows';
			} elseif (preg_match('/ubuntu/i', $info)) {
				$system = 'Ubuntu';
			} elseif (preg_match('/iphone/i', $info)) {
				$system = 'IPhone';
			} elseif (preg_match('/ipod/i', $info)) {
				$system = 'IPod';
			} elseif (preg_match('/ipad/i', $info)) {
				$system = 'IPad';
			} elseif (preg_match('/android/i', $info)) {
				$system = 'Android';
			} elseif (preg_match('/blackberry/i', $info)) {
				$system = 'Blackberry';
			} elseif (preg_match('/webos/i', $info)) {
				$system = 'Mobile';
			}
		} else {
			$system = php_uname('s');
		}

		return $system;
	}


	// MAILTRAP FUNCTION
	public function mailtrap($phpmailer) {
  	  	$phpmailer->isSMTP();
	  	$phpmailer->Host = 'smtp.mailtrap.io';
	  	$phpmailer->SMTPAuth = true;
	  	$phpmailer->Port = 2525;
	  	$phpmailer->Username = 'd8dd725ecb6f09';
	  	$phpmailer->Password = '50fb26c3655bd6';
	}
}

// KCG Form Apply Filter
if ( ! function_exists( 'kcgform_apply_filters' ) ) {
	function kcgform_apply_filters( $filter, $value ){
		$args 	= func_get_args();

		if ( is_array( $filter ) ) {
			$modifiers = array_splice( $filter, 1, count( $filter ) );
			$filter    = $filter[0];
			$args      = array_slice( $args, 2 );
		} else {
			$modifiers = ! is_array( $value ) ? array( $value ) : $value;
			$value     = $args[2];
			$args      = array_slice( $args, 3 );
		}

		// Add an empty modifier so the base filter will be applied as well
		array_unshift( $modifiers, '' );

		$args = array_pad( $args, 10, null );

		// Apply modified versions of filter
		foreach ( $modifiers as $modifier ) {
			$modifier = kcgform_rgblank( $modifier ) ? '' : sprintf( '_%s', $modifier );
			$filter   .= $modifier;
			$value    = apply_filters( $filter, $value, $args[0], $args[1], $args[2], $args[3], $args[4], $args[5], $args[6], $args[7], $args[8], $args[9] );
		}
		return $value;
	}
}

if ( ! function_exists( 'kcgform_rgblank' ) ) {
	/**
	 * Checks if the string is empty
	 *
	 * @since  Unknown
	 * @access public
	 *
	 * @param string $text The string to check.
	 *
	 * @return bool True if empty.  False otherwise.
	 */
	function kcgform_rgblank( $text ) {
		return empty( $text ) && ! is_array( $text ) && strval( $text ) != '0';
	}
}