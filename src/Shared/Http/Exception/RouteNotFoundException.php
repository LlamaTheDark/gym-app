<?php

/*
 * This exception is brought to you by ChatGPT
 */

declare(strict_types=1);

namespace App\Shared\Http\Exception;

use RuntimeException;

class RouteNotFoundException extends RuntimeException
{
    public function __construct(string $method, string $path)
    {
        parent::__construct("No route found for {$method} {$path}.");
    }
}

