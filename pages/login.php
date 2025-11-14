<?php
/**
 * User login
 *
 * Handles authentication and optional remember-me token. Redirects after
 * successful login using the stored `redirect_url` (e.g., checkout flow).
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$page_title = "Login";

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

// ============================================================================
// HANDLE GOOGLE ID TOKEN POST (MUST BE BEFORE ANY HTML OUTPUT)
// ============================================================================
@file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] PAGE_LOAD method=" . $_SERVER['REQUEST_METHOD'] . " has_credential=" . (isset($_POST['credential']) ? '1' : '0') . " has_test=" . (isset($_POST['test']) ? '1' : '0') . "\n", FILE_APPEND);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['credential']) || isset($_POST['test']))) {
    // Ensure logs directory
    if (!file_exists(__DIR__ . '/../logs')) { @mkdir(__DIR__ . '/../logs', 0755, true); }
    $isAjaxEarly = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    $acceptsJsonEarly = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    $wantsJsonEarly = $isAjaxEarly || $acceptsJsonEarly;

    // Support a debug POST from the page (test=1) to allow network inspection without a real token
    if (isset($_POST['test']) && empty($_POST['credential'])) {
        @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-callback test_post received\n", FILE_APPEND);
        if ($wantsJsonEarly) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'test' => 1]);
            exit;
        }
        // Redirect back to login for non-AJAX
        header('Location: ' . SITE_URL . '/pages/login.php');
        exit;
    }

    $idToken = $_POST['credential'] ?? '';
    @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-callback request method=POST remote=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . " token_present=" . (!empty($idToken) ? '1' : '0') . "\n", FILE_APPEND);

    if (empty($idToken)) {
        @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-callback no_token from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
        if ($wantsJsonEarly) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'no_token']);
            exit;
        }
        header('Location: ' . SITE_URL . '/pages/login.php?error=no_token');
        exit;
    }

    // Try to verify ID token using google/apiclient if installed
    $payload = false;
    @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-verify-start vendor_exists=" . (file_exists(__DIR__ . '/../vendor/autoload.php') ? '1' : '0') . "\n", FILE_APPEND);
    @flush();
    if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
        require_once __DIR__ . '/../vendor/autoload.php';
        // Resolve client ID: prefer DB-stored oauth_clients
        $clientId = null;
        try {
            @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-db-query-start\n", FILE_APPEND);
            set_time_limit(5);
            $cstmt = $pdo->prepare('SELECT client_id FROM oauth_clients WHERE provider = ? LIMIT 1');
            $cstmt->execute(['google']);
            $dbClientId = $cstmt->fetchColumn();
            @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-db-query-done clientId_found=" . (!empty($dbClientId) ? '1' : '0') . "\n", FILE_APPEND);
            if (!empty($dbClientId)) $clientId = $dbClientId;
        } catch (Exception $e) {
            @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-db-error " . $e->getMessage() . "\n", FILE_APPEND);
        }
        if (empty($clientId)) {
            $clientId = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : (getenv('GOOGLE_CLIENT_ID') ?: '');
        }
        @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-client-id=" . (empty($clientId) ? 'EMPTY' : substr($clientId, 0, 20).'...') . "\n", FILE_APPEND);
        @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-verify-token-start\n", FILE_APPEND);
        $client = new Google_Client(['client_id' => $clientId]);
        $payload = $client->verifyIdToken($idToken);
        @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-verify-result payload_exists=" . (!empty($payload) ? '1' : '0') . "\n", FILE_APPEND);
        if (!$payload) {
            // Attempt to decode without verification for debugging
            $parts = explode('.', $idToken);
            if (isset($parts[1])) {
                $json = $parts[1];
                $json .= str_repeat('=', (4 - strlen($json) % 4) % 4);
                $decoded = json_decode(base64_decode(strtr($json, '-_', '+/')), true);
                @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-callback unverified_token_payload=" . json_encode($decoded) . "\n", FILE_APPEND);
            }
        }
    } else {
        // No google client installed; decode payload for best-effort
        $parts = explode('.', $idToken);
        if (isset($parts[1])) {
            $json = $parts[1];
            $json .= str_repeat('=', (4 - strlen($json) % 4) % 4);
            $payload = json_decode(base64_decode(strtr($json, '-_', '+/')), true);
            @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-callback decoded_token_payload=" . json_encode($payload) . "\n", FILE_APPEND);
        }
    }

    if (!$payload) {
        @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-callback invalid_token from=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli') . "\n", FILE_APPEND);
        if ($wantsJsonEarly) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'invalid_token']);
            exit;
        }
        header('Location: ' . SITE_URL . '/pages/login.php?error=invalid_token');
        exit;
    }

    $emailAddr = $payload['email'] ?? '';
    $googleId = $payload['sub'] ?? '';
    $name = $payload['name'] ?? '';

    if (empty($emailAddr)) {
        @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-callback no_email payload=" . json_encode($payload) . "\n", FILE_APPEND);
        if ($wantsJsonEarly) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'no_email']);
            exit;
        }
        header('Location: ' . SITE_URL . '/pages/login.php?error=no_email');
        exit;
    }

    // Find or create user
    try {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$emailAddr]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            if (empty($user['google_id'])) {
                $u2 = $pdo->prepare('UPDATE users SET google_id = ? WHERE id = ?');
                $u2->execute([$googleId, $user['id']]);
                $user['google_id'] = $googleId;
            }
        } else {
            $pw = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (name, email, password, google_id, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
            $ins->execute([$name, $emailAddr, $pw, $googleId, 'customer']);
            $userId = $pdo->lastInsertId();
            $user = ['id' => $userId, 'name' => $name, 'email' => $emailAddr, 'role' => 'customer', 'google_id' => $googleId];
        }
    } catch (Exception $e) {
        @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-callback user_lookup_error=" . $e->getMessage() . "\n", FILE_APPEND);
        if ($wantsJsonEarly) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'user_error']);
            exit;
        }
        header('Location: ' . SITE_URL . '/pages/login.php?error=user_error');
        exit;
    }

    // Generate OTP and store in session
    $otp = random_int(100000, 999999);
    $_SESSION['google_otp'] = $otp;
    $_SESSION['google_otp_expires'] = time() + 300;
    $_SESSION['google_otp_user'] = $user['id'];

    // Send OTP
    require_once __DIR__ . '/../includes/email.php';
    $context = ['otp' => $otp];
    // Log resolved recipient and the value we'll pass to send_email() for debugging
    @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] google-send-target resolved_email={$emailAddr} send_param=" . ($user['email'] ?? '(none)') . "\n", FILE_APPEND);
    $res = send_email($user['email'], 'Your verification code', '', '', 'otp', $context);
    $_SESSION['google_otp_sent'] = !empty($res['success']);

    // Log Google OTP send
    $dbg = "[".date('c')."] google_otp send to=" . ($user['email'] ?? 'unknown') . " success=" . (!empty($res['success']) ? '1' : '0') . " provider=" . ($res['provider'] ?? 'none') . " code=" . ($res['code'] ?? '') . " resp=" . json_encode($res['response']) . "\n";
    @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', $dbg, FILE_APPEND);

    // Respond or redirect
    if ($wantsJsonEarly) {
        header('Content-Type: application/json');
        echo json_encode(['success' => !empty($res['success']), 'provider' => $res['provider'] ?? null, 'code' => $res['code'] ?? null, 'response' => $res['response'] ?? null]);
        exit;
    }
    header('Location: ' . SITE_URL . '/pages/google-otp.php');
    exit;
}

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    // Validate inputs
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];

            // Set remember me cookie if requested
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expiry = time() + (30 * 24 * 60 * 60); // 30 days

                setcookie('remember_token', $token, $expiry, '/');

                // Store token in database
                $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                $stmt->execute([$token, $user['id']]);
            }

            // Redirect based on role or stored intention
            if ($user['role'] === 'admin') {
                redirect('admin/index.php');
            } else {
                // If there was a requested page before login (like checkout), go there
                if (!empty($_SESSION['redirect_url'])) {
                    $redirect_to = $_SESSION['redirect_url'];
                    unset($_SESSION['redirect_url']);
                    redirect($redirect_to);
                }

                // Default to pages index
                redirect('index.php');
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
<div class="breadcrumb" style="margin-bottom: 20px;">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Login</li>
        </ol>
    </nav>
</div>
<div class="form-container">
    <h2>User Login</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="form-options">
            <label>
                <input type="checkbox" name="remember"> Remember me
            </label>
            <a href="<?php echo SITE_URL; ?>/pages/forgot-password.php">Forgot Password?</a>
        </div>

        <button type="submit" class="btn" style="width: 100%;">Login</button>
    </form>

    <div class="admin-login" style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-color);">
        <p>Are you an admin? <a href="<?php echo SITE_URL; ?>/admin/login.php">Login here</a></p>
    </div>

    <p style="text-align: center; margin-top: 20px;">
        Don't have an account? <a href="<?php echo SITE_URL; ?>/pages/register.php">Register here</a>
    </p>
</div>

<!-- Google Identity Services -->
<script src="https://accounts.google.com/gsi/client" async defer></script>
<!-- Google Sign-In button container -->
<div id="gsi-button-container" style="text-align:center; margin-top:18px;"></div>
<script>
// Initialize and render Google Identity Services button and provide debug helpers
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

    // Show a visible admin-facing warning if client id is not configured
    (function showClientIdBanner(){
        var container = document.querySelector('.form-container');
        if (!container) return;
        var banner = document.createElement('div');
        banner.style = 'margin:12px 0;padding:10px;border:1px solid #e1a; background:#fff7f7;color:#700;';
        if (!clientIdIsValid) {
            banner.innerHTML = '<strong>Google Sign-In not configured.</strong> Set the Google OAuth client in admin or define <code>GOOGLE_CLIENT_ID</code>.' +
                ' <a href="<?php echo SITE_URL; ?>/admin/oauth-clients.php">Open OAuth clients</a>';
        } else {
            banner.innerHTML = '<strong>Google Sign-In ready.</strong> Client ID: <code>' + clientId.substr(0,16) + '…' + clientId.substr(-8) + '</code>';
        }
        container.parentNode.insertBefore(banner, container.nextSibling);
    })();

    // Callback that posts credential to the server
    function handleCredentialResponse(response) {
        const callbackUrl = '<?php echo rtrim(SITE_URL, "/"); ?>/pages/login.php';
        const otpRedirect = '<?php echo rtrim(SITE_URL, "/"); ?>/pages/google-otp.php';
        console.log('GSI: posting credential to', callbackUrl);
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
                const data = await r.json().catch(() => null);
                console.log('GSI: server JSON response', data);
                if (data && data.success) {
                    window.location.href = otpRedirect;
                    return;
                }
                alert('Login failed: ' + (data && data.error ? data.error : 'server rejected token'));
                return;
            }
            if (r.redirected) {
                window.location.href = r.url;
            } else {
                window.location.href = otpRedirect;
            }
        }).catch(err => {
            console.error('Error posting credential to server', err);
            alert('Login failed (network). Check console for details.');
        });
    }

    // Add a manual debug button so you can force a network POST to observe server behavior
    (function addDebugButton(){
        var container = document.getElementById('gsi-button-container');
        if (!container) return;
        var dbgBtn = document.createElement('button');
        dbgBtn.textContent = 'Debug: POST test credential';
        dbgBtn.style = 'margin-top:8px;padding:8px 12px;display:block;margin-left:auto;margin-right:auto;';
        dbgBtn.onclick = function(){
            var fake = prompt('Enter an ID token to POST to server (or leave blank to send test=1):');
            var payload = fake ? { credential: fake } : { test: '1' };
            fetch('<?php echo rtrim(SITE_URL, "/"); ?>/pages/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams(payload)
            }).then(async r => {
                const text = await r.text();
                console.log('Debug POST response headers:', Array.from(r.headers.entries()));
                console.log('Debug POST response body:', text);
                alert('See console for response.');
            }).catch(e=>{console.error(e); alert('Network error — see console.');});
        };
        container.appendChild(dbgBtn);
    })();

    window.addEventListener('load', function() {
        try {
            console.log('GSI debug: clientId=', clientId);
            console.log('GSI debug: page origin=', window.location.origin);
        } catch (e) { console.warn('GSI debug failed', e); }

        if (clientIdIsValid && window.google && google.accounts && google.accounts.id) {
            google.accounts.id.initialize({ client_id: clientId, callback: handleCredentialResponse });
            var container = document.getElementById('gsi-button-container');
            google.accounts.id.renderButton(container, { theme: 'outline', size: 'large' });
        } else if (!clientIdIsValid) {
            console.warn('GSI not initialized: invalid client id');
        } else {
            console.warn('GSI script not loaded or google.accounts not available yet');
        }
    });

})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


