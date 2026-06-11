<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
?>
<section class="page-heading">
    <p class="eyebrow">Muscle groups</p>
    <h1>Create muscle group</h1>
    <p class="muted">Weekly goal is the number of sets you want to log for this muscle group each week.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="error-list" role="alert">
        <strong>Fix these first:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?=$r->e($error)?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="card form-card" method="post" action="/muscle-groups">
    <?=$csrf->field()?>

    <label>
        <span>Muscle group name</span>
        <input type="text" name="name" value="<?=$r->e((string) ($old['name'] ?? ''))?>" required autocomplete="off" placeholder="Chest">
    </label>

    <label>
        <span>Weekly set goal</span>
        <input type="number" name="weekly_goal" value="<?=$r->e((string) ($old['weekly_goal'] ?? '0'))?>" min="0" inputmode="numeric" required>
    </label>

    <div class="form-actions">
        <button class="button" type="submit">Create muscle group</button>
        <a class="button ghost" href="/muscle-groups">Cancel</a>
    </div>
</form>
