<?php
declare(strict_types=1);

/**
 * BurnSlip API — create / status / reveal.
 *
 * Zero-knowledge: we store base64 ciphertext + IV only. The AES key never reaches
 * this server (it lives in the recipient's URL fragment). "reveal" is the burn:
 * it returns the ciphertext and deletes the row in the same transaction, so a
 * secret can be read exactly once.
 */

require __DIR__ . '/lib/bootstrap.php';

ot_security_headers();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    ot_json(['error' => 'method_not_allowed'], 405);
}

// Our own pages always send JSON from this site. Refusing anything else means another
// website can't make a visitor's browser call this API.
if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0
    || in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '', ['cross-site', 'same-site'], true)) {
    ot_json(['error' => 'bad_request'], 400);
}

$raw = (string) file_get_contents('php://input', false, null, 0, OT_MAX_BODY + 1);
if (strlen($raw) > OT_MAX_BODY) {
    ot_json(['error' => 'too_large', 'message' => 'That secret is too large.'], 413);
}
$body = json_decode($raw, true, 4);
if (!is_array($body)) {
    ot_json(['error' => 'bad_request'], 400);
}

switch ($_GET['action'] ?? '') {
    case 'create':
        ot_create($body);
        break;
    case 'status':
        ot_status($body);
        break;
    case 'reveal':
        ot_reveal($body);
        break;
    default:
        ot_json(['error' => 'unknown_action'], 404);
}

/** Byte length of strict base64, or 0 when it isn't. */
function ot_b64_len($s): int
{
    $raw = is_string($s) ? base64_decode($s, true) : false;
    return $raw !== false && base64_encode($raw) === $s ? strlen($raw) : 0;
}

function ot_valid_id($id): bool
{
    return is_string($id) && preg_match('#^[A-Za-z0-9_-]{22}$#D', $id) === 1;
}

/** What we store to recognise the link's holder later, or '' when the proof is missing or malformed. */
function ot_proof_hash(array $b): string
{
    $proof = $b['proof'] ?? null;
    return is_string($proof) && preg_match('#^[A-Za-z0-9_-]{43}$#D', $proof) === 1 ? hash('sha256', $proof) : '';
}

/** Links made before 2.3.0 have no proof stored, and open without one until the last expires. */
function ot_has_proof(array $row, array $b): bool
{
    return $row['proof'] === null || hash_equals($row['proof'], ot_proof_hash($b));
}

/** Stops unless the caller holds the whole link. An id alone (from a log, say) is not enough. */
function ot_require_proof(array $row, array $b): void
{
    if (!ot_has_proof($row, $b)) {
        ot_json(['error' => 'wrong_key', 'message' => 'That link is incomplete. The secret has not been opened.'], 403);
    }
}

function ot_create(array $b): void
{
    $ciphertext = $b['ciphertext'] ?? '';
    $iv         = $b['iv'] ?? '';
    $ttl        = $b['ttl'] ?? OT_DEFAULT_TTL;
    $hasPass    = !empty($b['has_passphrase']) ? 1 : 0;

    if (ot_b64_len($ciphertext) <= 16 || strlen($ciphertext) > OT_MAX_CIPHERTEXT_B64) { // 16 = the GCM tag alone
        ot_json(['error' => 'invalid_ciphertext'], 400);
    }
    if (ot_b64_len($iv) !== 12) {
        ot_json(['error' => 'invalid_iv'], 400);
    }
    // Never guess: a silent default could keep a secret longer than the sender asked.
    if (!is_int($ttl) || !array_key_exists($ttl, OT_TTL_OPTIONS)) {
        ot_json(['error' => 'invalid_ttl', 'allowed' => array_keys(OT_TTL_OPTIONS)], 400);
    }
    $proof = ot_proof_hash($b);
    if ($proof === '') {
        ot_json(['error' => 'invalid_proof', 'message' => 'BurnSlip was just updated. Copy your text, refresh this page and try again.'], 400);
    }
    $size = strlen($ciphertext);
    if (!ot_rate_ok('c', OT_RATE_LIMIT, 1 + intdiv($size, OT_LARGE))) {
        ot_json([
            'error'   => 'rate_limited',
            'message' => 'Too many secrets created from your network in the last hour. Please try again shortly.',
        ], 429);
    }

    $db  = ot_db();
    $now = time();
    $id  = ot_random_id();

    // Together these bound the disk: short secrets by their count, longer ones by an hourly budget
    // that a flood can use up without stopping anyone from sending a password.
    if ((int) $db->query('SELECT COUNT(*) FROM secrets')->fetchColumn() >= OT_MAX_STORED) {
        error_log('BurnSlip: secret store is full, refusing new secrets');
        ot_json(['error' => 'busy', 'message' => 'BurnSlip is over capacity right now. Please try again shortly.'], 503);
    }
    if ($size > OT_SMALL && !ot_count('b:all', OT_LARGE_BUDGET, $size)) {
        error_log('BurnSlip: hourly budget for long secrets is used up');
        ot_json(['error' => 'busy', 'message' => 'BurnSlip is busy, so only secrets under about 6,000 characters can be sent right now. Please try again within the hour.'], 503);
    }

    for ($attempt = 0; $attempt < 4; $attempt++) {
        try {
            $stmt = $db->prepare(
                'INSERT INTO secrets (id, ciphertext, iv, has_passphrase, created_at, expires_at, proof)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$id, $ciphertext, $iv, $hasPass, $now, $now + $ttl, $proof]);
            break;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' && $attempt < 3) {
                $id = ot_random_id(); // astronomically rare collision — retry
                continue;
            }
            throw $e;
        }
    }

    ot_stat_inc('created');
    ot_json(['id' => $id, 'expires_at' => $now + $ttl, 'ttl' => $ttl]);
}

function ot_status(array $b): void
{
    $id = $b['id'] ?? '';
    if (!ot_valid_id($id)) {
        ot_json(['exists' => false]);
    }
    ot_limit_reads();

    $db   = ot_db();
    $stmt = $db->prepare('SELECT has_passphrase, expires_at, proof FROM secrets WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        ot_json(['exists' => false]);
    }
    if ((int) $row['expires_at'] < time()) {
        $del = $db->prepare('DELETE FROM secrets WHERE id = ?');
        $del->execute([$id]);
        ot_json(['exists' => false, 'expired' => true]);
    }

    ot_require_proof($row, $b);
    ot_json(['exists' => true, 'has_passphrase' => (int) $row['has_passphrase'] === 1]);
}

function ot_reveal(array $b): void
{
    $id = $b['id'] ?? '';
    if (!ot_valid_id($id)) {
        ot_json(['gone' => true]);
    }
    ot_limit_reads();

    $db = ot_db();
    $db->beginTransaction();
    try {
        $stmt = $db->prepare(
            'SELECT ciphertext, iv, has_passphrase, expires_at, proof FROM secrets WHERE id = ? FOR UPDATE'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            $db->commit();
            ot_json(['gone' => true]);
        }

        if (!ot_has_proof($row, $b)) {
            $db->commit();
            ot_require_proof($row, $b);
        }

        // Single-use: burn it now, no matter what. A second reader gets nothing.
        $del = $db->prepare('DELETE FROM secrets WHERE id = ?');
        $del->execute([$id]);
        $db->commit();
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }

    if ((int) $row['expires_at'] < time()) {
        ot_json(['gone' => true, 'expired' => true]);
    }

    ot_stat_inc('viewed');
    ot_json([
        'ciphertext'     => $row['ciphertext'],
        'iv'             => $row['iv'],
        'has_passphrase' => (int) $row['has_passphrase'] === 1,
    ]);
}

function ot_limit_reads(): void
{
    if (!ot_rate_ok('r', OT_READ_LIMIT)) {
        ot_json([
            'error'   => 'rate_limited',
            'message' => 'Too many requests from your network. Your secret has not been opened. Please try again shortly.',
        ], 429);
    }
}

/** Counts this call against the caller's networks. $kind keeps creates and reads apart; a costly call counts as several. */
function ot_rate_ok(string $kind, int $limit, int $cost = 1): bool
{
    foreach (ot_client_nets() as $net => $times) {
        if (!ot_count($kind . ':' . $net, $limit * $times, $cost)) {
            return false;
        }
    }
    return true;
}

/** Adds to this hour's count for $key, and says whether it's still within the limit. */
function ot_count(string $key, int $limit, int $cost): bool
{
    try {
        $db     = ot_db();
        $window = intdiv(time(), 3600);

        $ins = $db->prepare(
            'INSERT INTO rate_limits (ip, window_start, count) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE count = count + VALUES(count)'
        );
        $ins->execute([$key, $window, $cost]);

        $sel = $db->prepare('SELECT count FROM rate_limits WHERE ip = ? AND window_start = ?');
        $sel->execute([$key, $window]);

        return (int) $sel->fetchColumn() <= $limit;
    } catch (\Throwable $e) {
        return true; // never let the limiter take down the create path
    }
}
