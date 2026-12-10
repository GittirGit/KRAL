<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Mail;
final class NativeMailer implements Mailer
{
 public function __construct(private readonly string $fromAddress){}
 public function send(string $to,string $subject,string $textBody):bool{if(!filter_var($to,FILTER_VALIDATE_EMAIL)||!filter_var($this->fromAddress,FILTER_VALIDATE_EMAIL))return false;$safeSubject=str_replace(["\r","\n"],'',$subject);$headers=['From'=>$this->fromAddress,'MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8','X-Content-Type-Options'=>'nosniff'];$lines=[];foreach($headers as $key=>$value)$lines[]=$key.': '.$value;return mail($to,$safeSubject,$textBody,implode("\r\n",$lines));}
}
