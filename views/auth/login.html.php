<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
?>
<section class="page-header">
    <p class="eyebrow">Welcome back</p>
    <h1>Log in</h1>
    <p>Sign in to use Gym Tracker.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="notice notice-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?=$r->e($error)?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="form-card" method="post" action="/login">
    <?=$csrf->field()?>
    <input type="hidden" name="next" value="<?=$r->e((string) ($old['next'] ?? '/'))?>">

    <label>
        Email
        <input type="email" name="email" value="<?=$r->e((string) ($old['email'] ?? ''))?>" required autocomplete="email">
    </label>

    <label>
        Password
        <input type="password" name="password" required autocomplete="current-password">
    </label>

    <button type="submit">Log in</button>

    <p class="form-help">Need an account? <a href="/register">Register here</a>.</p>
</form>
