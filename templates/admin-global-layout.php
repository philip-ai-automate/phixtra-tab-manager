<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap ptm-wrap">
    <h1>Phixtra Tab Manager — Global Layout</h1>
    <p class="ptm-subtitle">Drag tabs to reorder. This layout applies to all products that don't have a per-product override.</p>

    <div id="ptm-notice" class="notice notice-success is-dismissible" style="display:none;"><p></p></div>

    <div class="ptm-layout-editor">

        <div class="ptm-panel ptm-active-panel">
            <h2>Active Tabs</h2>
            <p class="description">Drag to reorder, then click <strong>Save Layout</strong>.</p>

            <ul id="ptm-global-tabs-list" class="ptm-tabs-list">
                <?php foreach ( $layout as $key => $cfg ) :
                    $type      = $cfg['type'];
                    $title     = '';
                    $edit_url  = '';
                    $name      = $cfg['name'] ?? '';
                    $tab_title = $cfg['title'] ?? '';
                    $heading   = $cfg['heading'] ?? '';

                    if ( $type === 'core' ) {
                        $title = $cfg['title'] ?? ucwords( str_replace( '_', ' ', $cfg['id'] ) );
                    } elseif ( in_array( $type, array( 'global', 'product' ), true ) ) {
                        $tab_post = get_post( (int) $cfg['id'] );
                        if ( ! $tab_post ) continue;
                        $title    = $tab_post->post_title;
                        $edit_url = get_edit_post_link( (int) $cfg['id'] );
                    }
                    $badge_class = 'ptm-badge-' . $type;
                ?>
                <li class="ptm-tab-row"
                    data-key="<?php echo esc_attr( $key ); ?>"
                    data-type="<?php echo esc_attr( $type ); ?>"
                    data-id="<?php echo esc_attr( $cfg['id'] ); ?>"
                    data-title="<?php echo esc_attr( $tab_title ); ?>"
                    data-heading="<?php echo esc_attr( $heading ); ?>"
                    data-name="<?php echo esc_attr( $name ); ?>">
                    <span class="ptm-drag-handle dashicons dashicons-menu" title="Drag to reorder"></span>
                    <span class="ptm-tab-title"><?php echo esc_html( $title ); ?></span>
                    <span class="ptm-tab-badge <?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( ucfirst( $type ) ); ?></span>
                    <span class="ptm-tab-actions">
                        <?php if ( $edit_url ) : ?>
                            <a href="<?php echo esc_url( $edit_url ); ?>" class="button button-small" target="_blank">Edit Content</a>
                        <?php endif; ?>
                        <button type="button" class="ptm-remove-tab button button-small button-link-delete" data-key="<?php echo esc_attr( $key ); ?>">Remove</button>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>

            <p class="ptm-save-row">
                <button type="button" id="ptm-save-global" class="button button-primary">Save Layout</button>
            </p>
        </div>

        <div class="ptm-panel ptm-available-panel">
            <h2>Available Tabs</h2>
            <p class="description">Click <strong>Add</strong> to include a tab in the global layout.</p>

            <ul class="ptm-available-list" id="ptm-available-tabs">

                <?php foreach ( $available_core as $core_id => $core_label ) : ?>
                <li class="ptm-available-row"
                    data-key="core_tab_<?php echo esc_attr( $core_id ); ?>"
                    data-type="core"
                    data-id="<?php echo esc_attr( $core_id ); ?>"
                    data-title="<?php echo esc_attr( $core_label ); ?>"
                    data-heading="">
                    <span class="ptm-tab-title"><?php echo esc_html( $core_label ); ?></span>
                    <span class="ptm-tab-badge ptm-badge-core">Core</span>
                    <button type="button" class="ptm-add-tab button button-small">Add</button>
                </li>
                <?php endforeach; ?>

                <?php foreach ( $available_globals as $tab_post ) :
                    $name = sanitize_title( $tab_post->post_title );
                ?>
                <li class="ptm-available-row"
                    data-key="global_tab_<?php echo esc_attr( $tab_post->ID ); ?>"
                    data-type="global"
                    data-id="<?php echo esc_attr( $tab_post->ID ); ?>"
                    data-name="<?php echo esc_attr( $name ); ?>"
                    data-title=""
                    data-heading=""
                    data-edit-url="<?php echo esc_url( get_edit_post_link( $tab_post->ID ) ); ?>">
                    <span class="ptm-tab-title"><?php echo esc_html( $tab_post->post_title ); ?></span>
                    <span class="ptm-tab-badge ptm-badge-global">Global</span>
                    <button type="button" class="ptm-add-tab button button-small">Add</button>
                </li>
                <?php endforeach; ?>

                <?php if ( empty( $available_core ) && empty( $available_globals ) ) : ?>
                <li class="ptm-empty">All global tabs are in the layout.</li>
                <?php endif; ?>

            </ul>

            <p>
                <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=wc_product_tab' ) ); ?>" class="button">+ Create New Global Tab</a>
            </p>
        </div>

    </div>
</div>
