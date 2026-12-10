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