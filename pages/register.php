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

                        // Send OTP email using central helper
                        require_once __DIR__ . '/../includes/email.php';
                        try {
                            send_email($email, '', '', '', 'otp', ['otp' => $otp]);
                            $_SESSION['registration_otp_sent'] = true;
                        } catch (Exception $e) {
                            $_SESSION['registration_otp_sent'] = false;
                        }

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

