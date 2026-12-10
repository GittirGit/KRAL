<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Http;
interface JsonTransport{public function request(string $method,string $url,array $headers,?array $payload=null):array;}
