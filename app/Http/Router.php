<?php
declare(strict_types=1);
namespace Kral\Http;
final class Router
{
 private array $routes=[];
 public function get(string $path,callable $handler):void{$this->routes['GET'][$path]=$handler;}
 public function post(string $path,callable $handler):void{$this->routes['POST'][$path]=$handler;}
 public function redirect(string $path,int $status=303):never{header('Location: '.$path,true,$status);exit;}
 public function dispatch(string $method,string $path):void
 {
  $handler=$this->routes[$method][$path]??null;
  if($handler===null){http_response_code(404);$this->page('errors/404',['pageTitle'=>'Sayfa bulunamadı']);return;}
  $handler();
 }
 public function page(string $view,array $data=[]):void
 {
  $base=dirname(__DIR__).'/Views/';$viewFile=$base.$view.'.php';
  if(!is_file($viewFile)){http_response_code(500);echo 'Internal Server Error';return;}
  extract($data,EXTR_SKIP);require $base.'layouts/app.php';
 }
}
