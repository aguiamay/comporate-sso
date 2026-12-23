<?php
/**
 * Plugin Name: Corporate SSO
 * Description: Foundation for corporate OpenID Connect authentication.
 * Version: 0.1.0
 * Requires PHP: 8.3
 *
 * @package CorporateSso
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/vendor/autoload.php';

add_action( 'plugins_loaded', array( \CorporateSso\Bootstrap\Plugin::class, 'boot' ) );
