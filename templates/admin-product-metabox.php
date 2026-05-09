<?php defined( 'ABSPATH' ) || exit; ?>
<div class="ptm-product-tabs">

    <p>
        <label>
            <input type="checkbox"
                   name="ptm_override_tabs"
                   id="ptm-override-tabs"
                   value="1"
                   <?php checked( $override, 'yes' ); ?>>
            <strong>Override global tab layout for this product</strong>
        </label>
    </p>

    <div id="ptm-tabs-manager" <?php echo $override !== 'yes' ? 'style="display:none"' : ''; ?>>

        <p class="description">Drag to reorder. Remove a tab to hide it on this product.</p>

        <ul id="ptm-product-tabs-list" class="ptm-tabs-list">
            <?php foreach ( $layout as $key => $cfg ) :
                $type     = $cfg['type'];
                $title    = '';
                $edit_url = '';
                $name     = $cfg['name'] ?? '';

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
                data-title="<?php echo esc_attr( $cfg['title'] ?? '' ); ?>"
                data-heading="<?php echo esc_attr( $cfg['heading'] ?? '' ); ?>"
                data-name="<?php echo esc_attr( $name ); ?>">
                <span class="ptm-drag-handle dashicons dashicons-menu" title="Drag to reorder"></span>
                <span class="ptm-tab-title"><?php echo esc_html( $title ); ?></span>
                <span class="ptm-tab-badge <?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( ucfirst( $type ) ); ?></span>
                <span class="ptm-tab-actions">
                    <?php if ( $edit_url ) : ?>
                        <a href="<?php echo esc_url( $edit_url ); ?>" class="button button-small" target="_blank">Edit</a>
                    <?php endif; ?>
                    <button type="button" class="ptm-remove-tab button button-small button-link-delete">Remove</button>
                </span>
            </li>
            <?php endforeach; ?>
        </ul>

        <input type="hidden" name="ptm_tab_layout_data" id="ptm-tab-layout-data" value="">

        <?php if ( ! empty( $available_core ) || ! empty( $available_globals ) || ! empty( $product_tabs ) ) : ?>
        <div class="ptm-add-tab-section">
            <strong>Add Tab:</strong>
            <select id="ptm-add-tab-select">
                <option value="">— select a tab —</option>

                <?php if ( ! empty( $available_core ) ) : ?>
                <optgroup label="Core Tabs">
                    <?php foreach ( $available_core as $core_id => $core_label ) : ?>
                    <option value=""
                        data-key="core_tab_<?php echo esc_attr( $core_id ); ?>"
                        data-type="core"
                        data-id="<?php echo esc_attr( $core_id ); ?>"
                        data-title="<?php echo esc_attr( $core_label ); ?>"
                        data-heading=""
                        data-name=""><?php echo esc_html( $core_label ); ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>

                <?php if ( ! empty( $available_globals ) ) : ?>
                <optgroup label="Global Tabs">
                    <?php foreach ( $available_globals as $tab_post ) : ?>
                    <option value=""
                        data-key="global_tab_<?php echo esc_attr( $tab_post->ID ); ?>"
                        data-type="global"
                        data-id="<?php echo esc_attr( $tab_post->ID ); ?>"
                        data-title=""
                        data-heading=""
                        data-name="<?php echo esc_attr( sanitize_title( $tab_post->post_title ) ); ?>"
                        data-edit-url="<?php echo esc_url( get_edit_post_link( $tab_post->ID ) ); ?>"
                        ><?php echo esc_html( $tab_post->post_title ); ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>

                <?php if ( ! empty( $product_tabs ) ) : ?>
                <optgroup label="Product-Specific Tabs">
                    <?php foreach ( $product_tabs as $tab_post ) : ?>
                    <option value=""
                        data-key="product_tab_<?php echo esc_attr( $tab_post->ID ); ?>"
                        data-type="product"
                        data-id="<?php echo esc_attr( $tab_post->ID ); ?>"
                        data-title=""
                        data-heading=""
                        data-name="<?php echo esc_attr( sanitize_title( $tab_post->post_title ) ); ?>"
                        data-edit-url="<?php echo esc_url( get_edit_post_link( $tab_post->ID ) ); ?>"
                        ><?php echo esc_html( $tab_post->post_title ); ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>
            </select>
            <button type="button" id="ptm-add-tab-btn" class="button">Add</button>
            <a href="<?php echo esc_url( $new_tab_url ); ?>" class="button" target="_blank">Create New Tab</a>
        </div>
        <?php endif; ?>

    </div>
</div>
