<?php
/**
 * Uninstall cleanup.
 *
 * @package AnyOAuth_Login
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'anyoauth_login_settings' );
