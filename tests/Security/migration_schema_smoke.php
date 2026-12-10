<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);$files=glob($root.'/database/migrations/*.sql')?:[];sort($files,SORT_STRING);if(count($files)!==4)throw new RuntimeException('Expected four ordered migrations.');
$sql=implode("\n",array_map(static fn(string $f):string=>(string)file_get_contents($f),$files));preg_match_all('/CREATE TABLE\s+(\w+)/i',$sql,$m);$tables=array_map('strtolower',$m[1]);
$required=['users','auth_tokens','wallets','ledger_transactions','ledger_entries','providers','models','model_offers','tariffs','quotes','jobs','job_attempts','job_events','queue_tasks','roles','permissions','user_roles','role_permissions','user_sessions','fx_snapshots','packages','payment_orders','payment_events','provider_events','media_assets','audit_logs','auth_rate_limits','outbox_messages'];
foreach($required as $table)if(!in_array($table,$tables,true))throw new RuntimeException('Missing migration table: '.$table);
preg_match_all('/REFERENCES\s+(\w+)/i',$sql,$refs);foreach($refs[1] as $ref)if(!in_array(strtolower($ref),$tables,true))throw new RuntimeException('Missing FK target: '.$ref);
if(!str_contains($sql,'fk_ledger_payment_order')||!str_contains($sql,'fk_quotes_fx_snapshot')||!str_contains($sql,'uq_outbox_event_key'))throw new RuntimeException('Payment/FX/outbox constraints missing.');
echo "PASS: four migrations, table inventory and FK/index contracts.\n";
