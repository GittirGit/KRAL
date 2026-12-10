<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Database;
use Kral\Domain\Auth\UserAccount;use Kral\Domain\Auth\UserRepository;use PDO;use RuntimeException;use Throwable;
final class PdoUserRepository implements UserRepository
{
 public function __construct(private readonly PDO $pdo){}
 public function findByEmail(string $normalizedEmail):?UserAccount{$s=$this->pdo->prepare('SELECT id,public_id,email_normalized,password_hash,role,status FROM users WHERE email_normalized=:email LIMIT 1');$s->execute(['email'=>$normalizedEmail]);$r=$s->fetch();return is_array($r)?$this->hydrate($r):null;}
 public function create(string $publicId,string $normalizedEmail,string $passwordHash):UserAccount
 {
  $owns=!$this->pdo->inTransaction();if($owns)$this->pdo->beginTransaction();
  try{$s=$this->pdo->prepare("INSERT INTO users (public_id,email_normalized,password_hash,role,status) VALUES (:public_id,:email,:password_hash,'customer','pending')");$s->execute(['public_id'=>$publicId,'email'=>$normalizedEmail,'password_hash'=>$passwordHash]);$id=(int)$this->pdo->lastInsertId();$q=$this->pdo->query("SELECT id FROM roles WHERE slug='customer' LIMIT 1");$role=$q->fetchColumn();if(!is_numeric($role))throw new RuntimeException('Customer RBAC role is missing; apply KRAL migration 002 first.');$a=$this->pdo->prepare('INSERT INTO user_roles (user_id,role_id) VALUES (:user_id,:role_id)');$a->execute(['user_id'=>$id,'role_id'=>(int)$role]);if($owns)$this->pdo->commit();return new UserAccount($id,$publicId,$normalizedEmail,$passwordHash,'customer','pending');}
  catch(Throwable $e){if($owns&&$this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
 }
 public function updatePasswordHash(int $userId,string $passwordHash):void{$s=$this->pdo->prepare('UPDATE users SET password_hash=:password_hash WHERE id=:id');$s->execute(['password_hash'=>$passwordHash,'id'=>$userId]);}
 private function hydrate(array $r):UserAccount{return new UserAccount((int)$r['id'],(string)$r['public_id'],(string)$r['email_normalized'],(string)$r['password_hash'],(string)$r['role'],(string)$r['status']);}
}
