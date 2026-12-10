<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Database;
use Kral\Domain\Auth\Authorization;use PDO;
final class PdoAuthorization implements Authorization
{
 public function __construct(private readonly PDO $pdo){}
 public function allows(int $userId,string $permission):bool{$sql="SELECT 1 FROM user_roles ur INNER JOIN role_permissions rp ON rp.role_id=ur.role_id INNER JOIN permissions p ON p.id=rp.permission_id INNER JOIN users u ON u.id=ur.user_id WHERE ur.user_id=:user_id AND p.slug=:permission AND u.status='active' LIMIT 1";$s=$this->pdo->prepare($sql);$s->execute(['user_id'=>$userId,'permission'=>$permission]);return $s->fetchColumn()!==false;}
}
