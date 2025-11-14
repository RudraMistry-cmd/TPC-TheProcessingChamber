<?php
/**
 * includes/navigation.php
 *
 * Small helpers that return arrays used by navigation templates. Keep these
 * functions pure (no echo/print) so templates can decide rendering and escaping.
 */

/**
 * Return the main navigation items for the public site.
 *
 * @return array Array of navigation item arrays with keys: title, url, icon.
 */
function getNavigationItems() {
    return [
        [
            'title' => 'Home',
            'url' => (defined('SITE_URL') ? SITE_URL : '') . '/index.php',
            'icon' => 'fas fa-home'
        ],
        [
            'title' => 'Products',
            'url' => (defined('SITE_URL') ? SITE_URL : '') . '/pages/products.php',
            'icon' => 'fas fa-box'
        ],
        [
            'title' => 'Special Offers',
            'url' => (defined('SITE_URL') ? SITE_URL : '') . '/pages/special-offers.php',
            'icon' => 'fas fa-tags'
        ],
        [
            'title' => 'Categories',
            'url' => (defined('SITE_URL') ? SITE_URL : '') . '/pages/products.php',
            'icon' => 'fas fa-list'
        ],
        [
            'title' => 'About Us',
            'url' => '#',
            'icon' => 'fas fa-info-circle'
        ],
        [
            'title' => 'Contact',
            'url' => (defined('SITE_URL') ? SITE_URL : '') . '/pages/contact.php',
            'icon' => 'fas fa-phone'
        ]
    ];
}

/**
 * Return top-level categories for use in navigation.
 *
 * @return array List of category rows (associative arrays) or empty array on error.
 */
function getCategoryNavigation() {
    global $pdo;

    try {
        $stmt = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Return navigation items specific to the current user (logged-in vs guest).
 *
 * @return array Navigation items tailored for the user session state.
 */
function getUserNavigation() {
    if (isset($_SESSION['user_id'])) {
        return [
            [
                'title' => 'My Profile',
                'url' => (defined('SITE_URL') ? SITE_URL : '') . '/pages/profile.php',
                'icon' => 'fas fa-user'
            ],
            [
                'title' => 'My Orders',
                'url' => (defined('SITE_URL') ? SITE_URL : '') . '/pages/profile.php',
                'icon' => 'fas fa-shopping-bag'
            ],
            [
                'title' => 'Logout',
                'url' => (defined('SITE_URL') ? SITE_URL : '') . '/logout.php',
                'icon' => 'fas fa-sign-out-alt'
            ]
        ];
    } else {
        return [
            [
                'title' => 'Login',
                'url' => (defined('SITE_URL') ? SITE_URL : '') . '/pages/login.php',
                'icon' => 'fas fa-sign-in-alt'
            ],
            [
                'title' => 'Register',
                'url' => (defined('SITE_URL') ? SITE_URL : '') . '/pages/register.php',
                'icon' => 'fas fa-user-plus'
            ]
        ];
    }
}

