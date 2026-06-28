<?php
/**
 * Plugin Name:       KCG Form
 * Plugin URI:        https://kingscrestglobal.com/
 * Description:       A plugin for custom form building
 * Version:           1.2.5
 * Requires at least: 5.0
 * Requires PHP:      7.3
 * Author:            Team KCG
 * Author URI:        https://kingscrestglobal.com/
 * Text Domain:       kcgform
 * License:           GPL v2 or later
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}


/**
 * Currently plugin version.
 * Start at version 1.2.5 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */

// Plugin version.
if ( ! defined( 'KCGFORM_VERSION' ) ) {
    define( 'KCGFORM_VERSION', '1.2.5' );
}

// Plugin Folder Path.
if ( ! defined( 'KCGFORM_DIR' ) ) {
    define( 'KCGFORM_DIR', plugin_dir_path( __FILE__ ) );
}

// Plugin Folder URL.
if ( ! defined( 'KCGFORM_DIR_URL' ) ) {
    define( 'KCGFORM_DIR_URL', plugin_dir_url( __DIR__ ) );
}

// Plugin Root File URL.
if ( ! defined( 'KCGFORM_URL' ) ) {
    define( 'KCGFORM_URL', plugins_url( '/', __FILE__ ) );
}

// Plugin Root File Path.
if ( ! defined( 'KCGFORM_PATH' ) ) {
    define( 'KCGFORM_PATH', plugin_basename( __FILE__ ) );
}

// Plugin attachment path
if( ! defined('KCGFORM_ATTACHMENT') ) {
    $kcgupload = wp_upload_dir();
    $kcgupload_dir = $kcgupload['basedir'];
    $kcgupload_dir = $kcgupload_dir . '/kcgform-attachments/';
    if (! is_dir($kcgupload_dir)) {
       mkdir( $kcgupload_dir, 0700 );
    }
    define( 'KCGFORM_ATTACHMENT', $kcgupload_dir );
}

// Plugin attachment url
if( ! defined('KCGFORM_ATTACHMENT_URL') ) {
    $kcguploadurl = wp_upload_dir();
    define( 'KCGFORM_ATTACHMENT_URL', esc_url($kcguploadurl['baseurl'].'/kcgform-attachments/') );
}


/**
 * The code that runs during plugin activation.
 * This action is documented in inc/class-kcgfom-activation.php
 */
function kcgform_activation_function() {
    require_once KCGFORM_DIR . 'inc/class-kcgfom-activation.php';
    kcgform_activations_init::kcgform_activate();
}
register_activation_hook( __FILE__, 'kcgform_activation_function' );


/**
 * The code that runs during plugin deactivation.
 * This action is documented in inc/class-coralnest-deactivator.php
 */
function kcgform_deactivator_plugin() {
    require_once KCGFORM_DIR. 'inc/class-kcgfom-deactivator.php';
    kcgform_deactivate_init::kcgform_deactivate();
}
register_deactivation_hook( __FILE__, 'kcgform_deactivator_plugin' );

/**
 * The code that runs during plugin uninstall.
 * This action is documented in uninstall.php
 */
function kcgform_uninstall_plugin() {
    require_once KCGFORM_DIR. 'uninstall.php';
}
register_uninstall_hook( __FILE__, 'kcgform_uninstall_plugin' );


/**
 * The code that runs during plugin activation.
 * This action is documented in inc/class-miyn-core-init.php
 */
require_once KCGFORM_DIR . 'inc/class-kcgform-init.php';


/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.2.5
 */
function kcgform_run() {
    $plugin = new kcgform_features_init();
    $plugin->run();
}
kcgform_run();


