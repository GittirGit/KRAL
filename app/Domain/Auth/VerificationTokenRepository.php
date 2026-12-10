<?php
declare(strict_types=1);
namespace Kral\Domain\Auth;
interface VerificationTokenRepository
{
    public function issue(int $userId,string $tokenHash,string $expiresAt): void;
    public function consume(string $tokenHash,string $now): ?int;
    public function activateUser(int $userId): void;
}
