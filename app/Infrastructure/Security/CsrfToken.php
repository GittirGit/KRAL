<?php
declare(strict_types=1);
namespace Kral\Infrastructure\Security;
use RuntimeException;
final class CsrfToken
{
    private const SESSION_KEY = '_csrf_token';

    public static function issue(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('A secure session must be active before issuing CSRF tokens.');
        }
        $existing = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_string($existing) || !preg_match('/^[a-f0-9]{64}$/', $existing)) {
            $existing = bin2hex(random_bytes(32));
            $_SESSION[self::SESSION_KEY] = $existing;
        }
        return $existing;
    }

    public static function validate(?string $submitted): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !is_string($submitted) || $submitted === '') {
            return false;
        }
        $expected = $_SESSION[self::SESSION_KEY] ?? null;
        return is_string($expected) && preg_match('/^[a-f0-9]{64}$/', $expected) === 1
            && hash_equals($expected, $submitted);
    }

    public static function rotate(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new RuntimeException('A secure session must be active before rotating CSRF tokens.');
        }
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        return $_SESSION[self::SESSION_KEY];
    }
}