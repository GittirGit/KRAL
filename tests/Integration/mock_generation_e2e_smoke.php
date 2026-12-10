<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Domain\Billing\WalletBalances;use Kral\Domain\Generation\JobState;use Kral\Domain\Generation\JobStateMachine;use Kral\Providers\Mock\MockVideoProvider;
$wallet=new WalletBalances(100,0);$machine=new JobStateMachine();$provider=new MockVideoProvider(true);$input=['prompt'=>'A small paper boat floating on a calm lake at sunrise'];$offer=['external_model_id'=>'mock-video-v1'];
if(!$provider->validate($input,$offer)->valid)throw new RuntimeException('Prompt validation failed.');
$reservation=20;$wallet=$wallet->reserve($reservation);$state=$machine->transition(JobState::CREATED,JobState::RESERVED);$state=$machine->transition($state,JobState::QUEUED);$state=$machine->transition($state,JobState::SUBMITTING);
$submitted=$provider->submit($input,'test-generation-e2e-001',$offer);if(!$submitted->accepted||!is_string($submitted->externalTaskId))throw new RuntimeException('Mock submit failed.');
$state=$machine->transition($state,JobState::PROVIDER_QUEUED);$status=$provider->poll($submitted->externalTaskId,$offer);if($status->state!=='succeeded'||$status->progress!==100||$status->resultUrl!==null)throw new RuntimeException('Mock must not fabricate a video URL.');
$state=$machine->transition($state,JobState::RUNNING);$state=$machine->transition($state,JobState::RESULT_PENDING);$state=$machine->transition($state,JobState::REVIEW_REQUIRED);$wallet=$wallet->release($reservation);
if($state!==JobState::REVIEW_REQUIRED||$wallet->availableUnits!==100||$wallet->reservedUnits!==0)throw new RuntimeException('Review state/credit release failed.');
$blocked=false;try{(new MockVideoProvider(false))->submit($input,'test-generation-e2e-001',$offer);}catch(RuntimeException){$blocked=true;}if(!$blocked)throw new RuntimeException('Mock provider active outside tests.');
echo "PASS: mock lifecycle, no fake media URL, review-required outcome and test credit release.\n";
