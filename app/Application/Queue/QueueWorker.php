<?php
declare(strict_types=1);
namespace Kral\Application\Queue;
use Kral\Domain\Queue\QueueTaskRepository;
use RuntimeException;
use Throwable;
final class QueueWorker
{
    public function __construct(private readonly QueueTaskRepository $queue, private readonly array $handlers, private readonly int $leaseSeconds = 120) {}
    public function runBatch(int $limit = 10): array
    {
        if ($limit < 1 || $limit > 100 || $this->leaseSeconds < 15 || $this->leaseSeconds > 3600) throw new RuntimeException('Worker batch or lease configuration is invalid.');
        $stats = ['claimed'=>0,'completed'=>0,'failed'=>0,'unknown'=>0];
        $this->queue->recoverExpired(gmdate('Y-m-d H:i:s'));
        for ($i=0; $i<$limit; $i++) {
            $now=gmdate('Y-m-d H:i:s');
            $task=$this->queue->claim($now,gmdate('Y-m-d H:i:s',time()+$this->leaseSeconds));
            if($task===null) break;
            $stats['claimed']++;
            $handler=null;
            foreach($this->handlers as $candidate) if($candidate instanceof QueueTaskHandler && $candidate->supports($task->kind)) {$handler=$candidate;break;}
            if($handler===null){$this->queue->fail($task->id,$task->leaseToken,$now,'handler_not_registered');$stats['unknown']++;continue;}
            try { $handler->handle($task); if($this->queue->complete($task->id,$task->leaseToken))$stats['completed']++;else $stats['failed']++; }
            catch(Throwable){$this->queue->fail($task->id,$task->leaseToken,$now,'task_handler_failed');$stats['failed']++;}
        }
        return $stats;
    }
}
