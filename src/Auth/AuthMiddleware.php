<?php

declare(strict_types=1);

namespace App\Auth;

use App\Shared\Http\Response;

final class AuthMiddleware {
    public static function requireAuth(): void {
        if ((new AuthSession())->isLoggedIn()) {
            return;
        }

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $query = $_SERVER['QUERY_STRING'] ?? '';
        $next = $path . ($query !== '' ? '?' . $query : '');

        Response::redirect('/login?next=' . urlencode($next));
    }
}
