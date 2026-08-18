<?php

declare(strict_types=1);

namespace App\Auth;

use App\Shared\Http\Session\Session;
use App\Shared\Http\Session\SessionKey;

final class AuthSession {
    public const THEME_CLASSIC = 'classic';
    public const THEME_NEOVIM = 'neovim';

    public function __construct(private Session $session = new Session()) {}

    public function isLoggedIn(): bool {
        return is_int($this->userId());
    }

    public function userId(): ?int {
        $value = $this->session->get(SessionKey::AUTH_USER_ID);
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        return null;
    }

    public function requireUserId(): int {
        $userId = $this->userId();
        if ($userId === null) {
            throw new \RuntimeException('Authenticated user is required.');
        }

        return $userId;
    }

    public function email(): ?string {
        $email = $this->session->get(SessionKey::AUTH_EMAIL);
        return is_string($email) ? $email : null;
    }

    public function theme(): string {
        $theme = $this->session->get(SessionKey::AUTH_THEME);
        return self::isValidTheme($theme) ? $theme : self::THEME_CLASSIC;
    }

    public function login(int $userId, string $email, string $theme = self::THEME_CLASSIC): void {
        $this->session->regenerate();
        $this->session->set(SessionKey::AUTH_USER_ID, $userId);
        $this->session->set(SessionKey::AUTH_EMAIL, $email);
        $this->setTheme($theme);
    }

    public function setTheme(string $theme): void {
        if (!self::isValidTheme($theme)) {
            throw new \InvalidArgumentException('Unknown theme.');
        }

        $this->session->set(SessionKey::AUTH_THEME, $theme);
    }

    public static function isValidTheme(mixed $theme): bool {
        return in_array($theme, [self::THEME_CLASSIC, self::THEME_NEOVIM], true);
    }

    public function logout(): void {
        $this->session->destroy();
    }
}
