<?php
/**
 * Plugin Name:       AstraVita Theme
 * Plugin URI:        https://github.com/kangarooo/astravita-theme-plugin
 * Description:       The AstraVita bar: one top menu on every site of the network (main site, member sites, sign-up and login) in the AstraVita theme's design. Live message and notification counts.
 * Version:           0.1.0
 * Requires at least: 6.3
 * Requires PHP:      8.0
 * Network:           true
 * Author:            ASTRA VITA
 * License:           GPL-2.0-or-later
 * Text Domain:       astravita-theme
 *
 * Works with any theme. Uses the AstraVita ID plugin when it is active (kids
 * accounts, "Create my site").
 */

defined( 'ABSPATH' ) || exit;

const AVTP_VERSION = '0.1.0';
define( 'AVTP_DIR', plugin_dir_path( __FILE__ ) );
define( 'AVTP_URL', plugin_dir_url( __FILE__ ) );

require_once AVTP_DIR . 'includes/class-bar.php';

add_action( 'plugins_loaded', array( 'AVTP_Bar', 'init' ) );
