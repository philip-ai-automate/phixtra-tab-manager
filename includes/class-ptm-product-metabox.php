<?php
defined( 'ABSPATH' ) || exit;

class PTM_Product_Metabox {

    public function __construct() {
        add_action( 'add_meta_boxes',           array( $this, 'add' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'save' ), 10, 2 );
    }

    public function add() {
        add_meta_box(
            'ptm_product_tabs',
            'Product Tabs',
            array( $this, 'render' ),
            'product',
            'normal',
            'default'
        );
    }

    public function render( $post ) {
        $product_id = $post->ID;
        $override   = get_post_meta( $product_id, '_override_tab_layout', true );
        $layout     = get_post_meta( $product_id, '_product_tabs', true );

        if ( ! is_array( $layout ) ) {
            $layout = array();
        }

        uasort( $layout, function( $a, $b ) {
            return (int) $a['position'] - (int) $b['position'];
        } );

        // Build available tabs (not in current layout)
        $layout_post_ids    = array();
        $layout_core_ids    = array();
        foreach ( $layout as $cfg ) {
            if ( in_array( $cfg['type'], array( 'global', 'product' ), true ) ) {
                $layout_post_ids[] = (int) $cfg['id'];
            }
            if ( $cfg['type'] === 'core' ) {
                $layout_core_ids[] = $cfg['id'];
            }
        }

        // Global tabs not in layout
        $available_globals = get_posts( array(
            'post_type'      => 'wc_product_tab',
            'post_status'    => 'publish',
            'post_parent'    => 0,
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'exclude'        => $layout_post_ids ?: array( 0 ),
        ) );

        // Product-specific tabs not in layout
        $product_tabs = get_posts( array(
            'post_type'      => 'wc_product_tab',
            'post_status'    => 'publish',
            'post_parent'    => $product_id,
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'exclude'        => $layout_post_ids ?: array( 0 ),
        ) );

        // Core tabs not in layout
        $all_core = array(
            'description'            => 'Description',
            'additional_information' => 'Additional Information',
            'reviews'                => 'Reviews',
        );
        $available_core = array();
        foreach ( $all_core as $core_id => $core_title ) {
            if ( ! in_array( $core_id, $layout_core_ids, true ) ) {
                $available_core[ $core_id ] = $core_title;
            }
        }

        $new_tab_url = admin_url( 'post-new.php?post_type=wc_product_tab' );

        wp_nonce_field( 'ptm_product_tabs_' . $product_id, 'ptm_nonce' );

        include PTM_DIR . 'templates/admin-product-metabox.php';
    }

    public function save( $post_id, $post ) {
        if ( ! isset( $_POST['ptm_nonce'] )
             || ! wp_verify_nonce( $_POST['ptm_nonce'], 'ptm_product_tabs_' . $post_id ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $override = isset( $_POST['ptm_override_tabs'] ) && $_POST['ptm_override_tabs'] ? 'yes' : 'no';
        update_post_meta( $post_id, '_override_tab_layout', $override );

        if ( $override !== 'yes' ) {
            return;
        }

        $raw   = isset( $_POST['ptm_tab_layout_data'] ) ? wp_unslash( $_POST['ptm_tab_layout_data'] ) : '';
        $items = json_decode( $raw, true );

        if ( ! is_array( $items ) ) {
            return;
        }

        $tabs = array();
        foreach ( $items as $i => $item ) {
            $key  = sanitize_key( $item['key'] ?? '' );
            $type = sanitize_text_field( $item['type'] ?? '' );
            $id   = sanitize_text_field( $item['id'] ?? '' );

            if ( ! $key || ! $type || $id === '' ) {
                continue;
            }

            $entry = array(
                'position' => (int) $i,
                'type'     => $type,
                'id'       => $id,
            );

            if ( $type === 'core' ) {
                if ( ! empty( $item['title'] ) )   $entry['title']   = sanitize_text_field( $item['title'] );
                if ( ! empty( $item['heading'] ) ) $entry['heading'] = sanitize_text_field( $item['heading'] );
            } else {
                if ( ! empty( $item['name'] ) ) $entry['name'] = sanitize_title( $item['name'] );
            }

            $tabs[ $key ] = $entry;
        }

        update_post_meta( $post_id, '_product_tabs', $tabs );
    }
}
