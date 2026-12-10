<?php
declare(strict_types=1);
namespace Kral\Domain\Generation;
use DomainException;
final class JobStateMachine
{
    private const ALLOWED=[
      'created'=>['reserved','failed'],
      'reserved'=>['queued','failed','cancelled'],
      'queued'=>['submitting','failed','cancelled'],
      'submitting'=>['provider_queued','review_required','failed'],
      'provider_queued'=>['running','review_required','failed','cancelled'],
      'running'=>['result_pending','review_required','failed','cancelled'],
      'result_pending'=>['delivering','review_required','failed'],
      'delivering'=>['succeeded','review_required','failed'],
      'review_required'=>['delivering','failed','cancelled'],
      'succeeded'=>[],'failed'=>[],'cancelled'=>[]
    ];
    public function transition(JobState $from,JobState $to): JobState
    {
        if(!in_array($to->value,self::ALLOWED[$from->value]??[],true))throw new DomainException("Invalid job transition {$from->value} -> {$to->value}.");
        return $to;
    }
}
