<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\\Infrastructure\\Storage\\LocalPrivateStorage;
$root=sys_get_temp_dir().'/kral-private-storage-'.bin2hex(random_bytes(6));$source=tempnam(sys_get_temp_dir(),'kral-upload-');if($source===false)throw new RuntimeException('Temp source unavailable.');
try{
 $bytes=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',true);
 if(!is_string($bytes)||$bytes==='')throw new RuntimeException('Valid PNG fixture could not be decoded.');
 file_put_contents($source,$bytes);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($source);if($mime!=='image/png')throw new RuntimeException('PNG fixture MIME mismatch: '.(string)$mime);
 $storage=new LocalPrivateStorage($root);$stored=$storage->put($source,'image/png',1024);
 if(!$storage->exists($stored->storageKey)||$stored->sizeBytes!==strlen($bytes)||!hash_equals(hash('sha256',$bytes),$stored->sha256))throw new RuntimeException('Stored media metadata mismatch.');
 $h=$storage->open($stored->storageKey);$read=stream_get_contents($h);fclose($h);if($read!==$bytes)throw new RuntimeException('Stored media bytes mismatch.');
 if(!$storage->delete($stored->storageKey)||$storage->exists($stored->storageKey))throw new RuntimeException('Private media delete failed.');
 $bad=false;try{$storage->put($source,'text/plain',1024);}catch(RuntimeException){$bad=true;}if(!$bad)throw new RuntimeException('MIME mismatch accepted.');
 $large=false;try{$storage->put($source,'image/png',2);}catch(RuntimeException){$large=true;}if(!$large)throw new RuntimeException('Oversized media accepted.');
 $traversal=false;try{$storage->open('../../etc/passwd');}catch(RuntimeException){$traversal=true;}if(!$traversal)throw new RuntimeException('Path traversal accepted.');
 echo "PASS: private media storage, valid MIME fixture, checksum, bounded upload, MIME mismatch, read/delete and traversal rejection.\\n";
}finally{@unlink($source);if(is_dir($root)){$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as $f){$f->isDir()?@rmdir($f->getPathname()):@unlink($f->getPathname());}@rmdir($root);}}
