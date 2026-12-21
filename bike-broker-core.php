<?php
/**
 * Plugin Name: Bike Broker Core
 * Description: Modelo de contenido de Bike Broker: ofertas, cobertura, referencias de precios y FAQs con ACF.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Bike Broker
 * License: GPL-2.0-or-later
 * Text Domain: bike-broker-core
 */

defined( 'ABSPATH' ) || exit;

define( 'BB_CORE_VERSION', '1.0.0' );
define( 'BB_CORE_PATH', plugin_dir_path( __FILE__ ) );

require_once BB_CORE_PATH . 'includes/content-types.php';
require_once BB_CORE_PATH . 'includes/fields.php';
require_once BB_CORE_PATH . 'includes/validation.php';
require_once BB_CORE_PATH . 'includes/api.php';
require_once BB_CORE_PATH . 'includes/admin.php';

add_action( 'init', 'bb_core_register_content', 5 );
add_action( 'acf/init', 'bb_core_register_fields' );
add_action( 'admin_notices', 'bb_core_acf_notice' );

function bb_core_activate() {
    bb_core_register_content();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'bb_core_activate' );

function bb_core_deactivate() {
    foreach ( array( 'bb_offer', 'bb_price_reference', 'bb_faq' ) as $type ) {
        unregister_post_type( $type );
    }
    foreach ( array( 'bb_bike_type', 'bb_brand', 'bb_location', 'bb_source' ) as $taxonomy ) {
        unregister_taxonomy( $taxonomy );
    }
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'bb_core_deactivate' );

function bb_core_acf_notice() {
    if ( function_exists( 'acf_add_local_field_group' ) || ! current_user_can( 'activate_plugins' ) ) {
        return;
    }
    echo '<div class="notice notice-warning"><p><strong>Bike Broker Core:</strong> activá Advanced Custom Fields (gratuito o Pro) para editar los campos. Los tipos de contenido permanecen disponibles. <a href="' . esc_url( 'https://www.advancedcustomfields.com/download/' ) . '" target="_blank" rel="noopener noreferrer">Descargar ACF oficial</a>.</p></div>';
}
