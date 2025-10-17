jQuery(document).ready(function($) {
    // Mode switcher
    $('input[name="mode"]').on('change', function() {
        const mode = $(this).val();
        $('.api-keys-group').removeClass('active');
        $('.' + mode + '-keys').addClass('active');
    });
    
    // Enable/disable Uber Direct settings
    $('input[name="enable_uber_direct"]').on('change', function() {
        if ($(this).is(':checked')) {
            $('.uber-direct-settings').slideDown();
        } else {
            $('.uber-direct-settings').slideUp();
        }
    });
    
    // Enable/disable logging settings
    $('input[name="enable_logging"]').on('change', function() {
        if ($(this).is(':checked')) {
            $('.logging-settings').slideDown();
        } else {
            $('.logging-settings').slideUp();
        }
    });
    
    // Save settings
    $('#sci-settings-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $spinner = $form.find('.spinner');
        const $notices = $form.find('.sci-notices');
        
        $spinner.addClass('is-active');
        $notices.empty();
        
        $.ajax({
            url: sci_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'sci_save_settings',
                nonce: sci_ajax.nonce,
                ...serialize_form($form)
            },
            success: function(response) {
                $spinner.removeClass('is-active');
                
                if (response.success) {
                    show_notice('success', response.data.message);
                } else {
                    show_notice('error', 'Failed to save settings');
                }
            },
            error: function() {
                $spinner.removeClass('is-active');
                show_notice('error', 'An error occurred while saving settings');
            }
        });
    });
    
    // Test connection
    $('#test-connection').on('click', function() {
        const $button = $(this);
        const originalText = $button.text();
        
        $button.text('Testing...').prop('disabled', true);
        
        $.ajax({
            url: sci_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'sci_test_connection',
                nonce: sci_ajax.nonce
            },
            success: function(response) {
                $button.text(originalText).prop('disabled', false);
                
                if (response.success) {
                    show_notice('success', response.data.message);
                } else {
                    show_notice('error', response.data.error);
                }
            },
            error: function() {
                $button.text(originalText).prop('disabled', false);
                show_notice('error', 'Connection test failed');
            }
        });
    });
    
    // Fee calculator
    $('#calculate-fees').on('click', function() {
        const amount = parseFloat($('#test-amount').val());
        
        if (isNaN(amount) || amount <= 0) {
            alert('Please enter a valid amount');
            return;
        }
        
        const commission_percentage = parseFloat($('input[name="commission_fee_percentage"]').val());
        const commission_fixed = parseFloat($('input[name="commission_fee_fixed"]').val());
        const application_percentage = parseFloat($('input[name="application_fee_percentage"]').val());
        const uber_direct_enabled = $('input[name="enable_uber_direct"]').is(':checked');
        const uber_direct_percentage = parseFloat($('input[name="uber_direct_fee_percentage"]').val());
        
        let commission_fee = (amount * commission_percentage / 100) + commission_fixed;
        let application_fee = amount * application_percentage / 100;
        let uber_direct_fee = uber_direct_enabled ? (amount * uber_direct_percentage / 100) : 0;
        let total_fees = commission_fee + application_fee + uber_direct_fee;
        let net_amount = amount - total_fees;
        
        const breakdown = `
            <h4>Fee Breakdown for $${amount.toFixed(2)}</h4>
            <table class="fee-table">
                <tr><td>Commission Fee:</td><td>$${commission_fee.toFixed(2)}</td></tr>
                <tr><td>Application Fee:</td><td>$${application_fee.toFixed(2)}</td></tr>
                ${uber_direct_enabled ? `<tr><td>Uber Direct Fee:</td><td>$${uber_direct_fee.toFixed(2)}</td></tr>` : ''}
                <tr class="total-row"><td><strong>Total Fees:</strong></td><td><strong>$${total_fees.toFixed(2)}</strong></td></tr>
                <tr class="net-row"><td><strong>Net Amount:</strong></td><td><strong>$${net_amount.toFixed(2)}</strong></td></tr>
            </table>
        `;
        
        $('#fee-breakdown').html(breakdown).addClass('active');
    });
    
    // Helper function to serialize form
    function serialize_form($form) {
        const formData = {};
        $form.find('input, select, textarea').each(function() {
            const $field = $(this);
            const name = $field.attr('name');
            
            if (!name) return;
            
            if ($field.attr('type') === 'checkbox') {
                formData[name] = $field.is(':checked') ? 1 : 0;
            } else if ($field.attr('type') === 'radio') {
                if ($field.is(':checked')) {
                    formData[name] = $field.val();
                }
            } else {
                formData[name] = $field.val();
            }
        });
        return formData;
    }
    
    // Show notice helper
    function show_notice(type, message) {
        const $notices = $('.sci-notices');
        const notice = $('<div class="sci-notice ' + type + '">' + message + '</div>');
        
        $notices.html(notice);
        
        setTimeout(function() {
            notice.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
});