<?php
/**
 * Admin menu view
 *
 * @package Stripe_Connect_Integration
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="sci-admin-menu">
    <ul class="sci-menu-items">
        <li>
            <a href="<?php echo admin_url('admin.php?page=stripe-connect'); ?>" class="<?php echo ($_GET['page'] === 'stripe-connect') ? 'active' : ''; ?>">
                <span class="dashicons dashicons-dashboard"></span>
                Dashboard
            </a>
        </li>
        <li>
            <a href="<?php echo admin_url('admin.php?page=stripe-connect-settings'); ?>" class="<?php echo ($_GET['page'] === 'stripe-connect-settings') ? 'active' : ''; ?>">
                <span class="dashicons dashicons-admin-settings"></span>
                Settings
            </a>
        </li>
        <li>
            <a href="<?php echo admin_url('admin.php?page=stripe-connect-transactions'); ?>" class="<?php echo ($_GET['page'] === 'stripe-connect-transactions') ? 'active' : ''; ?>">
                <span class="dashicons dashicons-money-alt"></span>
                Transactions
            </a>
        </li>
        <li>
            <a href="<?php echo admin_url('admin.php?page=stripe-connect-logs'); ?>" class="<?php echo ($_GET['page'] === 'stripe-connect-logs') ? 'active' : ''; ?>">
                <span class="dashicons dashicons-text-page"></span>
                Logs
            </a>
        </li>
    </ul>
</div>