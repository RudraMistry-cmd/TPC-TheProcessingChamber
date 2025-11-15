<?php
/**
 * includes/header.php
 *
 * Primary public header that renders the left sidebar and top header used by
 * public-facing pages. Keep heavy logic in page controllers and use helpers
 * (from includes/functions.php) to fetch data.
 */
require_once __DIR__ . '/config.php';

// Auto-initialize database if tables don't exist (handles first-time deploys on Render)
// This is a safety net for when migrations fail to run during Docker build
if (!function_exists('initDbIfNeeded')) {
    function initDbIfNeeded() {
        global $pdo;
        static $initialized = false;
        if ($initialized) return;
        
        try {
            // Quick test to see if tables exist
            $pdo->query('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() LIMIT 1');
            $initialized = true;
        } catch (Throwable $e) {
            // Tables might not exist, try to run migrations silently
            $migrateFile = __DIR__ . '/../migrate.php';
            if (file_exists($migrateFile)) {
                ob_start();
                try {
                    require_once $migrateFile;
                } catch (Throwable $migrateErr) {
                    // Migration failed, but don't break the page
                }
                ob_end_clean();
            }
            $initialized = true;
        }
    }
}

initDbIfNeeded();

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// Default page title when individual pages do not set $page_title
if (!isset($page_title)) {
    $page_title = defined('SITE_NAME') ? SITE_NAME : 'Site';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="icon" href="<?php echo (defined('SITE_URL') ? SITE_URL : '') . '/assets/images/logo.png'; ?>" type="image/png">
    <link rel="stylesheet" href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Mobile Nav Toggle (moved into header for layout stability) -->

    <!-- Left Navigation -->
    <aside class="sidebar">
        <div class="logo-container">
            <div class="logo">
                <a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/index.php" style="text-decoration:none; color:inherit;">
                    <h1 style="margin:0; font-size:1.25rem; font-weight:700;"><?php echo htmlspecialchars(defined('SITE_NAME') ? SITE_NAME : ''); ?></h1>
                </a>
            </div>
            <p>Premium Computer Hardware</p>
        </div>

        <ul class="nav-menu">
            <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/products.php"><i class="fas fa-fire"></i> Popular Products</a></li>
            <li><a href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/pages/special-offers.php"><i class="fas fa-tags"></i> Special Offers</a></li>
        </ul>

        <div class="nav-category">Product Categories</div>

        <ul class="nav-menu">
            <?php
            $categoryTree = getCategoryTree();
            foreach ($categoryTree as $parent) {
                // determine icon class with sensible fallbacks
                $iconClassRaw = trim((string)($parent['icon'] ?? ''));
                $iconClass = $iconClassRaw;
                if ($iconClass === '') {
                    $lowerName = strtolower($parent['name'] ?? '');
                    if (strpos($lowerName, 'mother') !== false) {
                        $iconClass = 'fas fa-microchip';
                    } elseif (strpos($lowerName, 'graphics') !== false || strpos($lowerName, 'gpu') !== false) {
                        $iconClass = 'fas fa-video';
                    } elseif (strpos($lowerName, 'memory') !== false || strpos($lowerName, 'ram') !== false) {
                        $iconClass = 'fas fa-memory';
                    } else {
                        $iconClass = 'fas fa-box';
                    }
                } else {
                    // normalize known unsupported names
                    if (stripos($iconClass, 'motherboard') !== false) {
                        $iconClass = 'fas fa-microchip';
                    }
                }

                echo '<li>';
                echo '<a href="' . SITE_URL . '/pages/products.php?category=' . $parent['id'] . '">';
                echo '<i class="' . htmlspecialchars($iconClass) . '"></i> ' . htmlspecialchars($parent['name']) . '</a>';

                // children
                if (!empty($parent['children'])) {
                    echo '<ul style="list-style:none; padding-left:18px; margin-top:8px;">';
                    foreach ($parent['children'] as $child) {
                        if (trim(strtolower($child['name'])) === trim(strtolower($parent['name']))) continue; // skip duplicate
                        $childIconRaw = trim((string)($child['icon'] ?? ''));
                        $childIcon = $childIconRaw;
                        if ($childIcon === '') {
                            $lowerChild = strtolower($child['name'] ?? '');
                            if (strpos($lowerChild, 'mother') !== false) $childIcon = 'fas fa-microchip';
                            elseif (strpos($lowerChild, 'graphics') !== false) $childIcon = 'fas fa-video';
                            else $childIcon = 'fas fa-angle-right';
                        } else {
                            if (stripos($childIcon, 'motherboard') !== false) $childIcon = 'fas fa-microchip';
                        }

                        echo '<li style="margin-bottom:6px;">';
                        echo '<a href="' . SITE_URL . '/pages/products.php?category=' . $child['id'] . '">';
                        echo '<i class="' . htmlspecialchars($childIcon) . '" style="margin-right:6px;"></i> ' . htmlspecialchars($child['name']);
                        echo '</a></li>';
                    }
                    echo '</ul>';
                }
                echo '</li>';
            }
            ?>
        </ul>

        <div class="nav-category">Accessories</div>
        <ul class="nav-menu">
            <?php
            // List accessories from accessories table so admin-managed accessories appear in the sidebar
            try {
                // include icon field so sidebar can use the admin-set icon classes
                $accStmt = $pdo->query('SELECT id, name, slug, icon FROM accessories ORDER BY name');
                $accList = $accStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Exception $e) {
                $accList = [];
            }

            if (!empty($accList)) {
                foreach ($accList as $accItem) {
                    $accIcon = trim((string)($accItem['icon'] ?? '')) ?: 'fas fa-box-open';
                    echo '<li><a href="' . SITE_URL . '/pages/accessories.php?accessory=' . (int)$accItem['id'] . '"><i class="' . htmlspecialchars($accIcon) . '"></i> ' . htmlspecialchars($accItem['name']) . '</a></li>';
                }
            } else {
                echo '<li><a href="' . SITE_URL . '/pages/accessories.php"><i class="fas fa-box-open"></i> Accessories</a></li>';
            }
            ?>
        </ul>

        <div class="nav-category">Account</div>

        <ul class="nav-menu">
            <?php if (isLoggedIn()): ?>
                <li><a href="<?php echo SITE_URL; ?>/pages/profile.php"><i class="fas fa-user"></i> My Account</a></li>
                <li><a href="<?php echo SITE_URL; ?>/pages/cart.php"><i class="fas fa-shopping-cart"></i> My Cart</a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            <?php else: ?>
                <li><a href="<?php echo SITE_URL; ?>/pages/login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <li><a href="<?php echo SITE_URL; ?>/pages/register.php"><i class="fas fa-user-plus"></i> Register</a></li>
            <?php endif; ?>
        </ul>

        <div class="nav-category">Support</div>

        <ul class="nav-menu">
            <li><a href="<?php echo SITE_URL; ?>/pages/contact.php"><i class="fas fa-phone"></i> Contact Us</a></li>
            <li><a href="#"><i class="fas fa-question-circle"></i> FAQ</a></li>
        </ul>

    <!-- theme toggle moved to header user actions for quick access -->
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <button class="nav-toggle header-btn" aria-label="Open menu"><i class="fas fa-bars"></i></button>
                <a href="<?php echo SITE_URL; ?>/index.php" class="header-btn home-btn" aria-label="Home"><i class="fas fa-home"></i> <span class="action-label">Home</span></a>
            </div>
            <div class="search-bar">
                <form action="<?php echo SITE_URL; ?>/pages/products.php" method="GET">
                    <input type="text" name="search" placeholder="Search for products, brands, and categories...">
                </form>
            </div>
            <div class="user-actions">
                <button id="headerThemeToggle" class="header-theme-toggle" aria-label="Toggle theme"><i class="fas fa-moon"></i></button>
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo SITE_URL; ?>/pages/profile.php"><i class="fas fa-user"></i> <span class="action-label"><?php echo $_SESSION['user_name']; ?></span></a>
                    <a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <span class="action-label">Logout</span></a>
                <?php else: ?>
                    <a href="<?php echo SITE_URL; ?>/pages/login.php"><i class="fas fa-user"></i> <span class="action-label">Login</span></a>
                    <a href="<?php echo SITE_URL; ?>/pages/register.php"><i class="fas fa-user-plus"></i> <span class="action-label">Register</span></a>
                <?php endif; ?>
                <a href="<?php echo SITE_URL; ?>/pages/cart.php" class="cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count"><?php echo getCartCount(); ?></span>
                </a>
            </div>
        </div>

