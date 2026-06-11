<?php

declare(strict_types=1);

namespace App\Shared\Support;

use RuntimeException;

final class ValidationException extends RuntimeException {
    /** @param string[] $errors */
    public function __construct(
        public readonly array $errors,
    ) {
        parent::__construct($errors[0] ?? 'Validation failed.');
    }
}
