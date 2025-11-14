<?php
/**
 * Checkout flow
 *
 * This page enforces authentication and processes order creation on POST.
 * Keep validation simple here; complex payment integrations should be separated
 * into a service layer when the project grows.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/config.php';

$page_title = "Checkout";

// Check if user is logged in
if (!isLoggedIn()) {
    // store the pages path so redirect() builds SITE_URL/pages/checkout.php
    $_SESSION['redirect_url'] = 'pages/checkout.php';
    redirect('pages/login.php');
}

// Check if cart is empty
$cart_items = getCartItems();
if (count($cart_items) === 0) {
    redirect('pages/cart.php');
}

// Shipping validation: validate provided pincode against `delivery_pincodes` and apply shipping/COD rules
// Process checkout form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'];
    $shipping_address = trim($_POST['shipping_address']);
    $shipping_pincode = trim($_POST['shipping_pincode'] ?? '');

    // Validate inputs
    if (empty($shipping_address)) {
        $error = "Please enter your shipping address.";
    } elseif (empty($shipping_pincode)) {
        $error = "Please enter your pincode for delivery validation.";
    } else {
        // validate pincode exists and active
        try {
            $pstmt = $pdo->prepare('SELECT dp.*, s.name as state_name FROM delivery_pincodes dp LEFT JOIN states s ON dp.state_id = s.id WHERE dp.pincode = ? LIMIT 1');
            $pstmt->execute([$shipping_pincode]);
            $pinfo = $pstmt->fetch(PDO::FETCH_ASSOC);
            if (!$pinfo || !$pinfo['is_active']) {
                $error = 'Sorry, we do not deliver to this pincode.';
            } else {
                $shipping_state = $pinfo['state_name'] ?? '';
                // shipping_cost column may be NULL; default to 0.00
                $shipping_cost = isset($pinfo['shipping_cost']) && $pinfo['shipping_cost'] !== null ? floatval($pinfo['shipping_cost']) : 0.00;
                $cod_available = !empty($pinfo['cod_available']);

                // validate payment method server-side: if user chose COD but COD is not available for this pincode
                $allowedMethods = ['cod','card','upi','netbanking'];
                if (!in_array($payment_method, $allowedMethods, true)) {
                    $error = 'Invalid payment method.';
                } elseif ($payment_method === 'cod' && !$cod_available) {
                    $error = 'Cash on Delivery is not available for this pincode. Please choose another payment method.';
                }

                // proceed with order creation below if no error
            }
        } catch (Exception $e) {
            $error = 'Pincode validation failed.';
        }
    }

    // If no validation errors, create the order
    if (empty($error)) {
        // Create order
        try {
            $pdo->beginTransaction();

            // Insert order
            $order_total = getCartTotal() + (isset($shipping_cost) ? $shipping_cost : 0.00);
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, payment_method, shipping_address, shipping_pincode, shipping_state) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $order_total, $payment_method, $shipping_address, $shipping_pincode, $shipping_state]);
            $order_id = $pdo->lastInsertId();

            // Insert order items (supports products, accessories and combos)
            foreach ($cart_items as $item) {
                $source = $item['source'] ?? 'product';
                $item_id = (int)$item['id'];

                if ($source === 'product') {
                    // Insert product-linked order item. Keep product_id for backward compatibility.
                    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, item_type, item_id, quantity, price) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$order_id, $item_id, 'product', $item_id, $item['quantity'], $item['price']]);

                    // Decrement product stock safely (ensure enough stock exists)
                    $stk = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                    $stk->execute([$item['quantity'], $item_id, $item['quantity']]);
                    if ($stk->rowCount() === 0) {
                        throw new Exception("Insufficient stock for product ID {$item_id}");
                    }

                } elseif ($source === 'accessory') {
                    // Accessory item: store product_id as NULL, use item_type/item_id
                    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, item_type, item_id, quantity, price) VALUES (?, NULL, ?, ?, ?, ?)");
                    $stmt->execute([$order_id, 'accessory', $item_id, $item['quantity'], $item['price']]);

                    // Decrement accessory stock safely
                    $stk = $pdo->prepare("UPDATE accessory_products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                    $stk->execute([$item['quantity'], $item_id, $item['quantity']]);
                    if ($stk->rowCount() === 0) {
                        throw new Exception("Insufficient stock for accessory ID {$item_id}");
                    }

                } elseif ($source === 'combo') {
                    // Combo offer: insert a single order_items row with item_type 'combo' and item_id = offer id
                    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, item_type, item_id, quantity, price) VALUES (?, NULL, ?, ?, ?, ?)");
                    $stmt->execute([$order_id, 'combo', $item_id, $item['quantity'], $item['price']]);

                    // Decrement stock for each component of the combo
                    $compStmt = $pdo->prepare('SELECT item_type, item_id, quantity FROM offer_combo_items WHERE offer_id = ?');
                    $compStmt->execute([$item_id]);
                    $components = $compStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($components as $comp) {
                        $compType = ($comp['item_type'] ?? 'product');
                        $compId = (int)$comp['item_id'];
                        $compQty = max(1, intval($comp['quantity'])) * intval($item['quantity']);

                        if ($compType === 'accessory') {
                            $stk = $pdo->prepare("UPDATE accessory_products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                            $stk->execute([$compQty, $compId, $compQty]);
                            if ($stk->rowCount() === 0) {
                                throw new Exception("Insufficient stock for accessory ID {$compId} in combo {$item_id}");
                            }
                        } else {
                            $stk = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                            $stk->execute([$compQty, $compId, $compQty]);
                            if ($stk->rowCount() === 0) {
                                throw new Exception("Insufficient stock for product ID {$compId} in combo {$item_id}");
                            }
                        }
                    }
                }
            }

            // Build a JSON snapshot of the ordered items so order-details can display them even
            // if product records change later. Store basic fields: id, name, quantity, price, subtotal, image.
            $items_snapshot = [];
            foreach ($cart_items as $item_snapshot) {
                // include source so snapshots remain unambiguous (product vs accessory)
                $entry = [
                    'id' => $item_snapshot['id'],
                    'source' => $item_snapshot['source'] ?? 'product',
                    'name' => $item_snapshot['name'],
                    'quantity' => $item_snapshot['quantity'],
                    'price' => $item_snapshot['price'],
                    'subtotal' => isset($item_snapshot['subtotal']) ? $item_snapshot['subtotal'] : ($item_snapshot['price'] * $item_snapshot['quantity']),
                    'image' => isset($item_snapshot['image']) ? $item_snapshot['image'] : ''
                ];
                if (isset($item_snapshot['original_price'])) $entry['original_price'] = $item_snapshot['original_price'];
                if (isset($item_snapshot['savings'])) $entry['savings'] = $item_snapshot['savings'];
                // for combos include components breakdown if present
                if (!empty($item_snapshot['components'])) $entry['components'] = $item_snapshot['components'];
                $items_snapshot[] = $entry;
            }
            $items_json = json_encode($items_snapshot);
            // Update the orders row with the JSON snapshot (assumes orders.items column exists and is text)
            $stmt = $pdo->prepare("UPDATE orders SET items = ? WHERE id = ?");
            $stmt->execute([$items_json, $order_id]);

            $pdo->commit();

            // Clear cart
            unset($_SESSION['cart']);

            // Redirect to success page inside pages/
            redirect('pages/order-success.php?id=' . $order_id);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Order failed: " . $e->getMessage();
        }
    }
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="breadcrumb" style="margin-bottom: 20px;">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Checkout</li>
        </ol>
    </nav>
</div>

<h2 class="section-title">Checkout</h2>

<div class="checkout-container" style="display: flex; gap: 30px;">
    <!-- Order Summary -->
    <div class="order-summary" style="flex: 1;">
        <div style="background-color: var(--card-bg); padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <h3>Order Summary</h3>

            <?php foreach ($cart_items as $item): ?>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid var(--border-color);">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <img src="<?php echo SITE_URL; ?>/assets/images/products/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                        <div>
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p>Quantity: <?php echo $item['quantity']; ?></p>
                        </div>
                    </div>
                    <div><?php echo formatPrice($item['subtotal']); ?></div>
                </div>
            <?php endforeach; ?>

            <div style="display: flex; justify-content: space-between; margin-top: 15px; font-weight: bold; font-size: 1.2rem;">
                <span>Total:</span>
                <?php $cartTotal = getCartTotal(); $server_shipping = isset($shipping_cost) ? $shipping_cost : 0; $displayTotal = $cartTotal + $server_shipping; ?>
                <div>
                    <div id="shipping-line" style="font-weight:normal; font-size:0.9rem;">Shipping: <span id="shipping-cost-display"><?php echo formatPrice($server_shipping); ?></span></div>
                    <div>Total: <span id="display-total"><?php echo formatPrice($displayTotal); ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Checkout Form -->
    <div class="checkout-form" style="flex: 1;">
        <div style="background-color: var(--card-bg); padding: 20px; border-radius: 8px;">
            <h3>Shipping & Payment</h3>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="shipping_address">Shipping Address</label>
                    <textarea id="shipping_address" name="shipping_address" rows="4" required><?php echo isset($_POST['shipping_address']) ? htmlspecialchars($_POST['shipping_address']) : ''; ?></textarea>
                </div>
                <div class="form-group">
                    <label for="shipping_pincode">Pincode</label>
                    <input type="text" id="shipping_pincode" name="shipping_pincode" value="<?php echo isset($_POST['shipping_pincode']) ? htmlspecialchars($_POST['shipping_pincode']) : ''; ?>" required>
                    <div id="pincode-info" style="margin-top:8px; font-size:0.95rem; color:var(--muted);">
                        <span id="pincode-status"></span>
                        <span id="pincode-location" style="margin-left:8px;"></span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="cod" <?php echo (!empty($cod_available) && $cod_available) ? '' : 'disabled title="COD not available for this pincode"'; ?>>Cash on Delivery</option>
                        <option value="card">Credit/Debit Card</option>
                        <option value="upi">UPI</option>
                        <option value="netbanking">Net Banking</option>
                    </select>
                    <?php if (isset($cod_available) && !$cod_available): ?><div class="note">COD is not available for your pincode.</div><?php endif; ?>
                </div>

                <button type="submit" id="place-order-btn" class="btn" style="width: 100%">Place Order</button>
            </form>
        </div>
    </div>
</div>

<script>
// Live pincode check (debounced)
(() => {
    const input = document.getElementById('shipping_pincode');
    const status = document.getElementById('pincode-status');
    const locationEl = document.getElementById('pincode-location');
    const shippingCostEl = document.getElementById('shipping-cost-display');
    const totalEl = document.getElementById('display-total');
    const placeBtn = document.getElementById('place-order-btn');
    const paymentSelect = document.getElementById('payment_method');
    const cartTotal = <?php echo json_encode($cartTotal); ?>;

    let timer = null;
    function setStatus(text, isError){
        status.textContent = text || '';
        status.style.color = isError ? '#e74c3c' : 'var(--muted)';
    }

    async function checkPincode(pin){
        if (!pin) {
            setStatus(''); locationEl.textContent = ''; shippingCostEl.textContent = '<?php echo formatPrice($server_shipping); ?>'; totalEl.textContent = '<?php echo formatPrice($displayTotal); ?>'; paymentSelect.querySelector('option[value="cod"]').disabled = <?php echo (!empty($cod_available) && $cod_available) ? 'false' : 'true'; ?>; return;
        }
        try {
            const url = '<?php echo SITE_URL; ?>/ajax/check-pincode.php?pincode=' + encodeURIComponent(pin);
            const res = await fetch(url, {cache: 'no-store'});
            const data = await res.json();
            if (data.deliverable) {
                setStatus('Deliverable');
                locationEl.textContent = (data.city ? data.city + ', ' : '') + (data.state || '');
                shippingCostEl.textContent = new Intl.NumberFormat('en-IN', {style:'currency', currency:'INR'}).format(parseFloat(data.shipping_cost || 0));
                // update total
                const newTotal = parseFloat(cartTotal || 0) + parseFloat(data.shipping_cost || 0);
                totalEl.textContent = new Intl.NumberFormat('en-IN', {style:'currency', currency:'INR'}).format(newTotal);
                // COD availability
                const codOption = paymentSelect.querySelector('option[value="cod"]');
                if (codOption) {
                    codOption.disabled = !data.cod_available;
                    if (!data.cod_available && paymentSelect.value === 'cod') {
                        paymentSelect.value = 'card';
                    }
                }
                placeBtn.disabled = false;
            } else {
                setStatus('Not deliverable to this pincode.', true);
                locationEl.textContent = '';
                shippingCostEl.textContent = '<?php echo formatPrice(0); ?>';
                totalEl.textContent = new Intl.NumberFormat('en-IN', {style:'currency', currency:'INR'}).format(parseFloat(cartTotal || 0));
                const codOption = paymentSelect.querySelector('option[value="cod"]'); if (codOption) codOption.disabled = true;
                placeBtn.disabled = true;
            }
        } catch (e) {
            setStatus('Could not validate pincode right now.');
        }
    }

    input.addEventListener('input', (e) => {
        clearTimeout(timer);
        timer = setTimeout(() => checkPincode(e.target.value.trim()), 500);
    });

    // initial check on page load if value present
    if (input.value.trim()) checkPincode(input.value.trim());
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

