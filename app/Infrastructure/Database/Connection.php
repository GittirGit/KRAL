<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Database;
use PDO;use RuntimeException;
final class Connection
{
 public static function fromEnvironment(array $config):PDO
 {
  if(strtolower((string)($config['database']??''))!=='kral')throw new RuntimeException('KRAL database guard rejected a non-KRAL database name.');
  if(($config['username']??'')!=='kral_app'||($config['password']??'')==='')throw new RuntimeException('A dedicated kral_app database account and password are required.');
  $dsn=sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',$config['host'],$config['port'],$config['database'],$config['charset']);
  $pdo=new PDO($dsn,$config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false]);
  $pdo->exec("SET time_zone = '+00:00'");$pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
  if(strtolower((string)$pdo->query('SELECT DATABASE()')->fetchColumn())!=='kral')throw new RuntimeException('Connected database identity does not match KRAL.');
  return $pdo;
 }
}
