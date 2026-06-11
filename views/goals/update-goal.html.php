<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<string, mixed> $goal */
/** @var array<string, mixed> $old */
/** @var array<int, array<string, mixed>> $recentEstimates */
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

    <?php if (($recentEstimates ?? []) !== []): ?>
        <section class="estimate-picker" aria-labelledby="estimate-picker-heading">
            <div>
                <p class="eyebrow" id="estimate-picker-heading">Recent linked exercise logs</p>
                <p class="muted small">Tap a recent <?=$r->e((string) $goal['exercise_name'])?> entry to fill the estimated one-rep max, rounded to the nearest 5.</p>
            </div>
            <div class="estimate-options">
                <?php foreach ($recentEstimates as $estimate): ?>
                    <button
                        class="estimate-option"
                        type="button"
                        data-goal-estimate-option
                        data-goal-estimate-value="<?=$r->e((string) $estimate['rounded_one_rep_max'])?>"
                    >
                        <span class="estimate-option-main">
                            <strong><?=$r->e((string) $estimate['display_date'])?></strong>
                            <span><?=$r->e((string) $estimate['display_weight'])?> × <?=$r->e((string) $estimate['reps'])?> × <?=$r->e((string) $estimate['sets'])?> @ <?=$r->e((string) $estimate['display_rpe'])?></span>
                        </span>
                        <span class="estimate-option-result">e1RM <?=$r->e((string) $estimate['rounded_one_rep_max'])?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <label>
        <span>New current value</span>
        <input type="number" name="new_value" value="<?=$r->e((string) ($old['new_value'] ?? $current))?>" min="0" step="0.5" inputmode="decimal" data-goal-current-value required>
    </label>

    <div class="form-actions">
        <button class="button" type="submit">Save progress</button>
        <a class="button ghost" href="/goals">Cancel</a>
    </div>
</form>
