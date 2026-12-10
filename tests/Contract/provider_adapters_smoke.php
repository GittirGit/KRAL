<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__) . '/Fixtures/FakeJsonTransport.php';

use Kral\Infrastructure\Http\ProviderHttpException;
use Kral\Providers\Alibaba\WanVideoProvider;
use Kral\Providers\BytePlus\BytePlusVideoProvider;

$byteTransport = new FakeJsonTransport([
    ['status' => 200, 'json' => ['id' => 'bp-task-123']],
    ['status' => 200, 'json' => ['status' => 'succeeded', 'content' => ['video_url' => 'https://media.example.test/bp.mp4']]],
]);
$byte = new BytePlusVideoProvider($byteTransport, 'https://ark.ap-southeast.bytepluses.com/api/v3', 'test-key-not-real');
$byteOffer = ['external_model_id' => 'dreamina-seedance-2-5-260628', 'allowed_result_hosts' => ['media.example.test']];
$byteInput = ['prompt' => 'A red car driving through a city at dusk', 'duration' => 5, 'resolution' => '720p', 'aspect_ratio' => '16:9'];
$submitted = $byte->submit($byteInput, 'job-idempotency-1', $byteOffer);
if (!$submitted->accepted || $submitted->externalTaskId !== 'bp-task-123') {
    throw new RuntimeException('BytePlus submit mapping failed.');
}
$byteStatus = $byte->poll('bp-task-123', $byteOffer);
if ($byteStatus->state !== 'succeeded' || $byteStatus->resultUrl !== 'https://media.example.test/bp.mp4') {
    throw new RuntimeException('BytePlus poll mapping failed.');
}
$bpRequest = $byteTransport->requests[0];
if ($bpRequest['payload']['model'] !== $byteOffer['external_model_id'] || $bpRequest['payload']['duration'] !== 5
    || $bpRequest['url'] !== 'https://ark.ap-southeast.bytepluses.com/api/v3/contents/generations/tasks') {
    throw new RuntimeException('BytePlus request contract mismatch.');
}

$wanTransport = new FakeJsonTransport([
    ['status' => 200, 'json' => ['output' => ['task_id' => 'wan-task-456', 'task_status' => 'PENDING']]],
    ['status' => 200, 'json' => ['output' => ['task_id' => 'wan-task-456', 'task_status' => 'SUCCEEDED', 'video_url' => 'https://media.example.test/wan.mp4']]],
]);
$wan = new WanVideoProvider($wanTransport, 'https://workspace123.ap-southeast-1.maas.aliyuncs.com', 'test-key-not-real');
$wanOffer = ['external_model_id' => 'wan3.0-video', 'allowed_result_hosts' => ['media.example.test']];
$wanInput = ['prompt' => 'A paper boat floating on a quiet river', 'duration' => 5, 'resolution' => '480p', 'aspect_ratio' => '16:9'];
$wanSubmit = $wan->submit($wanInput, 'job-idempotency-2', $wanOffer);
if (!$wanSubmit->accepted || $wanSubmit->externalTaskId !== 'wan-task-456') {
    throw new RuntimeException('Wan submit mapping failed.');
}
$wanStatus = $wan->poll('wan-task-456', $wanOffer);
if ($wanStatus->state !== 'succeeded' || $wanStatus->resultUrl !== 'https://media.example.test/wan.mp4') {
    throw new RuntimeException('Wan poll mapping failed.');
}
$wanRequest = $wanTransport->requests[0];
if (!in_array('X-DashScope-Async: enable', $wanRequest['headers'], true)
    || $wanRequest['payload']['model'] !== 'wan3.0-video'
    || $wanRequest['url'] !== 'https://workspace123.ap-southeast-1.maas.aliyuncs.com/api/v1/services/aigc/video-generation/video-synthesis') {
    throw new RuntimeException('Wan async request contract mismatch.');
}

$unknownTransport = new FakeJsonTransport([new ProviderHttpException(0, 'timeout', true)]);
$unknownByte = new BytePlusVideoProvider($unknownTransport, 'https://ark.ap-southeast.bytepluses.com/api/v3', 'test-key-not-real');
$unknown = $unknownByte->submit($byteInput, 'job-idempotency-3', $byteOffer);
if (!$unknown->acceptanceUnknown || $unknown->accepted) {
    throw new RuntimeException('Ambiguous provider acceptance must not be retried as a confirmed failure.');
}

$badHostRejected = false;
try {
    new BytePlusVideoProvider($byteTransport, 'https://example.com/api/v3', 'test-key-not-real');
} catch (RuntimeException) {
    $badHostRejected = true;
}
if (!$badHostRejected) {
    throw new RuntimeException('BytePlus adapter accepted an unapproved API host.');
}

$untrustedTransport = new FakeJsonTransport([
    ['status' => 200, 'json' => ['status' => 'succeeded', 'video_url' => 'https://attacker.example.test/fake.mp4']],
]);
$untrustedByte = new BytePlusVideoProvider($untrustedTransport, 'https://ark.ap-southeast.bytepluses.com/api/v3', 'test-key-not-real');
$untrusted = $untrustedByte->poll('bp-task-untrusted', $byteOffer);
if ($untrusted->state !== 'review_required' || $untrusted->resultUrl !== null) {
    throw new RuntimeException('Unapproved provider output URL was not blocked.');
}

$factory = Kral\Providers\Registry\ProviderRegistryFactory::fromEnvironment(false);
if ($factory->keys() !== ['mock']) {
    throw new RuntimeException('No real provider may be activated by default.');
}

$transportRejected = false;
try {
    (new Kral\Infrastructure\Http\CurlJsonTransport(['ark.ap-southeast.bytepluses.com']))
        ->request('GET', 'http://127.0.0.1:8001/', [], null);
} catch (RuntimeException) {
    $transportRejected = true;
}
if (!$transportRejected) {
    throw new RuntimeException('HTTP or non-allowlisted host was not rejected before network access.');
}

echo "PASS: BytePlus/Wan contract mapping, async header, ambiguous acceptance, host allowlists and disabled-by-default registry.\n";