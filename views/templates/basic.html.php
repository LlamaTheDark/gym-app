<?php
/** @var string $htmlcontent */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$flash = (new \App\Shared\Http\Flash())->consume();
$auth = new \App\Auth\AuthSession();
$isLoggedIn = $auth->isLoggedIn();
$authEmail = $auth->email();
$csrf = \App\Shared\Http\Csrf::make();
$isActive = static fn (string $prefix): string => $path === $prefix || str_starts_with($path, $prefix . '/') ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Gym Tracker</title>
    <link rel="stylesheet" href="/css/base.css">
    <link rel="stylesheet" href="/css/layout.css">
    <link rel="stylesheet" href="/css/components/buttons.css">
    <link rel="stylesheet" href="/css/components/forms.css">
    <link rel="stylesheet" href="/css/components/cards.css">
    <link rel="stylesheet" href="/css/components/tables.css">
    <link rel="stylesheet" href="/css/components/filters.css">
    <link rel="stylesheet" href="/css/components/notices.css">
    <link rel="stylesheet" href="/css/pages/auth.css">
    <link rel="stylesheet" href="/css/pages/dashboard.css">
    <link rel="stylesheet" href="/css/pages/exercises.css">
    <link rel="stylesheet" href="/css/pages/goals.css">
    <link rel="stylesheet" href="/css/pages/workout-plans.css">
    <link rel="stylesheet" href="/css/pages/muscle-groups.css">
    <link rel="stylesheet" href="/css/utilities.css">
    <script src="/js/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="/">Gym Tracker</a>
    <?php if ($isLoggedIn): ?>
        <nav class="site-nav" aria-label="Main navigation">
            <a href="/"<?=$isActive('/')?>>Dashboard</a>
            <a href="/exercises"<?=$isActive('/exercises')?>>Exercises</a>
            <a href="/exercise-log"<?=$isActive('/exercise-log')?>>Exercise Log</a>
            <a href="/workout-plans"<?=$isActive('/workout-plans')?>>Workout Plans</a>
            <a href="/goals"<?=$isActive('/goals')?>>Goals</a>
            <a href="/muscle-groups"<?=$isActive('/muscle-groups')?>>Muscle Groups</a>
        </nav>
        <div class="auth-strip">
            <?php if (is_string($authEmail)): ?>
                <span><?=htmlspecialchars($authEmail, ENT_QUOTES, 'UTF-8')?></span>
            <?php endif; ?>
            <form method="post" action="/logout">
                <?=$csrf->field()?>
                <button class="link-button" type="submit">Log out</button>
            </form>
        </div>
    <?php else: ?>
        <nav class="site-nav" aria-label="Account navigation">
            <a href="/login"<?=$isActive('/login')?>>Log in</a>
            <a href="/register"<?=$isActive('/register')?>>Register</a>
        </nav>
    <?php endif; ?>
</header>

<main class="page-shell">
    <?php if (is_string($flash['success'])): ?>
        <div class="flash flash-success"><?=$flash['success']?></div>
    <?php endif; ?>

    <?php if (is_string($flash['error'])): ?>
        <div class="flash flash-error"><?=$flash['error']?></div>
    <?php endif; ?>

    <?=$htmlcontent?>
</main>
</body>
</html>
