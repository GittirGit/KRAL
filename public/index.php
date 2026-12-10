<?php
declare(strict_types=1);
use Kral\Bootstrap;use Kral\Domain\Models\ModelCatalog;use Kral\Http\Router;use Kral\Http\Controllers\AuthController;use Kral\Infrastructure\Database\Connection;use Kral\Infrastructure\Mail\NativeMailer;use Kral\Infrastructure\Security\CsrfToken;use Kral\Http\Controllers\GenerationController;use Kral\Infrastructure\Database\PdoSessionRepository;use Kral\Infrastructure\Security\SessionAuthenticator;
$root=dirname(__DIR__);if(PHP_SAPI==='cli-server'){$requested=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);if(is_string($requested)&&$requested!==''){$candidate=realpath(__DIR__.$requested);if($candidate!==false&&str_starts_with($candidate,realpath(__DIR__).DIRECTORY_SEPARATOR)&&is_file($candidate))return false;}}
require $root.'/vendor/autoload.php';Bootstrap::loadEnvironment($root);$config=require $root.'/config/app.php';Bootstrap::secureDefaults($config);$router=new Router();$pdo=null;
$auth=static function()use(&$pdo,$root,$router,$config):AuthController{if(!$pdo instanceof PDO)$pdo=Connection::fromEnvironment(require $root.'/config/db.php');return new AuthController($pdo,$router,new NativeMailer(getenv('MAIL_FROM')?:''),$config);};
$unavailable=static function()use($router):void{http_response_code(503);$router->page('errors/service-unavailable',['pageTitle'=>'Hesap servisi geçici olarak kullanılamıyor']);};
$router->get('/',static fn()=>$router->page('home',['pageTitle'=>'Yapay zekâ video stüdyosu']));
$router->get('/studio',static fn()=>$router->page('studio/index',['pageTitle'=>'Video stüdyosu']));
$router->get('/models',static function()use($router,$root):void{$catalog=new ModelCatalog($root.'/catalog/models');$router->page('models/index',['pageTitle'=>'Model kataloğu','models'=>$catalog->all()]);});
$router->get('/roadmap',static fn()=>$router->page('roadmap',['pageTitle'=>'Geliştirme planı']));
$router->get('/register',static fn()=>$router->page('auth/register',['pageTitle'=>'Hesap oluştur','csrfToken'=>CsrfToken::issue()]));
$router->post('/register',static function()use($auth,$unavailable):void{try{$auth()->register();}catch(Throwable){$unavailable();}});
$router->get('/login',static fn()=>$router->page('auth/login',['pageTitle'=>'Giriş yap','csrfToken'=>CsrfToken::issue()]));
$router->post('/login',static function()use($auth,$unavailable):void{try{$auth()->login();}catch(Throwable){$unavailable();}});
$router->get('/verify',static function()use($router):void{$token=(string)($_GET['token']??'');$valid=preg_match('/^[A-Za-z0-9_-]{40,50}$/',$token)===1;$router->page('auth/verify',['pageTitle'=>'E-posta doğrulama','csrfToken'=>CsrfToken::issue(),'token'=>$valid?$token:'','validShape'=>$valid]);});
$router->post('/verify',static function()use($auth,$unavailable):void{try{$auth()->verify();}catch(Throwable){$unavailable();}});
$router->get('/account',static function()use($auth,$unavailable):void{try{$auth()->account();}catch(Throwable){$unavailable();}});
$router->get('/admin',static function()use($auth,$unavailable):void{try{$auth()->admin();}catch(Throwable){$unavailable();}});
$router->post('/logout',static function()use($auth,$unavailable):void{try{$auth()->logout();}catch(Throwable){$unavailable();}});
$router->post('/api/v1/jobs',static function()use(&$pdo,$root):void{
 try{
  if(!$pdo instanceof PDO)$pdo=Connection::fromEnvironment(require $root.'/config/db.php');
  $controller=new GenerationController($pdo,new SessionAuthenticator(new PdoSessionRepository($pdo)));
  $controller->submit();
 }catch(Throwable){
  http_response_code(503);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
  echo json_encode(['status'=>503,'error'=>['code'=>'generation_unavailable','message'=>'İş şu anda kabul edilemiyor.']]);
 }
});
$router->dispatch($_SERVER['REQUEST_METHOD']??'GET',parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/');
