<?php
/**
 * includes/auth.php
 *
 * Authentication helpers used by public and admin pages. Functions here are
 * intentionally side-effect free with the exception of session/cookie management.
 * Keep authentication logic centralized: password hashing, remember-me token,
 * and session population.
 *
 * Usage: require_once __DIR__ . '/auth.php';
 *
 * Security notes:
 * - Passwords must always be stored hashed (password_hash).
 * - Remember tokens are random and stored server-side; cookies store the token.
 */

require_once __DIR__ . '/config.php';

/**
 * Check if a given column exists on a table in the current database.
 * @param string $table
 * @param string $column
 * @return bool
 */
function columnExists($table, $column) {
    global $pdo;
    // INFORMATION_SCHEMA check is safe and works even without special privileges
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->execute([DB_NAME, $table, $column]);
    return (bool) $stmt->fetchColumn();
}

// -------------------------
// Authentication functions
// -------------------------

/**
 * Attempt to log a user in using email + password.
 *
 * @param string $email User email to look up.
 * @param string $password Plain text password to verify.
 * @param bool $remember When true, a long-lived remember cookie is issued.
 * @return bool True on success, false on failure.
 */
/**
 * Attempt to log a user in using email + password.
 *
 * Sets session variables on success and optionally creates a remember token.
 *
 * @param string $email
 * @param string $password
 * @param bool $remember Set to true to create a persistent remember-me cookie.
 * @return array|null Returns user array on success, null on failure.
 */
function loginUser($email, $password, $remember = false) {
    global $pdo;

    // Find user by email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify password using PHP's password API
    if ($user && password_verify($password, $user['password'])) {
        // Populate session for application use
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        // Create a remember-me token if requested by the user
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $expiry = time() + (30 * 24 * 60 * 60); // 30 days in seconds

            // Persist token (and expiry if the column exists) in DB so the server can
            // validate returning cookies. Some databases may not have the optional
            // remember_expiry column; handle that gracefully.
            if (columnExists('users', 'remember_expiry')) {
                $stmt = $pdo->prepare("UPDATE users SET remember_token = ?, remember_expiry = ? WHERE id = ?");
                $stmt->execute([$token, date('Y-m-d H:i:s', $expiry), $user['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
                $stmt->execute([$token, $user['id']]);
            }

            // Set cookie with secure flags. Use an options array supported since PHP 7.3.
            // The Secure flag is enabled only when HTTPS is detected to avoid issues in
            // local development. SameSite=Lax provides reasonable CSRF protection while
            // still allowing top-level navigation use-cases.
            $cookieOptions = [
                'expires' => $expiry,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                // Detect HTTPS to safely set the Secure flag in production.
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            ];

            // Store the raw token in the cookie. The token is also persisted in the DB
            // so the server can validate it later without relying on any secret stored
            // in the cookie itself.
            setcookie('remember_token', $token, $cookieOptions);
        }

        return true;
    }

    return false;
}

/**
 * Register a new user and store a hashed password.
 *
 * Returns an array with 'success' (bool) and 'message' (string) so callers
 * can display helpful information. This keeps UI logic outside this file.
 */
/**
 * Register a new user and return the created user record.
 *
 * @param string $name
 * @param string $email
 * @param string $password Plain-text password; will be hashed.
 * @param string $role User role, default 'customer'.
 * @return array|false Created user array on success or false on failure.
 */
function registerUser($name, $email, $password, $role = 'customer') {
    global $pdo;

    // Hash password using bcrypt (default cost)
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Prevent duplicate registrations based on email
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Email already registered.'];
    }

    // Insert new user record
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $success = $stmt->execute([$name, $email, $hashedPassword, $role]);

    return $success
        ? ['success' => true, 'message' => 'Registration successful.']
        : ['success' => false, 'message' => 'Something went wrong.'];
}

/**
 * Log out the current user: clear session and remember cookie.
 */
/**
 * Log out the current user by clearing relevant session keys and cookies.
 *
 * @return void
 */
function logoutUser() {
    global $pdo;

    // Preserve user id so we can clear any persistent token from the DB.
    $user_id = $_SESSION['user_id'] ?? null;

    // Remove session data and destroy session
    session_unset();
    session_destroy();

    // Clear remember token on the server side if we know the user id.
    if ($user_id) {
        if (columnExists('users', 'remember_expiry')) {
            $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL, remember_expiry = NULL WHERE id = ?");
            $stmt->execute([$user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
            $stmt->execute([$user_id]);
        }
    }

    // Remove persistent cookie if present (use options array for consistency)
    if (isset($_COOKIE['remember_token'])) {
        // Remove the cookie by setting it expired. Keep the same flags as when it
        // was originally set so browsers reliably remove it.
        setcookie('remember_token', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        ]);
    }
}

/**
 * If a remember_token cookie exists and the session is empty, attempt to
 * rehydrate the session from the stored token in the database.
 *
 * @return bool True if session was restored, false otherwise.
 */
/**
 * Validate a persistent remember-me token from cookie and restore session.
 *
 * @return bool True if session was restored, false otherwise.
 */
function checkRememberToken() {
    global $pdo;

    if (isset($_COOKIE['remember_token']) && !isset($_SESSION['user_id'])) {
        $token = $_COOKIE['remember_token'];

        // Build query to include expiry check only when the column exists.
        $sql = "SELECT * FROM users WHERE remember_token = ?";
        $params = [$token];
        if (columnExists('users', 'remember_expiry')) {
            $sql .= " AND remember_expiry > NOW()";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Restore session values
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            return true;
        }
    }

    return false;
}

// Run a token check on every include of this file so pages can auto-login a
// returning user. This is intentionally lightweight.
checkRememberToken();

?>


