/**
 * Public-facing JavaScript for Stripe Connect Integration
 */

(function($) {
    'use strict';

    // Initialize Stripe
    let stripe = null;
    let elements = null;
    let cardElement = null;

    $(document).ready(function() {
        // Initialize Stripe if key is available
        if (typeof sci_public !== 'undefined' && sci_public.stripe_key) {
            stripe = Stripe(sci_public.stripe_key);
            
            // Initialize Elements if payment form exists
            if ($('#card-element').length > 0) {
                initializePaymentForm();
            }
        }

        // Handle payment form submission
        $('#payment-form').on('submit', handlePaymentSubmit);
        
        // Handle Connect button clicks
        $('.stripe-connect-button').on('click', handleConnectClick);
    });

    /**
     * Initialize Stripe Elements payment form
     */
    function initializePaymentForm() {
        // Create an instance of Elements
        elements = stripe.elements();

        // Custom styling for card element
        const style = {
            base: {
                fontSize: '16px',
                color: '#32325d',
                fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                '::placeholder': {
                    color: '#aab7c4'
                }
            },
            invalid: {
                color: '#fa755a',
                iconColor: '#fa755a'
            }
        };

        // Create card element
        cardElement = elements.create('card', { style: style });
        
        // Mount card element
        cardElement.mount('#card-element');

        // Handle card element errors
        cardElement.on('change', function(event) {
            const displayError = document.getElementById('card-errors');
            if (event.error) {
                displayError.textContent = event.error.message;
            } else {
                displayError.textContent = '';
            }
        });
    }

    /**
     * Handle payment form submission
     */
    async function handlePaymentSubmit(event) {
        event.preventDefault();

        if (!stripe || !cardElement) {
            showMessage('error', 'Payment system not initialized');
            return;
        }

        const $form = $(this);
        const $submitButton = $form.find('button[type="submit"]');
        
        // Disable submit button
        $submitButton.prop('disabled', true);
        $submitButton.html('<span class="sci-spinner"></span> Processing...');

        // Get amount from form
        const amount = parseFloat($form.find('#amount').val());

        if (!amount || amount <= 0) {
            showMessage('error', 'Please enter a valid amount');
            $submitButton.prop('disabled', false);
            $submitButton.text('Pay Now');
            return;
        }

        try {
            // Create payment intent via AJAX
            const response = await $.ajax({
                url: sci_public.ajax_url,
                type: 'POST',
                data: {
                    action: 'sci_create_payment_intent',
                    nonce: sci_public.nonce,
                    amount: amount,
                    currency: sci_public.currency
                }
            });

            if (!response.success) {
                throw new Error(response.data.error || 'Failed to create payment intent');
            }

            // Confirm payment with Stripe
            const { error } = await stripe.confirmCardPayment(response.data.client_secret, {
                payment_method: {
                    card: cardElement,
                    billing_details: {
                        name: $form.find('#name').val(),
                        email: $form.find('#email').val()
                    }
                }
            });

            if (error) {
                showMessage('error', error.message);
            } else {
                showMessage('success', 'Payment successful!');
                $form[0].reset();
                cardElement.clear();
                
                // Redirect or update UI as needed
                if (response.data.redirect_url) {
                    window.location.href = response.data.redirect_url;
                }
            }

        } catch (error) {
            showMessage('error', error.message || 'An error occurred during payment');
        }

        // Re-enable submit button
        $submitButton.prop('disabled', false);
        $submitButton.text('Pay Now');
    }

    /**
     * Handle Stripe Connect button clicks
     */
    function handleConnectClick(event) {
        event.preventDefault();
        
        const $button = $(this);
        const connectUrl = $button.attr('href');
        
        if (!connectUrl) {
            showMessage('error', 'Connect URL not available');
            return;
        }

        // Open Connect onboarding in new window
        const popup = window.open(
            connectUrl,
            'StripeConnect',
            'width=800,height=600,resizable=yes,scrollbars=yes'
        );

        // Check popup status
        if (popup) {
            const checkPopup = setInterval(function() {
                if (popup.closed) {
                    clearInterval(checkPopup);
                    // Refresh page or check connection status
                    checkConnectionStatus();
                }
            }, 1000);
        } else {
            // Fallback to redirect if popup blocked
            window.location.href = connectUrl;
        }
    }

    /**
     * Check Stripe Connect connection status
     */
    function checkConnectionStatus() {
        $.ajax({
            url: sci_public.ajax_url,
            type: 'POST',
            data: {
                action: 'sci_check_connection_status',
                nonce: sci_public.nonce
            },
            success: function(response) {
                if (response.success && response.data.connected) {
                    showMessage('success', 'Successfully connected to Stripe!');
                    // Reload page after short delay
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                }
            }
        });
    }

    /**
     * Show message to user
     */
    function showMessage(type, message) {
        const $messageContainer = $('#sci-messages');
        
        if ($messageContainer.length === 0) {
            // Create message container if it doesn't exist
            $('body').append('<div id="sci-messages"></div>');
        }

        const $message = $('<div class="sci-message ' + type + '">' + message + '</div>');
        $('#sci-messages').html($message);

        // Auto-hide message after 5 seconds
        setTimeout(function() {
            $message.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }

    /**
     * Format amount for display
     */
    function formatAmount(amount, currency) {
        const formatter = new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: currency || 'USD'
        });
        return formatter.format(amount);
    }

    /**
     * Handle fee calculation
     */
    $('.calculate-fees').on('click', function() {
        const amount = parseFloat($('#amount').val());
        
        if (!amount || amount <= 0) {
            alert('Please enter a valid amount');
            return;
        }

        $.ajax({
            url: sci_public.ajax_url,
            type: 'POST',
            data: {
                action: 'sci_calculate_fees',
                nonce: sci_public.nonce,
                amount: amount
            },
            success: function(response) {
                if (response.success) {
                    const fees = response.data;
                    let html = '<h4>Fee Breakdown</h4>';
                    html += '<table class="fee-breakdown">';
                    html += '<tr><td>Original Amount:</td><td>' + formatAmount(amount) + '</td></tr>';
                    html += '<tr><td>Platform Fees:</td><td>' + formatAmount(fees.platform_fees) + '</td></tr>';
                    html += '<tr class="indent"><td>Commission:</td><td>' + formatAmount(fees.commission_fee) + '</td></tr>';
                    html += '<tr class="indent"><td>Application:</td><td>' + formatAmount(fees.application_fee) + '</td></tr>';
                    if (fees.uber_direct_fee > 0) {
                        html += '<tr class="indent"><td>Delivery:</td><td>' + formatAmount(fees.uber_direct_fee) + '</td></tr>';
                    }
                    html += '<tr><td>Stripe Processing:</td><td>' + formatAmount(fees.stripe_fee) + '</td></tr>';
                    html += '<tr><td><strong>Total Deductions:</strong></td><td><strong>' + formatAmount(fees.total_fees) + '</strong></td></tr>';
                    html += '<tr><td><strong>Net Amount:</strong></td><td><strong>' + formatAmount(fees.net_amount) + '</strong></td></tr>';
                    html += '</table>';
                    
                    $('#fee-results').html(html);
                }
            }
        });
    });

    // Export functions for global use
    window.SCI = {
        showMessage: showMessage,
        formatAmount: formatAmount,
        checkConnectionStatus: checkConnectionStatus
    };

})(jQuery);

