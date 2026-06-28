<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/inc/smtp
 */

/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.2.5
 * @package    kcgform
 * @subpackage kcgform/inc/smtp
 * @author    Kings Crest Global <info@kingscrestglobal.com>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}


// Define SMTP USER
if ( ! defined( 'SMTP_USER' ) ) {
    define( 'SMTP_USER', 'mukul@kingscrestglobal.com' );  // Username to use for SMTP authentication
}

// Define SMTP password
if ( ! defined( 'SMTP_PASS' ) ) {
	define( 'SMTP_PASS',   'Nexus20@0' );       // Password to use for SMTP authentication
}

// Define SMTP host
if ( ! defined( 'SMTP_HOST' ) ) {
    define( 'SMTP_HOST',   'smtp.gmail.com' );    // The hostname of the mail server
}

// Define SMTP from
if ( ! defined( 'SMTP_FROM' ) ) {
    define( 'SMTP_FROM',   'mukul@kingscrestglobal.com' ); // SMTP From email address
}

// Define SMTP name
if ( ! defined( 'SMTP_NAME' ) ) {
    define( 'SMTP_NAME',   get_bloginfo( 'name' ) );    // SMTP From name
}

// Define SMTP port
if ( ! defined( 'SMTP_PORT' ) ) {
    define( 'SMTP_PORT',   '587' );                  // SMTP port number - likely to be 25, 465 or 587
}

// Define SMTP port
if ( ! defined( 'SMTP_SECURE' ) ) {
    define( 'SMTP_SECURE', 'tls' );                 // Encryption system to use - ssl or tls
}

// Define SMTP auth
if ( ! defined( 'SMTP_AUTH' ) ) {
    define( 'SMTP_AUTH',    true );                 // Use SMTP authentication (true|false)
}

// Define SMTP debug
if ( ! defined( 'SMTP_DEBUG' ) ) {
    define( 'SMTP_DEBUG',   0 );                    // for debugging purposes only set to 1 or 2
}


add_action( 'phpmailer_init', 'send_smtp_email' );
function send_smtp_email( $phpmailer ) {
    if ( true === $some_criteria ) {
        if ( ! is_object( $phpmailer ) ) {
            $phpmailer = (object) $phpmailer;
        }
        $phpmailer->Mailer     = 'smtp';
        $phpmailer->Host       = SMTP_HOST;
        $phpmailer->SMTPAuth   = SMTP_AUTH;
        $phpmailer->Port       = SMTP_PORT;
        $phpmailer->Username   = SMTP_USER;
        $phpmailer->Password   = SMTP_PASS;
        $phpmailer->SMTPSecure = SMTP_SECURE;
        $phpmailer->From       = SMTP_FROM;
        $phpmailer->FromName   = SMTP_NAME;
    }
}