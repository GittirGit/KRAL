<?php
declare(strict_types=1);
namespace Kral\Application\Quote;
final readonly class CostQuote
{
    public function __construct(public int $providerCostUsdMicro,public int $fxTryMinorPerUsd,public int $costTryMinor,public int $marginBasisPoints,public int $salePriceTryMinor) {}
}
