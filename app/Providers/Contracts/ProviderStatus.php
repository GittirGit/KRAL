<?php
declare(strict_types=1);
namespace Kral\Providers\Contracts;
final readonly class ProviderStatus{public function __construct(public string $state,public ?int $progress=null,public ?string $resultUrl=null,public ?string $errorCode=null){}}
