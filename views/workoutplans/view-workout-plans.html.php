<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $plans */
/** @var string[] $errors */
/** @var array<string, mixed> $sourceOld */
?>
<section class="page-heading split-heading">
    <div>
        <p class="eyebrow">Workout plans</p>
        <h1>Workout plans</h1>
        <p class="muted">Build reusable workouts, preview weekly category impact, and add every exercise to the log together.</p>
    </div>
    <a class="button" href="/workout-plans/create">Create from scratch</a>
</section>

<?php if ($errors !== []): ?>
    <div class="error-list" role="alert">
        <strong>Could not create that plan:</strong>
        <ul>
            <?php foreach ($errors as $error): ?><li><?=$r->e($error)?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<section class="card form-card workout-plan-copy-card" aria-labelledby="copy-plan-heading">
    <div>
        <p class="eyebrow">Reuse a logged workout</p>
        <h2 id="copy-plan-heading">Create from a day of logs</h2>
        <p class="muted small">Exercises, sets, reps, and their order are copied. Weight, RPE, and notes are left out.</p>
    </div>
    <form method="post" action="/workout-plans/from-log" class="workout-plan-copy-form">
        <?=$csrf->field()?>
        <label>
            <span>Plan name</span>
            <input type="text" name="name" value="<?=$r->e((string) ($sourceOld['name'] ?? ''))?>" maxlength="255" required>
        </label>
        <label>
            <span>Logged workout date</span>
            <input type="date" name="exercise_day" value="<?=$r->e((string) ($sourceOld['exercise_day'] ?? ''))?>" required>
        </label>
        <button class="button" type="submit">Create from logs</button>
    </form>
</section>

<?php if ($plans === []): ?>
    <section class="empty-state card">
        <h2>No workout plans yet</h2>
        <p>Create one from scratch or copy a day from your exercise log.</p>
    </section>
<?php else: ?>
    <section class="grid cards-grid workout-plan-grid" aria-label="Saved workout plans">
        <?php foreach ($plans as $plan): ?>
            <a class="card link-card" href="/workout-plans/<?=$r->e((string) $plan['id'])?>">
                <span class="card-icon" aria-hidden="true">WP</span>
                <h2><?=$r->e((string) $plan['name'])?></h2>
                <p class="muted"><?=$r->e((string) $plan['exercise_count'])?> exercises · <?=$r->e((string) $plan['total_sets'])?> sets</p>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
