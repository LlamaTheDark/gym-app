<?php

declare (strict_types=1);

return [
    'dsn' => getenv('DB_DSN') ?: throw new RuntimeException('DB_DSN not set'),
    'user' => getenv('DB_USER') ?: throw new RuntimeException('DB_USER not set'),
    'password' => getenv('DB_PASSWORD') ?: throw new RuntimeException('DB_PASSWORD not set'),
];
