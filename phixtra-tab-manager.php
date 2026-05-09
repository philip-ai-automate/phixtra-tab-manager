<?php
/**
 * Plugin Name: Phixtra Tab Manager
 * Plugin URI:  https://profitbuyz.com
 * Description: Manage WooCommerce product tabs — global layouts and per-product overrides. Reads existing woocommerce-tab-manager data with zero migration.
 * Version:     1.0.0
 * Author:      Phixtra
 * License:     GPL-3.0
 * WC requires at least: 3.9.4
 * WC tested up to: 9.0.0
 */

defined( 'ABSPATH' ) || exit;

// Declare compatibility with WooCommerce features this plugin doesn't affect.
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );

define( 'PTM_VERSION', '1.0.0' );
define( 'PTM_FILE',    __FILE__ );
define( 'PTM_DIR',     plugin_dir_path( __FILE__ ) );
define( 'PTM_URL',     plugin_dir_url( __FILE__ ) );

function ptm_init() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    require PTM_DIR . 'includes/class-ptm-cpt.php';
    require PTM_DIR . 'includes/class-ptm-frontend.php';

    new PTM_CPT();
    new PTM_Frontend();

    if ( is_admin() ) {
        require PTM_DIR . 'includes/class-ptm-admin.php';
        require PTM_DIR . 'includes/class-ptm-global-layout.php';
        require PTM_DIR . 'includes/class-ptm-product-metabox.php';

        new PTM_Admin();
        new PTM_Global_Layout();
        new PTM_Product_Metabox();
    }
}
add_action( 'plugins_loaded', 'ptm_init', 20 );
