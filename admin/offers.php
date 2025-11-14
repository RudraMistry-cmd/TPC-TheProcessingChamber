<?php
/**
 * admin/offers.php
 *
 * Admin UI for discount offers only. Combo offers are managed on
 * `admin/combos.php` (separate page with its own CRUD).
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) redirect('../index.php');

$page_title = 'Offers';
require_once __DIR__ . '/includes/admin-header.php';

// Handle POST: discounts-only
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_offer'])) {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $discount_type = ($_POST['discount_type'] ?? null) ?: null;
        $discount_value = $_POST['discount_value'] !== '' ? floatval($_POST['discount_value']) : null;
        $start_at = !empty($_POST['start_at']) ? $_POST['start_at'] : null;
        $end_at = !empty($_POST['end_at']) ? $_POST['end_at'] : null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE offers SET name = ?, type = 'discount', description = ?, discount_type = ?, discount_value = ?, start_at = ?, end_at = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$name, $description, $discount_type, $discount_value, $start_at, $end_at, $is_active, $id]);
            $success = 'Offer updated';
        } else {
            $stmt = $pdo->prepare("INSERT INTO offers (name, type, description, discount_type, discount_value, start_at, end_at, is_active) VALUES (?, 'discount', ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $discount_type, $discount_value, $start_at, $end_at, $is_active]);
            $id = $pdo->lastInsertId();
            $success = 'Offer created';
        }

        // Handle offer_products (product or accessory selections)
        $pdo->prepare('DELETE FROM offer_products WHERE offer_id = ?')->execute([$id]);
        // Detect if offer_products supports item_type/item_id (newer schema)
        $hasOfferItemType = false;
        try {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'offer_products' AND column_name = 'item_type'");
            $chk->execute([DB_NAME]);
            $hasOfferItemType = intval($chk->fetchColumn() ?? 0) > 0;
        } catch (Exception $e) { $hasOfferItemType = false; }
        $lines = preg_split('/\r?\n/', trim($_POST['offer_items'] ?? ''));
        $invalid = [];
        foreach ($lines as $ln) {
            $ln = trim($ln);
            if ($ln === '') continue;
            // allow formats: p:ID or a:ID or plain numeric (product)
            $type = 'product'; $iid = 0;
            if (strpos($ln, ':') !== false) {
                [$pref, $val] = explode(':', $ln, 2);
                if ($pref === 'a') { $type = 'accessory'; }
                $iid = intval($val);
            } else {
                $iid = intval($ln);
            }
            if ($iid <= 0) { $invalid[] = $ln; continue; }
            // validate exists in correct table
            if ($type === 'product') {
                $s = $pdo->prepare('SELECT COUNT(*) as c FROM products WHERE id = ?'); $s->execute([$iid]);
                if (intval($s->fetch(PDO::FETCH_ASSOC)['c'] ?? 0) === 0) { $invalid[] = $ln; continue; }
            } else {
                try { $s = $pdo->prepare('SELECT COUNT(*) as c FROM accessory_products WHERE id = ?'); $s->execute([$iid]);
                    if (intval($s->fetch(PDO::FETCH_ASSOC)['c'] ?? 0) === 0) { $invalid[] = $ln; continue; }
                } catch (Exception $e) { $invalid[] = $ln; continue; }
            }
            // store in offer_products table
            if ($hasOfferItemType) {
                $pdo->prepare('INSERT INTO offer_products (offer_id, item_type, item_id) VALUES (?, ?, ?)')->execute([$id, $type === 'accessory' ? 'accessory' : 'product', $iid]);
            } else {
                // legacy: store numeric id in product_id column (type information lost)
                $pdo->prepare('INSERT INTO offer_products (offer_id, product_id) VALUES (?, ?)')->execute([$id, $iid]);
            }
        }
        if (!empty($invalid)) {
            $error = 'Some selections are invalid: ' . implode(', ', $invalid);
        }
    }
}

// Handle delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $did = intval($_GET['id']);
    // prevent delete if used in orders - check order_items item_type
    // Check for combo usage in orders (order_items.item_type = 'combo')
    $chk = $pdo->prepare("SELECT COUNT(*) as cnt FROM order_items WHERE item_type = 'combo' AND item_id = ?");
    $chk->execute([$did]);
    $count = intval($chk->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0);
    if ($count > 0) {
        $error = 'Cannot delete an offer that is referenced by orders.';
    } else {
        $pdo->prepare('DELETE FROM offers WHERE id = ?')->execute([$did]);
        $success = 'Offer deleted';
    }
}

// Edit form loader (discounts-only)
$edit = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $eid = intval($_GET['id']);
    $s = $pdo->prepare('SELECT * FROM offers WHERE id = ?');
    $s->execute([$eid]);
    $edit = $s->fetch(PDO::FETCH_ASSOC);
    if ($edit && $edit['type'] !== 'discount') {
        $error = 'This is a combo offer. Please manage combos on the Combos page.';
        $edit = null;
    } else {
        // Load existing items for edit mode. If schema supports item_type, restore prefixes for accessories.
        $hasOfferItemType = false;
        try {
            $chk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'offer_products' AND column_name = 'item_type'");
            $chk->execute([DB_NAME]);
            $hasOfferItemType = intval($chk->fetchColumn() ?? 0) > 0;
        } catch (Exception $e) { $hasOfferItemType = false; }

        if ($hasOfferItemType) {
            $pr = $pdo->prepare('SELECT item_type, item_id FROM offer_products WHERE offer_id = ?');
            $pr->execute([$eid]);
            $prows = $pr->fetchAll(PDO::FETCH_ASSOC);
            $lines = [];
            foreach ($prows as $r) {
                $lines[] = ($r['item_type'] === 'accessory' ? 'a:' : 'p:') . intval($r['item_id']);
            }
            $edit['product_ids'] = implode("\n", $lines);
        } else {
            $pr = $pdo->prepare('SELECT product_id FROM offer_products WHERE offer_id = ?');
            $pr->execute([$eid]);
            $prows = $pr->fetchAll(PDO::FETCH_ASSOC);
            $edit['product_ids'] = implode("\n", array_column($prows, 'product_id'));
        }
    }
}

// Fetch products and accessories for the admin picker
$products = $pdo->query('SELECT id, name, image FROM products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$accessories = [];
try {
    $accessories = $pdo->query('SELECT id, name, image FROM accessory_products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // accessory_products may not exist in older installs
    $accessories = [];
}

// List offers
$offers = $pdo->query('SELECT * FROM offers ORDER BY is_active DESC, priority DESC, created_at DESC')->fetchAll(PDO::FETCH_ASSOC);

?>
<div class="breadcrumb"><nav aria-label="Breadcrumb"><ol class="breadcrumb-list"><li><a href="<?php echo SITE_URL; ?>/admin/index.php">Admin</a></li><li><span class="sep">›</span></li><li class="current">Offers</li></ol></nav></div>

<?php if (isset($success)): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

<div class="form-container" style="margin-bottom:20px;">
    <h2><?php echo $edit ? 'Edit Offer' : 'Create Offer'; ?></h2>
    <form method="POST" action="">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?php echo $edit['id']; ?>"><?php endif; ?>
        <div class="form-group"><label for="name">Name</label><input id="name" name="name" required value="<?php echo $edit ? htmlspecialchars($edit['name']) : ''; ?>"></div>
        <div class="form-group"><label for="description">Description</label><textarea id="description" name="description"><?php echo $edit ? htmlspecialchars($edit['description']):''; ?></textarea></div>
        <div class="form-group" style="display:flex; gap:8px; align-items:center;">
            <div style="flex:1">
                <label for="discount_value">Discount Value</label>
                <input id="discount_value" name="discount_value" value="<?php echo $edit ? htmlspecialchars($edit['discount_value']):''; ?>" placeholder="e.g. 10 (no % sign)">
            </div>
            <div style="width:220px">
                <label for="discount_type">Type</label>
                <select id="discount_type" name="discount_type" style="width:100%;">
                    <?php $dt = $edit['discount_type'] ?? 'percentage'; ?>
                    <option value="percentage" <?php echo ($dt === 'percentage')? 'selected':''; ?>>Percentage</option>
                    <option value="fixed" <?php echo ($dt === 'fixed')? 'selected':''; ?>>Fixed amount</option>
                </select>
            </div>
        </div>
        <div class="form-group"><label for="offer_items">Items (one per line) — use the picker to add products or accessories</label>
            <textarea id="offer_items" name="offer_items" style="min-height:80px"><?php echo htmlspecialchars($edit['product_ids'] ?? ''); ?></textarea>
            <div style="margin-top:8px; background:var(--card-bg); padding:8px; border-radius:6px; border:1px solid rgba(255,255,255,0.04);">
                <input id="offer_search" placeholder="Search products or accessories" style="width:60%; padding:6px;">
                <div id="offer_results" style="position:relative; display:inline-block;"></div>
                <button type="button" id="offer_add" class="btn" style="margin-left:8px;">Add</button>
            </div>
            <div id="offer_picker_list" style="margin-top:10px;"></div>
        </div>
        <div class="form-group"><label><input type="checkbox" name="is_active" <?php echo ($edit && $edit['is_active'])? 'checked':''; ?>> Active</label></div>
        <button type="submit" name="save_offer" class="btn"><?php echo $edit ? 'Update' : 'Create'; ?></button>
    </form>
</div>

<h2>All Offers</h2>
<table style="width:100%; border-collapse:collapse; background:var(--card-bg);">
    <thead><tr><th>Name</th><th>Type</th><th>Active</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($offers as $o): ?>
        <tr>
            <td><?php echo htmlspecialchars($o['name']); ?></td>
            <td><?php echo htmlspecialchars($o['type']); ?></td>
            <td><?php echo $o['is_active']? 'Yes':'No'; ?></td>
            <td>
                <a href="offers.php?action=edit&id=<?php echo (int)$o['id']; ?>">Edit</a> |
                <a href="offers.php?action=delete&id=<?php echo (int)$o['id']; ?>" onclick="return confirm('Delete offer?');" style="color:var(--danger);">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

<script>
// AJAX search picker for offers (products & accessories)
(function(){
    const search = document.getElementById('offer_search');
    const results = document.getElementById('offer_results');
    const addBtn = document.getElementById('offer_add');
    const textarea = document.getElementById('offer_items');
    const pickerList = document.getElementById('offer_picker_list');
    let selected = null;

    function normalizeLines(raw) {
        const parts = raw.split(/\r?\n/).map(s=>s.trim()).filter(Boolean);
        return parts;
    }

    function renderList(){
        pickerList.innerHTML = '';
        const lines = normalizeLines(textarea.value);
        lines.forEach((ln, idx)=>{
            const div = document.createElement('div');
            div.style.padding='6px 0';
            div.textContent = ln;
            const rem = document.createElement('button'); rem.type='button'; rem.className='btn'; rem.textContent='Remove'; rem.style.marginLeft='8px';
            rem.addEventListener('click', ()=>{ lines.splice(idx,1); textarea.value = lines.join('\n'); renderList(); });
            div.appendChild(rem);
            pickerList.appendChild(div);
        });
        // ensure textarea is normalized
        textarea.value = lines.join('\n');
    }

    let timer = null;
    search.addEventListener('input', ()=>{
        clearTimeout(timer); timer = setTimeout(()=>{
            const q = search.value.trim();
            results.innerHTML = '';
            selected = null;
            if (!q) return;
            const url = '<?php echo SITE_URL; ?>/admin/search_items.php?q=' + encodeURIComponent(q);
            console.debug('offer picker fetch', url);
            fetch(url, { credentials: 'same-origin' }).then(r=>{
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.text();
            }).then(txt=>{
                let data;
                try { data = JSON.parse(txt); } catch(e) { console.error('Invalid JSON', txt); results.innerHTML = '<div style="padding:8px;color:#f88;">Invalid response</div>'; return; }
                if (!Array.isArray(data) || data.length === 0) { results.innerHTML = '<div style="padding:8px;color:#999;">No results</div>'; return; }
                const ul = document.createElement('div'); ul.style.position='absolute'; ul.style.background='var(--card-bg)'; ul.style.border='1px solid rgba(255,255,255,0.06)'; ul.style.zIndex=1000; ul.style.maxHeight='250px'; ul.style.overflow='auto'; ul.style.minWidth='320px';
                data.forEach(it=>{
                    const itDiv = document.createElement('div'); itDiv.style.padding='6px'; itDiv.style.display='flex'; itDiv.style.alignItems='center'; itDiv.style.cursor='pointer';
                    const img = document.createElement('img'); img.style.width='36px'; img.style.height='36px'; img.style.objectFit='cover'; img.style.marginRight='8px'; img.style.border='1px solid rgba(255,255,255,0.04)';
                    img.src = it.image ? ('<?php echo SITE_URL; ?>/' + it.image) : '<?php echo SITE_URL; ?>/assets/images/no-image.png';
                    const label = document.createElement('div'); label.textContent = (it.type === 'accessory' ? '[Accessory] ' : '') + it.label + ' (id:'+it.id+')';
                    itDiv.appendChild(img); itDiv.appendChild(label);
                    itDiv.addEventListener('click', ()=>{ selected = it; search.value = it.label; results.innerHTML = ''; });
                    ul.appendChild(itDiv);
                });
                results.appendChild(ul);
            }).catch(err=>{ console.error('Search error', err); results.innerHTML = '<div style="padding:8px;color:#f88;">Search failed</div>'; });
        }, 250);
    });

    addBtn.addEventListener('click', ()=>{
        let lines = normalizeLines(textarea.value);
        if (!selected) {
            // if free-text numeric allow
            const q = search.value.trim(); if (!q) return; const num = parseInt(q); if (!isNaN(num)) {
                const key = String(num);
                if (!lines.includes(key)) lines.push(key);
                textarea.value = lines.join('\n'); renderList(); search.value=''; return;
            }
            return;
        }
        const key = selected.value; // 'p:ID' or 'a:ID'
        // prevent duplicates: only add if not already present
        if (!lines.includes(key)) {
            lines.push(key);
        }
        textarea.value = lines.join('\n');
        selected = null; search.value=''; renderList();
    });

    document.addEventListener('click', function(e){ if (!results.contains(e.target) && e.target !== search){ results.innerHTML=''; } });

    renderList();
})();
</script>


