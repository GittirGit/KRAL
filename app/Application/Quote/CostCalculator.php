<?php
declare(strict_types=1);
namespace Kral\Application\Quote;
use InvalidArgumentException;
use OverflowException;
final class CostCalculator
{
    private const USD_MICRO_PER_USD=1_000_000;
    private const BASIS_POINTS=10_000;
    private const MAX_MINOR_COST=1_000_000_000_000;
    public function quote(int $providerCostUsdMicro,int $fxTryMinorPerUsd,int $marginBasisPoints): CostQuote
    {
        if($providerCostUsdMicro<0||$fxTryMinorPerUsd<=0)throw new InvalidArgumentException('Cost and FX rate must be non-negative and positive respectively.');
        if($marginBasisPoints<0||$marginBasisPoints>=self::BASIS_POINTS)throw new InvalidArgumentException('Margin must be between 0 and 9999 basis points.');
        $cost=$this->mulDivCeil($providerCostUsdMicro,$fxTryMinorPerUsd,self::USD_MICRO_PER_USD);
        if($cost>self::MAX_MINOR_COST)throw new OverflowException('Converted cost exceeds the configured safe calculation limit.');
        return new CostQuote($providerCostUsdMicro,$fxTryMinorPerUsd,$cost,$marginBasisPoints,$this->mulDivCeil($cost,self::BASIS_POINTS,self::BASIS_POINTS-$marginBasisPoints));
    }
    private function mulDivCeil(int $left,int $right,int $divisor): int
    {
        if($left<0||$right<0||$divisor<=0)throw new InvalidArgumentException('mulDivCeil requires non-negative operands and a positive divisor.');
        if($left===0||$right===0)return 0;
        if($left>intdiv(PHP_INT_MAX-($divisor-1),$right))throw new OverflowException('Integer multiplication would overflow.');
        return intdiv(($left*$right)+($divisor-1),$divisor);
    }
}
