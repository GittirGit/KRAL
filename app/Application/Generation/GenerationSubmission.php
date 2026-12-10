<?php
declare(strict_types=1);
namespace Kral\Application\Generation;
final readonly class GenerationSubmission
{
    public function __construct(
        public int $jobId,
        public string $publicId,
        public string $state,
        public int $reservedUnits,
        public bool $replayed
    ) {}
}
