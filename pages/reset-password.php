<?php
/**
 * pages/reset-password.php
 *
 * Validates a one-time reset token and allows the user to set a new password.
 * Inputs: GET `token`, GET `email`. The page verifies token expiry and updates
 * the password (hashed) when the form is submitted.
 */
require_once __DIR__ . '/../includes/header.php';

$page_title = "Reset Password";

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

// Check if token and email are provided
// Accept token/email from GET or POST (POST on form submit will re-validate)
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$email = isset($_GET['email']) ? urldecode($_GET['email']) : (isset($_POST['email']) ? $_POST['email'] : '');

if (empty($token) || empty($email)) {
    redirect('pages/forgot-password.php');
}

// Validate token
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND reset_token = ? AND reset_expiry > NOW()");
$stmt->execute([$email, $token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $error = "Invalid or expired reset token. Please request a new password reset.";
}

// Process password reset on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $token = $_POST['token'] ?? $token;
    $email = $_POST['email'] ?? $email;

    // Re-validate token & expiry
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND reset_token = ? AND reset_expiry > NOW()");
    $stmt->execute([$email, $token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $error = 'Invalid or expired reset token. Please request a new password reset.';
    } elseif (empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        // Update password and clear reset token
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE email = ?");
        $stmt->execute([$hashed_password, $email]);

        // Redirect to login page with success message
        $_SESSION['flash_success'] = 'Password reset successfully! You can now log in.';
        redirect('pages/login.php');
    }
}
?>

<div class="form-container">
    <h2>Reset Password</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <?php if (!isset($success) && (!isset($error) || $error !== "Invalid or expired reset token. Please request a new password reset.")): ?>
        <p>Enter your new password below.</p>

        <form method="POST" action="">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES); ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES); ?>">
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <button type="submit" class="btn" style="width: 100%;">Reset Password</button>
    </form>
    <?php endif; ?>

    <p style="text-align: center; margin-top: 20px;">
        <a href="<?php echo SITE_URL; ?>/forgot-password.php">Request a new reset link</a>
    </p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

