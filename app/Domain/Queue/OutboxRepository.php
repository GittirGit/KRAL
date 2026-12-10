<?php
declare(strict_types=1);
namespace Kral\Domain\Queue;
interface OutboxRepository
{
 public function append(string $eventKey,string $taskKind,int $entityId,string $dedupeKey,array $payload,int $maxAttempts=8):bool;
 public function claim(string $now,string $leaseUntil):?OutboxMessage;
 public function markDelivered(int $id,string $leaseToken,string $now):bool;
 public function markFailed(int $id,string $leaseToken,string $now,string $safeErrorCode,int $baseDelaySeconds=15,int $maxDelaySeconds=3600):bool;
}
