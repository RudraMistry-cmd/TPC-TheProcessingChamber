<?php
/**
 * Accessories listing
 *
 * Shows products assigned to the 'Accessories' category. This page mirrors
 * the layout of `pages/products.php` but does not show inner category lists
 * (sidebar category tree) — the sidebar itself is sufficient per UI request.
 */
require_once __DIR__ . '/../includes/header.php';

$page_title = "Accessories";

// Get filters from URL
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 0;

// Determine the Accessories category id (if exists) and optional accessory filter
$accessory_cat_id = 0;
$accessory_filter = isset($_GET['accessory']) ? intval($_GET['accessory']) : 0;
try {
    $s = $pdo->prepare("SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1");
    $s->execute(['Accessories']);
    $accessory_cat_id = (int)$s->fetchColumn();
} catch (Exception $e) {
    $accessory_cat_id = 0;
}

// We'll collect products from two possible sources:
// - regular `products` table when a category named 'Accessories' exists
// - `accessory_products` table which is the new accessory-specific product store
$products = [];

// 1) If an accessory id is provided, show accessory_products for that accessory only
if ($accessory_filter > 0) {
    $ap = $pdo->prepare("SELECT * FROM accessory_products WHERE accessory_id = ? AND is_active = 1 ORDER BY created_at DESC");
    $ap->execute([$accessory_filter]);
    $apRows = $ap->fetchAll(PDO::FETCH_ASSOC) ?: [];
    // Map accessory_products rows to a common structure and tag source
    foreach ($apRows as $r) {
        $r['source'] = 'accessory';
        $products[] = $r;
    }
} else {
    // 2) If accessories category exists in categories, include products from products table
    if ($accessory_cat_id > 0) {
        $q = "SELECT * FROM products WHERE category_id = ?";
        $qParams = [$accessory_cat_id];
        if (!empty($search)) {
            $q .= " AND (name LIKE ? OR description LIKE ? )";
            $qParams[] = "%$search%";
            $qParams[] = "%$search%";
        }
        if ($min_price > 0) { $q .= " AND price >= ?"; $qParams[] = $min_price; }
        if ($max_price > 0) { $q .= " AND price <= ?"; $qParams[] = $max_price; }
        switch ($sort) {
            case 'price_low': $q .= " ORDER BY price ASC"; break;
            case 'price_high': $q .= " ORDER BY price DESC"; break;
            case 'name': $q .= " ORDER BY name ASC"; break;
            default: $q .= " ORDER BY created_at DESC"; break;
        }
        $stmt = $pdo->prepare($q);
        $stmt->execute($qParams);
        $prodRows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($prodRows as $r) {
            $r['source'] = 'product';
            $products[] = $r;
        }
    }

    // 3) Also include all accessory_products (global listing) when not filtering by accessory id
    try {
        $apStmt = $pdo->query("SELECT * FROM accessory_products WHERE is_active = 1 ORDER BY created_at DESC");
        $apRows = $apStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($apRows as $r) {
            $r['source'] = 'accessory';
            $products[] = $r;
        }
    } catch (Exception $e) {
        // accessory_products table may not exist yet; ignore
    }
    // optional: if a search term is present, filter combined results by name/description
    if (!empty($search)) {
        $searchLower = mb_strtolower($search);
        $products = array_filter($products, function($p) use ($searchLower) {
            return (mb_stripos($p['name'] ?? '', $searchLower) !== false) || (mb_stripos($p['description'] ?? '', $searchLower) !== false);
        });
        // normalize indexing
        $products = array_values($products);
    }
}

// Note: do not render nested category list here — user requested sidebar only.
?>

<div class="breadcrumb" style="margin-bottom: 20px;">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Accessories</li>
        </ol>
    </nav>
</div>

<h2 class="section-title">Accessories</h2>

<div class="products-container" style="display: flex; gap: 20px;">
    <!-- Filters Sidebar (no nested category tree) -->
    <div class="filters" style="flex: 0 0 250px;">
        <div class="filter-card" style="background-color: var(--card-bg); padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <h3>Filters</h3>
            <form method="GET" action="">
                <?php if (isset($_GET['search'])): ?>
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Price Range</label>
                    <div style="display: flex; gap: 10px;">
                        <input type="number" name="min_price" placeholder="Min" value="<?php echo $min_price; ?>" style="width: 100%;">
                        <input type="number" name="max_price" placeholder="Max" value="<?php echo $max_price; ?>" style="width: 100%;">
                    </div>
                </div>

                <div class="form-group">
                    <label>Sort By</label>
                    <select name="sort" onchange="this.form.submit()" style="width: 100%;">
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                    </select>
                </div>

                <button type="submit" class="btn" style="width: 100%;">Apply Filters</button>
                <a href="accessories.php" class="btn" style="width: 100%; margin-top: 10px; background-color: var(--danger);">Reset Filters</a>
            </form>
        </div>

        <div class="categories-list" style="background-color: var(--card-bg); padding: 20px; border-radius: 8px;">
            <h3>Accessories</h3>
            <p style="margin:0; color:var(--gray);">Browse accessories available in the store. Use filters to narrow results.</p>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="products-list" style="flex: 1;">
        <?php if (!empty($search)): ?>
            <p>Search results for: <strong><?php echo htmlspecialchars($search); ?></strong></p>
        <?php endif; ?>

        <?php if (count($products) > 0): ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                                <div class="product-img">
                                    <?php
                                    // Robust image handling: support accessory images stored under
                                    // assets/images/... as well as products images under assets/images/products/.
                                    $img = $product['image'] ?? '';
                                    $imgUrl = SITE_URL . '/assets/images/products/default.jpg';
                                    if (!empty($img)) {
                                        // Support images stored in both images/ and uploads/ locations.
                                        if (strpos($img, 'assets/images/') !== false) {
                                            $diskPath = __DIR__ . '/../' . $img;
                                            if (file_exists($diskPath)) {
                                                $imgUrl = SITE_URL . '/' . str_replace(' ', '%20', $img);
                                            } else {
                                                // fallback: try basename inside products folder
                                                $basename = basename($img);
                                                $altPath = __DIR__ . '/../assets/images/products/' . $basename;
                                                if (file_exists($altPath)) {
                                                    $imgUrl = SITE_URL . '/assets/images/products/' . rawurlencode($basename);
                                                }
                                            }
                                        } elseif (strpos($img, 'assets/uploads/') !== false) {
                                            // direct uploads path; use it when file exists
                                            $diskPath = __DIR__ . '/../' . $img;
                                            if (file_exists($diskPath)) {
                                                $imgUrl = SITE_URL . '/' . str_replace(' ', '%20', $img);
                                            } else {
                                                // fallback to uploads basename in products folder
                                                $basename = basename($img);
                                                $altPath = __DIR__ . '/../assets/images/products/' . $basename;
                                                if (file_exists($altPath)) {
                                                    $imgUrl = SITE_URL . '/assets/images/products/' . rawurlencode($basename);
                                                }
                                            }
                                        } else {
                                            // image is likely a filename expected in products folder
                                            $imgPath = __DIR__ . '/../assets/images/products/' . $img;
                                            if (file_exists($imgPath)) {
                                                $imgUrl = SITE_URL . '/assets/images/products/' . rawurlencode($img);
                                            } else {
                                                // final fallback: check uploads folder by basename
                                                $basename = basename($img);
                                                $uploadsPath = __DIR__ . '/../assets/uploads/' . $basename;
                                                if (file_exists($uploadsPath)) {
                                                    $imgUrl = SITE_URL . '/assets/uploads/' . rawurlencode($basename);
                                                }
                                            }
                                        }
                                    }
                                    ?>
                                    <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">

                                </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                            <div class="product-stock" style="margin-bottom: 10px; color: <?php echo $product['stock'] > 0 ? 'var(--success)' : 'var(--danger)'; ?>;">
                                <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                            </div>
                            <div class="product-actions">
                                <?php if (!empty($product['source']) && $product['source'] === 'accessory'): ?>
                                    <a href="accessory-product-detail.php?id=<?php echo $product['id']; ?>" class="btn">Details</a>
                                    <?php if ($product['stock'] > 0): ?>
                                        <a href="<?php echo SITE_URL; ?>/pages/cart.php?action=add&id=<?php echo $product['id']; ?>&source=accessory" class="btn">Add to Cart</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn">Details</a>
                                    <?php if ($product['stock'] > 0): ?>
                                        <a href="<?php echo SITE_URL; ?>/pages/cart.php?action=add&id=<?php echo $product['id']; ?>" class="btn">Add to Cart</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px;">
                <h3>No accessories found</h3>
                <p>Try adjusting your filters or search terms</p>
                <a href="accessories.php" class="btn">View All Accessories</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


