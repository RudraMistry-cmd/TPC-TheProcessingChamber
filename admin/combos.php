<?php
/**
 * admin/combos.php
 *
 * CRUD for combo offers (separate admin page).
 * Allows admins to create, edit and delete combos and pick products/accessories.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) redirect('../index.php');

$page_title = 'Combos';
require_once __DIR__ . '/includes/admin-header.php';

// Handle POST: create or update combo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_combo'])) {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $combo_price = $_POST['combo_price'] !== '' ? floatval($_POST['combo_price']) : 0.0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    // handle image upload
    $imagePath = null;
    if (!empty($_FILES['combo_image'] ?? null) && ($_FILES['combo_image']['error'] ?? 1) === 0) {
        $up = $_FILES['combo_image'];
        $valid = false;
        $info = @getimagesize($up['tmp_name']);
        if ($info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            $valid = true;
        }
        if ($valid) {
            $ext = image_type_to_extension($info[2], false);
            $dir = __DIR__ . '/../assets/images/combos';
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $fname = uniqid('combo_') . '.' . $ext;
            $dest = $dir . '/' . $fname;
            if (@move_uploaded_file($up['tmp_name'], $dest)) {
                $imagePath = 'assets/images/combos/' . $fname;
            }
        }
    }

    if ($id > 0) {
        if ($imagePath !== null) {
            // if updating and new image uploaded, fetch old image to unlink
            $old = $pdo->prepare('SELECT image FROM offers WHERE id = ?'); $old->execute([$id]); $oldRow = $old->fetch(PDO::FETCH_ASSOC);
            if ($oldRow && !empty($oldRow['image']) && $oldRow['image'] !== $imagePath) {
                $oldFile = __DIR__ . '/..' . '/' . $oldRow['image'];
                if (is_file($oldFile)) @unlink($oldFile);
            }
            $stmt = $pdo->prepare("UPDATE offers SET name = ?, type = 'combo', description = ?, combo_price = ?, is_active = ?, image = ? WHERE id = ?");
            $stmt->execute([$name, $description, $combo_price, $is_active, $imagePath, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE offers SET name = ?, type = 'combo', description = ?, combo_price = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$name, $description, $combo_price, $is_active, $id]);
        }
        $success = 'Combo updated';
    } else {
        if ($imagePath !== null) {
            $stmt = $pdo->prepare("INSERT INTO offers (name, type, description, combo_price, is_active, image) VALUES (?, 'combo', ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $combo_price, $is_active, $imagePath]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO offers (name, type, description, combo_price, is_active) VALUES (?, 'combo', ?, ?, ?)");
            $stmt->execute([$name, $description, $combo_price, $is_active]);
        }
        $id = $pdo->lastInsertId();
        $success = 'Combo created';
    }

    // save combo items with validation
    $pdo->prepare('DELETE FROM offer_combo_items WHERE offer_id = ?')->execute([$id]);
    $lines = preg_split('/\r?\n/', trim($_POST['combo_items'] ?? ''));
    $invalid = [];
    foreach ($lines as $ln) {
        $ln = trim($ln); if ($ln === '') continue;
        $parts = explode(':', $ln);
        if (count($parts) === 3) {
            $pref = $parts[0];
            $itype = ($pref === 'a') ? 'accessory' : 'product';
            $iid = intval($parts[1]);
            $qty = max(1, intval($parts[2]));
        } elseif (count($parts) === 2) {
            $itype = 'product'; $iid = intval($parts[0]); $qty = max(1, intval($parts[1]));
        } else { $invalid[] = $ln; continue; }
        if ($iid <= 0) { $invalid[] = $ln; continue; }
        // validate existence
        if ($itype === 'product') {
            $s = $pdo->prepare('SELECT COUNT(*) as c FROM products WHERE id = ?'); $s->execute([$iid]);
            if (intval($s->fetch(PDO::FETCH_ASSOC)['c'] ?? 0) === 0) { $invalid[] = $ln; continue; }
        } else {
            try { $s = $pdo->prepare('SELECT COUNT(*) as c FROM accessory_products WHERE id = ?'); $s->execute([$iid]);
                if (intval($s->fetch(PDO::FETCH_ASSOC)['c'] ?? 0) === 0) { $invalid[] = $ln; continue; }
            } catch (Exception $e) { $invalid[] = $ln; continue; }
        }
        $pdo->prepare('INSERT INTO offer_combo_items (offer_id, item_type, item_id, quantity) VALUES (?, ?, ?, ?)')->execute([$id, $itype, $iid, $qty]);
    }
    if (!empty($invalid)) { $error = 'Some combo lines were invalid: ' . implode(', ', $invalid); }
}

// Delete
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $did = intval($_GET['id']);
    $chk = $pdo->prepare("SELECT COUNT(*) as cnt FROM order_items WHERE item_type = 'combo' AND item_id = ?");
    $chk->execute([$did]);
    $count = intval($chk->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0);
    if ($count > 0) {
        $error = 'Cannot delete combo used in orders.';
    } else {
        // remove image file if present
        $simg = $pdo->prepare('SELECT image FROM offers WHERE id = ?'); $simg->execute([$did]); $imgRow = $simg->fetch(PDO::FETCH_ASSOC);
        if ($imgRow && !empty($imgRow['image'])) {
            $imgFile = __DIR__ . '/..' . '/' . $imgRow['image'];
            if (is_file($imgFile)) @unlink($imgFile);
        }
        $pdo->prepare('DELETE FROM offers WHERE id = ?')->execute([$did]);
        $success = 'Combo deleted';
    }
}

// Edit loader
$edit = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $eid = intval($_GET['id']);
    $s = $pdo->prepare('SELECT * FROM offers WHERE id = ? AND type = "combo"');
    $s->execute([$eid]); $edit = $s->fetch(PDO::FETCH_ASSOC);
    if ($edit) {
        $pr = $pdo->prepare('SELECT item_type, item_id, quantity FROM offer_combo_items WHERE offer_id = ?');
        $pr->execute([$eid]);
        $lines = [];
        foreach ($pr->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $prefix = ($r['item_type'] === 'accessory') ? 'a' : 'p';
            $lines[] = $prefix.':'.$r['item_id'].':'.$r['quantity'];
        }
        $edit['combo_items'] = implode("\n", $lines);
    }
}

// Fetch products & accessories for picker
$products = $pdo->query('SELECT id, name FROM products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$accessories = [];
try { $accessories = $pdo->query('SELECT id, name FROM accessory_products ORDER BY name')->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) { $accessories = []; }

// List combos
$combos = $pdo->prepare("SELECT * FROM offers WHERE type = 'combo' ORDER BY is_active DESC, priority DESC, created_at DESC"); $combos->execute(); $combos = $combos->fetchAll(PDO::FETCH_ASSOC);

?>
<div class="breadcrumb"><nav aria-label="Breadcrumb"><ol class="breadcrumb-list"><li><a href="<?php echo SITE_URL; ?>/admin/index.php">Admin</a></li><li><span class="sep">›</span></li><li class="current">Combos</li></ol></nav></div>

<?php if (isset($success)): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

<div class="form-container" style="margin-bottom:20px;">
    <h2><?php echo $edit ? 'Edit Combo' : 'Create Combo'; ?></h2>
    <form method="POST" action="" enctype="multipart/form-data">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?php echo $edit['id']; ?>"><?php endif; ?>
        <div class="form-group"><label for="name">Name</label><input id="name" name="name" required value="<?php echo $edit ? htmlspecialchars($edit['name']) : ''; ?>"></div>
        <div class="form-group"><label for="description">Description</label><textarea id="description" name="description"><?php echo $edit ? htmlspecialchars($edit['description']):''; ?></textarea></div>
        <div class="form-group"><label for="combo_image">Combo Image</label>
            <?php if ($edit && !empty($edit['image'])): ?>
                <div style="margin-bottom:6px;"><img src="<?php echo SITE_URL . '/' . ltrim($edit['image'],'/'); ?>" alt="combo" style="max-width:120px; max-height:80px; border:1px solid rgba(255,255,255,0.06); padding:4px; background:var(--card-bg);"></div>
            <?php endif; ?>
            <input id="combo_image" name="combo_image" type="file" accept="image/*">
        </div>
        <div class="form-group"><label for="combo_price">Combo Price</label><input id="combo_price" name="combo_price" value="<?php echo $edit ? htmlspecialchars($edit['combo_price']):''; ?>"></div>
        <div class="form-group"><label for="combo_items">Combo items (use picker or enter p:ID:qty or a:ID:qty)</label><textarea id="combo_items" name="combo_items" style="min-height:80px"><?php echo $edit['combo_items'] ?? ''; ?></textarea></div>

        <div style="margin-bottom:12px; background: var(--card-bg); padding:8px; border-radius:6px; border:1px solid rgba(255,255,255,0.04);">
            <strong>Combo Picker</strong>
            <div style="display:flex; gap:8px; margin-top:8px; align-items:center;">
                <input id="combo_search" placeholder="Search products or accessories" style="width:60%; padding:6px;">
                <div id="combo_results" style="position:relative; display:inline-block;"></div>
                <input id="picker_qty" type="number" value="1" min="1" style="width:80px;">
                <button type="button" id="picker_add" class="btn">Add</button>
            </div>
            <div id="picker_list" style="margin-top:10px;"></div>
        </div>

        <div class="form-group"><label><input type="checkbox" name="is_active" <?php echo ($edit && $edit['is_active'])? 'checked':''; ?>> Active</label></div>
        <button type="submit" name="save_combo" class="btn"><?php echo $edit ? 'Update' : 'Create'; ?></button>
    </form>
</div>

<h2>All Combos</h2>
<table style="width:100%; border-collapse:collapse; background:var(--card-bg);">
    <thead><tr><th>Image</th><th>Name</th><th>Price</th><th>Active</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($combos as $c): ?>
        <tr>
            <td style="width:120px; padding:6px;">
                <?php if (!empty($c['image'])): ?>
                    <img src="<?php echo SITE_URL . '/' . ltrim($c['image'],'/'); ?>" alt="<?php echo htmlspecialchars($c['name']); ?>" style="max-width:100px; max-height:60px; border:1px solid rgba(255,255,255,0.06); background:var(--card-bg); padding:4px;">
                <?php else: ?>
                    &mdash;
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($c['name']); ?></td>
            <td><?php echo formatPrice($c['combo_price']); ?></td>
            <td><?php echo $c['is_active']? 'Yes':'No'; ?></td>
            <td>
                <a href="combos.php?action=edit&id=<?php echo (int)$c['id']; ?>">Edit</a> |
                <a href="combos.php?action=delete&id=<?php echo (int)$c['id']; ?>" onclick="return confirm('Delete combo?');" style="color:var(--danger);">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

<script>
// Picker script (same as offers page)
(function(){
    const search = document.getElementById('combo_search');
    const results = document.getElementById('combo_results');
    const qty = document.getElementById('picker_qty');
    const addBtn = document.getElementById('picker_add');
    const list = document.getElementById('picker_list');
    const textarea = document.getElementById('combo_items');
    let selected = null;

    function normalizeComboLines(raw) {
        return raw.split(/\r?\n/).map(s=>s.trim()).filter(Boolean);
    }

    function renderListFromTextarea(){
        list.innerHTML = '';
        const lines = normalizeComboLines(textarea.value);
        lines.forEach((ln, idx)=>{
            const el = document.createElement('div');
            el.style.padding = '6px 0';
            el.textContent = ln;
            const rem = document.createElement('button');
            rem.type='button'; rem.textContent='Remove'; rem.style.marginLeft='8px'; rem.className='btn';
            rem.addEventListener('click', ()=>{
                lines.splice(idx,1);
                textarea.value = lines.join('\n');
                renderListFromTextarea();
            });
            el.appendChild(rem);
            list.appendChild(el);
        });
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
            console.debug('combo picker fetch', url);
            fetch(url, { credentials: 'same-origin' }).then(r=>{
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.text();
            }).then(txt=>{
                let data;
                try { data = JSON.parse(txt); } catch(e) { console.error('Invalid JSON', txt); results.innerHTML = '<div style="padding:8px;color:#f88;">Invalid response</div>'; return; }
                if (!Array.isArray(data) || data.length === 0) { results.innerHTML = '<div style="padding:8px;color:#999;">No results</div>'; return; }
                const ul = document.createElement('div'); ul.style.position='absolute'; ul.style.background='var(--card-bg)'; ul.style.border='1px solid rgba(255,255,255,0.06)'; ul.style.zIndex=1000; ul.style.maxHeight='250px'; ul.style.overflow='auto'; ul.style.minWidth='420px';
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
        let lines = normalizeComboLines(textarea.value);
        if (!selected) {
            const q = search.value.trim(); if (!q) return; // nothing selected
            return;
        }
        const qv = Math.max(1, parseInt(qty.value||1));
        // selected.value is 'p:ID' or 'a:ID'
        const base = selected.value; // e.g. p:12
        // try to find existing line for same base (prefix:id)
        let found = false;
        for (let i=0;i<lines.length;i++){
            const parts = lines[i].split(':').map(s=>s.trim());
            if (parts.length >= 2) {
                const prefix = parts[0]; const id = parts[1];
                if ((prefix+':'+id) === base) {
                    // merge qty
                    const existingQty = parts.length >= 3 ? parseInt(parts[2]) || 1 : 1;
                    const newQty = existingQty + qv;
                    lines[i] = prefix + ':' + id + ':' + newQty;
                    found = true; break;
                }
            }
        }
        if (!found) {
            lines.push(base + ':' + qv);
        }
        textarea.value = lines.join('\n');
        selected = null; search.value=''; renderListFromTextarea();
    });

    document.addEventListener('click', function(e){ if (!results.contains(e.target) && e.target !== search){ results.innerHTML=''; } });

    renderListFromTextarea();
})();
</script>


