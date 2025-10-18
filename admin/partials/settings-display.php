<?php
// Get current settings
$mode = get_option('sci_mode', 'test');
$test_publishable_key = get_option('sci_test_publishable_key', '');
$test_secret_key = get_option('sci_test_secret_key', '');
$live_publishable_key = get_option('sci_live_publishable_key', '');
$live_secret_key = get_option('sci_live_secret_key', '');
$commission_fee_percentage = get_option('sci_commission_fee_percentage', 2.9);
$commission_fee_fixed = get_option('sci_commission_fee_fixed', 0.30);
$stripe_fee_percentage = get_option('sci_stripe_fee_percentage', 2.9);
$stripe_fee_fixed = get_option('sci_stripe_fee_fixed', 0.30);
$application_fee_percentage = get_option('sci_application_fee_percentage', 5.0);
$enable_uber_direct = get_option('sci_enable_uber_direct', false);
$uber_direct_fee_percentage = get_option('sci_uber_direct_fee_percentage', 2.0);
$currency = get_option('sci_currency', 'USD');
$enable_logging = get_option('sci_enable_logging', true);
$log_retention_days = get_option('sci_log_retention_days', 30);
?>

<div class="wrap stripe-connect-wrap sci-settings">
    <h1 class="wp-heading-inline">
        <?php _e('Stripe Connect Settings', 'stripe-connect-integration'); ?>
    </h1>
    <span class="sci-mode-indicator <?php echo esc_attr(get_option('sci_mode', 'test')); ?>">
        <?php echo esc_html(ucfirst(get_option('sci_mode', 'test'))); ?>
    </span>
    <hr class="wp-header-end">
    
    <form id="sci-settings-form" method="post">
        
        <!-- Mode Selection -->
        <div class="sci-section sci-settings-section">
            <h2>Environment Mode</h2>
            <div class="sci-mode-selector">
                <label class="mode-option">
                    <input type="radio" name="mode" value="test" <?php checked($mode, 'test'); ?>>
                    <span class="mode-label test">Test Mode</span>
                </label>
                <label class="mode-option">
                    <input type="radio" name="mode" value="live" <?php checked($mode, 'live'); ?>>
                    <span class="mode-label live">Live Mode</span>
                </label>
            </div>
            <p class="description">
                Test mode allows you to test the integration without processing real payments.
            </p>
        </div>
        
        <!-- API Keys Section -->
        <div class="sci-section sci-settings-section">
            <h2>API Keys</h2>
            
            <!-- Test Keys -->
            <div class="api-keys-group test-keys <?php echo $mode === 'test' ? 'active' : ''; ?>">
                <h3>Test API Keys</h3>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="test_publishable_key">Test Publishable Key</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="test_publishable_key" 
                                   name="test_publishable_key" 
                                   value="<?php echo esc_attr($test_publishable_key); ?>"
                                   class="regular-text code"
                                   placeholder="pk_test_...">
                            <p class="description">Your Stripe test publishable key</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="test_secret_key">Test Secret Key</label>
                        </th>
                        <td>
                            <input type="password" 
                                   id="test_secret_key" 
                                   name="test_secret_key" 
                                   value="<?php echo esc_attr($test_secret_key); ?>"
                                   class="regular-text code"
                                   placeholder="sk_test_...">
                            <p class="description">Your Stripe test secret key</p>
                        </td>
                    </tr>
                </table>
            </div>
            
            <!-- Live Keys -->
            <div class="api-keys-group live-keys <?php echo $mode === 'live' ? 'active' : ''; ?>">
                <h3>Live API Keys</h3>
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="live_publishable_key">Live Publishable Key</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="live_publishable_key" 
                                   name="live_publishable_key" 
                                   value="<?php echo esc_attr($live_publishable_key); ?>"
                                   class="regular-text code"
                                   placeholder="pk_live_...">
                            <p class="description">Your Stripe live publishable key</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="live_secret_key">Live Secret Key</label>
                        </th>
                        <td>
                            <input type="password" 
                                   id="live_secret_key" 
                                   name="live_secret_key" 
                                   value="<?php echo esc_attr($live_secret_key); ?>"
                                   class="regular-text code"
                                   placeholder="sk_live_...">
                            <p class="description">Your Stripe live secret key</p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        
        <!-- Fee Configuration -->
        <div class="sci-section sci-settings-section">
            <h2>Fee Configuration</h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">Platform Commission</th>
                    <td>
                        <div class="fee-inputs">
                            <input type="number" 
                                   name="commission_fee_percentage" 
                                   value="<?php echo esc_attr($commission_fee_percentage); ?>"
                                   step="0.01"
                                   min="0"
                                   max="100"
                                   class="small-text">
                            <span>% +</span>
                            <input type="number" 
                                   name="commission_fee_fixed" 
                                   value="<?php echo esc_attr($commission_fee_fixed); ?>"
                                   step="0.01"
                                   min="0"
                                   class="small-text">
                            <span><?php echo $currency; ?></span>
                        </div>
                        <p class="description">Percentage and optional fixed amount retained by your marketplace. This fee is hidden from customers.</p>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Stripe Processing Fee</th>
                    <td>
                        <div class="fee-inputs">
                            <input type="number" 
                                   name="stripe_fee_percentage" 
                                   value="<?php echo esc_attr($stripe_fee_percentage); ?>"
                                   step="0.01"
                                   min="0"
                                   max="100"
                                   class="small-text">
                            <span>% +</span>
                            <input type="number" 
                                   name="stripe_fee_fixed" 
                                   value="<?php echo esc_attr($stripe_fee_fixed); ?>"
                                   step="0.01"
                                   min="0"
                                   class="small-text">
                            <span><?php echo $currency; ?></span>
                        </div>
                        <p class="description">Reference the processing fee Stripe deducts (e.g., 2.9% + <?php echo $currency; ?>0.30) so reporting and vendor payouts reflect real settlement amounts.</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Application Fee</th>
                    <td>
                        <input type="number" 
                               name="application_fee_percentage" 
                               value="<?php echo esc_attr($application_fee_percentage); ?>"
                               step="0.01"
                               min="0"
                               max="100"
                               class="small-text">
                        <span>%</span>
                        <p class="description">Your platform fee percentage</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Uber Direct Integration</th>
                    <td>
                        <label>
                            <input type="checkbox" 
                                   name="enable_uber_direct" 
                                   value="1"
                                   <?php checked($enable_uber_direct, true); ?>>
                            Enable Uber Direct Fee
                        </label>
                        
                        <div class="uber-direct-settings" <?php echo $enable_uber_direct ? '' : 'style="display:none;"'; ?>>
                            <input type="number" 
                                   name="uber_direct_fee_percentage" 
                                   value="<?php echo esc_attr($uber_direct_fee_percentage); ?>"
                                   step="0.01"
                                   min="0"
                                   max="100"
                                   class="small-text">
                            <span>%</span>
                            <p class="description">Additional fee for Uber Direct delivery service</p>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- General Settings -->
        <div class="sci-section sci-settings-section">
            <h2>General Settings</h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="currency">Currency</label>
                    </th>
                    <td>
                        <select name="currency" id="currency">
                            <option value="USD" <?php selected($currency, 'USD'); ?>>USD - US Dollar</option>
                            <option value="EUR" <?php selected($currency, 'EUR'); ?>>EUR - Euro</option>
                            <option value="GBP" <?php selected($currency, 'GBP'); ?>>GBP - British Pound</option>
                            <option value="CAD" <?php selected($currency, 'CAD'); ?>>CAD - Canadian Dollar</option>
                            <option value="AUD" <?php selected($currency, 'AUD'); ?>>AUD - Australian Dollar</option>
                        </select>
                        <p class="description">Default currency for transactions</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Logging</th>
                    <td>
                        <label>
                            <input type="checkbox" 
                                   name="enable_logging" 
                                   value="1"
                                   <?php checked($enable_logging, true); ?>>
                            Enable System Logging
                        </label>
                        
                        <div class="logging-settings" <?php echo $enable_logging ? '' : 'style="display:none;"'; ?>>
                            <label>
                                Log Retention: 
                                <input type="number" 
                                       name="log_retention_days" 
                                       value="<?php echo esc_attr($log_retention_days); ?>"
                                       min="1"
                                       max="365"
                                       class="small-text">
                                days
                            </label>
                            <p class="description">Automatically delete logs older than specified days</p>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- Fee Calculator -->
        <div class="sci-section sci-settings-section">
            <h2>Fee Calculator</h2>
            <div class="fee-calculator">
                <label>
                    Test Amount: 
                    <input type="number" 
                           id="test-amount" 
                           value="100"
                           step="0.01"
                           min="0"
                           class="regular-text">
                    <span><?php echo $currency; ?></span>
                </label>
                <button type="button" class="button" id="calculate-fees">Calculate Fees</button>
                
                <div id="fee-breakdown" class="fee-breakdown-result"></div>
            </div>
        </div>
        
        <!-- Tip Settings -->
        <?php if (class_exists('WooCommerce')): ?>
        <div class="sci-settings-section">
            <h2>Tip Settings</h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row">Enable Tips</th>
                    <td>
                        <label>
                            <input type="checkbox" 
                                   name="enable_tips" 
                                   value="1"
                                   <?php checked(get_option('sci_enable_tips', true), true); ?>>
                            Enable tip functionality on cart and checkout
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Tip Type</th>
                    <td>
                        <select name="tip_type">
                            <option value="percentage" <?php selected(get_option('sci_tip_type', 'both'), 'percentage'); ?>>Percentage only</option>
                            <option value="fixed" <?php selected(get_option('sci_tip_type', 'both'), 'fixed'); ?>>Fixed amount only</option>
                            <option value="both" <?php selected(get_option('sci_tip_type', 'both'), 'both'); ?>>Both percentage and fixed</option>
                        </select>
                        <p class="description">Choose how customers can add tips</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Tip Percentages</th>
                    <td>
                        <input type="text" 
                               name="tip_percentages" 
                               value="<?php echo esc_attr(get_option('sci_tip_percentages', '10,15,18,20,25')); ?>"
                               class="regular-text">
                        <p class="description">Comma-separated percentage values (e.g., 10,15,20,25)</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Custom Tip</th>
                    <td>
                        <label>
                            <input type="checkbox" 
                                   name="custom_tip_enabled" 
                                   value="1"
                                   <?php checked(get_option('sci_custom_tip_enabled', true), true); ?>>
                            Allow customers to enter custom tip amounts
                        </label>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Tip Location</th>
                    <td>
                        <select name="tip_location">
                            <option value="cart" <?php selected(get_option('sci_tip_location', 'both'), 'cart'); ?>>Cart page only</option>
                            <option value="checkout" <?php selected(get_option('sci_tip_location', 'both'), 'checkout'); ?>>Checkout page only</option>
                            <option value="both" <?php selected(get_option('sci_tip_location', 'both'), 'both'); ?>>Both cart and checkout</option>
                        </select>
                        <p class="description">Where to display the tip option</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Tip Label</th>
                    <td>
                        <input type="text" 
                               name="tip_label" 
                               value="<?php echo esc_attr(get_option('sci_tip_label', 'Add a tip for excellent service')); ?>"
                               class="large-text">
                        <p class="description">Label text for the tip section</p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">Thank You Message</th>
                    <td>
                        <input type="text" 
                               name="tip_thank_you" 
                               value="<?php echo esc_attr(get_option('sci_tip_thank_you', 'Thank you for your generous tip!')); ?>"
                               class="large-text">
                        <p class="description">Message displayed after tip is added</p>
                    </td>
                </tr>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Actions -->
        <div class="sci-settings-actions">
            <button type="submit" class="button button-primary">Save Settings</button>
            <button type="button" class="button" id="test-connection">Test Connection</button>
            <span class="spinner"></span>
            <div class="sci-notices"></div>
        </div>
        
    </form>
</div>
