<?php

declare(strict_types=1);

namespace App\Auth;

use App\Shared\Database\Database;
use App\Shared\Http\Csrf;
use App\Shared\Http\Flash;
use App\Shared\Http\Request;
use App\Shared\Http\Response;

final class ThemeController {
    private AuthSession $auth;
    private AuthRepository $users;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $this->auth = new AuthSession();
        $this->users = new AuthRepository(Database::pdo());
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function update(Request $request): void {
        $this->csrf->requireValid($request);
        $next = $this->cleanNext($request->post['next'] ?? '/');
        $theme = $request->post['theme'] ?? null;

        if (!AuthSession::isValidTheme($theme)) {
            $this->flash->error('Choose a valid theme.');
            Response::redirect($next);
        }

        $theme = (string) $theme;
        $this->users->updateTheme($this->auth->requireUserId(), $theme);
        $this->auth->setTheme($theme);
        Response::redirect($next);
    }

    private function cleanNext(mixed $raw): string {
        $next = is_string($raw) ? $raw : '/';
        if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return '/';
        }

        return $next;
    }
}
