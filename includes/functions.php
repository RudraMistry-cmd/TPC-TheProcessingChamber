<?php
/**
 * includes/functions.php
 *
 * General purpose helper functions used across the public site and admin
 * area. Keep these functions stable because many templates include them.
 *
 * Each function contains a short docblock describing inputs/outputs and
 * behavior. Functions should avoid echoing HTML; templates should handle
 * presentation and escaping.
 */

/**
 * Redirect to a path inside the application.
 *
 * @param string $page Relative path (example: 'pages/login.php' or 'admin/index.php')
 * @return void
 */
function redirect($page) {
    // Normalize URL
    $url = rtrim(defined('SITE_URL') ? SITE_URL : '', '/') . '/' . ltrim($page, '/');

    // If headers are not yet sent, use a proper HTTP redirect. Otherwise
    // fall back to a JavaScript + meta refresh so we don't trigger PHP warnings
    // about modifying headers after output started.
    if (!headers_sent()) {
        header("Location: " . $url);
        exit();
    }

    // Fallback: JavaScript redirect (safe) and meta refresh for no-JS clients.
    echo '<script>window.location.href = ' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES) . '"></noscript>';
    exit();
}

/**
 * Return true if a user session exists.
 * Useful to guard pages and show different UI in headers.
 *
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Return true if the current user has the admin role.
 *
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Fetch a category name by its ID. Returns 'Uncategorized' when the id is
 * missing or invalid.
 *
 * @param int|null $category_id
 * @return string
 */
function getCategoryName($category_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    return $category ? $category['name'] : 'Uncategorized';
}

/**
 * Format a numeric price for display. Uses Indian Rupee symbol and two decimals.
 *
 * @param float $price
 * @return string
 */
function formatPrice($price) {
    return '₹' . number_format($price, 2);
}

/**
 * Return an array of featured products (raw DB rows). Templates must escape.
 *
 * @param int $limit
 * @return array
 */
function getFeaturedProducts($limit = 8) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE featured = 1 ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get products by category.
 *
 * @param int $category_id Category ID to filter by.
 * @param int $limit Number of products to return.
 * @return array List of product rows (associative arrays).
 */
function getProductsByCategory($category_id, $limit = 12) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, $category_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get all categories.
 *
 * @return array List of category rows (associative arrays).
 */
function getAllCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Build a category tree (parents with nested 'children' arrays).
 * Useful for rendering nested menus.
 *
 * @return array
 */
function getCategoryTree() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY parent_id IS NULL DESC, parent_id, name");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $tree = [];
    $byId = [];
    foreach ($rows as $r) {
        $r['children'] = [];
        $byId[$r['id']] = $r;
    }

    foreach ($byId as $id => $cat) {
        if (empty($cat['parent_id'])) {
            $tree[$id] = &$byId[$id];
        } else {
            $pid = $cat['parent_id'];
            if (isset($byId[$pid])) {
                $byId[$pid]['children'][] = &$byId[$id];
            } else {
                // parent missing, treat as top-level
                $tree[$id] = &$byId[$id];
            }
        }
    }

    // Return numeric-indexed array of parents
    return array_values($tree);
}

/**
 * Add an item to the session cart.
 *
 * Supports composite keys and legacy integer IDs. Composite key format:
 *  - products: 'p:{id}'
 *  - accessories: 'a:{id}'
 *  - combos: 'c:{id}'
 * If an integer is provided the `$source` determines the prefix.
 *
 * @param int|string $id_or_key Integer product id or composite key string (e.g. 'p:12' or 'a:5').
 * @param int $quantity Quantity to add (default 1).
 * @param string $source One of 'product', 'accessory' or 'combo' — used when $id_or_key is numeric.
 * @return void
 */
function addToCart($id_or_key, $quantity = 1, $source = 'product') {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // normalize key
    if (is_string($id_or_key) && preg_match('/^[pac]:\d+$/', $id_or_key)) {
        $key = $id_or_key;
    } else {
        $id = intval($id_or_key);
        $prefix = ($source === 'accessory') ? 'a' : (($source === 'combo') ? 'c' : 'p');
        $key = $prefix . ':' . $id;
    }

    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key] += $quantity;
    } else {
        $_SESSION['cart'][$key] = $quantity;
    }
}

/**
 * Remove an item from the cart by its session key.
 *
 * @param string $product_key Composite cart key (e.g. 'p:12' or 'a:5' or 'c:3').
 * @return void
 */
function removeFromCart($product_key) {
    if (isset($_SESSION['cart'][$product_key])) {
        unset($_SESSION['cart'][$product_key]);
    }
}

/**
 * Undo an automatic cart conversion for a combo offer.
 * Reverses a prior auto-conversion by moving combo quantity back into its components.
 * Accepts either an offer id (int) or a composite combo key `c:{id}`.
 *
 * @param int|string $offerIdOrKey
 * @return bool True if undo succeeded, false otherwise.
 */
function undoCartConversion($offerIdOrKey) {
    if (!isset($_SESSION['cart_conversions']) || !is_array($_SESSION['cart_conversions'])) return false;
    $key = is_string($offerIdOrKey) ? $offerIdOrKey : ('c:' . intval($offerIdOrKey));
    if (!isset($_SESSION['cart_conversions'][$key])) return false;

    $conv = $_SESSION['cart_conversions'][$key];
    // expected shape: ['count'=>N, 'components'=>[['key'=> 'p:1'|'a:2','qty'=>n],...]]
    $count = intval($conv['count'] ?? 0);
    if ($count <= 0) {
        unset($_SESSION['cart_conversions'][$key]);
        return false;
    }

    // Decrement combo entries from session cart
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key] -= $count;
        if ($_SESSION['cart'][$key] <= 0) unset($_SESSION['cart'][$key]);
    }

    // Add components back to session cart
    if (!empty($conv['components']) && is_array($conv['components'])) {
        foreach ($conv['components'] as $comp) {
            $compKey = $comp['key'];
            $perQty = intval($comp['qty']);
            $add = $perQty * $count;
            if ($add <= 0) continue;
            if (!isset($_SESSION['cart'][$compKey])) $_SESSION['cart'][$compKey] = 0;
            $_SESSION['cart'][$compKey] += $add;
        }
    }

    // Prevent immediate re-formation: block this combo briefly and mark restored items to skip offers
    $blockUntil = time() + 10; // seconds
    if (!isset($_SESSION['cart_conversion_block']) || !is_array($_SESSION['cart_conversion_block'])) $_SESSION['cart_conversion_block'] = [];
    $_SESSION['cart_conversion_block'][$key] = $blockUntil;
    // mark restored items to not apply offers for a short duration
    if (!isset($_SESSION['cart_no_offer']) || !is_array($_SESSION['cart_no_offer'])) $_SESSION['cart_no_offer'] = [];
    if (!empty($conv['components']) && is_array($conv['components'])) {
        foreach ($conv['components'] as $comp) {
            $cKey = $comp['key'];
            $_SESSION['cart_no_offer'][$cKey] = $blockUntil;
        }
    }

    // Remove conversion marker
    unset($_SESSION['cart_conversions'][$key]);
    // cleanup if empty
    if (empty($_SESSION['cart_conversions'])) unset($_SESSION['cart_conversions']);
    return true;
}

/**
 * Get cart items with product/accessory/combo details and applied offers.
 *
 * Returns an array of items with keys such as: `key`, `id`, `name`, `price`,
 * `image`, `quantity`, `subtotal`, `source`, `original_price`, `savings`,
 * and for combos a `components` array.
 *
 * @return array Cart items ready for rendering/calculation.
 */
function getCartItems() {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return [];
    }
    global $pdo;
    // Normalize session keys and build single-item counts (p: and a:) and explicit combos (c:)
    $sessionSingles = []; // key => qty for 'p:X' and 'a:X'
    $sessionCombos = []; // key => qty for 'c:X' explicit combos
    foreach ($_SESSION['cart'] as $key => $qty) {
        // legacy numeric keys -> p:ID
        if (is_numeric($key)) {
            $newKey = 'p:' . (int)$key;
            if (!isset($_SESSION['cart'][$newKey])) {
                $_SESSION['cart'][$newKey] = $_SESSION['cart'][$key];
            }
            unset($_SESSION['cart'][$key]);
            $key = $newKey;
        }
        if (preg_match('/^[pa]:\d+$/', $key)) {
            $sessionSingles[$key] = intval($qty);
        } elseif (preg_match('/^c:\d+$/', $key)) {
            $sessionCombos[$key] = intval($qty);
        }
    }

    $items = [];

    // Load all active combo offers (we will try to form combos from single items)
    $comboOffers = [];
    $stmt = $pdo->prepare("SELECT * FROM offers WHERE type = 'combo' AND is_active = 1 AND (start_at IS NULL OR start_at <= NOW()) AND (end_at IS NULL OR end_at >= NOW()) ORDER BY priority DESC, id");
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $comboOffers[(int)$r['id']] = $r;
    }

    // Clean expired temporary session blockers (cart_conversion_block, cart_no_offer)
    if (isset($_SESSION['cart_conversion_block']) && is_array($_SESSION['cart_conversion_block'])) {
        foreach (array_keys($_SESSION['cart_conversion_block']) as $k) {
            if (intval($_SESSION['cart_conversion_block'][$k]) <= time()) unset($_SESSION['cart_conversion_block'][$k]);
        }
        if (empty($_SESSION['cart_conversion_block'])) unset($_SESSION['cart_conversion_block']);
    }
    if (isset($_SESSION['cart_no_offer']) && is_array($_SESSION['cart_no_offer'])) {
        foreach (array_keys($_SESSION['cart_no_offer']) as $k) {
            if (intval($_SESSION['cart_no_offer'][$k]) <= time()) unset($_SESSION['cart_no_offer'][$k]);
        }
        if (empty($_SESSION['cart_no_offer'])) unset($_SESSION['cart_no_offer']);
    }

    // Load components for each combo offer
    $comboComponents = []; // offer_id => array of ['key'=>'p:1'|'a:2','qty'=>n,'item_type'=>...,'item_id'=>...]
    foreach ($comboOffers as $oid => $ofr) {
        $cstmt = $pdo->prepare("SELECT item_type, item_id, quantity FROM offer_combo_items WHERE offer_id = ?");
        $cstmt->execute([$oid]);
        $rows = $cstmt->fetchAll(PDO::FETCH_ASSOC);
        $comboComponents[$oid] = [];
        foreach ($rows as $cr) {
            $it = ($cr['item_type'] ?? 'product');
            $iid = (int)($cr['item_id'] ?? 0);
            $rq = max(1, (int)($cr['quantity'] ?? 1));
            $k = ($it === 'accessory') ? ('a:' . $iid) : ('p:' . $iid);
            $comboComponents[$oid][] = ['key' => $k, 'qty' => $rq, 'item_type' => $it, 'item_id' => $iid];
        }
    }

    // Greedily form combos from available single-item counts (respecting priority order)
    $formedCombos = []; // offer_id => count
    $autoFormedCombos = []; // combos formed from singles (to persist conversion)
    foreach ($comboOffers as $oid => $ofr) {
        $components = $comboComponents[$oid] ?? [];
        if (empty($components)) continue;
        // Skip auto-formation for combos blocked by recent undo
        $convKey = 'c:' . $oid;
        if (isset($_SESSION['cart_conversion_block'][$convKey]) && intval($_SESSION['cart_conversion_block'][$convKey]) > time()) {
            continue;
        }
        // compute how many combos we can form
        $maxForm = PHP_INT_MAX;
        foreach ($components as $comp) {
            $have = $sessionSingles[$comp['key']] ?? 0;
            $can = intdiv($have, $comp['qty']);
            $maxForm = min($maxForm, $can);
        }
        if ($maxForm > 0 && $maxForm !== PHP_INT_MAX) {
            $formedCombos[$oid] = $maxForm;
            $autoFormedCombos[$oid] = $maxForm;
            // subtract used quantities (in-memory)
            foreach ($components as $comp) {
                $sessionSingles[$comp['key']] -= $comp['qty'] * $maxForm;
                if ($sessionSingles[$comp['key']] <= 0) unset($sessionSingles[$comp['key']]);
            }
        }
    }

    // Include explicit combos user added in session as well
    foreach ($sessionCombos as $ck => $cqty) {
        if (preg_match('/^c:(\d+)$/', $ck, $m)) {
            $oid = (int)$m[1];
            if ($cqty > 0) {
                if (!isset($formedCombos[$oid])) $formedCombos[$oid] = 0;
                $formedCombos[$oid] += $cqty;
            }
        }
    }

    // Build combo items (with component names/images and original component pricing)
    foreach ($formedCombos as $oid => $count) {
        if (!isset($comboOffers[$oid])) continue;
        $ofr = $comboOffers[$oid];
        // build components detailed info
        $components = $comboComponents[$oid] ?? [];
        $prodIds = [];
        $accIds = [];
        foreach ($components as $c) {
            if ($c['item_type'] === 'accessory') $accIds[] = $c['item_id']; else $prodIds[] = $c['item_id'];
        }
        $productMap = [];
        $accessoryMap = [];
        if (!empty($prodIds)) {
            $ph = implode(',', array_fill(0, count($prodIds), '?'));
            $s = $pdo->prepare("SELECT id, name, image, price FROM products WHERE id IN ($ph)");
            $s->execute($prodIds);
            foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $pr) $productMap[(int)$pr['id']] = $pr;
        }
        if (!empty($accIds)) {
            $ph = implode(',', array_fill(0, count($accIds), '?'));
            $s = $pdo->prepare("SELECT id, name, image, price FROM accessory_products WHERE id IN ($ph)");
            $s->execute($accIds);
            foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $ar) $accessoryMap[(int)$ar['id']] = $ar;
        }

        $componentsOut = [];
        $originalSumPerCombo = 0.0;
        foreach ($components as $c) {
            $name = '';
            $image = '';
            $origPrice = 0.0;
            if ($c['item_type'] === 'accessory') {
                $map = $accessoryMap[$c['item_id']] ?? null;
                $name = $map ? $map['name'] : ('Accessory #' . $c['item_id']);
                $image = $map ? $map['image'] : '';
                $origPrice = $map ? floatval($map['price']) : 0.0;
            } else {
                $map = $productMap[$c['item_id']] ?? null;
                $name = $map ? $map['name'] : ('Product #' . $c['item_id']);
                $image = $map ? $map['image'] : '';
                $origPrice = $map ? floatval($map['price']) : 0.0;
            }
            $componentsOut[] = ['item_type' => $c['item_type'], 'item_id' => $c['item_id'], 'quantity' => $c['qty'], 'name' => $name, 'image' => $image, 'original_price' => $origPrice];
            $originalSumPerCombo += $origPrice * $c['qty'];
        }

        $comboPrice = floatval($ofr['combo_price']);
        $savingsPerCombo = max(0, $originalSumPerCombo - $comboPrice);

        // Persist automatic conversion to session once (if needed)
        if (!empty($autoFormedCombos[$oid]) && $autoFormedCombos[$oid] > 0) {
            // Create session conversions container
            if (!isset($_SESSION['cart_conversions']) || !is_array($_SESSION['cart_conversions'])) $_SESSION['cart_conversions'] = [];
            $convKey = 'c:' . $oid;
            // Only persist conversion if not already recorded (avoid repeating on multiple requests)
            if (!isset($_SESSION['cart_conversions'][$convKey])) {
                // Decrement components in session (they were only decremented in-memory earlier)
                if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
                foreach ($components as $c) {
                    $compKey = ($c['item_type'] === 'accessory') ? ('a:' . $c['item_id']) : ('p:' . $c['item_id']);
                    $needed = ($c['qty'] ?? ($c['quantity'] ?? 0)) * intval($autoFormedCombos[$oid]);
                    if (isset($_SESSION['cart'][$compKey])) {
                        $_SESSION['cart'][$compKey] -= $needed;
                        if ($_SESSION['cart'][$compKey] <= 0) unset($_SESSION['cart'][$compKey]);
                    }
                }
                // Add combo entry
                if (!isset($_SESSION['cart']['c:' . $oid])) $_SESSION['cart']['c:' . $oid] = 0;
                $_SESSION['cart']['c:' . $oid] += intval($autoFormedCombos[$oid]);

                // Record conversion details for undo
                $convComponents = [];
                foreach ($components as $c) {
                    $compKey = ($c['item_type'] === 'accessory') ? ('a:' . $c['item_id']) : ('p:' . $c['item_id']);
                    $convComponents[] = ['key' => $compKey, 'qty' => ($c['qty'] ?? ($c['quantity'] ?? 0))];
                }
                $_SESSION['cart_conversions'][$convKey] = ['count' => intval($autoFormedCombos[$oid]), 'components' => $convComponents, 'created_at' => date('c')];

                // Mark last auto-conversion for showing a transient client toast once
                $_SESSION['last_auto_conversion'] = [
                    'convKey' => $convKey,
                    'offer_id' => $oid,
                    'offer_name' => $ofr['name'] ?? ('Offer #' . $oid),
                    'count' => intval($autoFormedCombos[$oid]),
                    'created_at' => date('c')
                ];

                // Server-side logging for analytics: append a JSON line to logs/conversions.log
                try {
                    $logDir = __DIR__ . '/../logs';
                    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
                    $logFile = $logDir . '/conversions.log';
                    $entry = [
                        'created_at' => date('c'),
                        'offer_id' => $oid,
                        'offer_name' => $ofr['name'] ?? null,
                        'count' => intval($autoFormedCombos[$oid]),
                        'components' => $convComponents,
                        'user_id' => isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null,
                        'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                        'ua' => $_SERVER['HTTP_USER_AGENT'] ?? null
                    ];
                    @file_put_contents($logFile, json_encode($entry, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
                } catch (Exception $e) {
                    // swallow logging errors; analytics best-effort
                }
            }
        }

        $items[] = [
            'key' => 'c:' . $oid,
            'id' => $oid,
            'name' => $ofr['name'],
            'price' => $comboPrice,
            'image' => $ofr['image'] ?? '',
            'quantity' => $count,
            'subtotal' => $comboPrice * $count,
            'source' => 'combo',
            'components' => $componentsOut,
            'original_price' => $originalSumPerCombo,
            'savings' => $savingsPerCombo * $count
        ];
    }

    // Remaining single items (products/accessories) from sessionSingles -> build DB queries
    $remainingProductIds = [];
    $remainingAccessoryIds = [];
    foreach ($sessionSingles as $k => $q) {
        if ($q <= 0) continue;
        if (preg_match('/^p:(\d+)$/', $k, $m)) $remainingProductIds[] = (int)$m[1];
        if (preg_match('/^a:(\d+)$/', $k, $m)) $remainingAccessoryIds[] = (int)$m[1];
    }

    // Determine active discount offers affecting these item ids (products or accessories)
    // offer_products table historically stores an integer id which may refer to a product or an accessory.
    // We build two maps: one for product ids and one for accessory ids so discounts apply correctly to both types.
    $offerOverridesProducts = [];
    $offerOverridesAccessories = [];
    $allIdsForOffers = array_values(array_unique(array_merge($remainingProductIds, $remainingAccessoryIds)));
    if (!empty($allIdsForOffers)) {
        // detect if offer_products has explicit item_type/item_id columns
        $hasOfferItemType = false;
        try {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'offer_products' AND column_name = 'item_type'");
            $chk->execute([DB_NAME]);
            $hasOfferItemType = intval($chk->fetchColumn() ?? 0) > 0;
        } catch (Exception $e) { $hasOfferItemType = false; }

        $ph = implode(',', array_fill(0, count($allIdsForOffers), '?'));
        if ($hasOfferItemType) {
            $sql = "SELECT op.item_type AS itype, op.item_id AS iid, of.* FROM offer_products op JOIN offers of ON op.offer_id = of.id WHERE op.item_id IN ($ph) AND of.is_active = 1 AND (of.start_at IS NULL OR of.start_at <= NOW()) AND (of.end_at IS NULL OR of.end_at >= NOW()) ORDER BY of.priority DESC";
            $s = $pdo->prepare($sql);
            $s->execute($allIdsForOffers);
            $rows = $s->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $iid = (int)$r['iid'];
                $itype = $r['itype'] ?? 'product';
                if ($itype === 'accessory') {
                    if (in_array($iid, $remainingAccessoryIds, true)) {
                        if (!isset($offerOverridesAccessories[$iid])) $offerOverridesAccessories[$iid] = $r;
                    }
                } else {
                    if (in_array($iid, $remainingProductIds, true)) {
                        if (!isset($offerOverridesProducts[$iid])) $offerOverridesProducts[$iid] = $r;
                    }
                }
            }
        } else {
            $sql = "SELECT op.product_id AS pid, of.* FROM offer_products op JOIN offers of ON op.offer_id = of.id WHERE op.product_id IN ($ph) AND of.is_active = 1 AND (of.start_at IS NULL OR of.start_at <= NOW()) AND (of.end_at IS NULL OR of.end_at >= NOW()) ORDER BY of.priority DESC";
            $s = $pdo->prepare($sql);
            $s->execute($allIdsForOffers);
            $rows = $s->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $pid = (int)$r['pid'];
                // if this id is present in remainingProductIds, assign to products map
                if (in_array($pid, $remainingProductIds, true)) {
                    if (!isset($offerOverridesProducts[$pid])) {
                        $offerOverridesProducts[$pid] = $r;
                    }
                }
                // if id is present in remainingAccessoryIds, assign to accessories map
                if (in_array($pid, $remainingAccessoryIds, true)) {
                    if (!isset($offerOverridesAccessories[$pid])) {
                        $offerOverridesAccessories[$pid] = $r;
                    }
                }
            }
        }
    }

    // Temporary debug: if caller passes ?debug_offers=1 we log the resolved override maps
    try {
        if (isset($_GET['debug_offers']) && $_GET['debug_offers'] == '1') {
            $dbgProducts = [];
            foreach ($offerOverridesProducts as $k => $r) {
                $dbgProducts[$k] = [
                    'offer_id' => $r['id'] ?? $r['offer_id'] ?? null,
                    'discount_type' => $r['discount_type'] ?? null,
                    'discount_value' => $r['discount_value'] ?? null,
                    'override_price' => $r['override_price'] ?? null,
                ];
            }
            $dbgAccessories = [];
            foreach ($offerOverridesAccessories as $k => $r) {
                $dbgAccessories[$k] = [
                    'offer_id' => $r['id'] ?? $r['offer_id'] ?? null,
                    'discount_type' => $r['discount_type'] ?? null,
                    'discount_value' => $r['discount_value'] ?? null,
                    'override_price' => $r['override_price'] ?? null,
                ];
            }
            $logEntry = [
                'time' => date('c'),
                'user_id' => isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null,
                'remainingProductIds' => $remainingProductIds,
                'remainingAccessoryIds' => $remainingAccessoryIds,
                'offerOverridesProducts' => $dbgProducts,
                'offerOverridesAccessories' => $dbgAccessories,
            ];
            $logDir = __DIR__ . '/../logs'; if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
            @file_put_contents($logDir . '/offer_debug.log', json_encode($logEntry, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
        }
    } catch (Exception $e) { /* swallow debug errors */ }

    // Fetch remaining products
    if (!empty($remainingProductIds)) {
        $ph = implode(',', array_fill(0, count($remainingProductIds), '?'));
        $s = $pdo->prepare("SELECT * FROM products WHERE id IN ($ph)");
        $s->execute($remainingProductIds);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $key = 'p:' . $r['id'];
            $qty = $sessionSingles[$key] ?? 0;
            if ($qty <= 0) continue;
            $origPrice = floatval($r['price']);
            $price = $origPrice;
            if (isset($offerOverridesProducts[$r['id']])) {
                $of = $offerOverridesProducts[$r['id']];
                if (!empty($of['override_price'])) {
                    $price = (float)$of['override_price'];
                } elseif (!empty($of['discount_type']) && $of['discount_value'] !== null) {
                    if ($of['discount_type'] === 'percentage') {
                        $price = $price * (1 - floatval($of['discount_value'])/100);
                    } else {
                        $price = max(0, $price - floatval($of['discount_value']));
                    }
                }
            }
            $items[] = [
                'key' => $key,
                'id' => $r['id'],
                'name' => $r['name'],
                'price' => $price,
                'image' => $r['image'],
                'quantity' => $qty,
                'subtotal' => $price * $qty,
                'source' => 'product',
                'original_price' => $origPrice,
                'savings' => max(0, ($origPrice - $price) * $qty)
            ];
        }
    }

    // Fetch remaining accessories
    if (!empty($remainingAccessoryIds)) {
        $ph = implode(',', array_fill(0, count($remainingAccessoryIds), '?'));
        $s = $pdo->prepare("SELECT * FROM accessory_products WHERE id IN ($ph)");
        $s->execute($remainingAccessoryIds);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $key = 'a:' . $r['id'];
            $qty = $sessionSingles[$key] ?? 0;
            if ($qty <= 0) continue;
            $origPrice = floatval($r['price']);
            $price = $origPrice;
            if (isset($offerOverridesAccessories[$r['id']])) {
                $of = $offerOverridesAccessories[$r['id']];
                if (!empty($of['override_price'])) {
                    $price = (float)$of['override_price'];
                } elseif (!empty($of['discount_type']) && $of['discount_value'] !== null) {
                    if ($of['discount_type'] === 'percentage') {
                        $price = $price * (1 - floatval($of['discount_value'])/100);
                    } else {
                        $price = max(0, $price - floatval($of['discount_value']));
                    }
                }
            }
            $items[] = [
                'key' => $key,
                'id' => $r['id'],
                'name' => $r['name'],
                'price' => $price,
                'image' => $r['image'],
                'quantity' => $qty,
                'subtotal' => $price * $qty,
                'source' => 'accessory',
                'original_price' => $origPrice,
                'savings' => max(0, ($origPrice - $price) * $qty)
            ];
        }
    }

    return $items;
}

/**
 * Compute the total amount for the current cart.
 *
 * @return float Total cart amount (sum of item subtotals).
 */
function getCartTotal() {
    $cart_items = getCartItems();
    $total = 0;
    foreach ($cart_items as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}

/**
 * Get item count in the cart (sum of quantities).
 *
 * @return int Total number of items in the cart.
 */
function getCartCount() {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return 0;
    }
    return array_sum($_SESSION['cart']);
}

// NOTE: This file intentionally does not echo output. Templates that include
// these helpers should perform escaping (htmlspecialchars) when rendering.

?>


