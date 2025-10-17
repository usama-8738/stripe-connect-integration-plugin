/**
 * Tips functionality JavaScript
 */
jQuery(document).ready(function($) {
    
    // Handle percentage tip buttons
    $(document).on('click', '.tip-percentage-btn', function(e) {
        e.preventDefault();
        
        const $button = $(this);
        const percentage = $button.data('percentage');
        const amount = $button.data('amount');
        
        // Highlight selected button
        $('.tip-percentage-btn').removeClass('selected');
        $button.addClass('selected');
        
        // Add tip
        addTip(amount, 'percentage', percentage);
    });
    
    // Handle custom tip
    $(document).on('click', '.add-custom-tip', function(e) {
        e.preventDefault();
        
        const amount = parseFloat($('#custom-tip-amount').val());
        
        if (amount > 0) {
            addTip(amount, 'fixed', 0);
        } else {
            showMessage('error', 'Please enter a valid tip amount.');
        }
    });
    
    // Handle tip removal
    $(document).on('click', '.remove-tip', function(e) {
        e.preventDefault();
        removeTip();
    });
    
    // Handle Enter key in custom tip input
    $('#custom-tip-amount').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('.add-custom-tip').click();
        }
    });
    
    /**
     * Add tip via AJAX
     */
    function addTip(amount, type, percentage) {
        const $form = $('.sci-tip-form');
        const location = $form.data('location');
        
        // Show loading
        showLoading($form);
        
        $.ajax({
            url: sci_tips.ajax_url,
            type: 'POST',
            data: {
                action: 'sci_add_tip',
                nonce: sci_tips.nonce,
                tip_amount: amount,
                tip_type: type,
                tip_percentage: percentage
            },
            success: function(response) {
                if (response.success) {
                    showMessage('success', response.data.message);
                    
                    // Update display
                    updateTipDisplay(response.data);
                    
                    // Refresh cart/checkout totals
                    if (location === 'cart') {
                        $(document.body).trigger('wc_update_cart');
                    } else if (location === 'checkout') {
                        $(document.body).trigger('update_checkout');
                    }
                } else {
                    showMessage('error', response.data.message);
                }
            },
            error: function() {
                showMessage('error', 'An error occurred. Please try again.');
            },
            complete: function() {
                hideLoading($form);
            }
        });
    }
    
    /**
     * Remove tip via AJAX
     */
    function removeTip() {
        const $form = $('.sci-tip-form');
        const location = $form.data('location');
        
        // Show loading
        showLoading($form);
        
        $.ajax({
            url: sci_tips.ajax_url,
            type: 'POST',
            data: {
                action: 'sci_remove_tip',
                nonce: sci_tips.nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage('success', response.data.message);
                    
                    // Clear selection
                    $('.tip-percentage-btn').removeClass('selected');
                    $('#custom-tip-amount').val('');
                    $('.current-tip').remove();
                    
                    // Refresh cart/checkout totals
                    if (location === 'cart') {
                        $(document.body).trigger('wc_update_cart');
                    } else if (location === 'checkout') {
                        $(document.body).trigger('update_checkout');
                    }
                }
            },
            error: function() {
                showMessage('error', 'An error occurred. Please try again.');
            },
            complete: function() {
                hideLoading($form);
            }
        });
    }
    
    /**
     * Update tip display
     */
    function updateTipDisplay(data) {
        // Remove existing current tip display
        $('.current-tip').remove();
        
        // Add new current tip display
        const currentTipHtml = `
            <div class="current-tip">
                <p>
                    Current tip: ${data.formatted_tip}
                    <a href="#" class="remove-tip">Remove</a>
                </p>
            </div>
        `;
        
        $('.sci-tip-form').append(currentTipHtml);
    }
    
    /**
     * Show loading state
     */
    function showLoading($element) {
        $element.addClass('loading');
        $element.find('button').prop('disabled', true);
    }
    
    /**
     * Hide loading state
     */
    function hideLoading($element) {
        $element.removeClass('loading');
        $element.find('button').prop('disabled', false);
    }
    
    /**
     * Show message
     */
    function showMessage(type, message) {
        const $messageDiv = $('.tip-message');
        
        $messageDiv.removeClass('success error').addClass(type);
        $messageDiv.html(message).show();
        
        setTimeout(function() {
            $messageDiv.fadeOut();
        }, 3000);
    }
    
    // Auto-calculate tip when cart total changes
    $(document.body).on('updated_cart_totals updated_checkout', function() {
        updateTipButtons();
    });
    
    /**
     * Update tip percentage button amounts
     */
    function updateTipButtons() {
        // Get updated cart total
        const cartTotalText = $('.order-total .woocommerce-Price-amount').text();
        const cartTotal = parseFloat(cartTotalText.replace(/[^0-9.-]+/g, ''));
        
        if (!isNaN(cartTotal)) {
            $('.tip-percentage-btn').each(function() {
                const $button = $(this);
                const percentage = parseFloat($button.data('percentage'));
                const tipAmount = cartTotal * (percentage / 100);
                
                $button.data('amount', tipAmount);
                $button.find('.tip-amount').text(formatCurrency(tipAmount));
            });
        }
    }
    
    /**
     * Format currency
     */
    function formatCurrency(amount) {
        return sci_tips.currency + amount.toFixed(2);
    }
    
    // Quick tip presets for mobile
    if ($(window).width() < 768) {
        $('.tip-percentage-options').addClass('mobile-view');
    }
    
    // Tip calculator modal for custom amounts
    $(document).on('click', '.tip-calculator-link', function(e) {
        e.preventDefault();
        openTipCalculator();
    });
    
    /**
     * Open tip calculator modal
     */
    function openTipCalculator() {
        const modalHtml = `
            <div class="sci-tip-calculator-modal">
                <div class="modal-content">
                    <span class="close">&times;</span>
                    <h3>Tip Calculator</h3>
                    <div class="calculator-form">
                        <label>Bill Amount:</label>
                        <input type="number" id="calc-bill-amount" step="0.01">
                        
                        <label>Tip Percentage:</label>
                        <input type="range" id="calc-tip-percentage" min="0" max="50" value="15">
                        <span id="calc-percentage-display">15%</span>
                        
                        <div class="calc-results">
                            <p>Tip Amount: <span id="calc-tip-amount">$0.00</span></p>
                            <p>Total: <span id="calc-total">$0.00</span></p>
                        </div>
                        
                        <button type="button" class="button apply-calculated-tip">Apply Tip</button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Handle calculator events
        $('#calc-tip-percentage').on('input', updateCalculator);
        $('#calc-bill-amount').on('input', updateCalculator);
        
        $('.sci-tip-calculator-modal .close').on('click', function() {
            $('.sci-tip-calculator-modal').remove();
        });
        
        $('.apply-calculated-tip').on('click', function() {
            const tipAmount = parseFloat($('#calc-tip-amount').text().replace('$', ''));
            if (tipAmount > 0) {
                addTip(tipAmount, 'calculated', $('#calc-tip-percentage').val());
                $('.sci-tip-calculator-modal').remove();
            }
        });
    }
    
    /**
     * Update calculator display
     */
    function updateCalculator() {
        const billAmount = parseFloat($('#calc-bill-amount').val()) || 0;
        const tipPercentage = parseFloat($('#calc-tip-percentage').val()) || 0;
        
        const tipAmount = billAmount * (tipPercentage / 100);
        const total = billAmount + tipAmount;
        
        $('#calc-percentage-display').text(tipPercentage + '%');
        $('#calc-tip-amount').text('$' + tipAmount.toFixed(2));
        $('#calc-total').text('$' + total.toFixed(2));
    }
});
