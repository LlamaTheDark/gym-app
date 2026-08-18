<?php
/** @var string $htmlcontent */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$flash = (new \App\Shared\Http\Flash())->consume();
$auth = new \App\Auth\AuthSession();
$isLoggedIn = $auth->isLoggedIn();
$authEmail = $auth->email();
$theme = $isLoggedIn ? $auth->theme() : \App\Auth\AuthSession::THEME_CLASSIC;
$themeLabel = $theme === \App\Auth\AuthSession::THEME_NEOVIM ? 'Neovim' : 'Classic';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$csrf = \App\Shared\Http\Csrf::make();
$isActive = static fn (string $prefix): string => $path === $prefix || str_starts_with($path, $prefix . '/') ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?=htmlspecialchars($theme, ENT_QUOTES, 'UTF-8')?>" data-theme-source="<?=$isLoggedIn ? 'account' : 'device'?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta id="theme-color" name="theme-color" content="<?=$theme === \App\Auth\AuthSession::THEME_NEOVIM ? '#1a1b26' : '#f6f4ec'?>">
    <script>
        (function () {
            const root = document.documentElement;
            const allowedThemes = ['classic', 'neovim'];
            const storageKey = 'gym-tracker.theme';

            try {
                if (root.dataset.themeSource === 'account') {
                    localStorage.setItem(storageKey, root.dataset.theme);
                } else {
                    const storedTheme = localStorage.getItem(storageKey);
                    if (allowedThemes.includes(storedTheme)) root.dataset.theme = storedTheme;
                }
            } catch (error) {
                // Storage can be unavailable in private or restricted browsing contexts.
            }

            const isNeovim = root.dataset.theme === 'neovim';
            root.style.colorScheme = isNeovim ? 'dark' : 'light';
            document.querySelector('#theme-color')?.setAttribute('content', isNeovim ? '#1a1b26' : '#f6f4ec');
        }());
    </script>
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
    <link rel="stylesheet" href="/css/components/theme-menu.css">
    <link rel="stylesheet" href="/css/themes/neovim.css">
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
                <span class="auth-email" title="<?=htmlspecialchars($authEmail, ENT_QUOTES, 'UTF-8')?>"><?=htmlspecialchars($authEmail, ENT_QUOTES, 'UTF-8')?></span>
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
    <details class="theme-menu" data-theme-menu>
        <summary aria-label="Choose color theme">
            <span class="theme-menu-icon" aria-hidden="true">&gt;_</span>
            <span class="theme-menu-title">Theme</span>
            <span class="theme-menu-current" data-theme-label><?=$themeLabel?></span>
        </summary>
        <div class="theme-menu-popover">
            <p class="theme-menu-heading">Color scheme</p>
            <?php if ($isLoggedIn): ?>
                <form method="post" action="/theme">
                    <?=$csrf->field()?>
                    <input type="hidden" name="next" value="<?=htmlspecialchars($requestUri, ENT_QUOTES, 'UTF-8')?>">
                    <button type="submit" name="theme" value="classic" data-theme-choice="classic" aria-pressed="<?=$theme === 'classic' ? 'true' : 'false'?>">
                        <span class="theme-swatch theme-swatch-classic" aria-hidden="true"></span>
                        <span><strong>Classic</strong><small>Warm and minimal</small></span>
                        <span class="theme-choice-check" aria-hidden="true">✓</span>
                    </button>
                    <button type="submit" name="theme" value="neovim" data-theme-choice="neovim" aria-pressed="<?=$theme === 'neovim' ? 'true' : 'false'?>">
                        <span class="theme-swatch theme-swatch-neovim" aria-hidden="true"></span>
                        <span><strong>Neovim</strong><small>Tokyo Night</small></span>
                        <span class="theme-choice-check" aria-hidden="true">✓</span>
                    </button>
                </form>
            <?php else: ?>
                <div class="theme-menu-choices">
                    <button type="button" data-theme-choice="classic" aria-pressed="true">
                        <span class="theme-swatch theme-swatch-classic" aria-hidden="true"></span>
                        <span><strong>Classic</strong><small>Warm and minimal</small></span>
                        <span class="theme-choice-check" aria-hidden="true">✓</span>
                    </button>
                    <button type="button" data-theme-choice="neovim" aria-pressed="false">
                        <span class="theme-swatch theme-swatch-neovim" aria-hidden="true"></span>
                        <span><strong>Neovim</strong><small>Tokyo Night</small></span>
                        <span class="theme-choice-check" aria-hidden="true">✓</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </details>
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
