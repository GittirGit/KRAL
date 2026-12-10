<?php
declare(strict_types=1);
namespace Kral\Domain\Auth;
interface SessionRepository
{
    public function register(int $userId,string $sessionTokenHash,string $expiresAt,?string $ipHash,?string $userAgentHash): void;
    public function revoke(string $sessionTokenHash): void;
    public function isActive(int $userId,string $sessionTokenHash,string $now): bool;
}
