<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Queue;
use Kral\Domain\Queue\QueueTask;use Kral\Domain\Queue\QueueTaskRepository;use PDO;use RuntimeException;use Throwable;
final class PdoQueueTaskRepository implements QueueTaskRepository
{
 public function __construct(private readonly PDO $pdo){}
 public function enqueue(string $kind,int $entityId,string $dedupeKey,string $runAfter,int $maxAttempts=8):bool
 {
  if(!preg_match('/^[a-z][a-z0-9_.-]{1,39}$/',$kind)||$entityId<1||$dedupeKey===''||strlen($dedupeKey)>190||$maxAttempts<1||$maxAttempts>100)throw new RuntimeException('Queue task input is invalid.');
  $driver=$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);$sql=$driver==='sqlite'?"INSERT OR IGNORE INTO queue_tasks(task_kind,entity_id,dedupe_key,state,run_after,attempts,max_attempts) VALUES(:kind,:entity_id,:dedupe,'queued',:run_after,0,:max_attempts)":"INSERT IGNORE INTO queue_tasks(task_kind,entity_id,dedupe_key,state,run_after,attempts,max_attempts) VALUES(:kind,:entity_id,:dedupe,'queued',:run_after,0,:max_attempts)";
  $s=$this->pdo->prepare($sql);$s->execute(['kind'=>$kind,'entity_id'=>$entityId,'dedupe'=>$dedupeKey,'run_after'=>$runAfter,'max_attempts'=>$maxAttempts]);return $s->rowCount()===1;
 }
 public function claim(string $now,string $leaseUntil):?QueueTask
 {
  $n=strtotime($now.' UTC');$l=strtotime($leaseUntil.' UTC');if($n===false||$l===false||$l<=$n)throw new RuntimeException('Queue lease timestamps are invalid.');
  $token=bin2hex(random_bytes(16));$owns=!$this->pdo->inTransaction();if($owns)$this->pdo->beginTransaction();
  try{$q=$this->pdo->prepare("SELECT id FROM queue_tasks WHERE state='queued' AND run_after<=:now_due AND (lease_until IS NULL OR lease_until<=:now_lease) AND attempts<max_attempts ORDER BY run_after,id LIMIT 1");$q->execute(['now_due'=>$now,'now_lease'=>$now]);$id=$q->fetchColumn();if(!is_numeric($id)){if($owns)$this->pdo->commit();return null;}
   $u=$this->pdo->prepare("UPDATE queue_tasks SET state='running',lease_until=:lease_until,lease_token=:token,attempts=attempts+1 WHERE id=:id AND state='queued' AND run_after<=:now_due AND (lease_until IS NULL OR lease_until<=:now_lease) AND attempts<max_attempts");$u->execute(['lease_until'=>$leaseUntil,'token'=>$token,'id'=>(int)$id,'now_due'=>$now,'now_lease'=>$now]);if($u->rowCount()!==1){if($owns)$this->pdo->commit();return null;}
   $read=$this->pdo->prepare('SELECT task_kind,entity_id,dedupe_key,attempts,max_attempts FROM queue_tasks WHERE id=:id AND lease_token=:token');$read->execute(['id'=>(int)$id,'token'=>$token]);$row=$read->fetch(PDO::FETCH_ASSOC);if(!is_array($row))throw new RuntimeException('Claimed queue task could not be read.');if($owns)$this->pdo->commit();return new QueueTask((int)$id,(string)$row['task_kind'],(int)$row['entity_id'],(string)$row['dedupe_key'],(int)$row['attempts'],(int)$row['max_attempts'],$token);
  }catch(Throwable $e){if($owns&&$this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
 }
 public function complete(int $taskId,string $leaseToken):bool{$s=$this->pdo->prepare("UPDATE queue_tasks SET state='done',lease_until=NULL,lease_token=NULL,last_error_code=NULL WHERE id=:id AND state='running' AND lease_token=:token");$s->execute(['id'=>$taskId,'token'=>$leaseToken]);return $s->rowCount()===1;}
 public function fail(int $taskId,string $leaseToken,string $now,string $safeErrorCode,int $baseDelaySeconds=15,int $maxDelaySeconds=3600):bool
 {
  if(!preg_match('/^[a-z0-9_.-]{1,80}$/',$safeErrorCode)||$baseDelaySeconds<1||$baseDelaySeconds>86400||$maxDelaySeconds<$baseDelaySeconds||$maxDelaySeconds>604800)throw new RuntimeException('Queue failure parameters are invalid.');
  $q=$this->pdo->prepare("SELECT attempts,max_attempts FROM queue_tasks WHERE id=:id AND state='running' AND lease_token=:token");$q->execute(['id'=>$taskId,'token'=>$leaseToken]);$row=$q->fetch(PDO::FETCH_ASSOC);if(!is_array($row))return false;
  $attempts=(int)$row['attempts'];$terminal=$attempts>=(int)$row['max_attempts'];$delay=min($maxDelaySeconds,$baseDelaySeconds*(2**min(20,max(0,$attempts-1))));$timestamp=strtotime($now.' UTC');if($timestamp===false)throw new RuntimeException('Queue retry timestamp is invalid.');$runAfter=gmdate('Y-m-d H:i:s',$timestamp+(int)$delay);$state=$terminal?'dead':'queued';
  $u=$this->pdo->prepare("UPDATE queue_tasks SET state=:state,run_after=:run_after,lease_until=NULL,lease_token=NULL,last_error_code=:error WHERE id=:id AND state='running' AND lease_token=:token");$u->execute(['state'=>$state,'run_after'=>$runAfter,'error'=>$safeErrorCode,'id'=>$taskId,'token'=>$leaseToken]);return $u->rowCount()===1;
 }
 public function recoverExpired(string $now):int{$s=$this->pdo->prepare("UPDATE queue_tasks SET state=CASE WHEN attempts>=max_attempts THEN 'dead' ELSE 'queued' END,lease_until=NULL,lease_token=NULL,last_error_code='worker_lease_expired' WHERE state='running' AND lease_until<=:now");$s->execute(['now'=>$now]);return $s->rowCount();}
}
