<?php
declare(strict_types=1);
namespace Kral\Providers\Contracts;
final readonly class CostEstimate{public function __construct(public bool $known,public ?int $amountUsdMicro=null,public ?string $reason=null){}}
