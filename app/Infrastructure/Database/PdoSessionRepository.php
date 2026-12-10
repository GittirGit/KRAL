<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Database;
use Kral\Domain\Auth\SessionRepository;use PDO;
final class PdoSessionRepository implements SessionRepository
{
 public function __construct(private readonly PDO $pdo){}
 public function register(int $userId,string $sessionTokenHash,string $expiresAt,?string $ipHash,?string $userAgentHash):void{$s=$this->pdo->prepare('INSERT INTO user_sessions (user_id,token_hash,expires_at,ip_hash,user_agent_hash) VALUES (:user_id,:token_hash,:expires_at,:ip_hash,:user_agent_hash)');$s->execute(['user_id'=>$userId,'token_hash'=>$sessionTokenHash,'expires_at'=>$expiresAt,'ip_hash'=>$ipHash,'user_agent_hash'=>$userAgentHash]);}
 public function revoke(string $sessionTokenHash):void{$s=$this->pdo->prepare('UPDATE user_sessions SET revoked_at=:now WHERE token_hash=:token_hash AND revoked_at IS NULL');$s->execute(['now'=>gmdate('Y-m-d H:i:s'),'token_hash'=>$sessionTokenHash]);}
 public function isActive(int $userId,string $sessionTokenHash,string $now):bool{$s=$this->pdo->prepare('SELECT 1 FROM user_sessions WHERE user_id=:user_id AND token_hash=:token_hash AND revoked_at IS NULL AND expires_at>:now LIMIT 1');$s->execute(['user_id'=>$userId,'token_hash'=>$sessionTokenHash,'now'=>$now]);return $s->fetchColumn()!==false;}
}
