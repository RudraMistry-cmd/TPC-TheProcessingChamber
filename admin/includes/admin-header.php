<?php
/**
 * admin/includes/admin-header.php
 *
 * Reusable admin header template. It bootstraps configuration and auth,
 * enforces admin-only access and renders the admin sidebar + top header.
 * Include this file at the top of admin pages. Keep layout and interactive
 * behavior in `assets/js/script.js`.
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
// Ensure general helpers are available (defines isAdmin, isLoggedIn, etc.)
require_once __DIR__ . '/../../includes/functions.php';

// Redirect if not admin — send to admin login (avoid relative '..' artifacts)
if (!isAdmin()) {
    redirect('admin/login.php');
}

// Default page title when admin pages do not set $page_title
if (!isset($page_title)) {
    $page_title = "Admin Panel";
}
// Determine current script basename in a consistent way for active link highlighting
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - <?php echo $page_title; ?> - The Processing Chamber</title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Mobile Nav Toggle -->
    <div class="nav-toggle">
        <i class="fas fa-bars"></i>
    </div>

    <!-- Left Navigation -->
    <aside class="sidebar">
        <div class="logo-container">
                <div class="logo">
                    <h1 style="margin:0; font-size:1.1rem; font-weight:700;">Admin Panel</h1>
                </div>
            <p>The Processing Chamber</p>
        </div>

        <ul class="nav-menu">
            <li><a href="index.php" class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="products.php" class="<?php echo $current_page == 'products.php' ? 'active' : ''; ?>"><i class="fas fa-box"></i> Products</a></li>
            <li><a href="categories.php" class="<?php echo $current_page == 'categories.php' ? 'active' : ''; ?>"><i class="fas fa-list"></i> Categories</a></li>
            <li><a href="accessories.php" class="<?php echo $current_page == 'accessories.php' ? 'active' : ''; ?>"><i class="fas fa-plug"></i> Accessories</a></li>
            <li><a href="accessory-products.php" class="<?php echo $current_page == 'accessory-products.php' ? 'active' : ''; ?>"><i class="fas fa-box-open"></i> Accessory Products</a></li>
            <li><a href="offers.php" class="<?php echo $current_page == 'offers.php' ? 'active' : ''; ?>"><i class="fas fa-tags"></i> Offers</a></li>
            <li><a href="combos.php" class="<?php echo $current_page == 'combos.php' ? 'active' : ''; ?>"><i class="fas fa-th-large"></i> Combos</a></li>
            <li><a href="orders.php" class="<?php echo $current_page == 'orders.php' ? 'active' : ''; ?>"><i class="fas fa-shopping-cart"></i> Orders</a></li>
            <li><a href="users.php" class="<?php echo $current_page == 'users.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Users</a></li>
            <li><a href="inventory.php" class="<?php echo $current_page == 'inventory.php' ? 'active' : ''; ?>"><i class="fas fa-warehouse"></i> Inventory</a></li>
            <li><a href="delivery-locations.php" class="<?php echo $current_page == 'delivery-locations.php' ? 'active' : ''; ?>"><i class="fas fa-map-marker-alt"></i> Delivery Locations</a></li>
        </ul>

        <div class="nav-category">Integrations</div>
        <ul class="nav-menu">
            <li><a href="oauth-clients.php" class="<?php echo $current_page == 'oauth-clients.php' ? 'active' : ''; ?>"><i class="fas fa-plug"></i> OAuth Clients</a></li>
            <li><a href="oauth-client-updates.php" class="<?php echo $current_page == 'oauth-client-updates.php' ? 'active' : ''; ?>"><i class="fas fa-history"></i> OAuth Client Updates</a></li>
            <li><a href="email-settings.php" class="<?php echo $current_page == 'email-settings.php' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Email Settings</a></li>
            <li><a href="email-templates.php" class="<?php echo $current_page == 'email-templates.php' ? 'active' : ''; ?>"><i class="fas fa-envelope-open-text"></i> Email Templates</a></li>
            <li><a href="email-logs.php" class="<?php echo $current_page == 'email-logs.php' ? 'active' : ''; ?>"><i class="fas fa-file-alt"></i> Email Logs</a></li>
            <li><a href="gmail-sender.php" class="<?php echo $current_page == 'senders.php' ? 'active' : ''; ?>"><i class="fas fa-paper-plane"></i> Mail Senders</a></li>
        </ul>

        <div class="nav-category">Support</div>
        <ul class="nav-menu">
            <li><a href="contact-list.php" class="<?php echo $current_page == 'contact-list.php' ? 'active' : ''; ?>"><i class="fas fa-envelope"></i> Contact Submissions</a></li>
        </ul>

        <div class="nav-category">Site</div>

        <ul class="nav-menu">
            <!-- View Site removed per user request -->
            <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>

        <button class="theme-toggle" id="themeToggle">
            <i class="fas fa-moon"></i> <span>Dark Mode</span>
        </button>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="header">
            <h1><?php echo $page_title; ?></h1>
            <div class="user-actions">
                <span>Welcome, <?php echo $_SESSION['user_name']; ?></span>
                <a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

