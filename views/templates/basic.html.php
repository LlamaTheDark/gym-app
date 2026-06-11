<?php
/** @var string $htmlcontent */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$flash = (new \App\Shared\Http\Flash())->consume();
$isActive = static fn (string $prefix): string => $path === $prefix || str_starts_with($path, $prefix . '/') ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Gym Tracker</title>
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="/">Gym Tracker</a>
    <nav class="site-nav" aria-label="Main navigation">
        <a href="/exercises"<?=$isActive('/exercises')?>>Exercises</a>
        <a href="/exercise-log"<?=$isActive('/exercise-log')?>>Exercise Log</a>
        <a href="/goals"<?=$isActive('/goals')?>>Goals</a>
        <a href="/muscle-groups"<?=$isActive('/muscle-groups')?>>Muscle Groups</a>
    </nav>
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
