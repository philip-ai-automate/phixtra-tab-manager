/* Phixtra Tab Manager — Admin JS */
(function ($) {
    'use strict';

    // ── Helpers ──────────────────────────────────────────────────────────

    function buildRow(data, editUrl) {
        var type      = data.type || 'global';
        var badgeText = type.charAt(0).toUpperCase() + type.slice(1);
        var editBtn   = editUrl
            ? '<a href="' + editUrl + '" class="button button-small" target="_blank">Edit Content</a>'
            : '';

        return $('<li class="ptm-tab-row"></li>')
            .attr('data-key',     data.key     || '')
            .attr('data-type',    type)
            .attr('data-id',      data.id      || '')
            .attr('data-title',   data.title   || '')
            .attr('data-heading', data.heading || '')
            .attr('data-name',    data.name    || '')
            .append('<span class="ptm-drag-handle dashicons dashicons-menu" title="Drag to reorder"></span>')
            .append('<span class="ptm-tab-title">' + (data.displayTitle || data.title || data.name || data.key) + '</span>')
            .append('<span class="ptm-tab-badge ptm-badge-' + type + '">' + badgeText + '</span>')
            .append(
                $('<span class="ptm-tab-actions"></span>')
                    .append(editBtn)
                    .append('<button type="button" class="ptm-remove-tab button button-small button-link-delete">Remove</button>')
            );
    }

    function serializeList($list) {
        var items = [];
        $list.children('.ptm-tab-row').each(function (i) {
            var $r = $(this);
            items.push({
                key:      $r.data('key'),
                type:     $r.data('type'),
                id:       String($r.data('id')),
                title:    $r.data('title')   || '',
                heading:  $r.data('heading') || '',
                name:     $r.data('name')    || '',
                position: i
            });
        });
        return items;
    }

    function showNotice(msg, isError) {
        var $n = $('#ptm-notice');
        $n.find('p').text(msg);
        $n.toggleClass('notice-success', !isError)
          .toggleClass('notice-error', !!isError)
          .show();
        setTimeout(function () { $n.fadeOut(); }, 3000);
    }

    // ── Global layout page ───────────────────────────────────────────────

    var $globalList = $('#ptm-global-tabs-list');

    if ($globalList.length) {

        $globalList.sortable({
            handle:      '.ptm-drag-handle',
            axis:        'y',
            placeholder: 'ptm-placeholder'
        });

        // Add tab from available list
        $(document).on('click', '#ptm-available-tabs .ptm-add-tab', function () {
            var $row = $(this).closest('.ptm-available-row');
            var data = {
                key:     $row.data('key'),
                type:    $row.data('type'),
                id:      String($row.data('id')),
                title:   $row.data('title')   || '',
                heading: $row.data('heading') || '',
                name:    $row.data('name')    || ''
            };
            var title = $row.find('.ptm-tab-title').text();
            data.displayTitle = title;
            var editUrl = $row.data('edit-url') || '';

            $globalList.append(buildRow(data, editUrl));
            $row.remove();

            if ($('#ptm-available-tabs .ptm-available-row').length === 0) {
                $('#ptm-available-tabs').append('<li class="ptm-empty">All global tabs are in the layout.</li>');
            }
        });

        // Remove tab — moves nothing back (user can refresh to see it in available)
        $(document).on('click', '#ptm-global-tabs-list .ptm-remove-tab', function () {
            $(this).closest('.ptm-tab-row').remove();
        });

        // Save
        $('#ptm-save-global').on('click', function () {
            var $btn = $(this).prop('disabled', true).text('Saving…');
            var layout = serializeList($globalList);

            $.post(ptm.ajaxurl, {
                action: 'ptm_save_global_layout',
                nonce:  ptm.nonce,
                layout: JSON.stringify(layout)
            }, function (res) {
                $btn.prop('disabled', false).text('Save Layout');
                if (res.success) {
                    showNotice(ptm.saved, false);
                } else {
                    showNotice(ptm.error, true);
                }
            }).fail(function () {
                $btn.prop('disabled', false).text('Save Layout');
                showNotice(ptm.error, true);
            });
        });
    }

    // ── Product metabox ──────────────────────────────────────────────────

    var $productList = $('#ptm-product-tabs-list');

    if ($productList.length) {

        $productList.sortable({
            handle:      '.ptm-drag-handle',
            axis:        'y',
            placeholder: 'ptm-placeholder',
            update:      syncProductLayout
        });

        // Remove a tab from product layout
        $(document).on('click', '#ptm-product-tabs-list .ptm-remove-tab', function () {
            $(this).closest('.ptm-tab-row').remove();
            syncProductLayout();
        });

        // Add tab from select
        $('#ptm-add-tab-btn').on('click', function () {
            var $opt = $('#ptm-add-tab-select option:selected');
            if ( ! $opt.val() && ! $opt.data('key') ) return;

            var data = {
                key:     $opt.data('key'),
                type:    $opt.data('type'),
                id:      String($opt.data('id')),
                title:   $opt.data('title')   || '',
                heading: $opt.data('heading') || '',
                name:    $opt.data('name')    || ''
            };
            data.displayTitle = $opt.text().trim();
            var editUrl = $opt.data('edit-url') || '';

            // Don't add duplicates
            if ($productList.find('[data-key="' + data.key + '"]').length) return;

            $productList.append(buildRow(data, editUrl));
            $opt.remove();
            syncProductLayout();
        });

        // Override toggle
        $('#ptm-override-tabs').on('change', function () {
            $('#ptm-tabs-manager').toggle(this.checked);
        });

        // Seed hidden input on page load
        syncProductLayout();
    }

    function syncProductLayout() {
        var layout = serializeList($productList);
        $('#ptm-tab-layout-data').val(JSON.stringify(layout));
    }

})(jQuery);
