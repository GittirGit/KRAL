<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Application\Quote\CostCalculator;
$c=new CostCalculator();$q=$c->quote(50000,4500,5000);if($q->costTryMinor!==225||$q->salePriceTryMinor!==450)throw new RuntimeException('Integer cost calculation mismatch.');$z=$c->quote(0,4500,0);if($z->costTryMinor!==0||$z->salePriceTryMinor!==0)throw new RuntimeException('Zero cost mismatch.');foreach([fn()=>$c->quote(-1,4500,1000),fn()=>$c->quote(100,0,1000),fn()=>$c->quote(100,4500,10000)] as $f){$ok=false;try{$f();}catch(InvalidArgumentException){$ok=true;}if(!$ok)throw new RuntimeException('Invalid pricing input accepted.');}$ok=false;try{$c->quote(PHP_INT_MAX,PHP_INT_MAX,5000);}catch(OverflowException){$ok=true;}if(!$ok)throw new RuntimeException('Overflow accepted.');echo "PASS: integer-only FX, gross margin, bounds and overflow checks.\n";
