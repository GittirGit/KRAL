<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Security;
use Kral\Domain\Auth\SessionRepository;use Kral\Domain\Auth\UserAccount;use RuntimeException;
final class SessionAuthenticator
{
 public function __construct(private readonly ?SessionRepository $sessions=null){}
 public function login(UserAccount $user):void
 {
  if(session_status()!==PHP_SESSION_ACTIVE)throw new RuntimeException('Secure session is not active.');
  if($user->status!=='active'||$user->id<1)throw new RuntimeException('Only an active user can start an authenticated session.');
  if(!session_regenerate_id(true))throw new RuntimeException('Session identifier rotation failed.');
  $hash=hash('sha256',session_id());$expires=gmdate('Y-m-d H:i:s',time()+43200);
  if($this->sessions!==null){$ip=isset($_SERVER['REMOTE_ADDR'])?hash('sha256',(string)$_SERVER['REMOTE_ADDR']):null;$ua=isset($_SERVER['HTTP_USER_AGENT'])?hash('sha256',(string)$_SERVER['HTTP_USER_AGENT']):null;$this->sessions->register($user->id,$hash,$expires,$ip,$ua);}
  $_SESSION['user_id']=$user->id;$_SESSION['authenticated_at']=time();$_SESSION['auth_role_hint']=$user->role;$_SESSION['_session_hash']=$hash;$_SESSION['_session_expires']=time()+43200;CsrfToken::rotate();
 }
 public function logout():void
 {
  if(session_status()!==PHP_SESSION_ACTIVE)return;$hash=$_SESSION['_session_hash']??null;
  if($this->sessions!==null&&is_string($hash)&&preg_match('/^[a-f0-9]{64}$/',$hash))$this->sessions->revoke($hash);
  $_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',['expires'=>time()-42000,'path'=>$p['path']?:'/','domain'=>$p['domain']??'','secure'=>(bool)$p['secure'],'httponly'=>true,'samesite'=>$p['samesite']?:'Lax']);}session_destroy();
 }
 public function userId():?int
 {
  if(session_status()!==PHP_SESSION_ACTIVE)return null;$id=$_SESSION['user_id']??null;$hash=$_SESSION['_session_hash']??null;$expires=$_SESSION['_session_expires']??0;
  if(!is_int($id)||$id<1||!is_string($hash)||!is_int($expires)||$expires<=time())return null;
  if($this->sessions!==null&&!$this->sessions->isActive($id,$hash,gmdate('Y-m-d H:i:s')))return null;return $id;
 }
}
