<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Kral\Providers\Registry\AdapterRegistry;

$productionRegistry = new AdapterRegistry(false);
$mock = $productionRegistry->get('mock');
$validation = $mock->validate(['prompt' => 'Test prompt'], []);
if (!$validation->valid) {
    throw new RuntimeException('Valid prompt was rejected.');
}
if ($mock->estimate(['prompt' => 'Test'], [])->known !== false) {
    throw new RuntimeException('Mock provider must never publish a fake price.');
}
$blocked = false;
try {
    $mock->submit(['prompt' => 'Test'], 'production-key', []);
} catch (RuntimeException) {
    $blocked = true;
}
if (!$blocked) {
    throw new RuntimeException('Mock provider must be blocked outside tests.');
}
$testRegistry = new AdapterRegistry(true);
$testAdapter = $testRegistry->get('mock');
$first = $testAdapter->submit(['prompt' => 'Test'], 'same-idempotency-key', []);
$second = $testAdapter->submit(['prompt' => 'Test'], 'same-idempotency-key', []);
if (!$first->accepted || $first->externalTaskId !== $second->externalTaskId) {
    throw new RuntimeException('Mock idempotency key did not produce a stable task ID.');
}
if ($testAdapter->poll((string) $first->externalTaskId, [])->resultUrl !== null) {
    throw new RuntimeException('Mock adapter must not fabricate a downloadable video URL.');
}
echo "PASS: provider contract, production mock guard and deterministic test idempotency.\n";