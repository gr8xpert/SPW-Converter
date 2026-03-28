/**
 * SPW Converter Preview JavaScript
 *
 * @package SPW_Converter
 */

(function($) {
    'use strict';

    // Preview module
    var SPWPreview = {
        selectedItems: [],

        /**
         * Initialize preview
         */
        init: function() {
            this.bindEvents();
            this.updateSelectedCount();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Select all
            $('#spw-select-all, #cb-select-all').on('change', this.toggleSelectAll.bind(this));

            // Individual checkbox
            $(document).on('change', '.spw-convert-checkbox', this.updateSelectedCount.bind(this));

            // Conversion form
            $('#spw-conversion-form').on('submit', this.runConversion.bind(this));

            // Modal close button
            $(document).on('click', '.spw-modal-close-btn', function() {
                SPWAdmin.closeModal();
            });
        },

        /**
         * Toggle select all checkboxes
         */
        toggleSelectAll: function(e) {
            var isChecked = $(e.target).is(':checked');

            // Sync both select all checkboxes
            $('#spw-select-all, #cb-select-all').prop('checked', isChecked);

            // Toggle all checkboxes
            $('.spw-convert-checkbox').prop('checked', isChecked);

            this.updateSelectedCount();
        },

        /**
         * Update selected count
         */
        updateSelectedCount: function() {
            var count = $('.spw-convert-checkbox:checked').length;

            $('.spw-selected-count').text('(' + count + ')');
            $('#spw-run-conversion').prop('disabled', count === 0);

            // Update select all state
            var total = $('.spw-convert-checkbox').length;
            var allSelected = count === total && total > 0;

            $('#spw-select-all, #cb-select-all').prop('checked', allSelected);
        },

        /**
         * Get selected items
         *
         * @return {Array} Selected items data
         */
        getSelectedItems: function() {
            var items = [];

            $('.spw-convert-checkbox:checked').each(function() {
                var itemData = $(this).data('item');
                if (itemData) {
                    items.push(itemData);
                }
            });

            return items;
        },

        /**
         * Run conversion
         *
         * @param {Event} e Form submit event
         */
        runConversion: function(e) {
            e.preventDefault();

            var items = this.getSelectedItems();

            if (items.length === 0) {
                SPWAdmin.showNotice('Please select items to convert.', 'warning');
                return;
            }

            if (!confirm(spwAdmin.strings.confirmConvert)) {
                return;
            }

            // Show modal
            SPWAdmin.showModal('spw-conversion-modal');
            this.updateConversionProgress(0, spwAdmin.strings.converting);

            var self = this;

            // Get full content for each item
            var fullItems = [];
            items.forEach(function(item) {
                // Find the row and get content
                var $row = $('.spw-convert-checkbox[value]:checked').filter(function() {
                    var data = $(this).data('item');
                    return data.row_id === item.row_id && data.table === item.table;
                }).closest('tr');

                var originalCode = $row.find('.column-original .spw-code-block').text();

                fullItems.push({
                    type: item.type,
                    table: item.table,
                    row_id: item.row_id,
                    column: item.column,
                    shortcode: item.shortcode,
                    content: originalCode // We'll need the full content from the backend
                });
            });

            SPWAdmin.ajax('spw_run_conversion', {
                items: JSON.stringify(fullItems)
            }, function(response) {
                if (response.success) {
                    self.updateConversionProgress(100, spwAdmin.strings.conversionComplete);

                    var message = response.data.message;
                    if (response.data.dry_run) {
                        message += ' (Dry run mode - no changes applied)';
                    }

                    $('#spw-conversion-result').show().find('.spw-success-message').text(message);
                } else {
                    SPWAdmin.closeModal();
                    SPWAdmin.showNotice(response.data.message, 'error');
                }
            });
        },

        /**
         * Update conversion progress
         *
         * @param {number} percent Progress percentage
         * @param {string} status  Status message
         */
        updateConversionProgress: function(percent, status) {
            $('#spw-conversion-progress').css('width', percent + '%');
            $('#spw-conversion-status').text(status);
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        if ($('#spw-preview-table').length) {
            SPWPreview.init();
        }
    });

})(jQuery);
