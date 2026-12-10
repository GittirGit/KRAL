<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Storage;
use Kral\Domain\Media\PrivateStorage;use Kral\Domain\Media\StoredMedia;use RuntimeException;
final class LocalPrivateStorage implements PrivateStorage
{
 private string $root;
 private const MIME_EXTENSIONS=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/avif'=>'avif','video/mp4'=>'mp4','video/webm'=>'webm','audio/mpeg'=>'mp3','audio/wav'=>'wav','audio/mp4'=>'m4a','audio/ogg'=>'ogg'];
 public function __construct(string $root)
 {
  if($root===''||!str_starts_with($root, DIRECTORY_SEPARATOR) && !preg_match('/^[A-Za-z]:[\\\\\/]/',$root))throw new RuntimeException('Private storage path must be absolute.');
  if(!is_dir($root)&&!mkdir($root,0700,true)&&!is_dir($root))throw new RuntimeException('Private storage root could not be created.');
  $real=realpath($root);if($real===false||is_link($root))throw new RuntimeException('Private storage root is not a trusted directory.');
  $this->root=rtrim($real,DIRECTORY_SEPARATOR);
 }
 public function put(string $sourcePath,string $declaredMime,int $maxBytes):StoredMedia
 {
  if($maxBytes<1||!is_file($sourcePath)||is_link($sourcePath)||!is_readable($sourcePath))throw new RuntimeException('Upload source is unavailable.');
  $size=filesize($sourcePath);if(!is_int($size)||$size<1||$size>$maxBytes)throw new RuntimeException('Upload size is outside the allowed range.');
  if(!class_exists(\finfo::class))throw new RuntimeException('PHP fileinfo extension is required.');
  $finfo=new \finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($sourcePath);
  if(!is_string($mime)||$mime!==$declaredMime||!isset(self::MIME_EXTENSIONS[$mime]))throw new RuntimeException('Uploaded content MIME type is not allowed or does not match.');
  $hash=hash_file('sha256',$sourcePath);if(!is_string($hash))throw new RuntimeException('Upload checksum failed.');
  $key=bin2hex(random_bytes(16)).'.'.self::MIME_EXTENSIONS[$mime];$prefix=substr($key,0,2);$dir=$this->root.DIRECTORY_SEPARATOR.$prefix;
  if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Private storage partition could not be created.');
  $realDir=realpath($dir);if($realDir===false||!str_starts_with($realDir,$this->root.DIRECTORY_SEPARATOR))throw new RuntimeException('Private storage partition escaped its root.');
  $target=$realDir.DIRECTORY_SEPARATOR.$key;$temp=$target.'.'.bin2hex(random_bytes(8)).'.part';
  $in=fopen($sourcePath,'rb');$out=$in===false?false:fopen($temp,'xb');if($in===false||$out===false){if(is_resource($in))fclose($in);throw new RuntimeException('Private upload stream could not be opened.');}
  try{$copied=stream_copy_to_stream($in,$out,$maxBytes+1);if(!is_int($copied)||$copied!==$size)throw new RuntimeException('Private upload copy was incomplete.');}catch(\Throwable $e){fclose($in);fclose($out);@unlink($temp);throw $e;}fclose($in);fclose($out);
  $copiedSize=filesize($temp);$copiedHash=hash_file('sha256',$temp);
  if($copiedSize!==$size||!is_string($copiedHash)||!hash_equals($hash,$copiedHash)){@unlink($temp);throw new RuntimeException('Private upload checksum changed during copy.');}
  if(!rename($temp,$target)){@unlink($temp);throw new RuntimeException('Private upload could not be committed atomically.');}
  @chmod($target,0600);return new StoredMedia($prefix.'/'.$key,$mime,$size,$hash);
 }
 public function open(string $storageKey)
 {
  $path=$this->resolve($storageKey);$handle=fopen($path,'rb');if($handle===false)throw new RuntimeException('Private media could not be opened.');return $handle;
 }
 public function delete(string $storageKey):bool{$path=$this->resolve($storageKey);return !file_exists($path)||unlink($path);}
 public function exists(string $storageKey):bool{try{return is_file($this->resolve($storageKey));}catch(RuntimeException){return false;}}
 private function resolve(string $key):string
 {
  if(!preg_match('#^[a-f0-9]{2}/[a-f0-9]{32}\.(?:jpg|png|webp|avif|mp4|webm|mp3|wav|m4a|ogg)$#',$key))throw new RuntimeException('Private storage key is invalid.');
  $path=$this->root.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$key);$parent=realpath(dirname($path));
  if($parent===false||!str_starts_with($parent,$this->root.DIRECTORY_SEPARATOR)||is_link($path))throw new RuntimeException('Private media path escaped storage root.');
  return $path;
 }
}
