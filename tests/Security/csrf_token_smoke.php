<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/vendor/autoload.php';
use Kral\Infrastructure\Security\CsrfToken;
if(session_status()!==PHP_SESSION_ACTIVE){session_id(bin2hex(random_bytes(16)));session_start();}
$token=CsrfToken::issue();if(!CsrfToken::validate($token))throw new RuntimeException('Issued CSRF token invalid.');
if(CsrfToken::validate(str_repeat('0',64)))throw new RuntimeException('Invalid CSRF token accepted.');
$rotated=CsrfToken::rotate();if($rotated===$token||!CsrfToken::validate($rotated)||CsrfToken::validate($token))throw new RuntimeException('CSRF rotation failed.');
session_destroy();echo "PASS: CSRF token issue, validation, rejection and rotation.\n";
