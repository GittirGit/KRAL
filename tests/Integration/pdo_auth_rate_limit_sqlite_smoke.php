<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Infrastructure\Database\PdoAuthRateLimiter;
$pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$pdo->exec('CREATE TABLE auth_rate_limits (fingerprint TEXT PRIMARY KEY, window_started_at TEXT NOT NULL, attempts INTEGER NOT NULL, blocked_until TEXT NULL)');
$limiter=new PdoAuthRateLimiter($pdo,5,900,900);$key=hash('sha256','fixture-ip-and-email');$now=gmdate('Y-m-d H:i:s');
if($limiter->isBlocked($key,$now))throw new RuntimeException('Fresh fingerprint blocked.');
for($i=0;$i<4;$i++)$limiter->recordFailure($key,$now);
if($limiter->isBlocked($key,$now))throw new RuntimeException('Rate limit blocked before threshold.');
$limiter->recordFailure($key,$now);if(!$limiter->isBlocked($key,$now))throw new RuntimeException('Rate limit did not block at threshold.');
$limiter->clear($key);if($limiter->isBlocked($key,$now))throw new RuntimeException('Successful login did not clear rate limit.');
echo "PASS: auth failure window, threshold block and successful-login reset.\n";
