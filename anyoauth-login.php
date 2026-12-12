<?php
/**
 * Plugin Name:       AnyOAuth Login
 * Plugin URI:        https://anyoauth.com/docs/integrations/wordpress/
 * Description:       Sign in with Google, GitHub or passwordless email through AnyOAuth.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            AnyOAuth
 * Author URI:        https://anyoauth.com
 * License:           MIT
 * License URI:       https://opensource.org/license/mit
 * Text Domain:       anyoauth-login
 * Domain Path:       /languages
 *
 * @package AnyOAuth_Login
 */

defined( 'ABSPATH' ) || exit;

define( 'ANYOAUTH_LOGIN_VERSION', '0.1.0' );
define( 'ANYOAUTH_LOGIN_FILE', __FILE__ );
define( 'ANYOAUTH_LOGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once ANYOAUTH_LOGIN_DIR . 'includes/class-anyoauth-client.php';
require_once ANYOAUTH_LOGIN_DIR . 'includes/class-anyoauth-settings.php';
require_once ANYOAUTH_LOGIN_DIR . 'includes/class-anyoauth-plugin.php';

/**
 * Create default options without overwriting an existing configuration.
 */
function anyoauth_login_activate(): void {
	if ( false === get_option( AnyOAuth_Settings::OPTION, false ) ) {
		add_option( AnyOAuth_Settings::OPTION, AnyOAuth_Settings::defaults() );
	}
}
register_activation_hook( __FILE__, 'anyoauth_login_activate' );

AnyOAuth_Plugin::instance();
