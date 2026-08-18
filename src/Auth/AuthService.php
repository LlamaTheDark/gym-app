<?php

declare(strict_types=1);

namespace App\Auth;

use App\Shared\Support\ValidationException;

final class AuthService {
    public function __construct(
        private AuthRepository $users,
        private AuthSession $session,
    ) {}

    /** @param array<string, mixed> $input */
    public function register(array $input): void {
        $email = $this->normalizeEmail($input['email'] ?? '');
        $password = (string) ($input['password'] ?? '');
        $confirmPassword = (string) ($input['password_confirm'] ?? '');

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Password confirmation does not match.';
        }
        if ($email !== '' && !$this->users->approvedEmailExists($email)) {
            $errors[] = 'This email is not approved to create an account.';
        }
        if ($email !== '' && $this->users->userExists($email)) {
            $errors[] = 'An account already exists for this email.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $userId = $this->users->createUser($email, $passwordHash);
        $this->users->recordLogin($userId);
        $this->session->login($userId, $email, AuthSession::THEME_CLASSIC);
    }

    /** @param array<string, mixed> $input */
    public function login(array $input): void {
        $email = $this->normalizeEmail($input['email'] ?? '');
        $password = (string) ($input['password'] ?? '');
        $user = $this->users->findUserByEmail($email);

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            throw new ValidationException(['Email or password is incorrect.']);
        }

        $userId = (int) $user['id'];
        $storedEmail = (string) $user['email'];
        $this->users->recordLogin($userId);
        $theme = AuthSession::isValidTheme($user['theme'] ?? null)
            ? (string) $user['theme']
            : AuthSession::THEME_CLASSIC;
        $this->session->login($userId, $storedEmail, $theme);
    }

    public function logout(): void {
        $this->session->logout();
    }

    public function cleanNext(mixed $raw): string {
        $next = is_string($raw) ? $raw : '/';
        if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return '/';
        }

        return $next;
    }

    private function normalizeEmail(mixed $raw): string {
        return strtolower(trim((string) $raw));
    }
}
