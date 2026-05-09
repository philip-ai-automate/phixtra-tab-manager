<?php
defined( 'ABSPATH' ) || exit;

class PTM_Admin {

    public function __construct() {
        add_action( 'admin_menu',             array( $this, 'add_menus' ) );
        add_action( 'admin_enqueue_scripts',  array( $this, 'enqueue' ) );
    }

    public function add_menus() {
        add_submenu_page(
            'woocommerce',
            'Phixtra Tab Manager',
            'Tab Manager',
            'manage_woocommerce',
            'phixtra-tab-manager',
            array( 'PTM_Global_Layout', 'render_page' )
        );

        // Surface the CPT list under this menu
        add_submenu_page(
            'phixtra-tab-manager',
            'Global Tabs',
            'Global Tabs',
            'manage_woocommerce',
            'edit.php?post_type=wc_product_tab'
        );
    }

    public function enqueue( $hook ) {
        $on_ptm_page   = strpos( $hook, 'phixtra-tab-manager' ) !== false;
        $on_product    = in_array( $hook, array( 'post.php', 'post-new.php' ), true )
                         && isset( $_GET['post'] )
                         ? get_post_type( (int) $_GET['post'] ) === 'product'
                         : false;
        $on_new_product = $hook === 'post-new.php'
                          && isset( $_GET['post_type'] )
                          && $_GET['post_type'] === 'product';

        if ( ! $on_ptm_page && ! $on_product && ! $on_new_product ) {
            return;
        }

        wp_enqueue_style(
            'ptm-admin',
            PTM_URL . 'assets/css/ptm-admin.css',
            array(),
            PTM_VERSION
        );

        wp_enqueue_script( 'jquery-ui-sortable' );

        wp_enqueue_script(
            'ptm-admin',
            PTM_URL . 'assets/js/ptm-admin.js',
            array( 'jquery', 'jquery-ui-sortable' ),
            PTM_VERSION,
            true
        );

        wp_localize_script( 'ptm-admin', 'ptm', array(
            'nonce'   => wp_create_nonce( 'ptm_nonce' ),
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'saved'   => 'Layout saved.',
            'error'   => 'Save failed. Please try again.',
        ) );
    }
}
