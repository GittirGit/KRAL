<?php
declare(strict_types=1);
namespace Kral\Application\Queue;
use Kral\Domain\Queue\QueueTask;
interface QueueTaskHandler
{
    public function supports(string $kind): bool;
    public function handle(QueueTask $task): void;
}
