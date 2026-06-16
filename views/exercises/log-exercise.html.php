<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $exercises */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
/** @var int|null $recentLogExcludeId */
$formAction = $formAction ?? '/exercises/log';
$heading = $heading ?? 'Log exercise';
$intro = $intro ?? 'Log sets, reps, weight, RPE, goal-counting, and optional notes for a single exercise.';
$submitLabel = $submitLabel ?? 'Save log';
$countsRaw = $old['counts_toward_goals'] ?? true;
$countsTowardGoals = !in_array($countsRaw, [false, 0, '0', '', 'false', 'f', 'no', 'off'], true);
$recentLogExcludeId = $recentLogExcludeId ?? null;
?>
<section class="page-heading">
    <p class="eyebrow">Workout log</p>
    <h1><?=$r->e($heading)?></h1>
    <p class="muted"><?=$r->e($intro)?></p>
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

<form class="card form-card" method="post" action="<?=$r->e($formAction)?>">
    <?=$csrf->field()?>

    <div class="field">
        <label for="exercise-log-exercise">Exercise</label>
        <select
            id="exercise-log-exercise"
            name="exercise_id"
            required
            data-recent-log-select
            data-search-select
            data-search-select-placeholder="Search exercises"
            data-search-select-empty="No exercises found."
        >
            <option value="">Choose exercise</option>
            <?php foreach ($exercises as $exercise): ?>
                <?php $id = (string) $exercise['id']; ?>
                <option value="<?=$r->e($id)?>" <?=((string) ($old['exercise_id'] ?? '') === $id) ? 'selected' : ''?>>
                    <?=$r->e((string) $exercise['name'])?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <section
        class="estimate-picker recent-log-picker"
        aria-labelledby="recent-log-picker-heading"
        data-recent-log-picker
        data-recent-log-exclude-id="<?=$r->e((string) ($recentLogExcludeId ?? ''))?>"
    >
        <div>
            <p class="eyebrow" id="recent-log-picker-heading">Recent entries</p>
            <p class="muted small" data-recent-log-status>Choose an exercise to see recent entries.</p>
        </div>
        <div class="estimate-options recent-log-options" data-recent-log-options></div>
    </section>

    <label>
        <span>Exercise time</span>
        <input type="datetime-local" name="exercise_time" value="<?=$r->e((string) ($old['exercise_time'] ?? ''))?>" data-default-now>
    </label>

    <div class="form-grid two">
        <label>
            <span>Sets</span>
            <input type="number" name="sets" value="<?=$r->e((string) ($old['sets'] ?? '1'))?>" min="1" inputmode="numeric" required>
        </label>

        <label>
            <span>Reps</span>
            <input type="number" name="reps" value="<?=$r->e((string) ($old['reps'] ?? '1'))?>" min="1" inputmode="numeric" required>
        </label>
    </div>

    <div class="form-grid two">
        <label>
            <span>Weight</span>
            <input type="number" name="weight" value="<?=$r->e((string) ($old['weight'] ?? ''))?>" min="0" step="0.5" inputmode="decimal" placeholder="Optional">
        </label>

        <label>
            <span>RPE</span>
            <input type="number" name="rpe" value="<?=$r->e((string) ($old['rpe'] ?? ''))?>" min="1" max="10" step="0.5" inputmode="decimal" placeholder="Optional">
        </label>
    </div>

    <label>
        <span>Note</span>
        <textarea name="note" rows="3" maxlength="255" placeholder="Optional note"><?=$r->e((string) ($old['note'] ?? ''))?></textarea>
    </label>

    <label class="checkbox-card standalone-checkbox">
        <input type="hidden" name="counts_toward_goals" value="0">
        <input type="checkbox" name="counts_toward_goals" value="1" <?=$countsTowardGoals ? 'checked' : ''?>>
        <span>
            Count toward muscle-group set goals
            <small>Uncheck for heavy singles, triplets, or skill work.</small>
        </span>
    </label>

    <div class="form-actions">
        <button class="button" type="submit"><?=$r->e($submitLabel)?></button>
        <a class="button ghost" href="/exercise-log">View log</a>
    </div>
</form>
