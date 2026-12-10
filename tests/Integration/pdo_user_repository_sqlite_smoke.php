<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Infrastructure\Database\PdoUserRepository;
$pdo=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);$pdo->exec('PRAGMA foreign_keys=ON');
$pdo->exec('CREATE TABLE users(id INTEGER PRIMARY KEY AUTOINCREMENT,public_id TEXT NOT NULL UNIQUE,email_normalized TEXT NOT NULL UNIQUE,password_hash TEXT NOT NULL,role TEXT NOT NULL,status TEXT NOT NULL)');
$pdo->exec('CREATE TABLE roles(id INTEGER PRIMARY KEY AUTOINCREMENT,slug TEXT NOT NULL UNIQUE)');$pdo->exec("INSERT INTO roles(slug) VALUES('customer')");
$pdo->exec('CREATE TABLE user_roles(user_id INTEGER NOT NULL,role_id INTEGER NOT NULL,PRIMARY KEY(user_id,role_id),FOREIGN KEY(user_id) REFERENCES users(id),FOREIGN KEY(role_id) REFERENCES roles(id))');
$r=new PdoUserRepository($pdo);$created=$r->create('0123456789ABCDEF0123456789','test@example.com',password_hash('long-test-password',PASSWORD_DEFAULT));$found=$r->findByEmail('test@example.com');$assigned=(int)$pdo->query('SELECT COUNT(*) FROM user_roles WHERE user_id='.(int)$created->id)->fetchColumn();
if($found===null||$found->id!==$created->id||$created->status!=='pending'||$assigned!==1)throw new RuntimeException('PDO repository did not atomically create user and assign role.');
$failed=false;try{$r->create('1123456789ABCDEF0123456789','test@example.com','another-hash');}catch(PDOException){$failed=true;}
if(!$failed||(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()!==1)throw new RuntimeException('Duplicate email did not preserve unique account state.');
echo "PASS: PDO user repository prepared statements, identity and customer RBAC assignment.\n";
