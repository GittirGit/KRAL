<?php
declare(strict_types=1);
$root=getenv('KRAL_PRIVATE_STORAGE')?:dirname(__DIR__).'/storage/private';
return ['driver'=>'local_private','root'=>$root,'max_upload_bytes'=>25*1024*1024,'allowed_mime_types'=>['image/jpeg','image/png','image/webp','image/avif','video/mp4','video/webm','audio/mpeg','audio/wav','audio/mp4','audio/ogg']];
