<?php

declare(strict_types=1);

function config(string $path): mixed {
    static $config = [];

    [$file, $key] = explode('.', $path, 2);

    if (!array_key_exists($file, $config))
        $config[$file] = require __DIR__ . '/../../../config/' . $file . '.php';

    return $config[$file][$key] ?? null;

}

function debug_print(mixed $toPrint) {
    echo "<pre>";
    var_dump($toPrint);
    echo "</pre>";
}
