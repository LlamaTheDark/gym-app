<?php

declare(strict_types=1);

namespace App\Shared\Http\Session;

final class SessionKey {
    public const AUTH_USER_ID   = 'auth.user_id';
    public const AUTH_IS_ADMIN  = 'auth.is_admin';
    public const FLASH_ERROR    = 'flash.error';
    public const CSRF_TOKEN     = 'csrf.token';
}
