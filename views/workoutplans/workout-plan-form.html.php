<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $exercises */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
/** @var string $formAction */
/** @var string $heading */
/** @var string $submitLabel */
/** @var string $cancelUrl */
$items = isset($old['items']) && is_array($old['items']) ? array_values($old['items']) : [];
if ($items === []) {
    $items = [['exercise_id' => '', 'sets' => '1', 'reps' => '1']];
}
$renderRow = static function (array $item, string $key) use ($r, $exercises): void {
    $selectId = 'workout-plan-exercise-' . $key;
    ?>
    <div class="workout-plan-item card" data-workout-plan-item>
        <div class="workout-plan-item-heading">
            <strong data-workout-plan-position>Exercise</strong>
            <div class="workout-plan-item-actions">
                <button type="button" class="icon-action" data-workout-plan-move="-1" aria-label="Move exercise up" title="Move up">↑</button>
                <button type="button" class="icon-action" data-workout-plan-move="1" aria-label="Move exercise down" title="Move down">↓</button>
                <button type="button" class="icon-action danger" data-workout-plan-remove aria-label="Remove exercise" title="Remove exercise">×</button>
            </div>
        </div>
        <div class="field">
            <label for="<?=$r->e($selectId)?>">Exercise</label>
            <select id="<?=$r->e($selectId)?>" name="items[<?=$r->e($key)?>][exercise_id]" data-workout-plan-field="exercise_id" data-search-select data-search-select-placeholder="Search exercises" required>
                <option value="">Choose exercise</option>
                <?php foreach ($exercises as $exercise): ?>
                    <?php $exerciseId = (string) $exercise['id']; ?>
                    <option value="<?=$r->e($exerciseId)?>" <?=((string) ($item['exercise_id'] ?? '') === $exerciseId) ? 'selected' : ''?>><?=$r->e((string) $exercise['name'])?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-grid two">
            <label>
                <span>Sets</span>
                <input type="number" name="items[<?=$r->e($key)?>][sets]" data-workout-plan-field="sets" value="<?=$r->e((string) ($item['sets'] ?? '1'))?>" min="1" inputmode="numeric" required>
            </label>
            <label>
                <span>Reps</span>
                <input type="number" name="items[<?=$r->e($key)?>][reps]" data-workout-plan-field="reps" value="<?=$r->e((string) ($item['reps'] ?? '1'))?>" min="1" inputmode="numeric" required>
            </label>
        </div>
    </div>
    <?php
};
?>
<section class="page-heading">
    <p class="eyebrow">Workout plans</p>
    <h1><?=$r->e($heading)?></h1>
    <p class="muted">Store exercise order, sets, and reps. Weight and RPE are filled after the workout is logged.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="error-list" role="alert">
        <strong>Fix these first:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?=$r->e($error)?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="form-card" method="post" action="<?=$r->e($formAction)?>" data-workout-plan-form>
    <?=$csrf->field()?>
    <section class="card form-card">
        <label>
            <span>Plan name</span>
            <input type="text" name="name" value="<?=$r->e((string) ($old['name'] ?? ''))?>" maxlength="255" required>
        </label>
    </section>

    <section class="workout-plan-editor" aria-labelledby="plan-exercises-heading">
        <div class="card-header-row">
            <div>
                <p class="eyebrow">Plan exercises</p>
                <h2 id="plan-exercises-heading">Exercises and volume</h2>
            </div>
            <button class="button secondary" type="button" data-workout-plan-add>Add exercise</button>
        </div>
        <div class="workout-plan-items" data-workout-plan-items>
            <?php foreach ($items as $index => $item): ?>
                <?php $renderRow(is_array($item) ? $item : [], (string) $index); ?>
            <?php endforeach; ?>
        </div>
        <template data-workout-plan-template><?php $renderRow([], '__KEY__'); ?></template>
    </section>

    <div class="form-actions">
        <button class="button" type="submit"><?=$r->e($submitLabel)?></button>
        <a class="button ghost" href="<?=$r->e($cancelUrl)?>">Cancel</a>
    </div>
</form>
