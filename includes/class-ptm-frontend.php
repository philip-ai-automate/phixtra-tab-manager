<?php
defined( 'ABSPATH' ) || exit;

class PTM_Frontend {

    private $description_heading     = '';
    private $additional_info_heading = '';

    public function __construct() {
        add_filter( 'woocommerce_product_tabs',                          array( $this, 'setup_tabs' ), 98 );
        add_filter( 'woocommerce_product_description_heading',           array( $this, 'description_heading' ) );
        add_filter( 'woocommerce_product_additional_information_heading', array( $this, 'additional_info_heading' ) );
    }

    // ── Heading filters ───────────────────────────────────────────────────

    public function description_heading( $heading ) {
        return $this->description_heading ?: $heading;
    }

    public function additional_info_heading( $heading ) {
        return $this->additional_info_heading ?: $heading;
    }

    // ── Main tab filter ───────────────────────────────────────────────────

    public function setup_tabs( $tabs ) {
        global $post;

        if ( ! $post || $post->post_type !== 'product' ) {
            return $tabs;
        }

        $layout = $this->get_tab_layout( $post->ID );
        if ( empty( $layout ) ) {
            return $tabs;
        }

        uasort( $layout, function( $a, $b ) {
            return (int) $a['position'] - (int) $b['position'];
        } );

        $new_tabs = array();
        $priority = 10;

        foreach ( $layout as $key => $cfg ) {

            switch ( $cfg['type'] ) {

                case 'core':
                    $core_id = $cfg['id'];
                    if ( ! isset( $tabs[ $core_id ] ) ) {
                        break;
                    }
                    $entry             = $tabs[ $core_id ];
                    $entry['priority'] = $priority;

                    if ( ! empty( $cfg['title'] ) ) {
                        if ( $core_id === 'reviews' && strpos( $cfg['title'], '%d' ) !== false ) {
                            $product           = wc_get_product( $post->ID );
                            $entry['title']    = sprintf( $cfg['title'], $product ? $product->get_review_count() : 0 );
                        } else {
                            $entry['title'] = $cfg['title'];
                        }
                    }

                    if ( ! empty( $cfg['heading'] ) ) {
                        if ( $core_id === 'description' ) {
                            $this->description_heading = $cfg['heading'];
                        } elseif ( $core_id === 'additional_information' ) {
                            $this->additional_info_heading = $cfg['heading'];
                        }
                    }

                    $new_tabs[ $core_id ] = $entry;
                    break;

                case 'global':
                case 'product':
                    $tab_post = get_post( (int) $cfg['id'] );
                    if ( ! $tab_post || $tab_post->post_status !== 'publish' ) {
                        break;
                    }
                    $new_tabs[ $key ] = array(
                        'title'    => $tab_post->post_title,
                        'priority' => $priority,
                        'callback' => array( $this, 'render_custom_tab' ),
                        'post_id'  => (int) $cfg['id'],
                        'tab_id'   => sanitize_title( $tab_post->post_title ),
                    );
                    break;

                case 'third_party':
                    $tp_id = $cfg['id'];
                    if ( ! isset( $tabs[ $tp_id ] ) ) {
                        break;
                    }
                    $entry             = $tabs[ $tp_id ];
                    $entry['priority'] = $priority;
                    $new_tabs[ $tp_id ] = $entry;
                    break;
            }

            $priority += 10;
        }

        return $new_tabs;
    }

    // ── Custom tab renderer ───────────────────────────────────────────────

    public function render_custom_tab( $key, $tab ) {
        $post_id = isset( $tab['post_id'] ) ? (int) $tab['post_id'] : 0;
        if ( ! $post_id ) {
            return;
        }

        $tab_post = get_post( $post_id );
        if ( ! $tab_post ) {
            return;
        }

        $content = apply_filters( 'the_content', $tab_post->post_content );
        $content = do_shortcode( $content );
        $tab_id  = isset( $tab['tab_id'] ) ? sanitize_html_class( $tab['tab_id'] ) : sanitize_html_class( $key );
        ?>
        <div class="woocommerce-Tabs-panel woocommerce-Tabs-panel--<?php echo esc_attr( $tab_id ); ?> panel entry-content wc-tab"
             id="tab-<?php echo esc_attr( $tab_id ); ?>"
             role="tabpanel"
             aria-labelledby="tab-title-<?php echo esc_attr( $tab_id ); ?>">
            <?php if ( ! empty( $tab['title'] ) ) : ?>
                <h2><?php echo esc_html( $tab['title'] ); ?></h2>
            <?php endif; ?>
            <?php echo wp_kses_post( $content ); ?>
        </div>
        <?php
    }

    // ── Layout resolver ───────────────────────────────────────────────────

    private function get_tab_layout( $product_id ) {
        if ( get_post_meta( $product_id, '_override_tab_layout', true ) === 'yes' ) {
            $layout = get_post_meta( $product_id, '_product_tabs', true );
            if ( ! empty( $layout ) && is_array( $layout ) ) {
                return $layout;
            }
        }

        $global = get_option( 'wc_tab_manager_default_layout' );
        if ( ! empty( $global ) && is_array( $global ) ) {
            return $global;
        }

        return array();
    }
}
