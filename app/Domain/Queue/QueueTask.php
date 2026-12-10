<?php
declare(strict_types=1);
namespace Kral\Domain\Queue;
final readonly class QueueTask
{
    public function __construct(public int $id,public string $kind,public int $entityId,public string $dedupeKey,public int $attempts,public int $maxAttempts,public string $leaseToken) {}
}
