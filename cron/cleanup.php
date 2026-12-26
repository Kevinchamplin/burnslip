<?php
declare(strict_types=1);

/**
 * BurnSlip TTL sweeper. Deletes expired (never-opened) secrets and stale
 * rate-limit rows. Run hourly from cron: php cron/cleanup.php
 * It sits outside the web root and refuses to run over the web anyway.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../public/lib/bootstrap.php';

$db  = ot_db();
$now = time();

$secrets = $db->prepare('DELETE FROM secrets WHERE expires_at < ?');
$secrets->execute([$now]);

$rates = $db->prepare('DELETE FROM rate_limits WHERE window_start < ?');
$rates->execute([intdiv($now, 3600) - 2]);

fwrite(STDOUT, sprintf(
    "[%s] purged %d expired secrets, %d stale rate rows\n",
    date('c'),
    $secrets->rowCount(),
    $rates->rowCount()
));
