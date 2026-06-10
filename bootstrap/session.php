<?php

session_name('journalid');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => getenv('APP_ENV') === 'production', // only needs to be true in production
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();
