<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Http;
use JsonException;
use RuntimeException;
final class CurlJsonTransport implements JsonTransport
{
    /** @param list<string> $allowedHosts */
    public function __construct(private readonly array $allowedHosts, private readonly int $maxResponseBytes = 1_048_576) {}

    public function request(string $method, string $url, array $headers, ?array $payload = null): array
    {
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !isset($parts['host'])
            || !in_array(strtolower($parts['host']), $this->allowedHosts, true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new RuntimeException('Provider URL is outside the configured HTTPS host allowlist.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL extension is required for provider requests.');
        }
        $method = strtoupper($method);
        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new RuntimeException('Unsupported provider HTTP method.');
        }
        $encoded = null;
        if ($payload !== null) {
            try {
                $encoded = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            } catch (JsonException $exception) {
                throw new RuntimeException('Provider request JSON could not be encoded.', 0, $exception);
            }
            $headers[] = 'Content-Type: application/json';
        }

        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Could not initialize secure HTTP transport.');
        }
        $body = '';
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => function ($curl, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > $this->maxResponseBytes) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if ($encoded !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $encoded);
        }
        $ok = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $errorNumber = curl_errno($handle);
        curl_close($handle);

        if ($ok === false) {
            $unknown = $method === 'POST' && ($status === 0 || $status >= 200);
            throw new ProviderHttpException($status, $errorNumber === CURLE_OPERATION_TIMEDOUT ? 'timeout' : 'transport_error', $unknown);
        }
        try {
            $json = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ProviderHttpException($status, 'invalid_provider_response', $method === 'POST' && $status >= 200 && $status < 300);
        }
        if (!is_array($json)) {
            throw new ProviderHttpException($status, 'invalid_provider_response', $method === 'POST' && $status >= 200 && $status < 300);
        }
        if ($status < 200 || $status >= 300) {
            $code = $json['code'] ?? $json['error']['code'] ?? 'provider_http_error';
            $safeCode = is_string($code) && preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $code) ? $code : 'provider_http_error';
            throw new ProviderHttpException($status, $safeCode, $method === 'POST' && ($status === 0 || $status >= 500));
        }
        return ['status' => $status, 'json' => $json];
    }
}

--- C:\Users\salih\Desktop\projeler\KRAL\tests\Contract\provider_contract_smoke.php contents: ---
[Reading 36 lines from start (total: 36 lines, 0 remaining)]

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

--- C:\Users\salih\Desktop\projeler\KRAL\tests\Contract\provider_adapters_smoke.php contents: ---
[Reading 96 lines from start (total: 96 lines, 0 remaining)]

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

--- C:\Users\salih\Desktop\projeler\KRAL\tests\Fixtures\FakeJsonTransport.php contents: ---
[Reading 23 lines from start (total: 23 lines, 0 remaining)]

<?php
declare(strict_types=1);

use Kral\Infrastructure\Http\JsonTransport;

final class FakeJsonTransport implements JsonTransport
{
    public array $requests = [];
    public function __construct(private array $responses) {}

    public function request(string $method, string $url, array $headers, ?array $payload = null): array
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'payload' => $payload];
        $response = array_shift($this->responses);
        if ($response instanceof Throwable) {
            throw $response;
        }
        if (!is_array($response)) {
            throw new RuntimeException('Fake transport has no response fixture.');
        }
        return $response;
    }
}

--- C:\Users\salih\Desktop\projeler\KRAL\docs\model-integration\byteplus-wan.md contents: ---
[Reading 49 lines from start (total: 49 lines, 0 remaining)]

# BytePlus Seedance and Alibaba Wan adapters — 2026-12-10

## Status
- PHP adapters implemented behind VideoProvider contract.
- No credentials loaded, no external requests made, no provider activated.
- Seedance 2.5 and Wan 3.0 manifests are disabled candidates with unverified commercial terms and tariffs.
- Contract tests use a fake transport; they do not contact provider services.

## BytePlus ModelArk
- API base URL default: https://ark.ap-southeast.bytepluses.com/api/v3
- Create: POST /contents/generations/tasks
- Query: GET /contents/generations/tasks/{task_id}
- Auth: Bearer API key.
- Text content block: {type: text, text: prompt}.
- Image-to-video first-frame content block: image_url with role first_frame; media URL must match an offer-specific allowlist.
- Adapter maps id to external task ID and status/content.video_url to normalized provider status.
- No cancel endpoint or callback signature support has been enabled; callbacks are always treated as untrusted.
- Ambiguous submit timeout/accepted response without task ID returns acceptanceUnknown; caller must not retry blindly.
- Official quick start: https://docs.byteplus.com/en/docs/modelark/quick-start?redirect=1
- Official task creation: https://docs.byteplus.com/en/docs/ModelArk/create-video-generation-task-api
- Official task retrieval: https://docs.byteplus.com/en/docs/ModelArk/retrieve-video-generation-task

## Alibaba Model Studio Wan 3.0
- Base URL must be a documented workspace/region host; Singapore example: https://{WorkspaceId}.ap-southeast-1.maas.aliyuncs.com
- Create: POST /api/v1/services/aigc/video-generation/video-synthesis
- Header: X-DashScope-Async: enable
- Query: GET /api/v1/tasks/{task_id}
- Auth: Bearer DashScope API key.
- Request fields: model, input.prompt, optional input.media, parameters.resolution/ratio/duration.
- Status mapping: PENDING -> queued; RUNNING -> running; SUCCEEDED -> succeeded; FAILED -> failed; CANCELED -> cancelled; UNKNOWN -> review_required.
- Result video_url is temporary (official docs state 24 hours); transfer to KRAL private storage must be implemented before production delivery.
- Media URL host must be explicitly listed in the server-side offer allowlist. User-supplied arbitrary URLs are rejected.
- Cancel and trusted callback support are not implemented.
- Official API reference: https://www.alibabacloud.com/help/en/model-studio/wan3-video-generation-api-reference/

## Commercial and release conditions
1. Verify current model ID/version, regional availability, pricing and usage limits against the authenticated provider account.
2. Verify commercial output rights, resale terms, safety policy and data retention.
3. Verify each tariff with a dated official source and configure an approved tariff version.
4. Configure dedicated credentials in KRAL environment; do not add keys to repository.
5. Test with fake transport, then authorized sandbox/pilot with a hard budget.
6. Only after quality/cost/license approval, enable the offer through an audited admin action.

## Contract test coverage
- BytePlus submit and poll request/response mapping.
- Wan async header, submit and poll mapping.
- Ambiguous provider acceptance is represented explicitly.
- BytePlus API host is allowlisted.
- No live provider API calls are made by the tests.