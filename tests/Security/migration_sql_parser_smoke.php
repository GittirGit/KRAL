<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Infrastructure\Database\SqlScriptParser;
$files=glob(dirname(__DIR__,2).'/database/migrations/*.sql')?:[];sort($files,SORT_STRING);if(count($files)!==4)throw new RuntimeException('Expected four ordered KRAL migrations.');
foreach($files as $file){$sql=file_get_contents($file);if(!is_string($sql))throw new RuntimeException('Migration unreadable.');$statements=SqlScriptParser::split($sql);if($statements===[])throw new RuntimeException('Empty migration: '.basename($file));foreach($statements as $i=>$s)if(!preg_match('/^(CREATE|ALTER|INSERT|UPDATE|DELETE|DROP|SET|REPLACE)\b/i',ltrim($s)))throw new RuntimeException('Unexpected statement: '.basename($file).'#'.$i);echo basename($file).': '.count($statements)." statements.\n";}
echo "PASS: all four migration scripts parse.\n";
