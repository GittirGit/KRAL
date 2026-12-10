<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Database;
use PDO;use Throwable;
final class PdoAuthRateLimiter
{
 public function __construct(private readonly PDO $pdo,private readonly int $limit=5,private readonly int $windowSeconds=900,private readonly int $blockSeconds=900){}
 public function isBlocked(string $fingerprint,string $now):bool{$s=$this->pdo->prepare('SELECT blocked_until FROM auth_rate_limits WHERE fingerprint=:fingerprint LIMIT 1');$s->execute(['fingerprint'=>$fingerprint]);$v=$s->fetchColumn();return is_string($v)&&$v>$now;}
 public function recordFailure(string $fingerprint,string $now):void
 {
  $windowStart=gmdate('Y-m-d H:i:s',strtotime($now.' UTC')-$this->windowSeconds);$blockedUntil=gmdate('Y-m-d H:i:s',strtotime($now.' UTC')+$this->blockSeconds);$owns=!$this->pdo->inTransaction();if($owns)$this->pdo->beginTransaction();
  try{$driver=$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);$sql=$driver==='sqlite'?'INSERT OR IGNORE INTO auth_rate_limits (fingerprint,window_started_at,attempts,blocked_until) VALUES (:fingerprint,:now,0,NULL)':'INSERT IGNORE INTO auth_rate_limits (fingerprint,window_started_at,attempts,blocked_until) VALUES (:fingerprint,:now,0,NULL)';$i=$this->pdo->prepare($sql);$i->execute(['fingerprint'=>$fingerprint,'now'=>$now]);$lock=$driver==='mysql'?' FOR UPDATE':'';$q=$this->pdo->prepare('SELECT window_started_at,attempts FROM auth_rate_limits WHERE fingerprint=:fingerprint'.$lock);$q->execute(['fingerprint'=>$fingerprint]);$row=$q->fetch();if(!is_array($row))throw new \RuntimeException('Rate-limit record could not be locked.');$same=(string)$row['window_started_at']>$windowStart;$attempts=$same?(int)$row['attempts']+1:1;$u=$this->pdo->prepare('UPDATE auth_rate_limits SET window_started_at=:now,attempts=:attempts,blocked_until=:blocked_until WHERE fingerprint=:fingerprint');$u->execute(['now'=>$same?$row['window_started_at']:$now,'attempts'=>$attempts,'blocked_until'=>$attempts>=$this->limit?$blockedUntil:null,'fingerprint'=>$fingerprint]);if($owns)$this->pdo->commit();}
  catch(Throwable $e){if($owns&&$this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
 }
 public function clear(string $fingerprint):void{$s=$this->pdo->prepare('DELETE FROM auth_rate_limits WHERE fingerprint=:fingerprint');$s->execute(['fingerprint'=>$fingerprint]);}
}
