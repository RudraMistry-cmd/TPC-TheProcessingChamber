<?php
/**
 * pages/register.php
 *
 * User registration page. Validates input, creates a new user using
 * registerUser(), and attempts to auto-login the newly registered user.
 * Errors are exposed in $error and displayed above the form.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$page_title = "Register";

// Redirect already-logged-in users away from registration
if (isLoggedIn()) {
    redirect('index.php');
}

// Process registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // If this POST contains a Google ID credential (GSI), handle it first
    if (isset($_POST['credential']) || isset($_POST['test'])) {
        // Ensure logs directory
        if (!file_exists(__DIR__ . '/../logs')) { @mkdir(__DIR__ . '/../logs', 0755, true); }
        $isAjaxEarly = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        $acceptsJsonEarly = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
        $wantsJsonEarly = $isAjaxEarly || $acceptsJsonEarly;

        // Support a debug POST (test=1)
        if (isset($_POST['test']) && empty($_POST['credential'])) {
            if ($wantsJsonEarly) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'test' => 1]);
                exit;
            }
            header('Location: ' . SITE_URL . '/pages/register.php');
            exit;
        }

        $idToken = $_POST['credential'] ?? '';
        if (empty($idToken)) {
            if ($wantsJsonEarly) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'no_token']);
                exit;
            }
            header('Location: ' . SITE_URL . '/pages/register.php?error=no_token');
            exit;
        }

        // Try to verify ID token using google/apiclient if installed
        $payload = false;
        if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
            require_once __DIR__ . '/../vendor/autoload.php';
            $clientId = null;
            try {
                $cstmt = $pdo->prepare('SELECT client_id FROM oauth_clients WHERE provider = ? LIMIT 1');
                $cstmt->execute(['google']);
                $dbClientId = $cstmt->fetchColumn();
                if (!empty($dbClientId)) $clientId = $dbClientId;
            } catch (Exception $e) {}
            if (empty($clientId)) {
                $clientId = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : (getenv('GOOGLE_CLIENT_ID') ?: '');
            }
            $client = new Google_Client(['client_id' => $clientId]);
            $payload = $client->verifyIdToken($idToken);
        } else {
            // best-effort decode
            $parts = explode('.', $idToken);
            if (isset($parts[1])) {
                $json = $parts[1];
                $json .= str_repeat('=', (4 - strlen($json) % 4) % 4);
                $payload = json_decode(base64_decode(strtr($json, '-_', '+/')), true);
            }
        }

        if (!$payload) {
            if ($wantsJsonEarly) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'invalid_token']);
                exit;
            }
            header('Location: ' . SITE_URL . '/pages/register.php?error=invalid_token');
            exit;
        }

        $emailAddr = $payload['email'] ?? '';
        $googleId = $payload['sub'] ?? '';
        $name = $payload['name'] ?? '';

        if (empty($emailAddr)) {
            if ($wantsJsonEarly) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'no_email']);
                exit;
            }
            header('Location: ' . SITE_URL . '/pages/register.php?error=no_email');
            exit;
        }

        // Create or attach to existing user and log them in immediately (Google-verified)
        try {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$emailAddr]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                // If user exists, attach google_id if missing and log in
                if (empty($user['google_id'])) {
                    $u2 = $pdo->prepare('UPDATE users SET google_id = ? WHERE id = ?');
                    $u2->execute([$googleId, $user['id']]);
                    $user['google_id'] = $googleId;
                }
            } else {
                // Create a new user record and mark created_at; password randomized
                $pw = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
                $ins = $pdo->prepare('INSERT INTO users (name, email, password, google_id, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                $ins->execute([$name ?: '', $emailAddr, $pw, $googleId, 'customer']);
                $userId = $pdo->lastInsertId();
                $user = ['id' => $userId, 'name' => $name ?: '', 'email' => $emailAddr, 'role' => 'customer', 'google_id' => $googleId];
            }
        } catch (Exception $e) {
            if ($wantsJsonEarly) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'user_error']);
                exit;
            }
            header('Location: ' . SITE_URL . '/pages/register.php?error=user_error');
            exit;
        }

        // Log user in (trusting Google verification)
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'] ?? 'customer';

        if ($wantsJsonEarly) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'user' => ['id' => $user['id'], 'email' => $user['email']]]);
            exit;
        }

        // Redirect to account or homepage
        header('Location: ' . SITE_URL . '/pages/profile.php');
        exit;
    }
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate inputs
    if (empty($name) || empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Register user via helper; registerUser returns ['success'=>bool,'message'=>string]
        $result = registerUser($name, $email, $password);

        if (is_array($result)) {
            if (!empty($result['success'])) {
                // Registration succeeded — require email verification before login.
                // Registration now requires email OTP verification when enabled in settings.
                try {
                    // Find the newly created user id
                    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                    $stmt->execute([$email]);
                    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($userRow && !empty($userRow['id'])) {
                        $userId = (int)$userRow['id'];

                        // Generate OTP and insert into registration_otps
                        $otp = random_int(100000, 999999);
                        $expires = date('Y-m-d H:i:s', time() + 10 * 60); // 10 minutes
                        $ins = $pdo->prepare('INSERT INTO registration_otps (user_id, otp, expires_at, attempts, last_sent_at) VALUES (?, ?, ?, 0, NOW())');
                        $ins->execute([$userId, (string)$otp, $expires]);

                        // Store user id in session for verify page
                        $_SESSION['registration_user_id'] = $userId;

                        // Send OTP email using central helper and check result
                        require_once __DIR__ . '/../includes/email.php';
                        $res = send_email($email, '', '', '', 'otp', ['otp' => $otp]);
                        $_SESSION['registration_otp_sent'] = !empty($res['success']);

                        // Redirect to verification page where user must enter OTP
                        redirect('pages/register-verify.php');
                        exit;
                    } else {
                        $error = 'Registration succeeded but user record could not be found. Please contact support.';
                    }
                } catch (Exception $e) {
                    $error = 'Registration succeeded but verification setup failed: ' . $e->getMessage();
                }
            } else {
                $error = $result['message'] ?? 'Registration failed.';
            }
        } else {
            // Fallback for older return types (boolean/string)
            if ($result === true) {
                try {
                    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                    $stmt->execute([$email]);
                    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($userRow && !empty($userRow['id'])) {
                        $userId = (int)$userRow['id'];
                        $otp = random_int(100000, 999999);
                        $expires = date('Y-m-d H:i:s', time() + 10 * 60);
                        $ins = $pdo->prepare('INSERT INTO registration_otps (user_id, otp, expires_at, attempts, last_sent_at) VALUES (?, ?, ?, 0, NOW())');
                        $ins->execute([$userId, (string)$otp, $expires]);
                        $_SESSION['registration_user_id'] = $userId;
                        require_once __DIR__ . '/../includes/email.php';
                        try { send_email($email, '', '', '', 'otp', ['otp' => $otp]); $_SESSION['registration_otp_sent'] = true; } catch (Exception $e) { $_SESSION['registration_otp_sent'] = false; }
                        redirect('pages/register-verify.php');
                        exit;
                    } else {
                        $error = 'Registration succeeded but user record could not be found.';
                    }
                } catch (Exception $e) {
                    $error = 'Registration succeeded but verification setup failed.';
                }
            } else {
                $error = is_string($result) ? $result : 'Registration failed.';
            }
        }
    }
}

// Now include the visual header after any redirect or header() calls above
require_once __DIR__ . '/../includes/header.php';
?>

<div class="breadcrumb" style="margin-bottom: 20px;">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Register</li>
        </ol>
    </nav>
</div>

<div class="form-container">
    <h2>Create Account</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <button type="submit" class="btn" style="width: 100%;">Register</button>
    </form>

    <p style="text-align: center; margin-top: 20px;">
        Already have an account? <a href="<?php echo SITE_URL; ?>/pages/login.php">Login here</a>
    </p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<!-- Google Identity Services -->
<script src="https://accounts.google.com/gsi/client" async defer></script>
<!-- Google Sign-In button container -->
<div id="gsi-button-container" style="text-align:center; margin-top:18px;"></div>
<script>
(function(){
    <?php
    $clientIdValue = '';
    try {
        if (function_exists('oauth_client_id')) {
            $clientIdValue = oauth_client_id('google');
        }
    } catch (Exception $e) {}
    if (empty($clientIdValue)) {
        $clientIdValue = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : (getenv('GOOGLE_CLIENT_ID') ?: '');
    }
    $clientIdValue = addslashes($clientIdValue ?: '');
    ?>
    const clientId = '<?php echo $clientIdValue; ?>';
    const clientIdIsValid = clientId && clientId.indexOf('REPLACE') !== 0;

    (function showClientIdBanner(){
        var container = document.querySelector('.form-container');
        if (!container) return;
        var banner = document.createElement('div');
        banner.className = !clientIdIsValid ? 'alert alert-warning' : 'alert alert-info';
        if (!clientIdIsValid) {
            banner.innerHTML = '<strong>Google Sign-In not configured.</strong> Set the Google OAuth client in admin or define <code>GOOGLE_CLIENT_ID</code>.' +
                ' <a href="<?php echo SITE_URL; ?>/admin/oauth-clients.php">Open OAuth clients</a>';
        } else {
            banner.innerHTML = '<strong>Google Sign-In ready.</strong> Client ID: <code>' + clientId.substr(0,16) + '…' + clientId.substr(-8) + '</code>';
        }
        container.parentNode.insertBefore(banner, container.nextSibling);
    })();

    function handleCredentialResponse(response) {
        const callbackUrl = '<?php echo rtrim(SITE_URL, "/"); ?>/pages/register.php';
        fetch(callbackUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new URLSearchParams({ credential: response.credential })
        }).then(async r => {
            const ct = r.headers.get('content-type') || '';
            if (ct.indexOf('application/json') !== -1) {
                const data = await r.json().catch(()=>null);
                if (data && data.success) {
                    window.location.href = '<?php echo SITE_URL; ?>/pages/profile.php';
                    return;
                }
                alert('Registration failed: ' + (data && data.error ? data.error : 'server rejected token'));
                return;
            }
            if (r.redirected) window.location.href = r.url; else window.location.href = '<?php echo SITE_URL; ?>/pages/profile.php';
        }).catch(err => { console.error(err); alert('Registration failed (network).'); });
    }

    window.addEventListener('load', function() {
        if (clientIdIsValid && window.google && google.accounts && google.accounts.id) {
            google.accounts.id.initialize({ client_id: clientId, callback: handleCredentialResponse });
            var container = document.getElementById('gsi-button-container');
            google.accounts.id.renderButton(container, { theme: 'outline', size: 'large' });
        }
    });
})();
</script>

