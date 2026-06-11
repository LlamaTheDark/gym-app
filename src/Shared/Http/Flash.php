<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Http\Session\Session;
use App\Shared\Http\Session\SessionKey;

final class Flash {
    public function __construct(
        private Session $session = new Session(),
    ) {}

    public function success(string $message): void {
        $this->session->set(SessionKey::FLASH_SUCCESS, $message);
    }

    public function error(string $message): void {
        $this->session->set(SessionKey::FLASH_ERROR, $message);
    }

    /** @return array{success: ?string, error: ?string} */
    public function consume(): array {
        $messages = [
            'success' => $this->session->get(SessionKey::FLASH_SUCCESS),
            'error' => $this->session->get(SessionKey::FLASH_ERROR),
        ];

        $this->session->remove(SessionKey::FLASH_SUCCESS);
        $this->session->remove(SessionKey::FLASH_ERROR);

        return $messages;
    }
}
