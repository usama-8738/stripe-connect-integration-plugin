jQuery(document).ready(function($) {
    applyMaterialDesign();

    // Mode switcher
    $('input[name="mode"]').on('change', function() {
        const mode = $(this).val();
        $('.api-keys-group').removeClass('active');
        $('.' + mode + '-keys').addClass('active');
        applyMaterialDesign();
    });
    
    // Enable/disable Uber Direct settings
    $('input[name="enable_uber_direct"]').on('change', function() {
        if ($(this).is(':checked')) {
            $('.uber-direct-settings').slideDown();
        } else {
            $('.uber-direct-settings').slideUp();
        }
        applyMaterialDesign();
    });
    
    // Enable/disable logging settings
    $('input[name="enable_logging"]').on('change', function() {
        if ($(this).is(':checked')) {
            $('.logging-settings').slideDown();
        } else {
            $('.logging-settings').slideUp();
        }
        applyMaterialDesign();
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
        const stripe_percentage = parseFloat($('input[name="stripe_fee_percentage"]').val());
        const stripe_fixed = parseFloat($('input[name="stripe_fee_fixed"]').val());
        
        let commission_fee = (amount * commission_percentage / 100) + commission_fixed;
        let application_fee = amount * application_percentage / 100;
        let uber_direct_fee = uber_direct_enabled ? (amount * uber_direct_percentage / 100) : 0;
        let platform_fees = commission_fee + application_fee + uber_direct_fee;
        let stripe_fee = (amount * stripe_percentage / 100) + stripe_fixed;
        let customer_total = amount + application_fee + uber_direct_fee;
        let total_fees = platform_fees + stripe_fee;
        let net_amount = amount - total_fees;
        
        const breakdown = `
            <h4>Fee Breakdown for $${amount.toFixed(2)}</h4>
            <table class="fee-table">
                <tr><td>Platform Fees:</td><td>$${platform_fees.toFixed(2)}</td></tr>
                <tr class="indent"><td>Commission:</td><td>$${commission_fee.toFixed(2)}</td></tr>
                <tr class="indent"><td>Application:</td><td>$${application_fee.toFixed(2)}</td></tr>
                ${uber_direct_enabled ? `<tr class="indent"><td>Delivery:</td><td>$${uber_direct_fee.toFixed(2)}</td></tr>` : ''}
                <tr><td>Stripe Processing:</td><td>$${stripe_fee.toFixed(2)}</td></tr>
                <tr class="total-row"><td><strong>Total Deductions:</strong></td><td><strong>$${total_fees.toFixed(2)}</strong></td></tr>
                <tr><td><strong>Customer Pays:</strong></td><td><strong>$${customer_total.toFixed(2)}</strong></td></tr>
                <tr class="net-row"><td><strong>Net Amount:</strong></td><td><strong>$${net_amount.toFixed(2)}</strong></td></tr>
            </table>
        `;
        
        $('#fee-breakdown').html(breakdown).addClass('active');
        applyMaterialDesign();
    });
    
    // Helper function to serialize form
    function serialize_form($form) {
        const formData = {};
        $form.find('input, select, textarea').each(function() {
            const $field = $(this);
            const name = $field.attr('name');
            
            if (!name) {
                return;
            }
            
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
        applyMaterialDesign();
        
        setTimeout(function() {
            notice.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    function applyMaterialDesign(retry = 0) {
        const materialReady = typeof window.mdc !== 'undefined' && window.mdc.ripple;
        
        if (!materialReady) {
            if (retry < 10) {
                setTimeout(function() {
                    applyMaterialDesign(retry + 1);
                }, 100);
            }
            return;
        }
        
        document.querySelectorAll('.stripe-connect-wrap .sci-section').forEach(function(card) {
            upgradeCard(card, ['mdc-card', 'mdc-elevation--z4']);
        });
        
        document.querySelectorAll('.stripe-connect-wrap .sci-stat-card').forEach(function(card) {
            upgradeCard(card, ['mdc-card', 'mdc-elevation--z6']);
        });
        
        document.querySelectorAll('.stripe-connect-wrap .sci-notice').forEach(function(notice) {
            upgradeCard(notice, ['mdc-card', 'mdc-elevation--z4']);
        });
        
        document.querySelectorAll('.stripe-connect-wrap .sci-mode-indicator').forEach(function(wrapper) {
            upgradeModeBadge(wrapper);
        });
        
        const buttonSelector = '.stripe-connect-wrap .button, .stripe-connect-wrap button, .stripe-connect-wrap a.button, .stripe-connect-wrap .page-title-action';
        document.querySelectorAll(buttonSelector).forEach(function(button) {
            enhanceButton(button);
        });
        
        const inputSelector = '.stripe-connect-wrap input:not([type=\"hidden\"]):not([type=\"checkbox\"]):not([type=\"radio\"])';
        const selectSelector = '.stripe-connect-wrap select';
        const textareaSelector = '.stripe-connect-wrap textarea';
        
        document.querySelectorAll(inputSelector + ', ' + selectSelector + ', ' + textareaSelector).forEach(function(field) {
            enhanceTextField(field);
        });
    }
    
    function upgradeCard(element, classes) {
        if (!element) {
            return;
        }
        
        classes.forEach(function(cls) {
            if (!element.classList.contains(cls)) {
                element.classList.add(cls);
            }
        });
    }
    
    function upgradeModeBadge(wrapper) {
        if (!wrapper) {
            return;
        }
        
        wrapper.classList.add('mdc-chip-set');
        const badge = wrapper.querySelector('.mode-badge') || wrapper;
        
        if (!badge.classList.contains('mdc-chip')) {
            badge.classList.add('mdc-chip', 'mdc-chip--outlined');
            if (wrapper.classList.contains('live') || wrapper.classList.contains('live-mode')) {
                badge.classList.add('mdc-chip--selected');
            }
        }
        
        if (!badge.querySelector('.mdc-chip__ripple')) {
            const ripple = document.createElement('span');
            ripple.className = 'mdc-chip__ripple';
            badge.insertBefore(ripple, badge.firstChild);
        }
        
        if (!badge.querySelector('.mdc-chip__text')) {
            const text = document.createElement('span');
            text.className = 'mdc-chip__text';
            text.textContent = badge.textContent.trim();
            badge.textContent = '';
            badge.appendChild(text);
        }
        
        if (!badge.dataset.mdcUpgraded && window.mdc && window.mdc.chips && window.mdc.chips.MDCChip) {
            window.mdc.chips.MDCChip.attachTo(badge);
            badge.dataset.mdcUpgraded = 'true';
        }
    }
    
    function enhanceButton(element) {
        if (!element || element.dataset.mdcUpgraded === 'true') {
            return;
        }
        
        const button = element;
        if (!button.classList.contains('mdc-button')) {
            button.classList.add('mdc-button');
        }
        
        if (button.classList.contains('button-secondary') || button.classList.contains('button-link')) {
            button.classList.add('mdc-button--outlined');
        } else if (!button.classList.contains('mdc-button--raised')) {
            button.classList.add('mdc-button--raised');
        }
        
        const children = Array.from(button.childNodes);
        const icon = button.querySelector('.dashicons');
        
        if (!button.querySelector('.mdc-button__label')) {
            if (icon) {
                icon.classList.add('mdc-button__icon');
                icon.setAttribute('aria-hidden', 'true');
            }
            
            button.textContent = '';
            
            const label = document.createElement('span');
            label.className = 'mdc-button__label';
            
            children.forEach(function(node) {
                if (icon && node === icon) {
                    button.appendChild(icon);
                } else {
                    label.appendChild(node);
                }
            });
            
            button.appendChild(label);
        }
        
        if (window.mdc && window.mdc.ripple) {
            window.mdc.ripple.MDCRipple.attachTo(button);
        }
        
        button.dataset.mdcUpgraded = 'true';
    }
    
    function enhanceTextField(field) {
        if (!field || field.classList.contains('mdc-text-field__input')) {
            return;
        }
        
        field.classList.add('mdc-text-field__input');
        
        if (field.tagName && field.tagName.toLowerCase() === 'select') {
            field.classList.add('mdc-select__native-control');
        }
    }
});

