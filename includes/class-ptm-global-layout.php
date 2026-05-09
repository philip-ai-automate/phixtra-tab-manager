<?php
defined( 'ABSPATH' ) || exit;

class PTM_Global_Layout {

    public function __construct() {
        add_action( 'wp_ajax_ptm_save_global_layout', array( $this, 'ajax_save' ) );
        add_action( 'wp_ajax_ptm_add_global_tab',     array( $this, 'ajax_add_tab' ) );
        add_action( 'wp_ajax_ptm_remove_global_tab',  array( $this, 'ajax_remove_tab' ) );
    }

    // ── Admin page renderer ───────────────────────────────────────────────

    public static function render_page() {
        $layout = get_option( 'wc_tab_manager_default_layout', array() );

        uasort( $layout, function( $a, $b ) {
            return (int) $a['position'] - (int) $b['position'];
        } );

        // Global tab posts (post_parent = 0) not yet in the layout
        $layout_post_ids = array();
        foreach ( $layout as $cfg ) {
            if ( in_array( $cfg['type'], array( 'global', 'product' ), true ) ) {
                $layout_post_ids[] = (int) $cfg['id'];
            }
        }

        $available_globals = get_posts( array(
            'post_type'      => 'wc_product_tab',
            'post_status'    => 'publish',
            'post_parent'    => 0,
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'exclude'        => $layout_post_ids ?: array( 0 ),
        ) );

        // Core tabs not in layout
        $core_ids_in_layout = array();
        foreach ( $layout as $cfg ) {
            if ( $cfg['type'] === 'core' ) {
                $core_ids_in_layout[] = $cfg['id'];
            }
        }
        $all_core = array(
            'description'           => array( 'title' => 'Description',           'heading' => 'Product Description' ),
            'additional_information' => array( 'title' => 'Additional Information', 'heading' => 'Additional Information' ),
            'reviews'               => array( 'title' => 'Reviews',               'heading' => '' ),
        );
        $available_core = array();
        foreach ( $all_core as $core_id => $core_data ) {
            if ( ! in_array( $core_id, $core_ids_in_layout, true ) ) {
                $available_core[ $core_id ] = $core_data;
            }
        }

        include PTM_DIR . 'templates/admin-global-layout.php';
    }

    // ── AJAX: save reordered layout ───────────────────────────────────────

    public function ajax_save() {
        check_ajax_referer( 'ptm_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $raw   = isset( $_POST['layout'] ) ? wp_unslash( $_POST['layout'] ) : '';
        $items = json_decode( $raw, true );

        if ( ! is_array( $items ) ) {
            wp_send_json_error( 'Invalid data' );
        }

        $layout = array();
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

            $layout[ $key ] = $entry;
        }

        update_option( 'wc_tab_manager_default_layout', $layout );
        wp_send_json_success( array( 'count' => count( $layout ) ) );
    }

    // ── AJAX: add a tab to the global layout ─────────────────────────────

    public function ajax_add_tab() {
        check_ajax_referer( 'ptm_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $type = sanitize_text_field( $_POST['tab_type'] ?? '' );
        $id   = sanitize_text_field( $_POST['tab_id'] ?? '' );

        if ( ! $type || $id === '' ) {
            wp_send_json_error( 'Missing parameters' );
        }

        $layout = get_option( 'wc_tab_manager_default_layout', array() );
        $max_pos = empty( $layout ) ? -1 : max( array_column( $layout, 'position' ) );

        if ( $type === 'core' ) {
            $all_core = array(
                'description'            => array( 'title' => 'Description',            'heading' => 'Product Description' ),
                'additional_information' => array( 'title' => 'Additional Information',  'heading' => 'Additional Information' ),
                'reviews'                => array( 'title' => 'Reviews (%d)',            'heading' => '' ),
            );
            if ( ! isset( $all_core[ $id ] ) ) {
                wp_send_json_error( 'Unknown core tab' );
            }
            $key = 'core_tab_' . $id;
            $layout[ $key ] = array(
                'position' => $max_pos + 1,
                'type'     => 'core',
                'id'       => $id,
                'title'    => $all_core[ $id ]['title'],
                'heading'  => $all_core[ $id ]['heading'],
            );
            $tab_title = $all_core[ $id ]['title'];
            $edit_url  = '';
        } else {
            $tab_post = get_post( (int) $id );
            if ( ! $tab_post || $tab_post->post_type !== 'wc_product_tab' ) {
                wp_send_json_error( 'Invalid tab post' );
            }
            $key = 'global_tab_' . $id;
            $layout[ $key ] = array(
                'position' => $max_pos + 1,
                'type'     => 'global',
                'id'       => $id,
                'name'     => sanitize_title( $tab_post->post_title ),
            );
            $tab_title = $tab_post->post_title;
            $edit_url  = get_edit_post_link( (int) $id );
        }

        update_option( 'wc_tab_manager_default_layout', $layout );

        wp_send_json_success( array(
            'key'       => $key,
            'type'      => $type,
            'id'        => $id,
            'title'     => $tab_title,
            'edit_url'  => $edit_url,
        ) );
    }

    // ── AJAX: remove a tab from the global layout ─────────────────────────

    public function ajax_remove_tab() {
        check_ajax_referer( 'ptm_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $key    = sanitize_key( $_POST['tab_key'] ?? '' );
        $layout = get_option( 'wc_tab_manager_default_layout', array() );

        unset( $layout[ $key ] );

        // Re-index positions
        $pos = 0;
        uasort( $layout, function( $a, $b ) { return $a['position'] - $b['position']; } );
        foreach ( $layout as &$cfg ) {
            $cfg['position'] = $pos++;
        }
        unset( $cfg );

        update_option( 'wc_tab_manager_default_layout', $layout );
        wp_send_json_success();
    }
}
