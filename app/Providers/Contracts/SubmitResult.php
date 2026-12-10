<?php
declare(strict_types=1);
namespace Kral\Providers\Contracts;
final readonly class SubmitResult{public function __construct(public bool $accepted,public ?string $externalTaskId=null,public ?string $errorCode=null,public bool $acceptanceUnknown=false){}}
