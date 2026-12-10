<?php
declare(strict_types=1);
namespace Kral\Domain\Queue;
final readonly class OutboxMessage
{
 public function __construct(public int $id,public string $eventKey,public string $taskKind,public int $entityId,public string $dedupeKey,public array $payload,public int $attempts,public int $maxAttempts,public string $leaseToken){}
}
