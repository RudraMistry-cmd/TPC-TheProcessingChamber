<?php
/**
 * auth/google-callback.php
 *
 * Minimal server-side endpoint to verify Google ID tokens (from Google Identity
 * Services) and sign users into the local application. This implementation
 * prefers google/apiclient if available but falls back to a simple validate
 * error message if not.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Accept both POST from client-side and redirect-based flows.
// Google Identity Services typically posts an `credential` (ID token).
$idToken = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idToken = $_POST['credential'] ?? $_POST['id_token'] ?? '';
} else {
    $idToken = $_GET['id_token'] ?? $_GET['credential'] ?? '';
}

if (empty($idToken)) {
    // For one-click GSI the client-side will POST the credential automatically
    // so this page can also act as a redirect target if needed.
    header('Location: ' . SITE_URL . '/pages/login.php?error=no_token');
    exit;
}

// Try to verify ID token using google/apiclient if installed
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    // Prefer configured constant (DB-first), fallback to env
    $clientId = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : (getenv('GOOGLE_CLIENT_ID') ?: 'REPLACE_WITH_GOOGLE_CLIENT_ID');
    $client = new Google_Client(['client_id' => $clientId]);
    $payload = $client->verifyIdToken($idToken);
    if ($payload) {
        $email = $payload['email'] ?? '';
        $googleId = $payload['sub'] ?? '';
        $name = $payload['name'] ?? '';

        // Ensure email is present
        if (empty($email)) {
            header('Location: ' . SITE_URL . '/pages/login.php?error=no_email');
            exit;
        }

        // Find user by email first to safely link local accounts
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // If found and google_id is empty, link accounts
            if (empty($user['google_id'])) {
                $u2 = $pdo->prepare('UPDATE users SET google_id = ? WHERE id = ?');
                $u2->execute([$googleId, $user['id']]);
                $user['google_id'] = $googleId;
            }
        } else {
            // Create user with a random password placeholder (not used)
            $pw = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (name, email, password, google_id, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
            $ins->execute([$name, $email, $pw, $googleId, 'customer']);
            $userId = $pdo->lastInsertId();
            $user = ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => 'customer', 'google_id' => $googleId];
        }

        // Generate OTP, store in session with short expiry
        $otp = random_int(100000, 999999);
        $_SESSION['google_otp'] = $otp;
        $_SESSION['google_otp_expires'] = time() + 300; // 5 minutes
        $_SESSION['google_otp_user'] = $user['id'];

        // Send OTP via central email helper (uses templates / provider selection)
        require_once __DIR__ . '/../includes/email.php';
        $context = ['otp' => $otp];
        $res = send_email($user['email'], 'Your verification code', '', '', 'otp', $context);
        $_SESSION['google_otp_sent'] = !empty($res['success']);

        // Redirect to OTP verification page
        header('Location: ' . SITE_URL . '/pages/google-otp.php');
        exit;
    } else {
        header('Location: ' . SITE_URL . '/pages/login.php?error=invalid_token');
        exit;
    }
} else {
    // google/apiclient not installed — show an actionable message
    // In a college project context, easiest is to install via composer:
    // composer require google/apiclient
    die("Google PHP client library not found. Run 'composer require google/apiclient' in the project root and set GOOGLE_CLIENT_ID environment variable or replace the placeholder.");
}

?>


