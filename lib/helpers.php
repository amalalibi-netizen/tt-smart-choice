<?php
/**
 * Fonctions utilitaires partagees (echappement, reponses JSON, CSRF, ...).
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

/**
 * Echappe une chaine pour un affichage HTML sur.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/**
 * Echappe une valeur pour un contexte JavaScript / JSON inline.
 */
function e_json($value): string
{
    $encoded = json_encode(
        $value,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );

    return $encoded === false ? 'null' : $encoded;
}

/**
 * Encode une reponse JSON et termine le script.
 *
 * @param array<string,mixed> $payload
 */
function json_response(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Reponse JSON d'erreur standardisee.
 *
 * @param array<string,string> $fields
 */
function json_error(string $code, string $message, int $status = 400, array $fields = []): void
{
    $error = [
        'code'    => $code,
        'message' => $message,
    ];

    if ($fields !== []) {
        $error['fields'] = $fields;
    }

    json_response(['success' => false, 'error' => $error], $status);
}

/**
 * Lit le corps de la requete et le decode en JSON.
 *
 * @return array<string,mixed>|null Null si le JSON est invalide.
 */
function read_json_body(): ?array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return null;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return null;
    }

    return $decoded;
}

/**
 * Retourne la methode HTTP courante en majuscules.
 */
function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/**
 * Indique si la requete courante provient d'un appel XHR / Fetch API.
 */
function is_ajax_request(): bool
{
    $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

    return $requestedWith === 'xmlhttprequest'
        || strtolower($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json'
        || strpos(strtolower($_SERVER['HTTP_CONTENT_TYPE'] ?? ''), 'application/json') === 0;
}

/**
 * Adresse IP du client (best effort, derriere un proxy on lit X-Forwarded-For).
 */
function client_ip(): string
{
    $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if ($forwarded !== '') {
        $parts = explode(',', $forwarded);
        $ip = trim($parts[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/* ------------------------------------------------------------------------- */
/* CSRF                                                                      */
/* ------------------------------------------------------------------------- */

/**
 * Retourne (et cree si necessaire) le jeton CSRF de la session.
 */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        start_session();
    }

    $ttl = (int) app_config('security.csrf_token_ttl', 7200);
    $token = $_SESSION['csrf_token'] ?? null;
    $issued = (int) ($_SESSION['csrf_token_issued_at'] ?? 0);

    if (!is_string($token) || $token === '' || ($issued + $ttl) < time()) {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_issued_at'] = time();
    }

    return $token;
}

/**
 * Verifie le jeton CSRF fourni par le client.
 */
function csrf_check(?string $token): bool
{
    if (!is_string($token) || $token === '') {
        return false;
    }

    $expected = csrf_token();
    $length    = strlen($token);

    return $length === strlen($expected) && hash_equals($expected, $token);
}

/**
 * Demarre la session avec des parametres raisonnables.
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // En CLI (tests) ou si des en-tetes ont deja ete envoyes, on demarre
    // simplement la session sans modifier les parametres de cookie.
    if (headers_sent()) {
        @session_start();

        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/* ------------------------------------------------------------------------- */
/* Configuration                                                             */
/* ------------------------------------------------------------------------- */

/**
 * Lit une valeur de configuration avec notation pointee.
 *
 * @return mixed
 */
function app_config(string $path, $default = null)
{
    static $config = null;

    if ($config === null) {
        $config = app_config_all();
    }

    $node = $config;
    foreach (explode('.', $path) as $segment) {
        if (!is_array($node) || !array_key_exists($segment, $node)) {
            return $default;
        }
        $node = $node[$segment];
    }

    return $node;
}

/**
 * Charge la configuration (config/config.php) en surcouchant avec .env.
 *
 * @return array<string,mixed>
 */
function app_config_all(): array
{
    static $loaded = false;
    static $data = [];

    if ($loaded) {
        return $data;
    }

    $loaded = true;
    $base   = require dirname(__DIR__) . '/config/config.php';
    $env    = read_env_file(dirname(__DIR__) . '/.env');

    /*
     * Priorite de resolution : variable d'environnement du systeme, puis
     * fichier .env, puis valeur par defaut de config/config.php.
     * Les variables d'environnement permettent notamment de lancer un serveur
     * de test en mode demonstration (DB_HOST / DB_PORT invalides).
     */
    $lookup = static function (string $name, $fallback) use ($env) {
        $system = getenv($name);
        if ($system !== false && $system !== '') {
            return $system;
        }

        if (array_key_exists($name, $env) && $env[$name] !== '') {
            return $env[$name];
        }

        return $fallback;
    };

    $map = [
        'app.env'            => $lookup('APP_ENV', $base['app']['env']),
        'app.debug'          => filter_var($lookup('APP_DEBUG', $base['app']['debug']), FILTER_VALIDATE_BOOLEAN),
        'app.name'           => $lookup('APP_NAME', $base['app']['name']),
        'app.timezone'       => $lookup('APP_TIMEZONE', $base['app']['timezone']),
        'database.host'      => $lookup('DB_HOST', $base['database']['host']),
        'database.port'      => (int) $lookup('DB_PORT', $base['database']['port']),
        'database.name'      => $lookup('DB_NAME', $base['database']['name']),
        'database.user'      => $lookup('DB_USER', $base['database']['user']),
        'database.pass'      => $lookup('DB_PASS', $base['database']['pass']),
        'database.charset'   => $lookup('DB_CHARSET', $base['database']['charset']),
        'database.auto_init' => filter_var($lookup('DB_AUTO_INIT', $base['database']['auto_init']), FILTER_VALIDATE_BOOLEAN),
        'database.timeout'   => (int) $lookup('DB_TIMEOUT', $base['database']['timeout']),
        'storage.dir'        => $lookup('STORAGE_DIR', $base['storage']['dir']),
        'security.csrf_token_ttl'        => (int) $lookup('CSRF_TOKEN_TTL', $base['security']['csrf_token_ttl']),
        'security.contact_rate_limit'    => (int) $lookup('CONTACT_RATE_LIMIT', $base['security']['contact_rate_limit']),
        'security.contact_rate_window'   => (int) $lookup('CONTACT_RATE_WINDOW', $base['security']['contact_rate_window']),
        'security.form_min_fill_seconds' => (int) $lookup('FORM_MIN_FILL_SECONDS', $base['security']['form_min_fill_seconds']),
    ];

    foreach ($map as $path => $value) {
        $segments = explode('.', $path);
        $ref      = &$base;
        foreach ($segments as $i => $segment) {
            if ($i === count($segments) - 1) {
                $ref[$segment] = $value;
                break;
            }
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }
        unset($ref);
    }

    date_default_timezone_set((string) $base['app']['timezone']);
    mb_internal_encoding('UTF-8');

    $data = $base;

    return $data;
}

/**
 * Parse un fichier .env simple (KEY=VALUE).
 *
 * @return array<string,string>
 */
function read_env_file(string $path): array
{
    if (!is_readable($path)) {
        return [];
    }

    $values = [];
    $lines  = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        if (strlen($value) >= 2
            && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if ($key !== '') {
            $values[$key] = $value;
        }
    }

    return $values;
}

/* ------------------------------------------------------------------------- */
/* Stockage                                                                  */
/* ------------------------------------------------------------------------- */

/**
 * Chemin absolu du dossier de stockage (avec repli sur le dossier temporaire).
 */
function storage_path(string $relative = ''): string
{
    $dir  = (string) app_config('storage.dir', 'storage');
    $base = dirname(__DIR__) . DIRECTORY_SEPARATOR . $dir;

    // Le dossier configure est cree a la volee s'il n'existe pas encore.
    if (!is_dir($base)) {
        @mkdir($base, 0775, true);
    }

    // Repli : dossier temporaire du systeme si l'ecriture est impossible.
    if (!is_dir($base)) {
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tt-smart-choice';

        if (!is_dir($base)) {
            @mkdir($base, 0775, true);
        }
    }

    return $relative === '' ? $base : $base . DIRECTORY_SEPARATOR . ltrim($relative, '/\\');
}

/**
 * Limite de debit simple basee sur un fichier JSON.
 *
 * @return bool True si l'appel est autorise.
 */
function rate_limit(string $bucket, int $maxAttempts, int $windowSeconds): bool
{
    if ($maxAttempts <= 0) {
        return true;
    }

    $file = storage_path('logs/ratelimit-' . preg_replace('/[^a-z0-9_-]/i', '_', $bucket) . '.json');
    $dir  = dirname($file);

    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $now  = time();

    $entries = [];
    if (is_readable($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) {
            $entries = array_values(array_filter($decoded, static fn ($ts) => is_int($ts) && ($now - $ts) < $windowSeconds));
        }
    }

    if (count($entries) >= $maxAttempts) {
        return false;
    }

    $entries[] = $now;
    @file_put_contents($file, json_encode($entries), LOCK_EX);

    return true;
}

/**
 * Formate un montant en dinars tunisiens.
 */
function format_tnd(float $amount): string
{
    return number_format($amount, 2, ',', ' ') . ' TND';
}

/**
 * Formate un nombre entier avec des separateurs de milliers.
 */
function format_int(int $value): string
{
    return number_format($value, 0, ',', ' ');
}
