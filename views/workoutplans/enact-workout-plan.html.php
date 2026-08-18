<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<string, mixed> $plan */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
$submittedItems = isset($old['items']) && is_array($old['items']) ? array_values($old['items']) : [];
?>
<section class="page-heading">
    <p class="eyebrow">Workout plan</p>
    <h1>Review <?=$r->e((string) $plan['name'])?></h1>
    <p class="muted">Choose the workout time and adjust volume. Weight, RPE, and notes will be blank so they can be updated afterward.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="error-list" role="alert">
        <strong>Fix these first:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?=$r->e($error)?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="form-card" method="post" action="/workout-plans/<?=$r->e((string) $plan['id'])?>/enact">
    <?=$csrf->field()?>
    <section class="card form-card">
        <label>
            <span>Workout date and time</span>
            <input type="datetime-local" name="exercise_time" value="<?=$r->e((string) ($old['exercise_time'] ?? ''))?>" data-default-now required>
        </label>
    </section>

    <section class="workout-plan-enact-list" aria-labelledby="enact-exercises-heading">
        <h2 id="enact-exercises-heading">Exercises</h2>
        <?php foreach ($plan['items'] as $index => $item): ?>
            <?php
            $submitted = isset($submittedItems[$index]) && is_array($submittedItems[$index]) ? $submittedItems[$index] : [];
            $sets = $submitted['sets'] ?? $item['sets'];
            $reps = $submitted['reps'] ?? $item['reps'];
            ?>
            <article class="card workout-plan-enact-item">
                <div>
                    <span class="eyebrow">Exercise <?=$index + 1?></span>
                    <h3><?=$r->e((string) $item['exercise_name'])?></h3>
                </div>
                <input type="hidden" name="items[<?=$index?>][id]" value="<?=$r->e((string) $item['id'])?>">
                <div class="form-grid two">
                    <label>
                        <span>Sets</span>
                        <input type="number" name="items[<?=$index?>][sets]" value="<?=$r->e((string) $sets)?>" min="1" inputmode="numeric" required>
                    </label>
                    <label>
                        <span>Reps</span>
                        <input type="number" name="items[<?=$index?>][reps]" value="<?=$r->e((string) $reps)?>" min="1" inputmode="numeric" required>
                    </label>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <div class="form-actions">
        <button class="button" type="submit">Add workout to log</button>
        <a class="button ghost" href="/workout-plans/<?=$r->e((string) $plan['id'])?>">Cancel</a>
    </div>
</form>
