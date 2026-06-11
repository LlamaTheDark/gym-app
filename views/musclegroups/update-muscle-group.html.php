<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<string, mixed> $muscleGroup */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
?>
<section class="page-heading">
    <p class="eyebrow">Muscle groups</p>
    <h1>Update muscle group</h1>
    <p class="muted">Adjust the weekly set target used in the progress view.</p>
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

<form class="card form-card" method="post" action="/muscle-groups/<?=$r->e((string) $muscleGroup['id'])?>/update">
    <?=$csrf->field()?>

    <label>
        <span>Muscle group name</span>
        <input type="text" name="name" value="<?=$r->e((string) ($old['name'] ?? $muscleGroup['name']))?>" required autocomplete="off">
    </label>

    <label>
        <span>Weekly set goal</span>
        <input type="number" name="weekly_goal" value="<?=$r->e((string) ($old['weekly_goal'] ?? $muscleGroup['weekly_goal']))?>" min="0" inputmode="numeric" required>
    </label>

    <div class="form-actions">
        <button class="button" type="submit">Save changes</button>
        <a class="button ghost" href="/muscle-groups">Cancel</a>
    </div>
</form>
