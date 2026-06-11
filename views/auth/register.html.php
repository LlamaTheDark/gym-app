<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
?>
<section class="page-header">
    <p class="eyebrow">Create account</p>
    <h1>Register</h1>
    <p>Only approved email addresses can create accounts.</p>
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

<form class="form-card" method="post" action="/register">
    <?=$csrf->field()?>

    <label>
        Email
        <input type="email" name="email" value="<?=$r->e((string) ($old['email'] ?? ''))?>" required autocomplete="email">
    </label>

    <label>
        Password
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
    </label>

    <label>
        Confirm password
        <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
    </label>

    <button type="submit">Create account</button>

    <p class="form-help">Already have an account? <a href="/login">Log in here</a>.</p>
</form>
