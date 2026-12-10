<?php
declare(strict_types=1);

use Kral\Application\Queue\OutboxRelay;
use Kral\Bootstrap;
use Kral\Infrastructure\Database\Connection;
use Kral\Infrastructure\Queue\PdoOutboxRepository;
use Kral\Infrastructure\Queue\PdoQueueTaskRepository;

$root = dirname(__DIR__);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

require $root . '/vendor/autoload.php';
Bootstrap::loadEnvironment($root);

if (getenv('KRAL_RUN_OUTBOX_RELAY') !== 'true') {
    fwrite(STDERR, "Blocked. Set KRAL_RUN_OUTBOX_RELAY=true only for an authorized KRAL cron/worker process.\n");
    exit(2);
}

try {
    $batch = filter_var(getenv('KRAL_OUTBOX_BATCH') ?: '20', FILTER_VALIDATE_INT);
    $lease = filter_var(getenv('KRAL_OUTBOX_LEASE_SECONDS') ?: '120', FILTER_VALIDATE_INT);
    if (!is_int($batch) || $batch < 1 || $batch > 100 || !is_int($lease) || $lease < 15 || $lease > 3600) {
        fwrite(STDERR, "Invalid bounded outbox relay configuration.\n");
        exit(2);
    }

    $pdo = Connection::fromEnvironment(require $root . '/config/db.php');
    $relay = new OutboxRelay(
        new PdoOutboxRepository($pdo),
        new PdoQueueTaskRepository($pdo),
        $lease
    );
    $stats = $relay->runBatch($batch);
    echo json_encode(['status' => 'ok', 'batch' => $batch, 'lease_seconds' => $lease, 'stats' => $stats], JSON_THROW_ON_ERROR) . PHP_EOL;
    exit(0);
} catch (Throwable) {
    error_log('[KRAL] Outbox relay failed; inspect the redacted worker logs.');
    fwrite(STDERR, "Outbox relay failed. Detailed exception data was not exposed.\n");
    exit(1);
}
