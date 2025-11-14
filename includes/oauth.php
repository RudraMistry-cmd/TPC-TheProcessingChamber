<?php
/**
 * includes/oauth.php
 *
 * Helper functions to read/write OAuth client credentials from the DB or env.
 * Uses DB-first priority: query `oauth_clients` table for provider, then fall
 * back to environment variables. Returns an array with keys `client_id` and
 * `client_secret` (values may be empty strings).
 */

if (!function_exists('get_oauth_client')) {
    /**
     * Retrieve OAuth client credentials for a provider.
     *
     * Prioritizes DB `oauth_clients` table, then environment variables,
     * and finally legacy `oauth_senders` if present.
     *
     * @param string $provider Provider name, e.g. 'google'.
     * @return array ['client_id' => string, 'client_secret' => string]
     */
    function get_oauth_client($provider = 'google') {
        global $pdo;

        $result = ['client_id' => '', 'client_secret' => ''];

        // Try DB first (preferred)
        try {
            if (isset($pdo) && $pdo instanceof PDO) {
                $stmt = $pdo->prepare("SELECT client_id, client_secret FROM oauth_clients WHERE provider = :prov LIMIT 1");
                $stmt->execute([':prov' => $provider]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $result['client_id'] = $row['client_id'] ?? '';
                    $result['client_secret'] = $row['client_secret'] ?? '';
                    return $result;
                }
            }
        } catch (Exception $e) {
            // DB may not exist yet or permissions missing — fall through to env
        }

        // Fallback to environment variables
        $envId = getenv(strtoupper($provider) . '_CLIENT_ID');
        $envSecret = getenv(strtoupper($provider) . '_CLIENT_SECRET');
        if ($envId !== false && $envId !== null) {
            $result['client_id'] = $envId;
        }
        if ($envSecret !== false && $envSecret !== null) {
            $result['client_secret'] = $envSecret;
        }

        // Legacy fallback: oauth_senders table (if present)
        try {
            if (isset($pdo) && $pdo instanceof PDO) {
                $check = $pdo->query("SHOW TABLES LIKE 'oauth_senders'");
                if ($check && $check->rowCount() > 0) {
                    $s = $pdo->prepare("SELECT client_id, client_secret FROM oauth_senders WHERE provider = :prov LIMIT 1");
                    $s->execute([':prov' => $provider]);
                    $r = $s->fetch(PDO::FETCH_ASSOC);
                    if ($r) {
                        $result['client_id'] = $result['client_id'] ?: ($r['client_id'] ?? '');
                        $result['client_secret'] = $result['client_secret'] ?: ($r['client_secret'] ?? '');
                    }
                }
            }
        } catch (Exception $e) {
            // ignore
        }

        return $result;
    }
}

if (!function_exists('oauth_client_id')) {
    /**
     * Convenience helper to return the OAuth client_id for a provider.
     *
     * @param string $provider
     * @return string
     */
    function oauth_client_id($provider = 'google') {
        $c = get_oauth_client($provider);
        return $c['client_id'] ?? '';
    }
}

if (!function_exists('oauth_client_secret')) {
    /**
     * Convenience helper to return the OAuth client_secret for a provider.
     *
     * @param string $provider
     * @return string
     */
    function oauth_client_secret($provider = 'google') {
        $c = get_oauth_client($provider);
        return $c['client_secret'] ?? '';
    }
}

?>


