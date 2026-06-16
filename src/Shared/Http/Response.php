<?php

declare(strict_types=1);

namespace App\Shared\Http;

final class Response { 
    public static function redirect(string $url): never {
        header("Location: {$url}");
        exit;
    }

    /** @param array<string, mixed> $data */
    public static function json(array $data, int $statusCode = 200): never {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_THROW_ON_ERROR);
        exit;
    }

    public static function abort(int $statusCode = 404, string $message = 'Not Found'): never {
        http_response_code($statusCode);
        echo $message;
        exit;
    }
}
