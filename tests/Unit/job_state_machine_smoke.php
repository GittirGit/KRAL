<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Domain\Generation\JobState;
use Kral\Domain\Generation\JobStateMachine;
$m=new JobStateMachine();
$s=$m->transition(JobState::CREATED,JobState::RESERVED);
foreach([JobState::QUEUED,JobState::SUBMITTING,JobState::PROVIDER_QUEUED,JobState::RUNNING,JobState::RESULT_PENDING,JobState::DELIVERING,JobState::SUCCEEDED] as $next)$s=$m->transition($s,$next);
if(!$s->isTerminal())throw new RuntimeException('Success must be terminal.');
foreach([JobState::SUCCEEDED,JobState::FAILED,JobState::CANCELLED] as $terminal)if(!$terminal->isTerminal())throw new RuntimeException($terminal->value.' must be terminal.');
foreach([JobState::CREATED,JobState::RESERVED,JobState::QUEUED,JobState::SUBMITTING,JobState::PROVIDER_QUEUED,JobState::RUNNING,JobState::RESULT_PENDING,JobState::DELIVERING,JobState::REVIEW_REQUIRED] as $active)if($active->isTerminal())throw new RuntimeException($active->value.' must not be terminal.');
foreach([fn()=>$m->transition(JobState::SUCCEEDED,JobState::RUNNING),fn()=>$m->transition(JobState::CREATED,JobState::SUCCEEDED),fn()=>$m->transition(JobState::FAILED,JobState::CANCELLED)] as $f){$ok=false;try{$f();}catch(DomainException){$ok=true;}if(!$ok)throw new RuntimeException('Illegal transition accepted.');}
echo "PASS: all job states, terminal contract and illegal transitions.\n";
