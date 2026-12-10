<?php
declare(strict_types=1);
namespace Kral\Domain\Auth;
interface UserRepository
{
    public function findByEmail(string $normalizedEmail): ?UserAccount;
    public function create(string $publicId,string $normalizedEmail,string $passwordHash): UserAccount;
    public function updatePasswordHash(int $userId,string $passwordHash): void;
}
