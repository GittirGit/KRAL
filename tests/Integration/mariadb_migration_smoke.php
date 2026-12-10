<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Kral\Domain\Queue\QueueTaskRepository;
use Kral\Infrastructure\Database\Connection;
use Kral\Infrastructure\Queue\PdoOutboxRepository;
use Kral\Infrastructure\Queue\PdoQueueTaskRepository;

$root = dirname(__DIR__, 2);
$env = getenv();
if (!is_array($env)) {
    throw new RuntimeException('Process environment is unavailable.');
}
$env['KRAL_ALLOW_MIGRATIONS'] = 'true';
$env['DB_HOST'] = '127.0.0.1';
$env['DB_PORT'] = '3306';
$env['DB_NAME'] = 'kral';
$env['DB_USER'] = 'kral_app';
$env['DB_PASSWORD'] = 'kral_ci_password';
foreach (['KRAL_ALLOW_MIGRATIONS', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $name) {
    putenv($name . '=' . $env[$name]);
    $_ENV[$name] = $env[$name];
}

$runMigration = static function (array $environment, string $root): array {
    $pipes = [];
    $process = proc_open([PHP_BINARY, $root . '/bin/migrate.php'], [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes, $root, $environment);
    if (!is_resource($process)) {
        throw new RuntimeException('MariaDB migration subprocess could not start.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return ['exit' => proc_close($process), 'stdout' => (string) $stdout, 'stderr' => (string) $stderr];
};

$first = $runMigration($env, $root);
if ($first['exit'] !== 0) {
    throw new RuntimeException('MariaDB clean-schema migration failed: ' . substr($first['stderr'], 0, 500));
}
$second = $runMigration($env, $root);
if ($second['exit'] !== 0 || !str_contains($second['stdout'], 'Already applied:')) {
    throw new RuntimeException('MariaDB migration second-run idempotency failed.');
}

$pdo = Connection::fromEnvironment(require $root . '/config/db.php');
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
if (!str_contains(strtolower($version), 'mariadb') || !str_starts_with($version, '10.5.')) {
    throw new RuntimeException('Expected MariaDB 10.5, got ' . $version);
}

$migrations = $pdo->query("SELECT version,status FROM schema_migrations ORDER BY version")->fetchAll(PDO::FETCH_KEY_PAIR);
if (count($migrations) !== 4 || count(array_filter($migrations, static fn (string $status): bool => $status === 'applied')) !== 4) {
    throw new RuntimeException('Not all four MariaDB migrations were recorded as applied.');
}

$queue1 = new PdoQueueTaskRepository($pdo);
$pdo2 = Connection::fromEnvironment(require $root . '/config/db.php');
$pdo2->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$queue2 = new PdoQueueTaskRepository($pdo2);
$now = gmdate('Y-m-d H:i:s');

if (!$queue1->enqueue('generation.mariadb', 9001, 'mariadb:queue:9001', $now, 3)) {
    throw new RuntimeException('MariaDB queue insert failed.');
}
$claimed = $queue1->claim($now, gmdate('Y-m-d H:i:s', time() + 120));
if ($claimed === null || $claimed->entityId !== 9001) {
    throw new RuntimeException('MariaDB native prepared queue claim failed.');
}
if ($queue2->claim($now, gmdate('Y-m-d H:i:s', time() + 120)) !== null) {
    throw new RuntimeException('A second MariaDB connection claimed an already leased task.');
}
if (!$queue1->complete($claimed->id, $claimed->leaseToken)) {
    throw new RuntimeException('MariaDB queue lease owner could not complete task.');
}

$outbox = new PdoOutboxRepository($pdo);
$pdo->beginTransaction();
if (!$outbox->append('mariadb:event:9002', 'generation.mariadb', 9002, 'mariadb:outbox:9002', ['id' => 9002], 2)) {
    $pdo->rollBack();
    throw new RuntimeException('MariaDB outbox append failed inside caller transaction.');
}
$pdo->commit();
if ($outbox->append('mariadb:event:9002', 'generation.mariadb', 9002, 'mariadb:outbox:9002', ['id' => 9002], 2)) {
    throw new RuntimeException('MariaDB outbox duplicate event was accepted.');
}
$nowMicro = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');
$leaseMicro = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+120 seconds')->format('Y-m-d H:i:s.u');
$message = $outbox->claim($nowMicro, $leaseMicro);
if ($message === null || $message->entityId !== 9002) {
    throw new RuntimeException('MariaDB outbox native prepared claim failed.');
}
if (!$outbox->markDelivered($message->id, $message->leaseToken, gmdate('Y-m-d H:i:s'))) {
    throw new RuntimeException('MariaDB outbox lease owner could not mark delivered.');
}

$foreignKeys = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()")->fetchColumn();
if ($foreignKeys < 15) {
    throw new RuntimeException('MariaDB migration foreign-key inventory is unexpectedly small.');
}

$checksum = hash_file('sha256', $root . '/database/migrations/001_core.sql');
$corrupt = $pdo->prepare("UPDATE schema_migrations SET checksum=:bad WHERE version='001_core.sql'");
$corrupt->execute(['bad' => str_repeat('a', 64)]);
$drift = $runMigration($env, $root);
if ($drift['exit'] === 0 || !str_contains($drift['stderr'], 'checksum mismatch')) {
    throw new RuntimeException('MariaDB migration checksum drift was not rejected.');
}
$restore = $pdo->prepare("UPDATE schema_migrations SET checksum=:checksum WHERE version='001_core.sql'");
$restore->execute(['checksum' => $checksum]);

echo "PASS: MariaDB 10.5 migrations, second-run idempotency, FK inventory, PDO native queue/outbox prepares, two-connection lease ownership and checksum drift rejection.\n";
