<?php
declare(strict_types=1);

// An optional error-reporter.php beside config.php can send errors to your own tracker. Strip the secret's id and anything that points at
// the visitor first, so a report can never identify a link or a person.
if (preg_match('#^/s(/|\.php)#i', (string) ($_SERVER['REQUEST_URI'] ?? ''))) {
    $_SERVER['REQUEST_URI'] = '/s/[removed]';
    unset($_SERVER['QUERY_STRING'], $_SERVER['REDIRECT_QUERY_STRING'], $_SERVER['REDIRECT_URL']);
}
foreach (array_keys($_SERVER) as $k) { // keep only the headers this site reads
    if (strncmp((string) $k, 'HTTP_', 5) === 0 && !in_array($k, ['HTTP_HOST', 'HTTP_ACCEPT', 'HTTP_ORIGIN', 'HTTP_SEC_FETCH_SITE',
        'HTTP_X_FORWARDED_PROTO', 'HTTP_MCP_PROTOCOL_VERSION', 'HTTP_MCP_METHOD', 'HTTP_MCP_NAME'], true)) {
        unset($_SERVER[$k]);
    }
}
ini_set('zend.exception_ignore_args', '1'); // and no function arguments in a stack trace
if (is_file(dirname(__DIR__, 2) . '/error-reporter.php')) {
    require_once dirname(__DIR__, 2) . '/error-reporter.php';
}

/**
 * BurnSlip bootstrap: config, DB, security headers, shared helpers.
 * Included by every page and by api.php.
 */

// Some hosts inject a monitoring script into every page. We promise none, so turn it off.
if (function_exists('newrelic_disable_autorum')) {
    newrelic_disable_autorum();
}

const OT_VERSION            = '2.6.0';
const OT_BASE_URL           = 'https://burnslip.com';
const OT_MAX_CIPHERTEXT_B64 = 400100;  // 100,000 characters at 3 bytes each, plus padding and the GCM tag
const OT_MAX_BODY           = 410000;  // the largest create request, with room for its other fields
const OT_MAX_STORED         = 200000;  // unopened secrets held at once, so a flood can't fill the disk
const OT_LARGE              = 20000;   // every this many bytes counts as one more create call
const OT_SMALL              = 8192;    // passwords, keys, certificates and short notes: never held up by OT_LARGE_BUDGET
const OT_LARGE_BUDGET       = 50 * 1024 ** 2; // bytes of anything longer accepted per hour, from everyone together
const OT_RATE_LIMIT         = 100;     // create calls per network per hour
const OT_READ_LIMIT         = 1200;    // status and reveal calls per network per hour
const OT_DEFAULT_TTL        = 86400;   // 24 hours

const OT_TTL_OPTIONS = [
    300    => '5 minutes',
    3600   => '1 hour',
    86400  => '1 day',
    259200 => '3 days',
    604800 => '7 days',
];

function ot_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        // config.php lives at the app root, one level above the public/ docroot.
        $cfg = require __DIR__ . '/../../config.php';
    }
    return $cfg;
}

function ot_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = ot_config();
        $pdo = new PDO(
            "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
            $c['db_user'],
            $c['db_pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }
    return $pdo;
}

function ot_security_headers(): void
{
    header_remove('X-Powered-By');
    header('Cache-Control: no-store');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(), display-capture=(), browsing-topics=()');
    header(
        "Content-Security-Policy: default-src 'none'; " .
        "script-src 'self'; style-src 'self'; img-src 'self' data:; " .
        "font-src 'self'; connect-src 'self'; base-uri 'none'; " .
        "form-action 'none'; frame-ancestors 'none'; manifest-src 'self'; " .
        "require-trusted-types-for 'script'; trusted-types 'none'"
    );
    if (!empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) {
        header('Strict-Transport-Security: max-age=63072000; includeSubDomains');
    }
}

function ot_client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * The caller's networks, for rate limits, each with how many times the normal limit it gets.
 * One IPv6 customer holds a whole /64 and can often use a /48, so both are counted.
 */
function ot_client_nets(): array
{
    $bin = @inet_pton(ot_client_ip());
    if ($bin === false || strlen($bin) !== 16) {
        return [ot_client_ip() => 1];
    }
    if (strncmp($bin, str_repeat("\0", 10) . "\xff\xff", 12) === 0) { // an IPv4 address written as IPv6
        return [inet_ntop(substr($bin, 12)) => 1];
    }
    $net = fn (int $bytes): string => inet_ntop(str_pad(substr($bin, 0, $bytes), 16, "\0")) . '/' . $bytes * 8;
    return [$net(8) => 1, $net(6) => 10];
}

function ot_random_id(): string
{
    return rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
}

function ot_json($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function ot_stat(string $k): int
{
    try {
        $stmt = ot_db()->prepare('SELECT v FROM stats WHERE k = ?');
        $stmt->execute([$k]);
        return (int) ($stmt->fetchColumn() ?: 0);
    } catch (\Throwable $e) {
        return 0;
    }
}

function ot_stat_inc(string $k): void
{
    try {
        $stmt = ot_db()->prepare('INSERT INTO stats (k, v) VALUES (?, 1) ON DUPLICATE KEY UPDATE v = v + 1');
        $stmt->execute([$k]);
    } catch (\Throwable $e) {
        // stats are best-effort; never block the user path
    }
}
