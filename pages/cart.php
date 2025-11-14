<?php
/**
 * Shopping cart page
 *
 * Responsibilities:
 * - Handle lightweight cart actions (add/remove/update) via GET parameters.
 * - Render the current user's cart using helpers from includes/functions.php.
 *
 * Notes for maintainers:
 * - Action handling occurs before the header include so redirects can send headers.
 * - This file is intentionally procedural and simple to match the rest of the codebase.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

$page_title = "Shopping Cart";

// Handle cart actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $product_id = $_GET['id'];
    $action = $_GET['action'];
    $source = isset($_GET['source']) ? $_GET['source'] : 'product';

    switch ($action) {
        case 'add':
            $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
            // support accessory products: pass source param
            if ($source === 'accessory') {
                addToCart(intval($product_id), $quantity, 'accessory');
            } else {
                addToCart(intval($product_id), $quantity, 'product');
            }
            break;

        case 'remove':
            // $product_id here is expected to be the composite key when coming from UI
            removeFromCart($product_id);
            break;

        case 'update':
            $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
            if ($quantity > 0) {
                // update by composite key
                $_SESSION['cart'][$product_id] = $quantity;
            } else {
                removeFromCart($product_id);
            }
            break;
        case 'undo_conversion':
            // $product_id expected to be composite combo key like 'c:5' or an offer id
            if (function_exists('undoCartConversion')) {
                undoCartConversion($product_id);
            }
            break;
    }

    // Redirect to avoid form resubmission. Prefer returning to the referring page
    $referer = $_SERVER['HTTP_REFERER'] ?? null;
    if ($referer) {
        // Basic safety: only redirect back to same host
        $refHost = parse_url($referer, PHP_URL_HOST);
        $myHost = $_SERVER['HTTP_HOST'] ?? null;
        if ($refHost && $myHost && strcasecmp($refHost, $myHost) === 0) {
            header('Location: ' . $referer);
            exit();
        }
    }
    // Fallback to cart page
    redirect('pages/cart.php');
}

// Include header after action handling so redirects can send headers
require_once __DIR__ . '/../includes/header.php';

// Get cart items
$cart_items = getCartItems();
$cart_total = getCartTotal();

// Read transient last auto-conversion (show toast once)
$lastAutoConv = null;
if (!empty($_SESSION['last_auto_conversion'])) {
    $lastAutoConv = $_SESSION['last_auto_conversion'];
    unset($_SESSION['last_auto_conversion']);
}
?>

<div class="breadcrumb" style="margin-bottom: 20px;">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Shopping Cart</li>
        </ol>
    </nav>
</div>

<h2 class="section-title">Shopping Cart</h2>

<?php if (!empty($lastAutoConv)): ?>
    <div id="auto-conv-toast" style="position:fixed; right:20px; top:80px; background: linear-gradient(90deg,#1e88e5,#8e24aa); color: #fff; padding:12px 16px; border-radius:8px; box-shadow:0 6px 18px rgba(0,0,0,0.3); z-index:9999; opacity:0; transform:translateY(-8px); transition:all 300ms ease;">
        <strong>Auto-converted</strong> <?php echo intval($lastAutoConv['count']); ?> item<?php echo intval($lastAutoConv['count'])>1 ? 's' : ''; ?> into <strong><?php echo htmlspecialchars($lastAutoConv['offer_name']); ?></strong>
    </div>
    <script>
    (function(){
        const t = document.getElementById('auto-conv-toast');
        if (!t) return;
        // show
        requestAnimationFrame(()=>{ t.style.opacity = '1'; t.style.transform = 'translateY(0)'; });
        // hide after 5s
        setTimeout(()=>{ t.style.opacity = '0'; t.style.transform = 'translateY(-8px)'; setTimeout(()=>t.remove(), 400); }, 5000);
    })();
    </script>
<?php endif; ?>

<?php if (!empty($_SESSION['cart_conversions']) && is_array($_SESSION['cart_conversions'])): ?>
    <?php
    // Clean up stale conversions: if the combo key no longer exists in session cart, remove the conversion entry
    foreach (array_keys($_SESSION['cart_conversions']) as $convKey) {
        // only keep conversions whose combo remains in session cart with positive qty
        if (!isset($_SESSION['cart'][$convKey]) || intval($_SESSION['cart'][$convKey]) <= 0) {
            unset($_SESSION['cart_conversions'][$convKey]);
        }
    }
    // If no conversions remain after cleanup, skip rendering
    if (empty($_SESSION['cart_conversions'])) {
        unset($_SESSION['cart_conversions']);
    }
    ?>
    <?php if (!empty($_SESSION['cart_conversions']) && is_array($_SESSION['cart_conversions'])): ?>
    <div style="margin-bottom: 12px;">
        <?php foreach ($_SESSION['cart_conversions'] as $convKey => $conv):
            // convKey is like 'c:ID'
            if (preg_match('/^c:(\d+)$/', $convKey, $m)) {
                $oid = (int)$m[1];
                // fetch offer name (best-effort)
                $offerName = '';
                try {
                    $s = $pdo->prepare('SELECT name FROM offers WHERE id = ? LIMIT 1');
                    $s->execute([$oid]);
                    $r = $s->fetch(PDO::FETCH_ASSOC);
                    $offerName = $r ? $r['name'] : ('Offer #' . $oid);
                } catch (Exception $e) {
                    $offerName = 'Offer #' . $oid;
                }
                $count = intval($conv['count'] ?? 0);
        ?>
            <div style="background: linear-gradient(90deg, rgba(0,123,255,0.06), rgba(0,123,255,0.03)); padding:10px; border-radius:6px; margin-bottom:6px; display:flex; justify-content:space-between; align-items:center;">
                <div style="font-size:0.95rem; color:var(--muted);">
                    Auto-converted <?php echo $count; ?> item<?php echo $count>1? 's':'';?> into <strong><?php echo htmlspecialchars($offerName); ?></strong> to apply combo pricing.
                </div>
                <div>
                    <a href="<?php echo SITE_URL; ?>/pages/cart.php?action=undo_conversion&id=<?php echo rawurlencode($convKey); ?>" class="btn" style="background:transparent; padding:6px 10px; border:1px solid var(--primary);">Undo</a>
                </div>
            </div>
        <?php } endforeach; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>

<?php if (count($cart_items) > 0): ?>
    <div class="cart-container">
        <div class="cart-items">
            <table style="width: 100%; border-collapse: collapse; background-color: var(--card-bg); border-radius: 8px; overflow: hidden;">
                <thead>
                    <tr style="background-color: var(--primary); color: white;">
                        <th style="padding: 12px; text-align: left;">Product</th>
                        <th style="padding: 12px; text-align: center;">Price</th>
                        <th style="padding: 12px; text-align: center;">Quantity</th>
                        <th style="padding: 12px; text-align: right;">Subtotal</th>
                        <th style="padding: 12px; text-align: center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 12px;">
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <img src="<?php echo SITE_URL; ?>/assets/images/products/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">
                                <div>
                                    <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <?php if (!empty($item['source']) && $item['source'] === 'combo' && !empty($item['components'])): ?>
                                        <div style="margin-top:6px; font-size:0.95rem; color:var(--muted);">
                                            <strong>Includes:</strong>
                                            <ul style="margin:6px 0 0 12px; padding:0; list-style:disc;">
                                                <?php foreach ($item['components'] as $comp): ?>
                                                    <li><?php echo htmlspecialchars($comp['name']); ?> x <?php echo (int)$comp['quantity']; ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($item['savings']) && $item['savings'] > 0): ?>
                                        <div style="margin-top:6px; font-size:0.95rem; color:var(--success);">
                                            You saved <?php echo formatPrice($item['savings']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td style="padding: 12px; text-align: center;">
                            <?php
                            // Show original price strike-through when applicable
                            if (isset($item['original_price']) && floatval($item['original_price']) > 0 && floatval($item['original_price']) > floatval($item['price'])):
                            ?>
                                <div style="font-size:0.9rem; color:var(--muted); text-decoration: line-through;">
                                    <?php echo formatPrice($item['original_price']); ?>
                                </div>
                                <div style="font-weight: bold; margin-top:4px;">
                                    <?php echo formatPrice($item['price']); ?>
                                </div>
                            <?php else: ?>
                                <?php echo formatPrice($item['price']); ?>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px; text-align: center;">
                            <form method="GET" action="<?php echo SITE_URL; ?>/pages/cart.php" style="display: flex; align-items: center; justify-content: center; gap: 5px;">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($item['key']); ?>">
                                <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" style="width: 60px; padding: 5px;">
                                <button type="submit" style="background: none; border: none; cursor: pointer; color: var(--primary);">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </form>
                        </td>
                        <td style="padding: 12px; text-align: right;"><?php echo formatPrice($item['subtotal']); ?></td>
                        <td style="padding: 12px; text-align: center;">
                            <a href="<?php echo SITE_URL; ?>/pages/cart.php?action=remove&id=<?php echo rawurlencode($item['key']); ?>" style="color: var(--danger);">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="cart-summary" style="margin-top: 30px; display: flex; justify-content: flex-end;">
            <div style="background-color: var(--card-bg); padding: 20px; border-radius: 8px; width: 300px;">
                <h3>Cart Summary</h3>

                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <span>Subtotal:</span>
                    <span><?php echo formatPrice($cart_total); ?></span>
                </div>

                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <span>Shipping:</span>
                    <span>₹0.00</span>
                </div>

                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; font-weight: bold; font-size: 1.2rem;">
                    <span>Total:</span>
                    <span><?php echo formatPrice($cart_total); ?></span>
                </div>

                <a href="<?php echo SITE_URL; ?>/pages/checkout.php" class="btn" style="width: 100%;">Proceed to Checkout</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div style="text-align: center; padding: 40px;">
        <h3>Your cart is empty</h3>
        <p>Add some products to your cart to continue shopping</p>
                <a href="<?php echo SITE_URL; ?>/pages/products.php" class="btn">Continue Shopping</a>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

