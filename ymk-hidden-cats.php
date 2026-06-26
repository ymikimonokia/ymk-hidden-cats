<?php
/**
 * Plugin Name: YMK Hidden Cats
 * Plugin URI: https://github.com/ymikimonokia/ymk-hidden-cats
 * GitHub Plugin URI: https://github.com/ymikimonokia/ymk-hidden-cats
 * Description: Oculta categorías de producto en el frontend de WooCommerce: loop de tienda, widgets y get_terms(). Expone ymk_hidden_cats_get_slugs() para que otros plugins (ymk-search, ymk-woo-extra) lean la configuración.
 * Version: 1.0.0
 * Author: Agencia Libre
 * Author URI: https://agencialibre.es
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'YMK_HIDDEN_CATS_VERSION', '1.0.0' );
define( 'YMK_HIDDEN_CATS_DIR', plugin_dir_path( __FILE__ ) );

require_once YMK_HIDDEN_CATS_DIR . 'updater/class-ymk-hidden-cats-updater.php';
require_once YMK_HIDDEN_CATS_DIR . 'includes/hidden-cats.php';
require_once YMK_HIDDEN_CATS_DIR . 'admin/settings.php';

add_action( 'plugins_loaded', [ 'YMK_Hidden_Cats_Updater', 'init' ], 5 );
add_action( 'plugins_loaded', [ 'YMK_Hidden_Cats_Updater', 'validate_license' ], 10 );

add_action( 'plugins_loaded', function() {
    if ( function_exists( 'YMK_GitHub_Updater\init_updater' ) ) {
        \YMK_GitHub_Updater\init_updater( [
            'slug'        => 'ymk-hidden-cats',
            'plugin_file' => 'ymk-hidden-cats/ymk-hidden-cats.php',
            'repository'  => 'ymikimonokia/ymk-hidden-cats',
            'dev_mode'    => true,
        ] );
    }
}, 6 );

add_filter( 'plugin_action_links_ymk-hidden-cats/ymk-hidden-cats.php', function( $links ) {
    array_unshift( $links, '<a href="' . admin_url( 'options-general.php?page=ymk-hidden-cats' ) . '">' . __( 'Ajustes', 'ymk-hidden-cats' ) . '</a>' );
    return $links;
} );

register_activation_hook( __FILE__, function() {
    if ( get_option( 'ymk_hidden_cats_slugs' ) === false ) {
        update_option( 'ymk_hidden_cats_slugs', [] );
    }
    if ( get_option( 'ymk_hidden_cats_include_children' ) === false ) {
        update_option( 'ymk_hidden_cats_include_children', '1' );
    }
    set_transient( 'ymk_hidden_cats_activation_redirect', 1, 30 );
} );

add_action( 'admin_init', function() {
    if ( get_transient( 'ymk_hidden_cats_activation_redirect' ) ) {
        delete_transient( 'ymk_hidden_cats_activation_redirect' );
        wp_safe_redirect( admin_url( 'options-general.php?page=ymk-hidden-cats' ) );
        exit;
    }
} );
