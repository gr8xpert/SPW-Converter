/**
 * SPW Converter Scanner JavaScript
 *
 * @package SPW_Converter
 */

(function($) {
    'use strict';

    // Scanner module
    var SPWScanner = {
        scanResults: null,
        isScanning: false,

        /**
         * Initialize scanner
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            $('#spw-scan-form').on('submit', this.runScan.bind(this));
            $(document).on('click', '.spw-view-details', this.viewDetails.bind(this));
        },

        /**
         * Run database scan
         *
         * @param {Event} e Form submit event
         */
        runScan: function(e) {
            e.preventDefault();

            // Prevent double-clicks
            if (this.isScanning) {
                return;
            }
            this.isScanning = true;

            var $form = $(e.target);
            var $button = $('#spw-run-scan');
            var $progress = $('#spw-scan-progress');

            // Remove any existing notices to avoid duplicates
            $('.spw-admin-wrap .notice').remove();

            // Show progress
            $button.prop('disabled', true).text('Scanning...');
            $progress.show();
            this.updateProgress(10, spwAdmin.strings.scanning);

            // Gather form data
            var data = {
                scan_posts: $form.find('input[name="scan_posts"]').is(':checked') ? 1 : 0,
                scan_postmeta: $form.find('input[name="scan_postmeta"]').is(':checked') ? 1 : 0,
                scan_options: $form.find('input[name="scan_options"]').is(':checked') ? 1 : 0
            };

            var self = this;

            // Simulate progress while waiting
            var progressInterval = setInterval(function() {
                var current = parseInt($('.spw-progress-fill').css('width')) || 10;
                if (current < 90) {
                    self.updateProgress(current + 5, spwAdmin.strings.scanning);
                }
            }, 500);

            SPWAdmin.ajax('spw_run_scan', data, function(response) {
                clearInterval(progressInterval);
                self.isScanning = false;

                if (response.success) {
                    self.scanResults = response.data.results;
                    self.updateProgress(100, spwAdmin.strings.scanComplete);

                    // Show brief success, then reload
                    $('.spw-progress-status').html('<strong style="color:green;">' + response.data.message + '</strong>');

                    // Reload page after short delay to show updated results
                    setTimeout(function() {
                        // Use location.href to do a full reload without cache
                        window.location.href = window.location.href.split('?')[0] + '?page=spw-converter-scanner&scanned=1&t=' + Date.now();
                    }, 800);
                } else {
                    $progress.hide();
                    $button.prop('disabled', false).html('<span class="dashicons dashicons-search"></span> Run Database Scan');
                    SPWAdmin.showNotice(response.data.message || 'Scan failed.', 'error');
                }
            });
        },

        /**
         * Update progress bar
         *
         * @param {number} percent Progress percentage
         * @param {string} status  Status message
         */
        updateProgress: function(percent, status) {
            $('.spw-progress-fill').css('width', percent + '%');
            $('.spw-progress-status').text(status);
        },

        /**
         * View shortcode details
         */
        viewDetails: function(e) {
            var shortcode = $(e.target).data('shortcode');

            // Get scan results from page data or cached
            var scanResults = window.spwScanResults || this.scanResults;

            if (!scanResults || !scanResults.shortcodes || !scanResults.shortcodes[shortcode]) {
                SPWAdmin.showNotice('Shortcode data not found. Please run a new scan.', 'warning');
                return;
            }

            var data = scanResults.shortcodes[shortcode];

            // Render template
            var template = wp.template('spw-shortcode-details');
            var html = template(data);

            $('#spw-modal-title').text('[' + shortcode + ']');
            $('#spw-modal-body').html(html);
            SPWAdmin.showModal('spw-details-modal');
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        SPWScanner.init();

        // Check for scanned parameter to show success message
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('scanned') === '1') {
            // Clean up URL
            var cleanUrl = window.location.href.split('?')[0] + '?page=spw-converter-scanner';
            window.history.replaceState({}, document.title, cleanUrl);
        }
    });

})(jQuery);
