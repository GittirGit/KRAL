<?php
declare(strict_types=1);
namespace Kral\Providers\Contracts;
final readonly class CancelResult{public function __construct(public bool $supported,public bool $cancelled,public ?string $errorCode=null){}}
