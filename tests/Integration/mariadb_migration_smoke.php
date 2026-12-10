<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Kral\Application\Queue\GenerationSubmitHandler;
use Kral\Application\Queue\OutboxRelay;
use Kral\Application\Queue\QueueWorker;
use Kral\Application\Queue\QueueTaskHandler;
use Kral\Domain\Queue\QueueTask;
use Kral\Domain\Queue\QueueTaskRepository;
use Kral\Infrastructure\Database\Connection;
use Kral\Infrastructure\Queue\PdoOutboxRepository;
use Kral\Infrastructure\Queue\PdoQueueTaskRepository;
use Kral\Providers\Registry\AdapterRegistry;

$root = dirname(__DIR__, 2);
$env = getenv();
if (!is_array($env)) {
    throw new RuntimeException('Process environment is unavailable.');
}
$env['KRAL_ALLOW_MIGRATIONS'] = 'true';
$env['DB_HOST'] = '127.0.0.1';
$env['DB_PORT'] = '3306';
$env['DB_NAME'] = 'kral';
$env['DB_USER'] = 'kral_app';
$env['DB_PASSWORD'] = 'kral_ci_password';
foreach (['KRAL_ALLOW_MIGRATIONS', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $name) {
    putenv($name . '=' . $env[$name]);
    $_ENV[$name] = $env[$name];
}

$runMigration = static function (array $environment, string $root): array {
    $pipes = [];
    $process = proc_open([PHP_BINARY, $root . '/bin/migrate.php'], [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes, $root, $environment);
    if (!is_resource($process)) {
        throw new RuntimeException('MariaDB migration subprocess could not start.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return ['exit' => proc_close($process), 'stdout' => (string) $stdout, 'stderr' => (string) $stderr];
};

$first = $runMigration($env, $root);
if ($first['exit'] !== 0) {
    throw new RuntimeException('MariaDB clean-schema migration failed: ' . substr($first['stderr'], 0, 500));
}
$second = $runMigration($env, $root);
if ($second['exit'] !== 0 || !str_contains($second['stdout'], 'Already applied:')) {
    throw new RuntimeException('MariaDB migration second-run idempotency failed.');
}

$pdo = Connection::fromEnvironment(require $root . '/config/db.php');
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
if (!str_contains(strtolower($version), 'mariadb') || !str_starts_with($version, '10.5.')) {
    throw new RuntimeException('Expected MariaDB 10.5, got ' . $version);
}

$migrations = $pdo->query("SELECT version,status FROM schema_migrations ORDER BY version")->fetchAll(PDO::FETCH_KEY_PAIR);
if (count($migrations) !== 4 || count(array_filter($migrations, static fn (string $status): bool => $status === 'applied')) !== 4) {
    throw new RuntimeException('Not all four MariaDB migrations were recorded as applied.');
}

$queue1 = new PdoQueueTaskRepository($pdo);
$pdo2 = Connection::fromEnvironment(require $root . '/config/db.php');
$pdo2->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$queue2 = new PdoQueueTaskRepository($pdo2);
$now = gmdate('Y-m-d H:i:s');

if (!$queue1->enqueue('generation.mariadb', 9001, 'mariadb:queue:9001', $now, 3)) {
    throw new RuntimeException('MariaDB queue insert failed.');
}
$claimed = $queue1->claim($now, gmdate('Y-m-d H:i:s', time() + 120));
if ($claimed === null || $claimed->entityId !== 9001) {
    throw new RuntimeException('MariaDB native prepared queue claim failed.');
}
if ($queue2->claim($now, gmdate('Y-m-d H:i:s', time() + 120)) !== null) {
    throw new RuntimeException('A second MariaDB connection claimed an already leased task.');
}
if (!$queue1->complete($claimed->id, $claimed->leaseToken)) {
    throw new RuntimeException('MariaDB queue lease owner could not complete task.');
}

$outbox = new PdoOutboxRepository($pdo);
$pdo->beginTransaction();
if (!$outbox->append('mariadb:event:9002', 'generation.mariadb', 9002, 'mariadb:outbox:9002', ['id' => 9002], 2)) {
    $pdo->rollBack();
    throw new RuntimeException('MariaDB outbox append failed inside caller transaction.');
}
$pdo->commit();
if ($outbox->append('mariadb:event:9002', 'generation.mariadb', 9002, 'mariadb:outbox:9002', ['id' => 9002], 2)) {
    throw new RuntimeException('MariaDB outbox duplicate event was accepted.');
}
$nowMicro = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');
$leaseMicro = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+120 seconds')->format('Y-m-d H:i:s.u');
$message = $outbox->claim($nowMicro, $leaseMicro);
if ($message === null || $message->entityId !== 9002) {
    throw new RuntimeException('MariaDB outbox native prepared claim failed.');
}
if (!$outbox->markDelivered($message->id, $message->leaseToken, gmdate('Y-m-d H:i:s'))) {
    throw new RuntimeException('MariaDB outbox lease owner could not mark delivered.');
}

$foreignKeys = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()")->fetchColumn();
if ($foreignKeys < 15) {
    throw new RuntimeException('MariaDB migration foreign-key inventory is unexpectedly small.');
}

$checksum = hash_file('sha256', $root . '/database/migrations/001_core.sql');
$corrupt = $pdo->prepare("UPDATE schema_migrations SET checksum=:bad WHERE version='001_core.sql'");
$corrupt->execute(['bad' => str_repeat('a', 64)]);
$drift = $runMigration($env, $root);
if ($drift['exit'] === 0 || !str_contains($drift['stderr'], 'checksum mismatch')) {
    throw new RuntimeException('MariaDB migration checksum drift was not rejected.');
}
$restore = $pdo->prepare("UPDATE schema_migrations SET checksum=:checksum WHERE version='001_core.sql'");
$restore->execute(['checksum' => $checksum]);


$nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$future = $nowUtc->modify('+30 minutes')->format('Y-m-d H:i:s.u');
$past = $nowUtc->modify('-1 minute')->format('Y-m-d H:i:s.u');
$pdo->exec("INSERT INTO users(public_id,email_normalized,password_hash,status) VALUES('USERTEST000000000000000001','submit-test@example.invalid','test-hash','active')");
$userId=(int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO wallets(user_id,available_units,reserved_units) VALUES(".$userId.",500,0)");
$pdo->exec("INSERT INTO providers(slug,name,adapter_key,enabled,health_state) VALUES('ci-mock','CI Mock','mock',1,'healthy')");
$providerId=(int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO models(public_id,slug,family,model_version,task_kind,title_tr,status,capabilities_json,license_status) VALUES('MODELTEST00000000000000001','ci-mock-model','mock','1','text_to_video','CI Mock Model','active','{}','verified')");
$modelId=(int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO model_offers(model_id,provider_id,external_model_id,route_version,enabled,capabilities_json) VALUES(".$modelId.",".$providerId.",'ci-mock-v1',1,1,'{}')");
$offerId=(int)$pdo->lastInsertId();
$tariff=$pdo->prepare("INSERT INTO tariffs(offer_id,version,currency,unit_kind,unit_price_micro,minimum_units,rounding_rule,effective_from,source_url,approval_status) VALUES(:offer,1,'USD','second',100,1,'ceil',UTC_TIMESTAMP(6),'https://example.invalid/ci','approved')");
$tariff->execute(['offer'=>$offerId]);$tariffId=(int)$pdo->lastInsertId();
$quoteInsert=$pdo->prepare("INSERT INTO quotes(public_id,user_id,offer_id,tariff_id,normalized_input_hash,params_json,cost_max_usd_micro,sale_credit_units,expires_at) VALUES(:public,:user,:offer,:tariff,:hash,:params,100,:units,:expiry)");
$quoteInsert->execute(['public'=>'QUOTE000000000000000000000','user'=>$userId,'offer'=>$offerId,'tariff'=>$tariffId,'hash'=>hash('sha256','ci-prompt'),'params'=>'{"prompt":"test"}','units'=>100,'expiry'=>$future]);
$submitter=new \Kral\Application\Generation\SubmitGeneration($pdo);
$submission=$submitter->submit($userId,'QUOTE000000000000000000000','client-request-ci-0001',true);
if($submission->state!=='reserved'||$submission->reservedUnits!==100||$submission->replayed)throw new RuntimeException('Generation submit did not create a first reservation.');
$walletRow=$pdo->query('SELECT available_units,reserved_units FROM wallets WHERE user_id='.$userId)->fetch(PDO::FETCH_ASSOC);
if((int)$walletRow['available_units']!==400||(int)$walletRow['reserved_units']!==100)throw new RuntimeException('Generation wallet reservation balances are incorrect.');
$ledgerCheck=$pdo->prepare('SELECT SUM(le.delta_units) FROM ledger_entries le INNER JOIN ledger_transactions lt ON lt.id=le.transaction_id WHERE lt.job_id=:job');
$ledgerCheck->execute(['job'=>$submission->jobId]);if((int)$ledgerCheck->fetchColumn()!==0)throw new RuntimeException('Generation ledger is not balanced.');
$outboxCheck=$pdo->prepare("SELECT COUNT(*) FROM outbox_messages WHERE event_key=:event AND state='pending'");$outboxCheck->execute(['event'=>'job:'.$submission->jobId.':submit']);if((int)$outboxCheck->fetchColumn()!==1)throw new RuntimeException('Generation submit outbox event missing.');
$replay=$submitter->submit($userId,'QUOTE000000000000000000000','client-request-ci-0001',true);
if(!$replay->replayed||$replay->jobId!==$submission->jobId)throw new RuntimeException('Generation idempotent replay did not return the original job.');
$counts=$pdo->query('SELECT (SELECT COUNT(*) FROM jobs WHERE user_id='.$userId.') jobs_count,(SELECT COUNT(*) FROM ledger_transactions WHERE job_id='.$submission->jobId.') ledger_count,(SELECT COUNT(*) FROM outbox_messages WHERE entity_id='.$submission->jobId.') outbox_count')->fetch(PDO::FETCH_ASSOC);
if((int)$counts['jobs_count']!==1||(int)$counts['ledger_count']!==1||(int)$counts['outbox_count']!==1)throw new RuntimeException('Generation replay duplicated financial or queue records.');
$relay=new OutboxRelay(new PdoOutboxRepository($pdo),new PdoQueueTaskRepository($pdo));
$relayStats=$relay->runBatch(10);
if($relayStats['published']!==1)throw new RuntimeException('Generation outbox event was not published to the MariaDB queue.');
$handler=new GenerationSubmitHandler($pdo,new AdapterRegistry(true));
$recordingHandler=new class($handler) implements QueueTaskHandler {
 public ?\Throwable $failure=null;
 public function __construct(private readonly GenerationSubmitHandler $inner){}
 public function supports(string $kind):bool{return $this->inner->supports($kind);}
 public function handle(QueueTask $task):void{try{$this->inner->handle($task);}catch(\Throwable $e){$this->failure=$e;throw $e;}}
};
$worker=new QueueWorker(new PdoQueueTaskRepository($pdo),[$recordingHandler]);
$workerStats=$worker->runBatch(10);
if($workerStats['claimed']!==1||$workerStats['completed']!==1)throw new RuntimeException('Generation submit worker did not complete the mock provider attempt: '.($recordingHandler->failure?->getMessage()??'no handler exception captured'));
$jobState=$pdo->prepare('SELECT state FROM jobs WHERE id=:id');$jobState->execute(['id'=>$submission->jobId]);
if($jobState->fetchColumn()!=='provider_queued')throw new RuntimeException('Accepted mock provider attempt did not advance the job state.');
$attemptCount=$pdo->prepare('SELECT COUNT(*) FROM job_attempts WHERE job_id=:id');$attemptCount->execute(['id'=>$submission->jobId]);
if((int)$attemptCount->fetchColumn()!==1)throw new RuntimeException('Generation worker created more than one provider attempt.');
$duplicateTask=new QueueTask(999,'generation.submit',$submission->jobId,'duplicate:job:'.$submission->jobId,1,8,'duplicate-lease-token');
$handler->handle($duplicateTask);
$attemptCount->execute(['id'=>$submission->jobId]);
if((int)$attemptCount->fetchColumn()!==1)throw new RuntimeException('Duplicate generation delivery submitted another provider attempt.');
echo "PASS: outbox-to-MariaDB-queue mock provider submit, accepted attempt and duplicate delivery no-resubmit.\\n";
$quoteInsert->execute(['public'=>'QUOTELOW000000000000000001','user'=>$userId,'offer'=>$offerId,'tariff'=>$tariffId,'hash'=>hash('sha256','low-credit'),'params'=>'{"prompt":"low"}','units'=>600,'expiry'=>$future]);
$lowRejected=false;try{$submitter->submit($userId,'QUOTELOW000000000000000001','client-request-ci-0002',true);}catch(\DomainException){$lowRejected=true;}if(!$lowRejected)throw new RuntimeException('Insufficient wallet balance was accepted.');
$lowQuote=$pdo->prepare('SELECT used_at FROM quotes WHERE public_id=:public');$lowQuote->execute(['public'=>'QUOTELOW000000000000000001']);if($lowQuote->fetchColumn()!==null)throw new RuntimeException('Failed insufficient-credit request consumed its quote.');
$quoteInsert->execute(['public'=>'QUOTEEXPIRED00000000000000','user'=>$userId,'offer'=>$offerId,'tariff'=>$tariffId,'hash'=>hash('sha256','expired'),'params'=>'{"prompt":"expired"}','units'=>10,'expiry'=>$past]);
$expiredRejected=false;try{$submitter->submit($userId,'QUOTEEXPIRED00000000000000','client-request-ci-0003',true);}catch(\DomainException){$expiredRejected=true;}if(!$expiredRejected)throw new RuntimeException('Expired quote was accepted.');
echo "PASS: atomic generation submission, quote expiry, wallet reserve, balanced ledger, outbox, idempotent replay and insufficient credit rejection.\n";

$fakeProvider = new class implements \Kral\Providers\Contracts\VideoProvider {
    public int $submitCalls = 0;
    public bool $transactionOpenDuringSubmit = false;
    public string $mode = 'reject';
    public function key(): string { return 'ci-fake'; }
    public function validate(array $input, array $offer): \Kral\Providers\Contracts\ValidationResult { return new \Kral\Providers\Contracts\ValidationResult(true); }
    public function estimate(array $input, array $tariff): \Kral\Providers\Contracts\CostEstimate { return new \Kral\Providers\Contracts\CostEstimate(false, null, 'test-only'); }
    public function submit(array $input, string $idempotencyKey, array $offer): \Kral\Providers\Contracts\SubmitResult {
        $this->submitCalls++;
        $this->transactionOpenDuringSubmit = $GLOBALS['kral_test_pdo']->inTransaction();
        if ($this->mode === 'unknown') return new \Kral\Providers\Contracts\SubmitResult(false, null, 'timeout', true);
        return new \Kral\Providers\Contracts\SubmitResult(false, null, 'definitive_rejection', false);
    }
    public function poll(string $externalTaskId, array $offer): \Kral\Providers\Contracts\ProviderStatus { return new \Kral\Providers\Contracts\ProviderStatus('unknown'); }
    public function cancel(string $externalTaskId, array $offer): \Kral\Providers\Contracts\CancelResult { return new \Kral\Providers\Contracts\CancelResult(false, false, 'unsupported'); }
    public function normalizeCallback(string $rawBody, array $headers, array $offer): \Kral\Providers\Contracts\EventResult { return new \Kral\Providers\Contracts\EventResult(false); }
    public function health(array $offer): \Kral\Providers\Contracts\HealthResult { return new \Kral\Providers\Contracts\HealthResult('test'); }
};
$GLOBALS['kral_test_pdo'] = $pdo;
$pdo->prepare("UPDATE providers SET adapter_key='ci-fake' WHERE id=:id")->execute(['id'=>$providerId]);
$failureRegistry = new AdapterRegistry(true, [$fakeProvider]);
$failureHandler = new GenerationSubmitHandler($pdo, $failureRegistry);

$seedQuote = static function (string $publicId, string $hash, int $units) use ($quoteInsert, $userId, $offerId, $tariffId, $future): void {
    $quoteInsert->execute(['public'=>$publicId,'user'=>$userId,'offer'=>$offerId,'tariff'=>$tariffId,'hash'=>hash('sha256',$hash),'params'=>'{"prompt":"failure branch"}','units'=>$units,'expiry'=>$future]);
};
$seedJob = static function (string $quotePublicId, string $requestKey) use ($submitter, $userId): int {
    return $submitter->submit($userId,$quotePublicId,$requestKey,true)->jobId;
};
$queueTask = static function (int $jobId, string $dedupe) use ($pdo): QueueTask {
    $pdo->prepare("INSERT INTO queue_tasks(task_kind,entity_id,dedupe_key,state,run_after,attempts,max_attempts) VALUES('generation.submit',:job,:dedupe,'queued',UTC_TIMESTAMP(6),0,3)")
        ->execute(['job'=>$jobId,'dedupe'=>$dedupe]);
    return new QueueTask((int)$pdo->lastInsertId(),'generation.submit',$jobId,$dedupe,1,3,'test-lease-'.$jobId);
};

$seedQuote('QREJECT0000000000000000000','reject-case',50);
$rejectJobId=$seedJob('QREJECT0000000000000000000','client-request-reject-0001');
$rejectTask=$queueTask($rejectJobId,'ci:reject:'.$rejectJobId);
$walletBeforeReject=$pdo->query('SELECT available_units,reserved_units FROM wallets WHERE user_id='.$userId)->fetch(PDO::FETCH_ASSOC);
$failureHandler->handle($rejectTask);
$rejectState=$pdo->prepare('SELECT state,reserved_units FROM jobs WHERE id=:id');
$rejectState->execute(['id'=>$rejectJobId]);$rejectRow=$rejectState->fetch(PDO::FETCH_ASSOC);
if($rejectRow['state']!=='failed'||(int)$rejectRow['reserved_units']!==50)throw new RuntimeException('Definitive provider rejection did not fail job and preserve audit reservation amount.');
$rejectWallet=$pdo->query('SELECT available_units,reserved_units FROM wallets WHERE user_id='.$userId)->fetch(PDO::FETCH_ASSOC);
if((int)$rejectWallet['available_units']!==(int)$walletBeforeReject['available_units']+50||(int)$rejectWallet['reserved_units']!==(int)$walletBeforeReject['reserved_units']-50)throw new RuntimeException('Definitive rejection did not release exactly the job reservation.');
$rejectLedger=$pdo->prepare("SELECT COUNT(*),COALESCE(SUM(le.delta_units),0) FROM ledger_entries le INNER JOIN ledger_transactions lt ON lt.id=le.transaction_id WHERE lt.job_id=:job AND lt.transaction_type='release'");
$rejectLedger->execute(['job'=>$rejectJobId]);$rejectLedgerRow=$rejectLedger->fetch(PDO::FETCH_NUM);
if((int)$rejectLedgerRow[0]!==2||(int)$rejectLedgerRow[1]!==0)throw new RuntimeException('Definitive rejection ledger release is not balanced.');
$rejectCalls=$fakeProvider->submitCalls;$failureHandler->handle($rejectTask);
if($fakeProvider->submitCalls!==$rejectCalls)throw new RuntimeException('Duplicate definitive rejection delivery caused another provider POST.');

$fakeProvider->mode='unknown';
$seedQuote('QUNKNOWN000000000000000000','unknown-case',40);
$unknownJobId=$seedJob('QUNKNOWN000000000000000000','client-request-unknown-0001');
$unknownTask=$queueTask($unknownJobId,'ci:unknown:'.$unknownJobId);
$walletBeforeUnknown=$pdo->query('SELECT available_units,reserved_units FROM wallets WHERE user_id='.$userId)->fetch(PDO::FETCH_ASSOC);
$failureHandler->handle($unknownTask);
$unknownState=$pdo->prepare('SELECT state,reserved_units FROM jobs WHERE id=:id');$unknownState->execute(['id'=>$unknownJobId]);$unknownRow=$unknownState->fetch(PDO::FETCH_ASSOC);
if($unknownRow['state']!=='review_required'||(int)$unknownRow['reserved_units']!==40)throw new RuntimeException('Ambiguous acceptance did not preserve job for review.');
$unknownWallet=$pdo->query('SELECT available_units,reserved_units FROM wallets WHERE user_id='.$userId)->fetch(PDO::FETCH_ASSOC);
if((int)$unknownWallet['available_units']!==(int)$walletBeforeUnknown['available_units']||(int)$unknownWallet['reserved_units']!==(int)$walletBeforeUnknown['reserved_units'])throw new RuntimeException('Ambiguous acceptance changed wallet balances; the reservation must remain untouched.');
$unknownAttempt=$pdo->prepare("SELECT acceptance_status,attempt_state FROM job_attempts WHERE job_id=:job");$unknownAttempt->execute(['job'=>$unknownJobId]);$unknownAttemptRow=$unknownAttempt->fetch(PDO::FETCH_ASSOC);
if($unknownAttemptRow['acceptance_status']!=='unknown'||$unknownAttemptRow['attempt_state']!=='review_required')throw new RuntimeException('Ambiguous provider attempt state not persisted.');
$unknownCalls=$fakeProvider->submitCalls;$failureHandler->handle($unknownTask);
if($fakeProvider->submitCalls!==$unknownCalls)throw new RuntimeException('Duplicate ambiguous acceptance delivery caused a second provider POST.');
if($fakeProvider->transactionOpenDuringSubmit)throw new RuntimeException('Provider network call occurred inside a database transaction.');

echo "PASS: MariaDB definitive provider rejection releases credits with balanced ledger; ambiguous acceptance preserves reservation and never resubmits.\\n";

$seedQuote('QCRASH00000000000000000000','crash-after-send',30);
$crashJobId=$seedJob('QCRASH00000000000000000000','client-request-crash-0001');
$pdo->prepare("UPDATE jobs SET state='submitting' WHERE id=:id")->execute(['id'=>$crashJobId]);
$crashAttempt=$pdo->prepare("INSERT INTO job_attempts(job_id,attempt_no,provider_id,offer_id,provider_idempotency_key,request_sent_at,acceptance_status,attempt_state,request_hash) VALUES(:job,1,:provider,:offer,:key,UTC_TIMESTAMP(6),'sent','submitting',:hash)");
$crashAttempt->execute(['job'=>$crashJobId,'provider'=>$providerId,'offer'=>$offerId,'key'=>'kral-job-'.$crashJobId.'-attempt-1','hash'=>hash('sha256','crash-after-send')]);
$crashTask=$queueTask($crashJobId,'ci:crash:'.$crashJobId);
$walletBeforeCrash=$pdo->query('SELECT available_units,reserved_units FROM wallets WHERE user_id='.$userId)->fetch(PDO::FETCH_ASSOC);
$callsBeforeCrash=$fakeProvider->submitCalls;
$failureHandler->handle($crashTask);
$crashState=$pdo->prepare('SELECT state,reserved_units FROM jobs WHERE id=:id');$crashState->execute(['id'=>$crashJobId]);$crashRow=$crashState->fetch(PDO::FETCH_ASSOC);
if($crashRow['state']!=='review_required'||(int)$crashRow['reserved_units']!==30)throw new RuntimeException('Crash-after-send job was not moved to review with reservation intact.');
$walletAfterCrash=$pdo->query('SELECT available_units,reserved_units FROM wallets WHERE user_id='.$userId)->fetch(PDO::FETCH_ASSOC);
if((int)$walletAfterCrash['available_units']!==(int)$walletBeforeCrash['available_units']||(int)$walletAfterCrash['reserved_units']!==(int)$walletBeforeCrash['reserved_units'])throw new RuntimeException('Crash-after-send changed wallet balances.');
if($fakeProvider->submitCalls!==$callsBeforeCrash)throw new RuntimeException('Crash-after-send caused a second provider POST.');
$failureHandler->handle($crashTask);
if($fakeProvider->submitCalls!==$callsBeforeCrash)throw new RuntimeException('Duplicate crash recovery caused a second provider POST.');



echo "PASS: MariaDB 10.5 migrations, second-run idempotency, FK inventory, PDO native queue/outbox prepares, two-connection lease ownership and checksum drift rejection.\n";
