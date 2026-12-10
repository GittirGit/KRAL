<?php
declare(strict_types=1);
namespace Kral\Domain\Auth;
final readonly class UserAccount
{
    public function __construct(public int $id,public string $publicId,public string $emailNormalized,public string $passwordHash,public string $role,public string $status) {}
}
