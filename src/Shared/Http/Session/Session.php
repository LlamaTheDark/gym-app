<?php

declare(strict_types=1);

namespace App\Shared\Http\Session;

final class Session {


    public function __construct(
        private ?array &$session = null,
    ) {
        if ($session === null)
            $this->session = &$_SESSION;
        else 
            $this->session = &$session;
    }


    public function get(string $key, mixed $default = null): mixed {
        return $this->session[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void {
        $this->session[$key] = $value;
    }

    public function remove(string $key): void {
        unset($this->session[$key]);
    }

    public function has(string $key): bool {
        return array_key_exists($key, $this->session);
    }

    public function regenerate(): bool {
        if (session_status() !== PHP_SESSION_ACTIVE)
            return false;

        return session_regenerate_id(true);
    }

    public function destroy(): void {
        $this->session = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}
