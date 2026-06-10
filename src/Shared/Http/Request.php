<?php

declare(strict_types=1);

namespace App\Shared\Http;

final class Request {
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array  $get     = [],
        public readonly array  $post    = [],
        public readonly array  $server  = [],
    ) {
    }

    public static function capture(): self {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        return new self(
            method: strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            path: $path,
            get: $_GET,
            post: $_POST,
            server: $_SERVER,
        );
    }

    public function input(string $key, mixed $default = null): mixed {
        return $this->post[$key] ?? $this->get[$key] ?? $default;
    }
}
