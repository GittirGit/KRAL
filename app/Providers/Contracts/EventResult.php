<?php
declare(strict_types=1);
namespace Kral\Providers\Contracts;
final readonly class EventResult{public function __construct(public bool $trusted,public ?string $externalTaskId=null,public ?string $state=null,public array $safeData=[]){}}
