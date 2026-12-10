<?php
declare(strict_types=1);
namespace Kral\Domain\Queue;
interface QueueTaskRepository
{
    public function enqueue(string $kind,int $entityId,string $dedupeKey,string $runAfter,int $maxAttempts=8): bool;
    public function claim(string $now,string $leaseUntil): ?QueueTask;
    public function complete(int $taskId,string $leaseToken): bool;
    public function fail(int $taskId,string $leaseToken,string $now,string $safeErrorCode,int $baseDelaySeconds=15,int $maxDelaySeconds=3600): bool;
    public function recoverExpired(string $now): int;
}
