<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $exercises */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
?>
<section class="page-heading">
    <p class="eyebrow">Goals</p>
    <h1>Create goal</h1>
    <p class="muted">Goal progress is stored in <code>goals_log</code>. The latest log entry is treated as the current value.</p>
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

<form class="card form-card" method="post" action="/goals">
    <?=$csrf->field()?>

    <label>
        <span>Goal name</span>
        <input type="text" name="name" value="<?=$r->e((string) ($old['name'] ?? ''))?>" required autocomplete="off" placeholder="Bench 225 for sets">
    </label>

    <div class="form-grid two">
        <label>
            <span>Current value</span>
            <input type="number" name="current_value" value="<?=$r->e((string) ($old['current_value'] ?? '0'))?>" min="0" step="0.5" inputmode="decimal" required>
        </label>

        <label>
            <span>Goal value</span>
            <input type="number" name="goal_value" value="<?=$r->e((string) ($old['goal_value'] ?? ''))?>" min="0.5" step="0.5" inputmode="decimal" required>
        </label>
    </div>

    <div class="field">
        <label for="goal-exercise">Linked exercise</label>
        <select
            id="goal-exercise"
            name="exercise_id"
            data-search-select
            data-search-select-placeholder="Search exercises"
            data-search-select-empty="No exercises found."
        >
            <option value="">No linked exercise</option>
            <?php foreach ($exercises as $exercise): ?>
                <?php $id = (string) $exercise['id']; ?>
                <option value="<?=$r->e($id)?>" <?=((string) ($old['exercise_id'] ?? '') === $id) ? 'selected' : ''?>>
                    <?=$r->e((string) $exercise['name'])?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-actions">
        <button class="button" type="submit">Create goal</button>
        <a class="button ghost" href="/goals">Cancel</a>
    </div>
</form>
