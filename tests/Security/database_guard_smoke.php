<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Infrastructure\Database\Connection;
$c=['host'=>'127.0.0.1','port'=>3306,'database'=>'king','username'=>'root','password'=>'not-a-real-password','charset'=>'utf8mb4'];$rejected=false;try{Connection::fromEnvironment($c);}catch(RuntimeException){$rejected=true;}if(!$rejected)throw new RuntimeException('Non-KRAL DB accepted.');
$c['database']='kral';$rejected=false;try{Connection::fromEnvironment($c);}catch(RuntimeException){$rejected=true;}if(!$rejected)throw new RuntimeException('Non-dedicated DB account accepted.');
echo "PASS: DB identity and dedicated kral_app guards execute before connecting.\n";
