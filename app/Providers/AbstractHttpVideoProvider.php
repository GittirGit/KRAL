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