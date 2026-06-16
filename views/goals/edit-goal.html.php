<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $exercises */
/** @var array<string, mixed> $goal */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
?>
<section class="page-heading">
    <p class="eyebrow">Goals</p>
    <h1>Edit goal</h1>
    <p class="muted">This changes goal details only. Progress history remains in <code>goals_log</code>.</p>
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

<form class="card form-card" method="post" action="/goals/<?=$r->e((string) $goal['id'])?>/edit">
    <?=$csrf->field()?>

    <label>
        <span>Goal name</span>
        <input type="text" name="name" value="<?=$r->e((string) ($old['name'] ?? $goal['name']))?>" required autocomplete="off">
    </label>

    <label>
        <span>Goal value</span>
        <input type="number" name="goal_value" value="<?=$r->e((string) ($old['goal_value'] ?? $goal['goal_value']))?>" min="0.5" step="0.5" inputmode="decimal" required>
    </label>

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
                <?php
                    $id = (string) $exercise['id'];
                    $selected = (string) ($old['exercise_id'] ?? $goal['exercise_id'] ?? '') === $id;
                ?>
                <option value="<?=$r->e($id)?>" <?=$selected ? 'selected' : ''?>>
                    <?=$r->e((string) $exercise['name'])?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-actions">
        <button class="button" type="submit">Save goal</button>
        <a class="button ghost" href="/goals">Cancel</a>
    </div>
</form>
