<?php

declare(strict_types=1);

namespace App\Shared\Http;

final class Response { 
    public static function redirect(string $url): never {
        header("Location: {$url}");
        exit;
    }

    public static function abort(int $statusCode = 404, string $message = 'Not Found'): never {
        http_response_code($statusCode);
        echo $message;
        exit;
    }
}
