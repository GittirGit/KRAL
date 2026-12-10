<?php
declare(strict_types=1);
namespace Kral\Domain\Auth;
use DomainException;
use Throwable;
final class AuthService
{
    public function __construct(private readonly UserRepository $users) {}
    public function register(string $email,string $password): UserAccount
    {
        $normalized=$this->normalizeEmail($email);
        if(mb_strlen($password,'UTF-8')<12||strlen($password)>72)throw new DomainException('Password must contain at least 12 characters and no more than 72 UTF-8 bytes.');
        if($this->users->findByEmail($normalized)!==null)throw new DomainException('An account with this email already exists.');
        $hash=password_hash($password,PASSWORD_DEFAULT);
        if(!is_string($hash)||$hash==='')throw new DomainException('Password hashing is unavailable.');
        return $this->users->create(strtoupper(substr(bin2hex(random_bytes(16)),0,26)),$normalized,$hash);
    }
    public function authenticate(string $email,string $password): UserAccount
    {
        try {
            $user=$this->users->findByEmail($this->normalizeEmail($email));
            if($user===null||$user->status!=='active'||!password_verify($password,$user->passwordHash))throw new DomainException('Email or password is incorrect.');
            if(password_needs_rehash($user->passwordHash,PASSWORD_DEFAULT)){
                $replacement=password_hash($password,PASSWORD_DEFAULT);
                if(is_string($replacement)&&$replacement!=='')$this->users->updatePasswordHash($user->id,$replacement);
            }
            return $user;
        } catch(DomainException $e){throw $e;} catch(Throwable){throw new DomainException('Email or password is incorrect.');}
    }
    public function normalizeEmail(string $email): string
    {
        $normalized=mb_strtolower(trim($email),'UTF-8');
        if(strlen($normalized)>254||!filter_var($normalized,FILTER_VALIDATE_EMAIL))throw new DomainException('A valid email address is required.');
        return $normalized;
    }
}
