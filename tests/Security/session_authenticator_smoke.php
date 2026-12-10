<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Domain\Auth\UserAccount;use Kral\Infrastructure\Security\CsrfToken;use Kral\Infrastructure\Security\SessionAuthenticator;
if(session_status()!==PHP_SESSION_ACTIVE){session_id(bin2hex(random_bytes(16)));session_start();}
$auth=new SessionAuthenticator();$pending=new UserAccount(7,'0123456789ABCDEF0123456789','pending@example.com','hash','customer','pending');$blocked=false;try{$auth->login($pending);}catch(RuntimeException){$blocked=true;}
if(!$blocked||$auth->userId()!==null)throw new RuntimeException('Pending user session was not blocked.');
$active=new UserAccount(8,'1123456789ABCDEF0123456789','active@example.com','hash','customer','active');$before=session_id();CsrfToken::issue();$auth->login($active);
if($auth->userId()!==8||session_id()===$before)throw new RuntimeException('Login did not rotate session ID or bind user.');
$auth->logout();if($auth->userId()!==null||session_status()===PHP_SESSION_ACTIVE)throw new RuntimeException('Logout did not clear session state.');
echo "PASS: pending-user block, active login, session fixation protection and logout.\n";
