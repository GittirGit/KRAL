<?php
declare(strict_types=1);
namespace Kral;
use RuntimeException;
final class Bootstrap
{
 public static function loadEnvironment(string $root):void
 {
  $file=$root.'/.env';if(!is_file($file)||!is_readable($file))return;
  foreach(file($file,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES)?:[] as $line){
   $line=trim($line);if($line===''||str_starts_with($line,'#')||!str_contains($line,'='))continue;
   [$key,$value]=explode('=',$line,2);$key=trim($key);$value=trim($value);
   if($key===''||getenv($key)!==false||!preg_match('/^[A-Z][A-Z0-9_]*$/',$key))continue;
   if(strlen($value)>=2&&(($value[0]==='"'&&str_ends_with($value,'"'))||($value[0]==="'"&&str_ends_with($value,"'"))))$value=substr($value,1,-1);
   putenv($key.'='.$value);$_ENV[$key]=$value;
  }
 }
 public static function secureDefaults(array $config):void
 {
  date_default_timezone_set($config['timezone']);$isLocal=($config['env']??'production')==='local';
  if(!$isLocal&&(!is_string($config['key']??null)||strlen($config['key'])<32))throw new RuntimeException('A production APP_KEY of at least 32 characters is required.');
  if(!$isLocal){ini_set('display_errors','0');ini_set('log_errors','1');}
  if(PHP_SAPI!=='cli'&&!headers_sent()){
   header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');header('X-Frame-Options: DENY');
   header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
   header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; media-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
  }
  if(PHP_SAPI!=='cli'&&session_status()!==PHP_SESSION_ACTIVE){
   ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.use_trans_sid','0');ini_set('session.cookie_httponly','1');ini_set('session.cookie_samesite','Lax');
   session_name($config['session_name']);$requested=filter_var(getenv('SESSION_SECURE')?:'false',FILTER_VALIDATE_BOOL);
   session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!$isLocal||$requested,'httponly'=>true,'samesite'=>'Lax']);session_start();
  }
 }
}
