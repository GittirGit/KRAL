<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Bootstrap;
$blocked=false;try{Bootstrap::secureDefaults(['env'=>'production','key'=>'','timezone'=>'UTC','session_name'=>'KRAL_TEST_SESSION']);}catch(RuntimeException){$blocked=true;}if(!$blocked)throw new RuntimeException('Production accepted missing APP_KEY.');
Bootstrap::secureDefaults(['env'=>'production','key'=>str_repeat('k',32),'timezone'=>'UTC','session_name'=>'KRAL_TEST_SESSION']);
echo "PASS: production bootstrap requires configured APP_KEY.\n";
