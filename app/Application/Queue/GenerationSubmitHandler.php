<?php
declare(strict_types=1);

namespace Kral\Application\Queue;

use Kral\Domain\Generation\JobState;
use Kral\Domain\Generation\JobStateMachine;
use Kral\Domain\Queue\QueueTask;
use Kral\Providers\Registry\AdapterRegistry;
use PDO;
use RuntimeException;
use Throwable;

final class GenerationSubmitHandler implements QueueTaskHandler
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly AdapterRegistry $providers
    ) {}

    public function supports(string $kind): bool
    {
        return $kind === 'generation.submit';
    }

    public function handle(QueueTask $task): void
    {
        if (!$this->supports($task->kind) || $task->entityId < 1) {
            throw new RuntimeException('Unsupported generation queue task.');
        }

        $this->pdo->beginTransaction();
        try {
            $query = $this->pdo->prepare(
                "SELECT j.id,j.public_id,j.user_id,j.state,j.request_hash,j.reserved_units,
                        q.params_json,mo.external_model_id,mo.enabled AS offer_enabled,
                        mo.capabilities_json,p.id AS provider_id,p.adapter_key,p.enabled AS provider_enabled
                 FROM jobs j
                 INNER JOIN quotes q ON q.id=j.quote_id
                 INNER JOIN model_offers mo ON mo.id=j.offer_id
                 INNER JOIN providers p ON p.id=mo.provider_id
                 WHERE j.id=:job_id FOR UPDATE"
            );
            $query->execute(['job_id'=>$task->entityId]);
            $job = $query->fetch(PDO::FETCH_ASSOC);
            if (!is_array($job)) {
                $this->pdo->commit();
                return;
            }

            $state = JobState::from((string)$job['state']);
            if ($state->isTerminal() || $state===JobState::REVIEW_REQUIRED || in_array($state,[JobState::PROVIDER_QUEUED,JobState::RUNNING,JobState::RESULT_PENDING,JobState::DELIVERING],true)) {
                $this->pdo->commit();
                return;
            }

            $attemptQuery=$this->pdo->prepare('SELECT id,request_sent_at,acceptance_status,external_task_id FROM job_attempts WHERE job_id=:job_id ORDER BY attempt_no DESC LIMIT 1 FOR UPDATE');
            $attemptQuery->execute(['job_id'=>$task->entityId]);
            $existingAttempt=$attemptQuery->fetch(PDO::FETCH_ASSOC);
            if (is_array($existingAttempt)) {
                if ((string)$existingAttempt['acceptance_status']==='accepted') {
                    $this->pdo->commit();
                    return;
                }
                if ($existingAttempt['request_sent_at']!==null) {
                    $this->setJobState($task->entityId,JobState::from((string)$job['state']),JobState::REVIEW_REQUIRED,'provider_acceptance_unknown','job:'.$task->entityId.':acceptance-unknown');
                    $this->pdo->prepare("UPDATE job_attempts SET acceptance_status='unknown',attempt_state='review_required' WHERE id=:id")
                        ->execute(['id'=>(int)$existingAttempt['id']]);
                    $this->pdo->commit();
                    return;
                }
            }

            if ($state !== JobState::RESERVED) {
                $this->pdo->commit();
                return;
            }

            if ((int)$job['offer_enabled']!==1 || (int)$job['provider_enabled']!==1) {
                $this->failAndRelease($job,'provider_offer_disabled');
                $this->pdo->commit();
                return;
            }

            try {
                $provider=$this->providers->get((string)$job['adapter_key']);
            } catch (Throwable) {
                $this->failAndRelease($job,'provider_adapter_unavailable');
                $this->pdo->commit();
                return;
            }

            $input=json_decode((string)$job['params_json'],true,32,JSON_THROW_ON_ERROR);
            if (!is_array($input)) {
                $this->failAndRelease($job,'stored_quote_input_invalid');
                $this->pdo->commit();
                return;
            }
            $offer=json_decode((string)$job['capabilities_json'],true,32,JSON_THROW_ON_ERROR);
            if (!is_array($offer)) $offer=[];
            $offer['external_model_id']=(string)$job['external_model_id'];
            $validation=$provider->validate($input,$offer);
            if (!$validation->valid) {
                $this->failAndRelease($job,'provider_input_rejected');
                $this->pdo->commit();
                return;
            }

            $machine=new JobStateMachine();
            $queued=$machine->transition($state,JobState::QUEUED);
            $this->setJobState($task->entityId,$state,$queued,null,'job:'.$task->entityId.':queued');
            $submitting=$machine->transition($queued,JobState::SUBMITTING);
            $this->setJobState($task->entityId,$queued,$submitting,null,'job:'.$task->entityId.':submitting');

            $attemptNo=1;
            $attemptIdempotencyKey='kral-job-'.$task->entityId.'-attempt-'.$attemptNo;
            $attempt=$this->pdo->prepare(
                "INSERT INTO job_attempts(job_id,attempt_no,provider_id,offer_id,provider_idempotency_key,request_sent_at,acceptance_status,attempt_state,request_hash)
                 VALUES(:job_id,:attempt_no,:provider_id,:offer_id,:idempotency_key,UTC_TIMESTAMP(6),'sent','submitting',:request_hash)"
            );
            $attempt->execute([
                'job_id'=>$task->entityId,'attempt_no'=>$attemptNo,'provider_id'=>(int)$job['provider_id'],
                'offer_id'=>(int)$this->scalarOfferId($task->entityId),'idempotency_key'=>$attemptIdempotencyKey,
                'request_hash'=>(string)$job['request_hash']
            ]);
            $attemptId=(int)$this->pdo->lastInsertId();
            $this->pdo->commit();
        } catch (Throwable $error) {
            if($this->pdo->inTransaction())$this->pdo->rollBack();
            throw $error;
        }

        // Never keep a database transaction or row lock open during provider network I/O.
        try {
            $result=$provider->submit($input,$attemptIdempotencyKey,$offer);
        } catch (Throwable) {
            $this->markUnknown($task->entityId,$attemptId);
            return;
        }

        if($result->accepted && is_string($result->externalTaskId) && $result->externalTaskId!=='') {
            $this->markAccepted($task->entityId,$attemptId,$result->externalTaskId);
            return;
        }
        if($result->acceptanceUnknown) {
            $this->markUnknown($task->entityId,$attemptId);
            return;
        }
        $this->markDefinitiveFailure($task->entityId,$attemptId,$result->errorCode??'provider_rejected');
    }

    private function scalarOfferId(int $jobId):int
    {
        $s=$this->pdo->prepare('SELECT offer_id FROM jobs WHERE id=:id');
        $s->execute(['id'=>$jobId]);
        $id=$s->fetchColumn();
        if(!is_numeric($id))throw new RuntimeException('Generation offer reference is missing.');
        return (int)$id;
    }

    private function setJobState(int $jobId,JobState $from,JobState $to,?string $errorCode,string $eventKey):void
    {
        (new JobStateMachine())->transition($from,$to);
        $s=$this->pdo->prepare('UPDATE jobs SET state=:state,state_version=state_version+1,error_code=:error,terminal_at=:terminal WHERE id=:id AND state=:old_state');
        $terminal=$to->isTerminal()?gmdate('Y-m-d H:i:s.u'):null;
        $s->execute(['state'=>$to->value,'error'=>$errorCode,'terminal'=>$terminal,'id'=>$jobId,'old_state'=>$from->value]);
        if($s->rowCount()!==1)throw new RuntimeException('Generation job state changed concurrently.');
        $event=$this->pdo->prepare('INSERT INTO job_events(job_id,event_key,old_state,new_state,origin,redacted_payload) VALUES(:job,:event,:old,:new,\\'worker\\',:payload)');
        $event->execute(['job'=>$jobId,'event'=>$eventKey,'old'=>$from->value,'new'=>$to->value,'payload'=>json_encode(['error_code'=>$errorCode],JSON_THROW_ON_ERROR)]);
    }

    private function failAndRelease(array $job,string $reason,JobState $fromState=JobState::RESERVED):void
    {
        $jobId=(int)$job['id'];$userId=(int)$job['user_id'];$units=(int)$job['reserved_units'];
        $this->setJobState($jobId,$fromState,JobState::FAILED,$reason,'job:'.$jobId.':failed');
        $wallet=$this->pdo->prepare('UPDATE wallets SET available_units=available_units+:available,reserved_units=reserved_units-:reserved,version=version+1 WHERE user_id=:user_id AND reserved_units>=:minimum');
        $wallet->execute(['available'=>$units,'reserved'=>$units,'user_id'=>$userId,'minimum'=>$units]);
        if($wallet->rowCount()!==1)throw new RuntimeException('Reserved credits could not be released safely.');
        $ledger=$this->pdo->prepare("INSERT INTO ledger_transactions(operation_key,transaction_type,job_id,actor_user_id,reason) VALUES(:key,'release',:job,:actor,:reason)");
        $ledger->execute(['key'=>'job:'.$jobId.':release','job'=>$jobId,'actor'=>$userId,'reason'=>$reason]);
        $ledgerId=(int)$this->pdo->lastInsertId();
        $entry=$this->pdo->prepare('INSERT INTO ledger_entries(transaction_id,account_code,user_id,delta_units) VALUES(:tx,:account,:user,:delta)');
        $entry->execute(['tx'=>$ledgerId,'account'=>'customer_reserved','user'=>$userId,'delta'=>-$units]);
        $entry->execute(['tx'=>$ledgerId,'account'=>'customer_available','user'=>$userId,'delta'=>$units]);
    }

    private function markAccepted(int $jobId,int $attemptId,string $externalTaskId):void
    {
        $this->pdo->beginTransaction();
        try {
            $a=$this->pdo->prepare("UPDATE job_attempts SET external_task_id=:external,acceptance_status='accepted',attempt_state='provider_queued' WHERE id=:id AND acceptance_status='sent'");
            $a->execute(['external'=>$externalTaskId,'id'=>$attemptId]);
            if($a->rowCount()!==1)throw new RuntimeException('Provider attempt acceptance state changed.');
            $this->setJobState($jobId,JobState::SUBMITTING,JobState::PROVIDER_QUEUED,null,'job:'.$jobId.':provider-queued');
            $this->pdo->commit();
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    private function markUnknown(int $jobId,int $attemptId):void
    {
        $this->pdo->beginTransaction();
        try {
            $a=$this->pdo->prepare("UPDATE job_attempts SET acceptance_status='unknown',attempt_state='review_required' WHERE id=:id AND acceptance_status='sent'");
            $a->execute(['id'=>$attemptId]);
            $this->setJobState($jobId,JobState::SUBMITTING,JobState::REVIEW_REQUIRED,'provider_acceptance_unknown','job:'.$jobId.':acceptance-unknown');
            $this->pdo->commit();
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    private function markDefinitiveFailure(int $jobId,int $attemptId,string $safeCode):void
    {
        $this->pdo->beginTransaction();
        try {
            $a=$this->pdo->prepare("UPDATE job_attempts SET acceptance_status='rejected',attempt_state='failed' WHERE id=:id AND acceptance_status='sent'");
            $a->execute(['id'=>$attemptId]);
            $q=$this->pdo->prepare('SELECT id,user_id,reserved_units,state FROM jobs WHERE id=:id FOR UPDATE');
            $q->execute(['id'=>$jobId]);$job=$q->fetch(PDO::FETCH_ASSOC);
            if(!is_array($job))throw new RuntimeException('Generation job disappeared after provider rejection.');
            $job['id']=(int)$job['id'];$job['user_id']=(int)$job['user_id'];$job['reserved_units']=(int)$job['reserved_units'];
            $job['state']=(string)$job['state'];
            $this->failAndRelease($job,preg_match('/^[a-z0-9_.-]{1,80}$/',$safeCode)?$safeCode:'provider_rejected',JobState::SUBMITTING);
            $this->pdo->commit();
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
}
