<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Mail;
interface Mailer{public function send(string $to,string $subject,string $textBody):bool;}
