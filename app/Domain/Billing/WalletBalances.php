<?php
declare(strict_types=1);
namespace Kral\Domain\Billing;
use DomainException;
final readonly class WalletBalances
{
    public function __construct(public int $availableUnits,public int $reservedUnits)
    {
        if($availableUnits<0||$reservedUnits<0)throw new DomainException('Wallet balances cannot be negative.');
    }
    public function reserve(int $units): self
    {
        if($units<=0||$units>$this->availableUnits)throw new DomainException('Insufficient available credits.');
        return new self($this->availableUnits-$units,$this->reservedUnits+$units);
    }
    public function release(int $units): self
    {
        if($units<=0||$units>$this->reservedUnits)throw new DomainException('Cannot release more than reserved credits.');
        return new self($this->availableUnits+$units,$this->reservedUnits-$units);
    }
    public function settle(int $units): self
    {
        if($units<=0||$units>$this->reservedUnits)throw new DomainException('Cannot settle more than reserved credits.');
        return new self($this->availableUnits,$this->reservedUnits-$units);
    }
}
