<?php
/**
 * pages/forgot-password.php
 *
 * Generates a password-reset token and stores it on the user record. In a
 * production system this should send an email; here the reset link is shown
 * for demo/testing.
 */
require_once __DIR__ . '/../includes/header.php';

$page_title = "Forgot Password";

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

// Process password reset request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // Validate email
    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

                // Store token in database
                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
                $stmt->execute([$token, $expiry, $user['id']]);

                // Build reset link
                $reset_link = rtrim(SITE_URL, '/') . "/pages/reset-password.php?token=" . rawurlencode($token) . "&email=" . rawurlencode($email);

                // Send reset link via central email helper (Gmail only)
                require_once __DIR__ . '/../includes/email.php';
                $context = ['reset_link' => $reset_link];
                $res = send_email($email, 'Reset your password for ' . SITE_NAME, '', '', 'reset_password', $context);
                if ($res['success']) {
                    $success = 'If the email exists in our system, a password reset link has been sent to that address.';
                } else {
                    // Provide dev fallback link and show admin actionable message
                    $success = 'We were unable to send an email from the configured provider. For development, use the link below to reset your password:<br><a href="' . htmlspecialchars($reset_link, ENT_QUOTES) . '">' . htmlspecialchars($reset_link) . '</a><br><small>Admin message: ' . htmlspecialchars($res['response']) . '</small>';
                }
        } else {
            $error = "No account found with that email address.";
        }
    }
}
?>

<div class="form-container">
    <h2>Forgot Password</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <p>Enter your email address and we'll send you a link to reset your password.</p>

    <form method="POST" action="">
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required>
        </div>

        <button type="submit" class="btn" style="width: 100%;">Send Reset Link</button>
    </form>

    <p style="text-align: center; margin-top: 20px;">
        Remember your password? <a href="<?php echo SITE_URL; ?>/pages/login.php">Login here</a>
    </p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

