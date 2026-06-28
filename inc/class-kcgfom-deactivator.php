<?php
/**
 * Fired during plugin deactivation
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/inc
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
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

class kcgform_deactivate_init {
	public static function kcgform_deactivate() {

	}
}