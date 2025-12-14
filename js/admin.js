(function($) {
    'use strict';

    var WPCE = {
        init: function() {
            this.bindEvents();
            this.initDatePicker();
            this.loadEvents();
        },

        bindEvents: function() {
            $('#wpce-event-form').on('submit', this.handleFormSubmit.bind(this));
            $('#wpce-cancel-edit').on('click', this.cancelEdit.bind(this));
            $(document).on('click', '.wpce-edit-btn', this.handleEdit.bind(this));
            $(document).on('click', '.wpce-delete-btn', this.handleDelete.bind(this));
        },

        initDatePicker: function() {
            $('#actual_date').datepicker({
                dateFormat: 'yy-mm-dd',
                changeMonth: true,
                changeYear: true,
                onSelect: function(dateText) {
                    // Auto-copy to date_enhanced field
                    var formattedDate = WPCE.formatDateEnhanced(dateText);
                    $('#date_enhanced').val(formattedDate);
                }
            });

            // Also update date_enhanced when actual_date is manually changed
            $('#actual_date').on('change', function() {
                var dateText = $(this).val();
                if (dateText) {
                    var formattedDate = WPCE.formatDateEnhanced(dateText);
                    $('#date_enhanced').val(formattedDate);
                }
            });
        },

        formatDateEnhanced: function(dateString) {
            // Parse the date string (yyyy-mm-dd format)
            var parts = dateString.split('-');
            if (parts.length !== 3) return dateString;

            var date = new Date(parts[0], parts[1] - 1, parts[2]);

            // Format as "Month Day, Year" (e.g., "January 15, 2025")
            var options = { year: 'numeric', month: 'long', day: 'numeric' };
            return date.toLocaleDateString('en-US', options);
        },

        handleFormSubmit: function(e) {
            e.preventDefault();

            var formData = {
                action: 'wpce_save_event',
                nonce: wpce_ajax.nonce,
                event_id: $('#event_id').val(),
                actual_date: $('#actual_date').val(),
                date_enhanced: $('#date_enhanced').val(),
                description: $('#description').val()
            };

            $.post(wpce_ajax.ajax_url, formData, function(response) {
                if (response.success) {
                    WPCE.showNotice(response.data.message, 'success');
                    WPCE.resetForm();
                    WPCE.loadEvents();
                } else {
                    WPCE.showNotice(response.data.message, 'error');
                }
            }).fail(function() {
                WPCE.showNotice('An error occurred. Please try again.', 'error');
            });
        },

        handleEdit: function(e) {
            e.preventDefault();
            var $btn = $(e.currentTarget);
            var id = $btn.data('id');
            var actualDate = $btn.data('actual-date');
            var dateEnhanced = $btn.data('date-enhanced');
            var description = $btn.data('description');

            $('#event_id').val(id);
            $('#actual_date').val(actualDate);
            $('#date_enhanced').val(dateEnhanced);
            $('#description').val(description);

            $('#wpce-cancel-edit').show();
            $('html, body').animate({ scrollTop: 0 }, 'fast');

            this.showNotice('Editing event. Make your changes and click Save.', 'info');
        },

        handleDelete: function(e) {
            e.preventDefault();

            if (!confirm('Are you sure you want to delete this event?')) {
                return;
            }

            var $btn = $(e.currentTarget);
            var id = $btn.data('id');

            $.post(wpce_ajax.ajax_url, {
                action: 'wpce_delete_event',
                nonce: wpce_ajax.nonce,
                event_id: id
            }, function(response) {
                if (response.success) {
                    WPCE.showNotice(response.data.message, 'success');
                    WPCE.loadEvents();
                } else {
                    WPCE.showNotice(response.data.message, 'error');
                }
            }).fail(function() {
                WPCE.showNotice('An error occurred. Please try again.', 'error');
            });
        },

        cancelEdit: function() {
            this.resetForm();
            this.showNotice('Edit cancelled.', 'info');
        },

        resetForm: function() {
            $('#wpce-event-form')[0].reset();
            $('#event_id').val('');
            $('#wpce-cancel-edit').hide();
        },

        loadEvents: function() {
            $.post(wpce_ajax.ajax_url, {
                action: 'wpce_get_events',
                nonce: wpce_ajax.nonce
            }, function(response) {
                if (response.success) {
                    WPCE.renderEvents(response.data.events);
                }
            });
        },

        renderEvents: function(events) {
            var $tbody = $('#wpce-events-tbody');
            $tbody.empty();

            if (!events || events.length === 0) {
                $tbody.html('<tr><td colspan="4">No events found. Add your first event above!</td></tr>');
                return;
            }

            events.forEach(function(event) {
                var row = '<tr>' +
                    '<td>' + WPCE.escapeHtml(event.actual_date) + '</td>' +
                    '<td>' + WPCE.escapeHtml(event.date_enhanced) + '</td>' +
                    '<td>' + WPCE.escapeHtml(event.description) + '</td>' +
                    '<td>' +
                    '<button type="button" class="button wpce-edit-btn" ' +
                    'data-id="' + event.id + '" ' +
                    'data-actual-date="' + WPCE.escapeHtml(event.actual_date) + '" ' +
                    'data-date-enhanced="' + WPCE.escapeHtml(event.date_enhanced) + '" ' +
                    'data-description="' + WPCE.escapeHtml(event.description) + '">' +
                    'Edit</button> ' +
                    '<button type="button" class="button wpce-delete-btn" data-id="' + event.id + '">' +
                    'Delete</button>' +
                    '</td>' +
                    '</tr>';
                $tbody.append(row);
            });
        },

        escapeHtml: function(text) {
            if (!text) return '';
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        showNotice: function(message, type) {
            // Remove existing notices
            $('.wpce-notice').remove();

            var noticeClass = 'notice notice-' + (type === 'error' ? 'error' : (type === 'info' ? 'info' : 'success'));
            var $notice = $('<div class="wpce-notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');

            $('.wpce-admin-container').prepend($notice);

            // Auto-dismiss after 3 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 3000);
        }
    };

    $(document).ready(function() {
        WPCE.init();
    });

})(jQuery);
