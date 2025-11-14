<?php
/**
 * The Processing Chamber
 * Path: pages/google-otp.php
 * Purpose: One-time passcode (OTP) verification page used during login/2FA.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

$page_title = 'Google Verification';

// Show form and handle OTP verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle resend action
    if (isset($_POST['resend'])) {
        if (empty($_SESSION['google_otp_user'])) {
            $error = 'Session expired. Please sign in again.';
        } else {
            // regenerate OTP and send
            $otp = random_int(100000, 999999);
            $_SESSION['google_otp'] = $otp;
            $_SESSION['google_otp_expires'] = time() + 300;
            require_once __DIR__ . '/../includes/email.php';
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$_SESSION['google_otp_user']]);
            $u = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($u) {
                $subject = 'Your verification code';
                $context = ['otp' => $otp];
                $res = send_email($u['email'], $subject, '', '', 'otp', $context);
                $sent = $res['success'];
                $_SESSION['google_otp_sent'] = $sent ? true : false;
                if (!$sent) $error = 'Unable to send OTP right now. Please try again later.';
            } else {
                $error = 'User not found. Please sign in again.';
            }
        }
    }

    $code = trim($_POST['code'] ?? '');
    if (empty($code)) {
        $error = 'Please enter the code.';
    } else {
        if (empty($_SESSION['google_otp']) || empty($_SESSION['google_otp_expires']) || time() > $_SESSION['google_otp_expires']) {
            $error = 'The verification code has expired. Please sign in again.';
        } elseif ((string)$_SESSION['google_otp'] !== (string)$code) {
            $error = 'Invalid code.';
        } else {
            // OTP valid — finalize login
            $userId = $_SESSION['google_otp_user'];
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
            }
            // Clear OTP session
            unset($_SESSION['google_otp'], $_SESSION['google_otp_expires'], $_SESSION['google_otp_user']);
            redirect('/index.php');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
// Fetch last email log for the current google_otp_user to help debug delivery
$lastEmailLog = null;
$userEmail = '';
if (!empty($_SESSION['google_otp_user'])) {
    try {
        $s = $pdo->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
        $s->execute([$_SESSION['google_otp_user']]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        $userEmail = $r['email'] ?? '';
        if ($userEmail) {
            $ls = $pdo->prepare('SELECT * FROM email_logs WHERE to_email = ? ORDER BY created_at DESC LIMIT 1');
            $ls->execute([$userEmail]);
            $lastEmailLog = $ls->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $lastEmailLog = null;
    }
}
?>
<div class="form-container">
    <h2>Verify your email</h2>
    <p>We have sent a 6-digit verification code to your email. Enter it below to complete sign-in.</p>
    <?php if (isset($_SESSION['google_otp_sent']) && $_SESSION['google_otp_sent'] === false): ?>
        <div class="alert alert-warning">We were unable to send the verification email. You can try resending below or contact support.</div>
    <?php endif; ?>
    <?php if (!empty($error)) echo '<div class="alert alert-danger">'.htmlspecialchars($error).'</div>'; ?>
    <form method="POST">
        <div class="form-group">
            <label for="code">Verification code</label>
            <input type="text" id="code" name="code" required>
        </div>
        <button type="submit" class="btn">Verify</button>
    </form>
    <form method="POST" style="margin-top:12px; text-align:center;">
        <input type="hidden" name="resend" value="1">
        <button type="submit" class="btn btn-secondary">Resend code</button>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>


