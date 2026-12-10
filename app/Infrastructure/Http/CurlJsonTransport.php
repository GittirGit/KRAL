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