<?php
defined( 'ABSPATH' ) || exit;

class PTM_CPT {

    public function __construct() {
        add_action( 'init', array( $this, 'register' ) );
    }

    public function register() {
        // Registers the same post type as the original Tab Manager so all 148
        // existing wc_product_tab posts remain accessible without any migration.
        register_post_type( 'wc_product_tab', array(
            'labels' => array(
                'name'               => 'Product Tabs',
                'singular_name'      => 'Product Tab',
                'add_new'            => 'Add New Tab',
                'add_new_item'       => 'Add New Product Tab',
                'edit_item'          => 'Edit Product Tab',
                'new_item'           => 'New Product Tab',
                'search_items'       => 'Search Product Tabs',
                'not_found'          => 'No product tabs found',
                'not_found_in_trash' => 'No product tabs found in Trash',
                'menu_name'          => 'Product Tabs',
            ),
            'public'          => false,
            'show_ui'         => true,
            'show_in_menu'    => false,
            'capability_type' => 'post',
            'hierarchical'    => true,
            'supports'        => array( 'title', 'editor' ),
            'rewrite'         => false,
            'query_var'       => false,
            'show_in_rest'    => true,
        ) );
    }
}
