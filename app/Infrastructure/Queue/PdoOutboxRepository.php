<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Queue;
use Kral\Domain\Queue\OutboxMessage;use Kral\Domain\Queue\OutboxRepository;use PDO;use RuntimeException;use Throwable;
final class PdoOutboxRepository implements OutboxRepository
{
 public function __construct(private readonly PDO $pdo){}
 public function append(string $eventKey,string $taskKind,int $entityId,string $dedupeKey,array $payload,int $maxAttempts=8):bool
 {
  if($eventKey===''||strlen($eventKey)>190||!preg_match('/^[a-z][a-z0-9_.-]{1,39}$/',$taskKind)||$entityId<1||$dedupeKey===''||strlen($dedupeKey)>190||$maxAttempts<1||$maxAttempts>100)throw new RuntimeException('Outbox message metadata is invalid.');
  try{$json=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);}catch(\JsonException $e){throw new RuntimeException('Outbox payload is not valid JSON.',0,$e);}
  if(strlen($json)>65536)throw new RuntimeException('Outbox payload exceeds the 64 KiB limit.');
  $driver=$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);$sql=$driver==='sqlite'?'INSERT OR IGNORE INTO outbox_messages(event_key,task_kind,entity_id,dedupe_key,payload_json,payload_sha256,state,available_at,attempts,max_attempts) VALUES(:event,:kind,:entity,:dedupe,:payload,:hash,\'pending\',:now,0,:max)':'INSERT IGNORE INTO outbox_messages(event_key,task_kind,entity_id,dedupe_key,payload_json,payload_sha256,state,available_at,attempts,max_attempts) VALUES(:event,:kind,:entity,:dedupe,:payload,:hash,\'pending\',UTC_TIMESTAMP(6),0,:max)';
  $s=$this->pdo->prepare($sql);$params=['event'=>$eventKey,'kind'=>$taskKind,'entity'=>$entityId,'dedupe'=>$dedupeKey,'payload'=>$json,'hash'=>hash('sha256',$json),'max'=>$maxAttempts];if($driver==='sqlite')$params['now']=gmdate('Y-m-d H:i:s');$s->execute($params);return $s->rowCount()===1;
 }
 public function claim(string $now,string $leaseUntil):?OutboxMessage
 {
  $n=strtotime($now.' UTC');$l=strtotime($leaseUntil.' UTC');if($n===false||$l===false||$l<=$n)throw new RuntimeException('Outbox lease timestamps are invalid.');
  $token=bin2hex(random_bytes(16));$owns=!$this->pdo->inTransaction();if($owns)$this->pdo->beginTransaction();
  try{$dead=$this->pdo->prepare("UPDATE outbox_messages SET state='dead',lease_until=NULL,lease_token=NULL,last_error_code='outbox_lease_expired_max_attempts' WHERE state='leased' AND lease_until<=:now AND attempts>=max_attempts");$dead->execute(['now'=>$now]);
   $q=$this->pdo->prepare("SELECT id FROM outbox_messages WHERE (state='pending' AND available_at<=:now_pending) OR (state='leased' AND lease_until<=:now_lease) ORDER BY available_at,id LIMIT 1");$q->execute(['now_pending'=>$now,'now_lease'=>$now]);$id=$q->fetchColumn();if(!is_numeric($id)){if($owns)$this->pdo->commit();return null;}
   $u=$this->pdo->prepare("UPDATE outbox_messages SET state='leased',lease_until=:until,lease_token=:token,attempts=attempts+1 WHERE id=:id AND ((state='pending' AND available_at<=:now_pending) OR (state='leased' AND lease_until<=:now_lease)) AND attempts<max_attempts");$u->execute(['until'=>$leaseUntil,'token'=>$token,'id'=>(int)$id,'now_pending'=>$now,'now_lease'=>$now]);if($u->rowCount()!==1){if($owns)$this->pdo->commit();return null;}
   $read=$this->pdo->prepare('SELECT event_key,task_kind,entity_id,dedupe_key,payload_json,attempts,max_attempts FROM outbox_messages WHERE id=:id AND lease_token=:token');$read->execute(['id'=>(int)$id,'token'=>$token]);$row=$read->fetch(PDO::FETCH_ASSOC);if(!is_array($row))throw new RuntimeException('Outbox lease could not be read.');$payload=json_decode((string)$row['payload_json'],true,32,JSON_THROW_ON_ERROR);if(!is_array($payload))throw new RuntimeException('Outbox payload is invalid.');if($owns)$this->pdo->commit();return new OutboxMessage((int)$id,(string)$row['event_key'],(string)$row['task_kind'],(int)$row['entity_id'],(string)$row['dedupe_key'],$payload,(int)$row['attempts'],(int)$row['max_attempts'],$token);
  }catch(Throwable $e){if($owns&&$this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
 }
 public function markDelivered(int $id,string $leaseToken,string $now):bool{$s=$this->pdo->prepare("UPDATE outbox_messages SET state='delivered',delivered_at=:now,lease_until=NULL,lease_token=NULL,last_error_code=NULL WHERE id=:id AND state='leased' AND lease_token=:token");$s->execute(['now'=>$now,'id'=>$id,'token'=>$leaseToken]);return $s->rowCount()===1;}
 public function markFailed(int $id,string $leaseToken,string $now,string $safeErrorCode,int $baseDelaySeconds=15,int $maxDelaySeconds=3600):bool
 {
  if(!preg_match('/^[a-z0-9_.-]{1,80}$/',$safeErrorCode)||$baseDelaySeconds<1||$maxDelaySeconds<$baseDelaySeconds||$maxDelaySeconds>604800)throw new RuntimeException('Outbox retry parameters are invalid.');
  $q=$this->pdo->prepare("SELECT attempts,max_attempts FROM outbox_messages WHERE id=:id AND state='leased' AND lease_token=:token");$q->execute(['id'=>$id,'token'=>$leaseToken]);$r=$q->fetch(PDO::FETCH_ASSOC);if(!is_array($r))return false;$attempts=(int)$r['attempts'];$dead=$attempts>=(int)$r['max_attempts'];$delay=min($maxDelaySeconds,$baseDelaySeconds*(2**min(20,max(0,$attempts-1))));$ts=strtotime($now.' UTC');if($ts===false)throw new RuntimeException('Outbox retry timestamp invalid.');$available=gmdate('Y-m-d H:i:s',$ts+(int)$delay);$state=$dead?'dead':'pending';
  $u=$this->pdo->prepare('UPDATE outbox_messages SET state=:state,available_at=:available,lease_until=NULL,lease_token=NULL,last_error_code=:error WHERE id=:id AND state=\'leased\' AND lease_token=:token');$u->execute(['state'=>$state,'available'=>$available,'error'=>$safeErrorCode,'id'=>$id,'token'=>$leaseToken]);return $u->rowCount()===1;
 }
}
