<?php
declare(strict_types=1);
namespace Kral\Domain\Billing;
use DomainException;
final readonly class LedgerTransaction
{
    /** @param list<int> $entries */
    public function __construct(public string $operationKey,public array $entries)
    {
        if($operationKey===''||$entries===[]||array_sum($entries)!==0)throw new DomainException('Ledger transaction must be non-empty, idempotent and balanced.');
    }
}
