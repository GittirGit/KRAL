<?php
declare(strict_types=1);
namespace Kral\Domain\Billing;
use DomainException;
final readonly class LedgerTransaction
{
    /**
     * @param list<array{account_code:string,user_id:int|null,delta_units:int}> $entries
     */
    public function __construct(public string $operationKey, public array $entries)
    {
        if (trim($operationKey) === '' || strlen($operationKey) > 190) {
            throw new DomainException('Ledger operation key must contain 1 to 190 characters.');
        }
        if (count($entries) < 2) {
            throw new DomainException('A ledger transaction requires at least two entries.');
        }

        $total = 0;
        foreach ($entries as $entry) {
            if (!is_array($entry)
                || !isset($entry['account_code'], $entry['delta_units'])
                || !is_string($entry['account_code'])
                || !preg_match('/^[a-z][a-z0-9_]{1,39}$/', $entry['account_code'])
                || !is_int($entry['delta_units'])
                || !(($entry['user_id'] ?? null) === null || is_int($entry['user_id']))) {
                throw new DomainException('Ledger entry has an invalid account, user or amount.');
            }
            if (($entry['user_id'] ?? null) !== null && $entry['user_id'] < 1) {
                throw new DomainException('Ledger user id must be positive when present.');
            }
            if (($entry['delta_units'] ?? 0) === 0) {
                throw new DomainException('Zero-value ledger entries are not allowed.');
            }
            if (($entry['delta_units'] > 0 && $total > PHP_INT_MAX - $entry['delta_units'])
                || ($entry['delta_units'] < 0 && $total < PHP_INT_MIN - $entry['delta_units'])) {
                throw new DomainException('Ledger transaction total exceeds integer bounds.');
            }
            $total += $entry['delta_units'];
        }
        if ($total !== 0) {
            throw new DomainException('Ledger transaction must be balanced.');
        }
    }
}
