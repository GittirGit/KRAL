<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Infrastructure\Database\SqlScriptParser;
$sql=<<<'SQL'
-- first comment; delimiter ignored
CREATE TABLE items(id INT,label VARCHAR(80) DEFAULT 'one;two');
INSERT INTO items(label) VALUES ('it''s; fine'), ("double;quoted");
# hash comment ; ignored
/* block ; comment */
UPDATE items SET label='escaped\\;still quoted' WHERE id=1;
SQL;
$statements=SqlScriptParser::split($sql);if(count($statements)!==3)throw new RuntimeException('Expected three statements.');
if(!str_contains($statements[0],"'one;two'")||!str_contains($statements[1],"'it''s; fine'")||!str_contains($statements[2],'escaped'))throw new RuntimeException('Quoted semicolon parsing failed.');
$rejected=false;try{SqlScriptParser::split("INSERT INTO x VALUES ('unterminated");}catch(RuntimeException){$rejected=true;}if(!$rejected)throw new RuntimeException('Unterminated literal accepted.');
echo "PASS: SQL parser comments, quoted semicolons, escapes and malformed literal rejection.\n";
