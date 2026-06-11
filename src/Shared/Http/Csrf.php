<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Http\Session\Session;
use App\Shared\Http\Session\SessionKey;

final class Csrf {
    public const FIELD_NAME = '_csrf';

    public function __construct(
        private Session $session,
    ) {}

    public static function make(): self {
        return new self(new Session());
    }

    public function token(): string {
        $token = $this->session->get(SessionKey::CSRF_TOKEN);

        if (is_string($token)) {
            return $token;
        }

        $token = bin2hex(random_bytes(32));
        $this->session->set(SessionKey::CSRF_TOKEN, $token);

        return $token;
    }

    public function field(): string {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            self::FIELD_NAME,
            htmlspecialchars($this->token(), ENT_QUOTES, 'UTF-8'),
        );
    }

    public function verify(?string $submitted): bool {
        $expected = $this->session->get(SessionKey::CSRF_TOKEN);

        return is_string($expected)
            && is_string($submitted)
            && hash_equals($expected, $submitted);
    }

    public function requireValid(Request $request): void {
        $submitted = $request->post[self::FIELD_NAME] ?? null;

        if (!is_string($submitted) || !$this->verify($submitted)) {
            http_response_code(419);
            exit('Invalid CSRF_TOKEN');
        }
    }

    public function rotate(): void {
        $this->session->set(SessionKey::CSRF_TOKEN, bin2hex(random_bytes(32)));
    }

}
