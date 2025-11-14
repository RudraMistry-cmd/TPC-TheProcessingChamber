<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
// OAuth callback: exchange authorization code for tokens and store refresh token

// Exchange authorization code for tokens and store refresh_token
if (!isset($_GET['code'])) {
    die('Authorization code not found.');
}
$code = $_GET['code'];

// Validate OAuth state to mitigate CSRF in the OAuth flow
$state = $_GET['state'] ?? null;
if (empty($state) || empty($_SESSION['gmail_oauth_state']) || !hash_equals($_SESSION['gmail_oauth_state'], $state)) {
    die('Invalid OAuth state. Please initiate the connect flow from the admin panel.');
}
// clear the state after use
unset($_SESSION['gmail_oauth_state']);

// Prefer canonical client credentials from oauth_clients
$cur = null;
try {
    $s = $pdo->prepare('SELECT client_id, client_secret FROM oauth_clients WHERE provider = :prov LIMIT 1');
    $s->execute([':prov' => 'google']);
    $cur = $s->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $cur = null;
}

// Fallback to legacy oauth_senders if oauth_clients missing
if (!$cur) {
    $stmt = $pdo->query('SELECT * FROM oauth_senders ORDER BY id DESC LIMIT 1');
    $cur = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$cur) die('No client credentials found in database.');

$post = http_build_query([
    'code' => $code,
    'client_id' => $cur['client_id'],
    'client_secret' => $cur['client_secret'],
    'redirect_uri' => SITE_URL . '/auth/gmail-callback.php',
    'grant_type' => 'authorization_code'
]);

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
$resp = curl_exec($ch);
if ($resp === false) { curl_close($ch); die('Failed to exchange code.'); }
$data = json_decode($resp, true);
curl_close($ch);

if (empty($data['refresh_token'])) {
    die('Refresh token not returned. Make sure you used access_type=offline and prompt=consent.');
}

$refresh = $data['refresh_token'];
// Use access token to fetch profile (to get email/name of sender)
$access = $data['access_token'] ?? null;
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access]);
$info = json_decode(curl_exec($ch), true);
curl_close($ch);

$email = $info['email'] ?? null;
$name = $info['name'] ?? null;

// Update the latest row with refresh token and sender email/name
$existingSenderId = null;
try {
    $q = $pdo->prepare('SELECT id FROM oauth_senders WHERE client_id = ? LIMIT 1');
    $q->execute([$cur['client_id']]);
    $er = $q->fetch(PDO::FETCH_ASSOC);
    $existingSenderId = $er['id'] ?? null;
} catch (Exception $e) {
    $existingSenderId = null;
}

if ($existingSenderId) {
    $upd = $pdo->prepare('UPDATE oauth_senders SET refresh_token = ?, email = ?, name = ? WHERE id = ?');
    $upd->execute([$refresh, $email, $name, $existingSenderId]);
} else {
    $ins = $pdo->prepare('INSERT INTO oauth_senders (name, email, client_id, client_secret, refresh_token, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $ins->execute([$name, $email, $cur['client_id'], $cur['client_secret'], $refresh]);
}

echo 'Gmail sender connected successfully. You can close this window.';

?>


