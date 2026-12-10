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