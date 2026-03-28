/**
 * SPW Converter Admin JavaScript
 *
 * @package SPW_Converter
 */

(function($) {
    'use strict';

    // SPW Admin namespace
    window.SPWAdmin = {
        /**
         * Initialize admin functionality
         */
        init: function() {
            this.bindEvents();
            this.initTabs();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            // Modal close
            $(document).on('click', '.spw-modal-close, .spw-modal-close-btn', this.closeModal);
            $(document).on('click', '.spw-modal', function(e) {
                if ($(e.target).hasClass('spw-modal')) {
                    SPWAdmin.closeModal();
                }
            });

            // Test AI connection
            $('#spw-test-ai').on('click', this.testAIConnection);

            // Export mappings
            $('#spw-export-mappings').on('click', this.exportMappings);

            // Import mappings
            $('#spw-import-form').on('submit', this.importMappings);

            // Rollback job
            $(document).on('click', '.spw-rollback-job', this.rollbackJob);

            // View job details
            $(document).on('click', '.spw-view-job', this.viewJob);
        },

        /**
         * Initialize tabs
         */
        initTabs: function() {
            $('.nav-tab-wrapper .nav-tab').on('click', function(e) {
                e.preventDefault();

                var $tab = $(this);
                var tabId = $tab.data('tab');

                // Update active tab
                $('.nav-tab-wrapper .nav-tab').removeClass('nav-tab-active');
                $tab.addClass('nav-tab-active');

                // Show tab content
                $('.spw-tab-content').removeClass('spw-active');
                $('#' + tabId).addClass('spw-active');

                // Update URL hash
                window.location.hash = tabId;
            });

            // Check for hash on load
            if (window.location.hash) {
                var hash = window.location.hash.substring(1);
                $('.nav-tab[data-tab="' + hash + '"]').trigger('click');
            }
        },

        /**
         * Show modal
         *
         * @param {string} modalId Modal element ID
         */
        showModal: function(modalId) {
            $('#' + modalId).fadeIn(200);
        },

        /**
         * Close modal
         */
        closeModal: function() {
            $('.spw-modal').fadeOut(200);
        },

        /**
         * Show notice
         *
         * @param {string} message Notice message
         * @param {string} type    Notice type (success, error, warning, info)
         */
        showNotice: function(message, type) {
            type = type || 'info';

            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');

            $('.spw-admin-wrap h1').after($notice);

            // Trigger WordPress dismissible notice
            if (typeof wp !== 'undefined' && wp.notices) {
                wp.notices.init();
            }

            // Auto dismiss after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        },

        /**
         * AJAX request helper
         *
         * @param {string}   action   AJAX action
         * @param {object}   data     Request data
         * @param {function} callback Success callback
         */
        ajax: function(action, data, callback) {
            data = data || {};
            data.action = action;
            data.nonce = spwAdmin.nonce;

            $.ajax({
                url: spwAdmin.ajaxUrl,
                type: 'POST',
                data: data,
                success: function(response) {
                    if (callback) {
                        callback(response);
                    }
                },
                error: function(xhr, status, error) {
                    SPWAdmin.showNotice(spwAdmin.strings.error + ' ' + error, 'error');
                }
            });
        },

        /**
         * Test AI connection
         */
        testAIConnection: function() {
            var $button = $(this);
            var $result = $('#spw-ai-test-result');

            $button.prop('disabled', true).text('Testing...');
            $result.text('');

            SPWAdmin.ajax('spw_test_ai', {}, function(response) {
                $button.prop('disabled', false).text('Test Connection');

                if (response.success) {
                    $result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
                } else {
                    $result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
                }
            });
        },

        /**
         * Export mappings
         */
        exportMappings: function() {
            var $button = $(this);
            $button.prop('disabled', true);

            SPWAdmin.ajax('spw_export_mappings', {}, function(response) {
                $button.prop('disabled', false);

                if (response.success) {
                    // Create download link
                    var blob = new Blob([response.data.json], { type: 'application/json' });
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = response.data.filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);

                    SPWAdmin.showNotice('Mappings exported successfully.', 'success');
                } else {
                    SPWAdmin.showNotice(response.data.message, 'error');
                }
            });
        },

        /**
         * Import mappings
         *
         * @param {Event} e Form submit event
         */
        importMappings: function(e) {
            e.preventDefault();

            var json = $('#spw-import-json').val().trim();

            if (!json) {
                SPWAdmin.showNotice('Please paste JSON data to import.', 'warning');
                return;
            }

            // Validate JSON
            try {
                JSON.parse(json);
            } catch (e) {
                SPWAdmin.showNotice('Invalid JSON format.', 'error');
                return;
            }

            var $button = $('#spw-import-mappings');
            $button.prop('disabled', true);

            SPWAdmin.ajax('spw_import_mappings', {
                json: json,
                overwrite: $('input[name="overwrite"]').is(':checked') ? 1 : 0
            }, function(response) {
                $button.prop('disabled', false);

                if (response.success) {
                    SPWAdmin.showNotice(response.data.message, 'success');
                    $('#spw-import-json').val('');
                } else {
                    SPWAdmin.showNotice(response.data.message, 'error');
                }
            });
        },

        /**
         * Rollback job
         */
        rollbackJob: function() {
            var $button = $(this);
            var jobId = $button.data('job-id');

            if (!confirm(spwAdmin.strings.confirmRollback)) {
                return;
            }

            $button.prop('disabled', true);

            SPWAdmin.ajax('spw_rollback_job', { job_id: jobId }, function(response) {
                $button.prop('disabled', false);

                if (response.success) {
                    SPWAdmin.showNotice(response.data.message, 'success');
                    location.reload();
                } else {
                    SPWAdmin.showNotice(response.data.message, 'error');
                }
            });
        },

        /**
         * View job details
         */
        viewJob: function() {
            var jobId = $(this).data('job-id');

            SPWAdmin.ajax('spw_get_job_progress', { job_id: jobId }, function(response) {
                if (response.success) {
                    var progress = response.data.progress;
                    var html = '<div class="spw-job-details-content">' +
                        '<p><strong>Status:</strong> ' + progress.status + '</p>' +
                        '<p><strong>Total Items:</strong> ' + progress.total + '</p>' +
                        '<p><strong>Processed:</strong> ' + progress.processed + '</p>' +
                        '<p><strong>Succeeded:</strong> ' + progress.succeeded + '</p>' +
                        '<p><strong>Failed:</strong> ' + progress.failed + '</p>' +
                        '<p><strong>Started:</strong> ' + progress.started + '</p>' +
                        '</div>';

                    $('#spw-job-details').html(html);
                    SPWAdmin.showModal('spw-job-modal');
                } else {
                    SPWAdmin.showNotice(response.data.message, 'error');
                }
            });
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        SPWAdmin.init();
    });

})(jQuery);
