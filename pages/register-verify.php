<?php
/**
 * The Processing Chamber
 * Path: pages/register-verify.php
 * Purpose: Registration verification page for email/OTP confirmation.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Verify your email';

// Ensure we have a registration in progress
$regUserId = $_SESSION['registration_user_id'] ?? null;
if (!$regUserId) {
    // No registration context; redirect to register
    redirect('pages/register.php');
}

// Handle form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../includes/email.php';
    // Resend request
    if (isset($_POST['resend'])) {
        try {
            // Rate-limit: last_sent_at not within 60 seconds
            $stmt = $pdo->prepare('SELECT id, otp, expires_at, attempts, last_sent_at FROM registration_otps WHERE user_id = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$regUserId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $error = 'No verification request found. Please register again.';
            } else {
                $last = strtotime($row['last_sent_at'] ?? '1970-01-01');
                if (time() - $last < 60) {
                    $error = 'Please wait before requesting another code.';
                } else {
                    // Limit attempts to 5
                    if ($row['attempts'] >= 5) {
                        $error = 'Maximum resend attempts reached. Contact support.';
                    } else {
                        $otp = random_int(100000, 999999);
                        $expires = date('Y-m-d H:i:s', time() + 10 * 60);
                        $upd = $pdo->prepare('UPDATE registration_otps SET otp = ?, expires_at = ?, attempts = attempts + 1, last_sent_at = NOW() WHERE id = ?');
                        $upd->execute([(string)$otp, $expires, $row['id']]);
                        // Send email and verify result
                        $res = send_email(getUserEmail($regUserId), '', '', '', 'otp', ['otp' => $otp]);
                        $_SESSION['registration_otp_sent'] = !empty($res['success']);
                        if (empty($res['success'])) {
                            $error = 'Unable to send verification email. Try again later.';
                        }
                    }
                }
            }
        } catch (Exception $e) {
            $error = 'Unable to resend code. Try later.';
        }
    } else {
        // Verify code
        $code = trim($_POST['code'] ?? '');
        if ($code === '') {
            $error = 'Please enter the verification code.';
        } else {
            try {
                $stmt = $pdo->prepare('SELECT id, otp, expires_at, attempts FROM registration_otps WHERE user_id = ? ORDER BY id DESC LIMIT 1');
                $stmt->execute([$regUserId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    $error = 'No verification pending. Please register again.';
                } else {
                    if (time() > strtotime($row['expires_at'])) {
                        $error = 'The code has expired. Request a new code.';
                    } elseif ((string)$row['otp'] !== (string)$code) {
                        // increment attempts
                        $u = $pdo->prepare('UPDATE registration_otps SET attempts = attempts + 1 WHERE id = ?');
                        $u->execute([$row['id']]);
                        $error = 'Invalid code.';
                    } else {
                        // Success: mark user verified, remove OTP row, send welcome email, login and redirect
                        $u2 = $pdo->prepare('UPDATE users SET verified_at = NOW() WHERE id = ?');
                        $u2->execute([$regUserId]);

                        // delete used OTPs
                        $d = $pdo->prepare('DELETE FROM registration_otps WHERE user_id = ?');
                        $d->execute([$regUserId]);

                        // Send welcome email
                        try { send_email(getUserEmail($regUserId), '', '', '', 'welcome', ['name' => getUserName($regUserId), 'site_name' => SITE_NAME, 'site_url' => SITE_URL]); } catch (Exception $e) {}

                        // Auto-login the user
                        $email = getUserEmail($regUserId);
                        // There is no password here, so log in by setting session directly
                        $stmtU = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                        $stmtU->execute([$regUserId]);
                        $user = $stmtU->fetch(PDO::FETCH_ASSOC);
                        if ($user) {
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['name'];
                            $_SESSION['user_email'] = $user['email'];
                            $_SESSION['user_role'] = $user['role'];
                        }

                        // Cleanup and redirect
                        unset($_SESSION['registration_user_id'], $_SESSION['registration_otp_sent']);
                        redirect('index.php');
                        exit;
                    }
                }
            } catch (Exception $e) {
                $error = 'Verification failed. Try again later.';
            }
        }
    }
}

// Helper to get user's email
function getUserEmail($uid) {
    global $pdo;
    $s = $pdo->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
    $s->execute([$uid]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    return $r['email'] ?? '';
}
function getUserName($uid) {
    global $pdo;
    $s = $pdo->prepare('SELECT name FROM users WHERE id = ? LIMIT 1');
    $s->execute([$uid]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    return $r['name'] ?? '';
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="form-container">
    <h2>Verify your email</h2>
    <p>We sent a verification code to your email. Enter it below to complete registration.</p>
    <?php if (!empty($error)) echo '<div class="alert alert-danger">'.htmlspecialchars($error).'</div>'; ?>
    <?php if (isset($_SESSION['registration_otp_sent']) && $_SESSION['registration_otp_sent'] === false): ?>
        <div class="alert alert-warning">We were unable to send the verification email. You can try resending below or contact support.</div>
    <?php endif; ?>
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


