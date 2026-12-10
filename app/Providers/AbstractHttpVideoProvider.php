<?php
declare(strict_types=1);

namespace Kral\Providers;

use Kral\Infrastructure\Http\JsonTransport;
use Kral\Providers\Contracts\CancelResult;
use Kral\Providers\Contracts\CostEstimate;
use Kral\Providers\Contracts\EventResult;
use Kral\Providers\Contracts\HealthResult;
use Kral\Providers\Contracts\ValidationResult;
use Kral\Providers\Contracts\VideoProvider;
use RuntimeException;

abstract class AbstractHttpVideoProvider implements VideoProvider
{
    public function __construct(
        protected readonly JsonTransport $transport,
        protected readonly string $baseUrl,
        protected readonly string $apiKey,
        array $allowedHosts
    ) {
        $parts = parse_url($baseUrl);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !isset($parts['host'])
            || !in_array(strtolower($parts['host']), $allowedHosts, true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || ($apiKey === '')) {
            throw new RuntimeException('Provider configuration is incomplete or outside the HTTPS allowlist.');
        }
    }

    public function validate(array $input, array $offer): ValidationResult
    {
        $errors = [];
        $prompt = $input['prompt'] ?? null;
        if (!is_string($prompt) || trim($prompt) === '' || mb_strlen($prompt) > 20_000) {
            $errors['prompt'] = 'Prompt must contain 1-20000 characters.';
        }
        if (!is_string($offer['external_model_id'] ?? null) || $offer['external_model_id'] === '') {
            $errors['model'] = 'Provider model identifier is missing.';
        }
        return new ValidationResult($errors === [], $errors);
    }

    public function estimate(array $input, array $tariff): CostEstimate
    {
        $fixed = $tariff['fixed_cost_usd_micro'] ?? null;
        if (!is_int($fixed) || $fixed < 0) {
            return new CostEstimate(false, null, 'A verified, versioned provider tariff is required.');
        }
        return new CostEstimate(true, $fixed);
    }

    public function cancel(string $externalTaskId, array $offer): CancelResult
    {
        return new CancelResult(false, false, 'cancel_not_supported');
    }

    public function normalizeCallback(string $rawBody, array $headers, array $offer): EventResult
    {
        return new EventResult(false, null, null, []);
    }

    public function health(array $offer): HealthResult
    {
        return new HealthResult('not_checked', null, 'Health checks are disabled until an authenticated, budget-safe probe is configured.');
    }

    protected function trustedResultUrl(mixed $url, array $offer): ?string
    {
        if (!is_string($url)) {
            return null;
        }
        $parts = parse_url($url);
        $allowed = $offer['allowed_result_hosts'] ?? [];
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !is_string($parts['host'] ?? null)
            || !is_array($allowed) || !in_array(strtolower($parts['host']), $allowed, true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || (isset($parts['port']) && $parts['port'] !== 443)) {
            return null;
        }
        return $url;
    }

    protected function post(string $path, array $payload, array $extraHeaders = []): array
    {
        return $this->transport->request('POST', rtrim($this->baseUrl, '/') . $path, array_merge([
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
        ], $extraHeaders), $payload)['json'];
    }

    protected function get(string $path): array
    {
        return $this->transport->request('GET', rtrim($this->baseUrl, '/') . $path, [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
        ])['json'];
    }
}

--- C:\Users\salih\Desktop\projeler\KRAL\app\Providers\BytePlus\BytePlusVideoProvider.php contents: ---
[Reading 146 lines from start (total: 146 lines, 0 remaining)]

<?php
declare(strict_types=1);

namespace Kral\Providers\BytePlus;

use InvalidArgumentException;
use Kral\Infrastructure\Http\JsonTransport;
use Kral\Infrastructure\Http\ProviderHttpException;
use Kral\Providers\AbstractHttpVideoProvider;
use Kral\Providers\Contracts\ProviderStatus;
use Kral\Providers\Contracts\SubmitResult;
use Kral\Providers\Contracts\ValidationResult;

final class BytePlusVideoProvider extends AbstractHttpVideoProvider
{
    private const HOST = 'ark.ap-southeast.bytepluses.com';

    public function __construct(JsonTransport $transport, string $baseUrl, string $apiKey)
    {
        parent::__construct($transport, $baseUrl, $apiKey, [self::HOST]);
    }

    public function key(): string
    {
        return 'byteplus';
    }

    public function validate(array $input, array $offer): ValidationResult
    {
        $base = parent::validate($input, $offer);
        $errors = $base->errors;
        $duration = $input['duration'] ?? 5;
        if (!is_int($duration) || $duration < 2 || $duration > 30) {
            $errors['duration'] = 'BytePlus duration must be between 2 and 30 seconds; model-specific limits may be narrower.';
        }
        $resolution = strtolower((string) ($input['resolution'] ?? '720p'));
        if (!in_array($resolution, ['480p', '720p', '1080p', '4k'], true)) {
            $errors['resolution'] = 'Unsupported BytePlus resolution value.';
        }
        $ratio = (string) ($input['aspect_ratio'] ?? '16:9');
        if (!in_array($ratio, ['16:9', '9:16', '1:1', '4:3', '3:4', '21:9', 'adaptive'], true)) {
            $errors['aspect_ratio'] = 'Unsupported BytePlus aspect ratio.';
        }
        if (isset($input['first_frame_url'])) {
            try {
                $this->validateMediaUrl((string) $input['first_frame_url'], $offer);
            } catch (InvalidArgumentException) {
                $errors['first_frame_url'] = 'First-frame URL is not an approved KRAL storage URL.';
            }
        }
        return new ValidationResult($errors === [], $errors);
    }

    public function submit(array $input, string $idempotencyKey, array $offer): SubmitResult
    {
        if ($idempotencyKey === '') {
            return new SubmitResult(false, null, 'idempotency_key_required');
        }
        $validation = $this->validate($input, $offer);
        if (!$validation->valid) {
            return new SubmitResult(false, null, 'invalid_input');
        }

        $content = [];
        if (isset($input['prompt']) && trim((string) $input['prompt']) !== '') {
            $content[] = ['type' => 'text', 'text' => trim((string) $input['prompt'])];
        }
        if (isset($input['first_frame_url'])) {
            $url = $this->validateMediaUrl((string) $input['first_frame_url'], $offer);
            $content[] = ['type' => 'image_url', 'image_url' => ['url' => $url], 'role' => 'first_frame'];
        }
        $payload = [
            'model' => $offer['external_model_id'],
            'content' => $content,
            'resolution' => strtolower((string) ($input['resolution'] ?? '720p')),
            'ratio' => (string) ($input['aspect_ratio'] ?? '16:9'),
            'duration' => (int) ($input['duration'] ?? 5),
        ];
        if (isset($input['watermark']) && is_bool($input['watermark'])) {
            $payload['watermark'] = $input['watermark'];
        }

        try {
            $response = $this->post('/contents/generations/tasks', $payload);
        } catch (ProviderHttpException $exception) {
            return new SubmitResult(false, null, $exception->safeCode, $exception->acceptanceUnknown);
        }
        $id = $response['id'] ?? null;
        if (!is_string($id) || $id === '') {
            return new SubmitResult(false, null, 'provider_task_id_missing', true);
        }
        return new SubmitResult(true, $id);
    }

    public function poll(string $externalTaskId, array $offer): ProviderStatus
    {
        if ($externalTaskId === '' || strlen($externalTaskId) > 190 || preg_match('/[^A-Za-z0-9_.-]/', $externalTaskId)) {
            return new ProviderStatus('failed', null, null, 'invalid_task_id');
        }
        try {
            $response = $this->get('/contents/generations/tasks/' . rawurlencode($externalTaskId));
        } catch (ProviderHttpException $exception) {
            return new ProviderStatus('review_required', null, null, $exception->safeCode);
        }
        $state = strtolower((string) ($response['status'] ?? 'unknown'));
        $mapped = match ($state) {
            'queued' => 'queued',
            'running' => 'running',
            'succeeded' => 'succeeded',
            'failed' => 'failed',
            'cancelled' => 'cancelled',
            'expired' => 'expired',
            default => 'review_required',
        };
        $url = $response['content']['video_url'] ?? $response['video_url'] ?? $response['output']['video_url'] ?? null;
        if (is_array($url)) {
            $url = $url['url'] ?? null;
        }
        if ($url === null && is_array($response['content'] ?? null)) {
            foreach ($response['content'] as $item) {
                if (is_array($item) && ($item['type'] ?? '') === 'video_url') {
                    $candidate = $item['video_url'] ?? $item['url'] ?? null;
                    $url = is_array($candidate) ? ($candidate['url'] ?? null) : $candidate;
                    break;
                }
            }
        }
        $safeUrl = $this->trustedResultUrl($url, $offer);
        if ($mapped === 'succeeded' && $safeUrl === null) {
            $mapped = 'review_required';
        }
        return new ProviderStatus($mapped, null, $safeUrl, isset($response['error']) && is_string($response['error']) ? 'provider_failed' : ($safeUrl === null && $state === 'succeeded' ? 'untrusted_result_url' : null));
    }

    private function validateMediaUrl(string $url, array $offer): string
    {
        $parts = parse_url($url);
        $allowed = $offer['allowed_media_hosts'] ?? [];
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !is_string($parts['host'] ?? null)
            || !is_array($allowed) || !in_array(strtolower($parts['host']), $allowed, true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new InvalidArgumentException('Media URL is not an approved KRAL storage URL.');
        }
        return $url;
    }
}

--- C:\Users\salih\Desktop\projeler\KRAL\app\Providers\Alibaba\WanVideoProvider.php contents: ---
[Reading 151 lines from start (total: 151 lines, 0 remaining)]

<?php
declare(strict_types=1);

namespace Kral\Providers\Alibaba;

use InvalidArgumentException;
use Kral\Infrastructure\Http\JsonTransport;
use Kral\Infrastructure\Http\ProviderHttpException;
use Kral\Providers\AbstractHttpVideoProvider;
use Kral\Providers\Contracts\ProviderStatus;
use Kral\Providers\Contracts\SubmitResult;
use Kral\Providers\Contracts\ValidationResult;

final class WanVideoProvider extends AbstractHttpVideoProvider
{
    private const HOST_PATTERN = '/^[a-z0-9-]+\.(?:ap-southeast-1|cn-beijing|us-east-1|ap-northeast-1|eu-central-1|cn-hongkong)\.maas\.aliyuncs\.com$/';

    public function __construct(JsonTransport $transport, string $baseUrl, string $apiKey)
    {
        $parts = parse_url($baseUrl);
        if (!is_array($parts) || !is_string($parts['host'] ?? null) || !preg_match(self::HOST_PATTERN, strtolower($parts['host']))) {
            throw new InvalidArgumentException('Alibaba Model Studio base URL must use a documented workspace and region host.');
        }
        parent::__construct($transport, $baseUrl, $apiKey, [strtolower($parts['host'])]);
    }

    public function key(): string
    {
        return 'alibaba-wan';
    }

    public function validate(array $input, array $offer): ValidationResult
    {
        $base = parent::validate($input, $offer);
        $errors = $base->errors;
        $duration = $input['duration'] ?? 5;
        if (!is_int($duration) || $duration < 2 || $duration > 30) {
            $errors['duration'] = 'Wan 3.0 supports 2-30 seconds; exact limits must match the selected model.';
        }
        $resolution = strtoupper((string) ($input['resolution'] ?? '480p'));
        if (!in_array($resolution, ['480P', '720P', '1080P'], true)) {
            $errors['resolution'] = 'Unsupported Wan 3.0 resolution.';
        }
        $media = $input['media'] ?? [];
        if (!is_array($media)) {
            $errors['media'] = 'Media input must be a list.';
        } else {
            foreach ($media as $index => $item) {
                if (!is_array($item) || !in_array($item['type'] ?? null, ['first_frame', 'last_frame', 'reference_image', 'reference_video', 'reference_audio'], true)) {
                    $errors['media_' . $index] = 'Unsupported media type.';
                    continue;
                }
                try {
                    $this->validateMediaUrl((string) ($item['url'] ?? ''), $offer);
                } catch (InvalidArgumentException) {
                    $errors['media_' . $index] = 'Media URL is not an approved KRAL storage URL.';
                }
            }
            $types = array_map(static fn (array $item): string => (string) ($item['type'] ?? ''), array_filter($media, 'is_array'));
            if (in_array('first_frame', $types, true) || in_array('last_frame', $types, true)) {
                if (array_diff($types, ['first_frame', 'last_frame']) !== []) {
                    $errors['media_combination'] = 'First/last frame mode cannot be mixed with reference media.';
                }
            }
        }
        return new ValidationResult($errors === [], $errors);
    }

    public function submit(array $input, string $idempotencyKey, array $offer): SubmitResult
    {
        if ($idempotencyKey === '') {
            return new SubmitResult(false, null, 'idempotency_key_required');
        }
        if (!$this->validate($input, $offer)->valid) {
            return new SubmitResult(false, null, 'invalid_input');
        }
        $inputPayload = ['prompt' => trim((string) $input['prompt'])];
        if (isset($input['media']) && $input['media'] !== []) {
            $inputPayload['media'] = array_map(fn (array $item): array => [
                'type' => $item['type'],
                'url' => $this->validateMediaUrl((string) $item['url'], $offer),
            ], $input['media']);
        }
        $parameters = [
            'resolution' => strtoupper((string) ($input['resolution'] ?? '480p')),
            'ratio' => (string) ($input['aspect_ratio'] ?? 'adaptive'),
            'duration' => (int) ($input['duration'] ?? 5),
        ];
        foreach (['audio', 'prompt_extend', 'watermark'] as $flag) {
            if (isset($input[$flag]) && is_bool($input[$flag])) {
                $parameters[$flag] = $input[$flag];
            }
        }
        try {
            $response = $this->post('/api/v1/services/aigc/video-generation/video-synthesis', [
                'model' => $offer['external_model_id'],
                'input' => $inputPayload,
                'parameters' => $parameters,
            ], ['X-DashScope-Async: enable']);
        } catch (ProviderHttpException $exception) {
            return new SubmitResult(false, null, $exception->safeCode, $exception->acceptanceUnknown);
        }
        $id = $response['output']['task_id'] ?? null;
        if (!is_string($id) || $id === '') {
            return new SubmitResult(false, null, 'provider_task_id_missing', true);
        }
        return new SubmitResult(true, $id);
    }

    public function poll(string $externalTaskId, array $offer): ProviderStatus
    {
        if ($externalTaskId === '' || strlen($externalTaskId) > 190 || preg_match('/[^A-Za-z0-9_.-]/', $externalTaskId)) {
            return new ProviderStatus('failed', null, null, 'invalid_task_id');
        }
        try {
            $response = $this->get('/api/v1/tasks/' . rawurlencode($externalTaskId));
        } catch (ProviderHttpException $exception) {
            return new ProviderStatus('review_required', null, null, $exception->safeCode);
        }
        $output = $response['output'] ?? [];
        $state = strtoupper((string) ($output['task_status'] ?? 'UNKNOWN'));
        $mapped = match ($state) {
            'PENDING' => 'queued',
            'RUNNING' => 'running',
            'SUCCEEDED' => 'succeeded',
            'FAILED' => 'failed',
            'CANCELED' => 'cancelled',
            'UNKNOWN' => 'review_required',
            default => 'review_required',
        };
        $url = $output['video_url'] ?? null;
        $safeUrl = $this->trustedResultUrl($url, $offer);
        if ($mapped === 'succeeded' && $safeUrl === null) {
            $mapped = 'review_required';
        }
        $error = isset($output['code']) && is_string($output['code']) ? 'provider_failed' : ($safeUrl === null && $state === 'SUCCEEDED' ? 'untrusted_result_url' : null);
        return new ProviderStatus($mapped, null, $safeUrl, $error);
    }

    private function validateMediaUrl(string $url, array $offer): string
    {
        $parts = parse_url($url);
        $allowed = $offer['allowed_media_hosts'] ?? [];
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !is_string($parts['host'] ?? null)
            || !is_array($allowed) || !in_array(strtolower($parts['host']), $allowed, true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new InvalidArgumentException('Media URL is not an approved KRAL storage URL.');
        }
        return $url;
    }
}

--- C:\Users\salih\Desktop\projeler\KRAL\app\Infrastructure\Http\CurlJsonTransport.php contents: ---
[Reading 89 lines from start (total: 89 lines, 0 remaining)]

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