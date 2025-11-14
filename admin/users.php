<?php
/**
 * admin/users.php
 * User management for administrators. Clean, single-include page with
 * POST-Redirect-GET and session flash messages.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) redirect('../index.php');

$page_title = 'Manage Users';
require_once __DIR__ . '/includes/admin-header.php';

// Handle update (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'customer';
    $new_password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['password_confirm'] ?? '');

    if (empty($name) || empty($email)) {
        $_SESSION['flash_error'] = 'Please fill in all required fields.';
    } elseif ($new_password !== '' || $confirm_password !== '') {
        if ($new_password !== $confirm_password) {
            $_SESSION['flash_error'] = 'Passwords do not match.';
        } elseif (strlen($new_password) < 8) {
            $_SESSION['flash_error'] = 'Password must be at least 8 characters.';
        }
    }

    if (empty($_SESSION['flash_error'])) {
        // ensure email unique
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) {
            $_SESSION['flash_error'] = 'Email address is already taken.';
        } else {
            if ($new_password !== '') {
                $hashed = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ?, password = ? WHERE id = ?');
                $stmt->execute([$name, $email, $role, $hashed, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
                $stmt->execute([$name, $email, $role, $id]);
            }
            $_SESSION['flash_success'] = 'User updated successfully!';
        }
    }

    header('Location: users.php');
    exit;
}

// Delete action via GET
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($id == ($_SESSION['user_id'] ?? 0)) {
        $_SESSION['flash_error'] = 'You cannot delete your own account.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = 'User deleted successfully!';
    }
    header('Location: users.php');
    exit;
}

// Edit mode
$editUser = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $uid = intval($_GET['id']);
    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if (!$editUser) $_SESSION['flash_error'] = 'User not found for editing.';
}

// Fetch users
$stmt = $pdo->query('SELECT * FROM users ORDER BY created_at DESC');
$users = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/admin/index.php">Admin</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Users</li>
        </ol>
    </nav>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_success']); ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['flash_error']); ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<!-- Edit User Form (if editing) -->
<?php if ($editUser): ?>
<div class="form-container" style="margin-bottom: 20px;">
    <h2>Edit User</h2>
    <form method="POST" action="users.php">
        <input type="hidden" name="id" value="<?php echo (int)$editUser['id']; ?>">
        <div class="form-group">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($editUser['name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($editUser['email'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="customer" <?php echo ($editUser['role'] ?? '') === 'customer' ? 'selected' : ''; ?>>Customer</option>
                <option value="admin" <?php echo ($editUser['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
            </select>
        </div>
        <div class="form-group">
            <label for="password">New Password (optional)</label>
            <input type="password" id="password" name="password" placeholder="Leave blank to keep current password">
        </div>
        <div class="form-group">
            <label for="password_confirm">Confirm New Password</label>
            <input type="password" id="password_confirm" name="password_confirm" placeholder="Repeat new password">
        </div>
        <button type="submit" name="update_user" class="btn">Update User</button>
        <a href="users.php" class="btn" style="margin-left:8px;">Cancel</a>
    </form>
</div>
<?php endif; ?>

<!-- Users List -->
<h2 class="section-title">All Users</h2>
<table style="width: 100%; border-collapse: collapse; background-color: var(--card-bg); border-radius: 8px; overflow: hidden; margin-bottom: 30px;">
    <thead>
        <tr style="background-color: var(--primary); color: white;">
            <th style="padding: 12px; text-align: left;">ID</th>
            <th style="padding: 12px; text-align: left;">Name</th>
            <th style="padding: 12px; text-align: left;">Email</th>
            <th style="padding: 12px; text-align: left;">Role</th>
            <th style="padding: 12px; text-align: left;">Joined</th>
            <th style="padding: 12px; text-align: center;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($users) > 0): ?>
            <?php foreach ($users as $user): ?>
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 12px;">#<?php echo (int)($user['id'] ?? 0); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($user['name'] ?? ''); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                <td style="padding: 12px;">
                    <span style="padding: 4px 8px; border-radius: 4px; background-color: <?php echo ($user['role'] ?? '') === 'admin' ? 'var(--primary)' : 'var(--info)'; ?>; color: white;">
                        <?php echo ucfirst(htmlspecialchars($user['role'] ?? '')); ?>
                    </span>
                </td>
                <td style="padding: 12px;"><?php echo date('M j, Y', strtotime($user['created_at'] ?? 'now')); ?></td>
                <td style="padding: 12px; text-align: center;">
                    <a href="users.php?action=edit&id=<?php echo (int)($user['id'] ?? 0); ?>" style="color: var(--info); margin-right: 10px;"><i class="fas fa-edit"></i></a>
                    <?php if ((int)($user['id'] ?? 0) !== (int)($_SESSION['user_id'] ?? 0)): ?>
                        <a href="users.php?action=delete&id=<?php echo (int)($user['id'] ?? 0); ?>" onclick="return confirm('Are you sure you want to delete this user?')" style="color: var(--danger);"><i class="fas fa-trash"></i></a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6" style="padding: 20px; text-align: center;">No users found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


