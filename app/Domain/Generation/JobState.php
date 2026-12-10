<?php
declare(strict_types=1);
namespace Kral\Domain\Generation;
enum JobState:string
{
    case CREATED='created';
    case RESERVED='reserved';
    case QUEUED='queued';
    case SUBMITTING='submitting';
    case PROVIDER_QUEUED='provider_queued';
    case RUNNING='running';
    case RESULT_PENDING='result_pending';
    case DELIVERING='delivering';
    case SUCCEEDED='succeeded';
    case FAILED='failed';
    case CANCELLED='cancelled';
    case REVIEW_REQUIRED='review_required';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::SUCCEEDED, self::FAILED, self::CANCELLED => true,
            default => false,
        };
    }
}
