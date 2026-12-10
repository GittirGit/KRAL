<?php
declare(strict_types=1);
namespace Kral\Providers\Contracts;
final readonly class HealthResult{public function __construct(public string $state,public ?int $latencyMs=null,public ?string $safeMessage=null){}}
