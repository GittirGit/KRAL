<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Http;
use RuntimeException;
final class ProviderHttpException extends RuntimeException{public function __construct(public readonly int $httpStatus,public readonly string $safeCode,public readonly bool $acceptanceUnknown=false){parent::__construct('Video provider request failed: '.$safeCode);}}
