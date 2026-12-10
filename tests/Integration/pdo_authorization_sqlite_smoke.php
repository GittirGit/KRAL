<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Infrastructure\Database\PdoAuthorization;
$pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, status TEXT NOT NULL)');
$pdo->exec('CREATE TABLE user_roles (user_id INTEGER NOT NULL, role_id INTEGER NOT NULL)');
$pdo->exec('CREATE TABLE role_permissions (role_id INTEGER NOT NULL, permission_id INTEGER NOT NULL)');
$pdo->exec('CREATE TABLE permissions (id INTEGER PRIMARY KEY, slug TEXT NOT NULL)');
$pdo->exec("INSERT INTO users VALUES (1,'active'),(2,'pending')");
$pdo->exec('INSERT INTO user_roles VALUES (1,10),(2,10),(1,20)');
$pdo->exec("INSERT INTO permissions VALUES (100,'providers.manage'),(200,'studio.use')");
$pdo->exec('INSERT INTO role_permissions VALUES (10,100),(20,200)');
$a=new PdoAuthorization($pdo);
if(!$a->allows(1,'providers.manage'))throw new RuntimeException('Admin permission not granted.');
if($a->allows(1,'billing.read_own'))throw new RuntimeException('Unassigned permission granted.');
if($a->allows(2,'providers.manage'))throw new RuntimeException('Pending account permission granted.');
echo "PASS: RBAC allow/deny and active-account enforcement.\n";
