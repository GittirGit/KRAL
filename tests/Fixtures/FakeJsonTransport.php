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