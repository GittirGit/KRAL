<?php
declare(strict_types=1);
namespace Kral\Http\Controllers;
use Kral\Application\Auth\EmailVerificationService;
use Kral\Domain\Auth\AuthService;
use Kral\Infrastructure\Database\PdoAuthorization;
use Kral\Infrastructure\Database\PdoAuthRateLimiter;
use Kral\Infrastructure\Database\PdoSessionRepository;
use Kral\Infrastructure\Database\PdoVerificationTokenRepository;
use Kral\Infrastructure\Security\CsrfToken;
use Kral\Infrastructure\Security\SessionAuthenticator;
use Kral\Infrastructure\Mail\Mailer;
use Kral\Http\Router;
use PDO;
use Throwable;
final class AuthController
{
 private AuthService $auth; private EmailVerificationService $verification; private SessionAuthenticator $sessions; private PdoAuthorization $authorization; private PdoAuthRateLimiter $rateLimiter;
 public function __construct(private readonly PDO $pdo,private readonly Router $router,private readonly Mailer $mailer,private readonly array $appConfig)
 {
  $this->auth=new AuthService(new \Kral\Infrastructure\Database\PdoUserRepository($pdo));
  $this->verification=new EmailVerificationService(new PdoVerificationTokenRepository($pdo));
  $this->sessions=new SessionAuthenticator(new PdoSessionRepository($pdo));$this->authorization=new PdoAuthorization($pdo);$this->rateLimiter=new PdoAuthRateLimiter($pdo);
 }
 public function registerForm():void{if($this->sessions->userId()!==null)$this->router->redirect('/account');$this->router->page('auth/register',['pageTitle'=>'Hesap oluştur','csrfToken'=>CsrfToken::issue()]);}
 public function loginForm():void{if($this->sessions->userId()!==null)$this->router->redirect('/account');$this->router->page('auth/login',['pageTitle'=>'Giriş yap','csrfToken'=>CsrfToken::issue()]);}
 public function register():void
 {
  if(!CsrfToken::validate($_POST['_csrf']??null)){http_response_code(419);$this->router->page('auth/register',['pageTitle'=>'Hesap oluştur','csrfToken'=>CsrfToken::issue(),'error'=>'Formun güvenlik anahtarı yenilendi. Tekrar deneyin.']);return;}
  $email=(string)($_POST['email']??'');$password=(string)($_POST['password']??'');$confirm=(string)($_POST['password_confirmation']??'');
  if(!hash_equals($password,$confirm)){$this->router->page('auth/register',['pageTitle'=>'Hesap oluştur','csrfToken'=>CsrfToken::issue(),'error'=>'Parolalar eşleşmiyor.','email'=>$email]);return;}
  try{$user=$this->auth->register($email,$password);$token=$this->verification->issue($user->id);$url=$this->appConfig['url'].'/verify?token='.rawurlencode($token);
   $sent=($this->appConfig['env']??'')==='local'?false:$this->mailer->send($user->emailNormalized,'KRAL e-posta doğrulama',"Hesabınızı doğrulamak için bağlantıyı açın. Bağlantı 24 saat geçerlidir.\n\n".$url);
   $data=['pageTitle'=>'E-posta doğrulama','mailSent'=>$sent,'appConfig'=>$this->appConfig];if(($this->appConfig['env']??'')==='local')$data['verificationUrl']=$url;$this->router->page('auth/registered',$data);
  }catch(Throwable){$this->router->page('auth/register',['pageTitle'=>'Hesap oluştur','csrfToken'=>CsrfToken::issue(),'error'=>'Hesap oluşturulamadı. Bilgileri kontrol edip tekrar deneyin.','email'=>$email]);}
 }
 public function verifyForm():void{$token=(string)($_GET['token']??'');$valid=preg_match('/^[A-Za-z0-9_-]{40,50}$/',$token)===1;$this->router->page('auth/verify',['pageTitle'=>'E-posta doğrulama','csrfToken'=>CsrfToken::issue(),'token'=>$valid?$token:'','validShape'=>$valid]);}
 public function verify():void
 {
  if(!CsrfToken::validate($_POST['_csrf']??null)){http_response_code(419);$this->router->page('auth/verify',['pageTitle'=>'E-posta doğrulama','csrfToken'=>CsrfToken::issue(),'token'=>'','validShape'=>false,'error'=>'Güvenlik doğrulaması yenilendi. E-postadaki bağlantıyı tekrar açın.']);return;}
  if(!$this->verification->verify((string)($_POST['token']??''))){http_response_code(400);$this->router->page('auth/verify',['pageTitle'=>'E-posta doğrulama','csrfToken'=>CsrfToken::issue(),'token'=>'','validShape'=>false,'error'=>'Bağlantı geçersiz, süresi dolmuş veya daha önce kullanılmış.']);return;}
  $this->router->page('auth/verified',['pageTitle'=>'E-posta doğrulandı']);
 }
 public function login():void
 {
  if(!CsrfToken::validate($_POST['_csrf']??null)){http_response_code(419);$this->router->page('auth/login',['pageTitle'=>'Giriş yap','csrfToken'=>CsrfToken::issue(),'error'=>'Güvenlik doğrulaması yenilendi. Tekrar deneyin.']);return;}
  $email=(string)($_POST['email']??'');$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');$key=(string)($this->appConfig['key']??'')?:'KRAL-LOCAL-ONLY-RATE-LIMIT';$fingerprint=hash_hmac('sha256',$ip.'|'.mb_strtolower(trim($email),'UTF-8'),$key);$now=gmdate('Y-m-d H:i:s');
  if($this->rateLimiter->isBlocked($fingerprint,$now)){http_response_code(429);$this->router->page('auth/login',['pageTitle'=>'Giriş yap','csrfToken'=>CsrfToken::issue(),'error'=>'Çok fazla başarısız deneme yapıldı. 15 dakika sonra tekrar deneyin.']);return;}
  try{$user=$this->auth->authenticate($email,(string)($_POST['password']??''));$this->rateLimiter->clear($fingerprint);$this->sessions->login($user);$this->router->redirect('/account');}
  catch(Throwable){$this->rateLimiter->recordFailure($fingerprint,$now);http_response_code(401);$this->router->page('auth/login',['pageTitle'=>'Giriş yap','csrfToken'=>CsrfToken::issue(),'error'=>'E-posta veya parola hatalı. Hesabınız henüz doğrulanmadıysa e-postanızı kontrol edin.']);}
 }
 public function account():void{$id=$this->sessions->userId();if($id===null)$this->router->redirect('/login');$q=$this->pdo->prepare('SELECT email_normalized,status,verified_at,created_at FROM users WHERE id=:id LIMIT 1');$q->execute(['id'=>$id]);$user=$q->fetch();if(!is_array($user)){$this->sessions->logout();$this->router->redirect('/login');}$this->router->page('auth/account',['pageTitle'=>'Hesabım','user'=>$user,'csrfToken'=>CsrfToken::issue()]);}
 public function admin():void{$id=$this->sessions->userId();if($id===null)$this->router->redirect('/login');if(!$this->authorization->allows($id,'providers.manage')){http_response_code(403);$this->router->page('errors/403',['pageTitle'=>'Erişim reddedildi']);return;}$this->router->page('admin/index',['pageTitle'=>'Yönetim']);}
 public function logout():void{if(!CsrfToken::validate($_POST['_csrf']??null)){http_response_code(419);echo 'CSRF validation failed';return;}$this->sessions->logout();$this->router->redirect('/');}
}
