<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<string, mixed> $goal */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
$current = $goal['current_value'] === null ? '0' : (string) $goal['current_value'];
?>
<section class="page-heading">
    <p class="eyebrow">Goals</p>
    <h1>Update progress</h1>
    <p class="muted">This adds a new row to <code>goals_log</code>; it does not update a value on <code>goals</code>.</p>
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

<form class="card form-card" method="post" action="/goals/<?=$r->e((string) $goal['id'])?>/update">
    <?=$csrf->field()?>

    <div class="summary-box">
        <span class="eyebrow"><?=$r->e((string) $goal['name'])?></span>
        <h2><?=$r->e($current)?> / <?=$r->e((string) $goal['goal_value'])?></h2>
        <?php if ($goal['exercise_name'] !== null): ?>
            <p class="muted">Linked exercise: <?=$r->e((string) $goal['exercise_name'])?></p>
        <?php endif; ?>
    </div>

    <label>
        <span>New current value</span>
        <input type="number" name="new_value" value="<?=$r->e((string) ($old['new_value'] ?? $current))?>" min="0" step="0.5" inputmode="decimal" required>
    </label>

    <div class="form-actions">
        <button class="button" type="submit">Save progress</button>
        <a class="button ghost" href="/goals">Cancel</a>
    </div>
</form>
