<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Application\Auth\EmailVerificationService;use Kral\Infrastructure\Database\PdoSessionRepository;use Kral\Infrastructure\Database\PdoVerificationTokenRepository;
$pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);$pdo->exec('PRAGMA foreign_keys=ON');
$pdo->exec("CREATE TABLE users(id INTEGER PRIMARY KEY,status TEXT NOT NULL,verified_at TEXT NULL)");
$pdo->exec("CREATE TABLE auth_tokens(id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER NOT NULL,purpose TEXT NOT NULL,token_hash TEXT NOT NULL UNIQUE,expires_at TEXT NOT NULL,used_at TEXT NULL,FOREIGN KEY(user_id) REFERENCES users(id))");
$pdo->exec("CREATE TABLE user_sessions(id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER NOT NULL,token_hash TEXT NOT NULL UNIQUE,expires_at TEXT NOT NULL,revoked_at TEXT NULL,ip_hash TEXT NULL,user_agent_hash TEXT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP,last_seen_at TEXT DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id))");
$pdo->exec("INSERT INTO users(id,status) VALUES(1,'pending'),(2,'pending')");$tokens=new PdoVerificationTokenRepository($pdo);$verification=new EmailVerificationService($tokens);$token=$verification->issue(1);
if(!$verification->verify($token)||$verification->verify($token))throw new RuntimeException('Verification token validity/replay contract failed.');
$expired=hash('sha256','expired-token-fixture');$tokens->issue(2,$expired,gmdate('Y-m-d H:i:s',time()-60));if($tokens->consume($expired,gmdate('Y-m-d H:i:s'))!==null)throw new RuntimeException('Expired token accepted.');
if($pdo->query('SELECT status FROM users WHERE id=1')->fetchColumn()!=='active'||$pdo->query('SELECT status FROM users WHERE id=2')->fetchColumn()!=='pending')throw new RuntimeException('Account activation state incorrect.');
$s=new PdoSessionRepository($pdo);$hash=hash('sha256','test-session-id');$s->register(1,$hash,gmdate('Y-m-d H:i:s',time()+3600),null,null);if(!$s->isActive(1,$hash,gmdate('Y-m-d H:i:s')))throw new RuntimeException('Session not active.');$s->revoke($hash);if($s->isActive(1,$hash,gmdate('Y-m-d H:i:s')))throw new RuntimeException('Revoked session remained active.');
echo "PASS: email token expiry/replay, activation and persistent session register/revoke.\n";
