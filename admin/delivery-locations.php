<?php
/**
 * admin/delivery-locations.php
 *
 * Admin interface to manage delivery pincodes and associated states/cities,
 * shipping costs and COD availability. Provides forms to add/update states
 * and pincodes, and basic CSRF protection for admin actions.
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isAdmin()) redirect('login.php');

// CSRF
if (empty($_SESSION['csrf_token'])) {
    try { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } catch (Exception $e) { $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32)); }
}

$msg = '';
// Handle add state
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_state') {
    $posted = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted)) { $msg = 'Invalid CSRF token.'; }
    else {
        $name = trim($_POST['state_name'] ?? '');
        $code = trim($_POST['state_code'] ?? '');
        if ($name === '') { $msg = 'State name required.'; }
        else {
            $stmt = $pdo->prepare('INSERT IGNORE INTO states (name, code) VALUES (?, ?)');
            $stmt->execute([$name, $code]);
            $msg = 'State added.';
        }
    }
}

// Handle add pincode
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_pincode') {
    $posted = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted)) { $msg = 'Invalid CSRF token.'; }
    else {
        $pincode = trim($_POST['pincode'] ?? '');
        $state_id = intval($_POST['state_id'] ?? 0);
        $city = trim($_POST['city'] ?? '');
        // allow empty shipping_cost to be stored as NULL
        $shipping_cost = isset($_POST['shipping_cost']) && $_POST['shipping_cost'] !== '' ? number_format((float)$_POST['shipping_cost'], 2, '.', '') : null;
        $cod = isset($_POST['cod_available']) ? 1 : 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        if ($pincode === '') { $msg = 'Pincode required.'; }
        else {
            $stmt = $pdo->prepare('INSERT INTO delivery_pincodes (pincode, state_id, city, is_active, cod_available, shipping_cost) VALUES (?, ?, ?, ?, ?, ?)');
            try { $stmt->execute([$pincode, $state_id ?: null, $city, $is_active, $cod, $shipping_cost]); $msg = 'Pincode added.'; } catch (Exception $e) { $msg = 'Failed to add pincode: ' . $e->getMessage(); }
        }
    }
}

// Handle update/delete state
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'update_state' || $_POST['action'] === 'delete_state')) {
    $posted = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted)) { $msg = 'Invalid CSRF token.'; }
    else {
        if ($_POST['action'] === 'delete_state') {
            $sid = intval($_POST['state_id'] ?? 0);
            if ($sid) { $stmt = $pdo->prepare('DELETE FROM states WHERE id = ?'); $stmt->execute([$sid]); $msg = 'State deleted.'; }
        } else {
            $sid = intval($_POST['state_id'] ?? 0);
            $sname = trim($_POST['state_name'] ?? '');
            $scode = trim($_POST['state_code'] ?? '');
            if ($sid && $sname !== '') { $stmt = $pdo->prepare('UPDATE states SET name = ?, code = ? WHERE id = ?'); $stmt->execute([$sname, $scode ?: null, $sid]); $msg = 'State updated.'; }
        }
    }
}

// Handle update/delete pincode
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'update_pincode' || $_POST['action'] === 'delete_pincode')) {
    $posted = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted)) { $msg = 'Invalid CSRF token.'; }
    else {
        if ($_POST['action'] === 'delete_pincode') {
            $pid = intval($_POST['pincode_id'] ?? 0);
            if ($pid) { $stmt = $pdo->prepare('DELETE FROM delivery_pincodes WHERE id = ?'); $stmt->execute([$pid]); $msg = 'Pincode deleted.'; }
        } else {
            $pid = intval($_POST['pincode_id'] ?? 0);
            $pincode = trim($_POST['pincode'] ?? '');
            $state_id = intval($_POST['state_id'] ?? 0);
            $city = trim($_POST['city'] ?? '');
            $shipping_cost = isset($_POST['shipping_cost']) && $_POST['shipping_cost'] !== '' ? number_format((float)$_POST['shipping_cost'], 2, '.', '') : null;
            $cod = isset($_POST['cod_available']) ? 1 : 0;
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            if ($pid && $pincode !== '') {
                $stmt = $pdo->prepare('UPDATE delivery_pincodes SET pincode = ?, state_id = ?, city = ?, is_active = ?, cod_available = ?, shipping_cost = ? WHERE id = ?');
                $stmt->execute([$pincode, $state_id ?: null, $city, $is_active, $cod, $shipping_cost, $pid]);
                $msg = 'Pincode updated.';
            }
        }
    }
}

// Load states and pincodes
$states = $pdo->query('SELECT id, name, code FROM states ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$pincodes = $pdo->query('SELECT dp.id, dp.pincode, dp.city, dp.is_active, dp.cod_available, dp.shipping_cost, dp.state_id, s.name as state_name FROM delivery_pincodes dp LEFT JOIN states s ON dp.state_id = s.id ORDER BY dp.pincode DESC LIMIT 500')->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Delivery Locations';
?>
<div class="panel">
    <h2>Delivery Locations</h2>
    <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

    <div style="display:flex; gap:20px;">
        <div style="flex:1; background:var(--card-bg); padding:12px; border-radius:8px;">
            <h3>Manage States</h3>
            <form method="post" style="margin-bottom:12px;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="action" value="add_state">
                <div class="form-group">
                    <label>State name</label>
                    <input type="text" name="state_name" required>
                </div>
                <div class="form-group">
                    <label>Code (optional)</label>
                    <input type="text" name="state_code">
                </div>
                <button class="btn" type="submit">Add State</button>
            </form>
            <?php if (!empty($states)): ?>
                <h4>Existing States</h4>
                <div class="admin-scroll-panel admin-scroll-panel--short">
                <table class="table" style="font-size:0.9rem; margin:0;">
                    <thead><tr><th>Name</th><th>Code</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($states as $st): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($st['name']); ?></td>
                            <td><?php echo htmlspecialchars($st['code'] ?? ''); ?></td>
                            <td>
                                <form method="post" style="display:inline-block; margin-right:6px;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="action" value="delete_state">
                                    <input type="hidden" name="state_id" value="<?php echo (int)$st['id']; ?>">
                                    <button class="btn btn-danger" type="submit" onclick="return confirm('Delete this state?')">Delete</button>
                                </form>
                                <button class="btn" onclick="populateStateEdit(<?php echo (int)$st['id']; ?>, '<?php echo addslashes(htmlspecialchars($st['name'])); ?>', '<?php echo addslashes(htmlspecialchars($st['code'] ?? '')); ?>')">Edit</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <div id="state-edit" style="display:none; margin-top:12px;">
                    <h4>Edit State</h4>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="update_state">
                        <input type="hidden" name="state_id" id="edit_state_id" value="">
                        <div class="form-group">
                            <label>State name</label>
                            <input type="text" name="state_name" id="edit_state_name" required>
                        </div>
                        <div class="form-group">
                            <label>Code (optional)</label>
                            <input type="text" name="state_code" id="edit_state_code">
                        </div>
                        <button class="btn" type="submit">Save</button>
                        <button type="button" class="btn" onclick="document.getElementById('state-edit').style.display='none'">Cancel</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <div style="flex:2; background:var(--card-bg); padding:12px; border-radius:8px;">
            <h3>Add / Edit Pincode</h3>
            <form method="post" id="pincode-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="action" value="add_pincode" id="pincode_action">
                <input type="hidden" name="pincode_id" id="pincode_id" value="">
                <div class="form-group">
                    <label>Pincode</label>
                    <input type="text" name="pincode" id="form_pincode" required>
                </div>
                <div class="form-group">
                    <label>State</label>
                    <select name="state_id" id="form_state_id">
                        <option value="">-- Select state --</option>
                        <?php foreach ($states as $s): ?>
                            <option value="<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>City (optional)</label>
                    <input type="text" name="city" id="form_city">
                </div>
                <div class="form-group">
                    <label>Shipping cost (optional)</label>
                    <input type="number" step="0.01" min="0" name="shipping_cost" id="form_shipping_cost" placeholder="0.00">
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="cod_available" id="form_cod_available" checked> COD Available</label>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="is_active" id="form_is_active" checked> Active</label>
                </div>
                <button class="btn" type="submit" id="pincode_submit">Add Pincode</button>
                <button type="button" class="btn btn-cancel" id="pincode_cancel" onclick="resetPincodeForm()">Cancel</button>
            </form>
        </div>
    </div>

    <hr>
    <h3>Existing Pincodes</h3>
    <div class="admin-scroll-panel">
    <table class="table" style="margin:0;">
        <thead><tr><th>Pincode</th><th>State</th><th>City</th><th>Shipping</th><th>COD</th><th>Active</th></tr></thead>
        <tbody>
            <?php foreach ($pincodes as $p): ?>
            <tr>
                <td><?php echo htmlspecialchars($p['pincode']); ?></td>
                <td><?php echo htmlspecialchars($p['state_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($p['city'] ?? ''); ?></td>
                <td><?php echo isset($p['shipping_cost']) ? number_format((float)$p['shipping_cost'], 2) : '-'; ?></td>
                <td><?php echo $p['cod_available'] ? 'Yes' : 'No'; ?></td>
                <td><?php echo $p['is_active'] ? 'Yes' : 'No'; ?></td>
                <td class="nowrap-actions">
                    <button class="btn" onclick="populatePincodeEdit(<?php echo (int)$p['id']; ?>, '<?php echo addslashes(htmlspecialchars($p['pincode'])); ?>', <?php echo (int)$p['state_id'] ?: 'null'; ?>, '<?php echo addslashes(htmlspecialchars($p['city'] ?? '')); ?>', <?php echo isset($p['shipping_cost']) ? number_format((float)$p['shipping_cost'],2,'.','') : 'null'; ?>, <?php echo $p['cod_available'] ? '1' : '0'; ?>, <?php echo $p['is_active'] ? '1' : '0'; ?>)">Edit</button>
                    <form method="post" class="inline-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="action" value="delete_pincode">
                        <input type="hidden" name="pincode_id" value="<?php echo (int)$p['id']; ?>">
                        <button class="btn btn-danger" type="submit" onclick="return confirm('Delete this pincode?')">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

<script>
function populateStateEdit(id, name, code) {
    document.getElementById('edit_state_id').value = id;
    document.getElementById('edit_state_name').value = name;
    document.getElementById('edit_state_code').value = code;
    document.getElementById('state-edit').style.display = 'block';
    window.scrollTo({top: document.getElementById('state-edit').offsetTop - 100, behavior: 'smooth'});
}

function populatePincodeEdit(id, pincode, state_id, city, shipping_cost, cod, is_active) {
    document.getElementById('pincode_action').value = 'update_pincode';
    document.getElementById('pincode_id').value = id;
    document.getElementById('form_pincode').value = pincode;
    document.getElementById('form_state_id').value = state_id || '';
    document.getElementById('form_city').value = city || '';
    document.getElementById('form_shipping_cost').value = shipping_cost !== null ? shipping_cost : '';
    document.getElementById('form_cod_available').checked = cod ? true : false;
    document.getElementById('form_is_active').checked = is_active ? true : false;
    document.getElementById('pincode_submit').textContent = 'Save Changes';
    document.getElementById('pincode_cancel').style.display = 'inline-block';
    window.scrollTo({top: document.getElementById('pincode-form').offsetTop - 100, behavior: 'smooth'});
}

function resetPincodeForm(){
    document.getElementById('pincode_action').value = 'add_pincode';
    document.getElementById('pincode_id').value = '';
    document.getElementById('form_pincode').value = '';
    document.getElementById('form_state_id').value = '';
    document.getElementById('form_city').value = '';
    document.getElementById('form_shipping_cost').value = '';
    document.getElementById('form_cod_available').checked = true;
    document.getElementById('form_is_active').checked = true;
    document.getElementById('pincode_submit').textContent = 'Add Pincode';
    document.getElementById('pincode_cancel').style.display = 'none';
}
</script>


