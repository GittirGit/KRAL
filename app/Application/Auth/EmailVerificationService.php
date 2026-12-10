<?php
declare(strict_types=1);
namespace Kral\Application\Auth;
use Kral\Domain\Auth\VerificationTokenRepository;
final class EmailVerificationService
{
    public function __construct(private readonly VerificationTokenRepository $tokens) {}
    public function issue(int $userId): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->tokens->issue($userId, hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + 86400));
        return $token;
    }
    public function verify(string $token): bool
    {
        if (!preg_match('/^[A-Za-z0-9_-]{40,50}$/', $token)) return false;
        return $this->tokens->consume(hash('sha256', $token), gmdate('Y-m-d H:i:s')) !== null;
    }
}
