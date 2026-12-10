<?php
declare(strict_types=1);
namespace Kral\Application\Queue;
use DateTimeImmutable;
use DateTimeZone;
use Kral\Domain\Queue\OutboxRepository;
use Kral\Domain\Queue\QueueTaskRepository;
use RuntimeException;
use Throwable;
final class OutboxRelay
{
 public function __construct(private readonly OutboxRepository $outbox,private readonly QueueTaskRepository $queue,private readonly int $leaseSeconds=120){}
 public function runBatch(int $limit=20):array
 {
  if($limit<1||$limit>100||$this->leaseSeconds<15||$this->leaseSeconds>3600)throw new RuntimeException('Outbox relay limits are invalid.');
  $stats=['claimed'=>0,'published'=>0,'failed'=>0];
  for($i=0;$i<$limit;$i++){
   $now=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');
   $lease=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->modify('+'.$this->leaseSeconds.' seconds')->format('Y-m-d H:i:s.u');
   $message=$this->outbox->claim($now,$lease);if($message===null)break;$stats['claimed']++;
   try{$this->queue->enqueue($message->taskKind,$message->entityId,$message->dedupeKey,$now,$message->maxAttempts);$deliveredAt=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');if(!$this->outbox->markDelivered($message->id,$message->leaseToken,$deliveredAt))throw new RuntimeException('Outbox delivery lease was lost.');$stats['published']++;}
   catch(Throwable){$failedAt=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');$this->outbox->markFailed($message->id,$message->leaseToken,$failedAt,'outbox_publish_failed');$stats['failed']++;}
  }
  return $stats;
 }
}
