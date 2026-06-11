<?php
/** @var \App\Shared\View\Renderer $r */
/** @var array<int, array<string, mixed>> $goals */
?>
<section class="page-heading split-heading">
    <div>
        <p class="eyebrow">Goals</p>
        <h1>Goals</h1>
        <p class="muted">Current progress comes from the most recent <code>goals_log</code> row by date and id.</p>
    </div>
    <div class="action-row compact">
        <a class="button" href="/goals/create">Create</a>
        <a class="button secondary" href="/goals/log">Log</a>
    </div>
</section>

<?php if ($goals === []): ?>
    <section class="empty-state card">
        <h2>No goals yet</h2>
        <p>Create a goal and add an initial progress value.</p>
        <a class="button" href="/goals/create">Create goal</a>
    </section>
<?php else: ?>
    <section class="grid cards-grid">
        <?php foreach ($goals as $goal): ?>
            <?php
                $current = $goal['current_value'] === null ? 0 : (float) $goal['current_value'];
                $target = (float) $goal['goal_value'];
            ?>
            <article class="card progress-card">
                <div class="card-header-row">
                    <h2><?=$r->e((string) $goal['name'])?></h2>
                    <a class="text-link" href="/goals/<?=$r->e((string) $goal['id'])?>/update">Update</a>
                </div>
                <p class="big-number"><?=number_format($current, 1)?> <span>/ <?=number_format($target, 1)?></span></p>
                <div class="progress-bar" aria-label="<?= $r->e((string) $goal['percent']) ?> percent complete">
                    <span style="width: <?=$r->e((string) $goal['percent'])?>%"></span>
                </div>
                <p class="muted"><?=$r->e((string) $goal['percent'])?>% complete</p>
                <?php if ($goal['exercise_name'] !== null): ?>
                    <p class="tag">Exercise: <?=$r->e((string) $goal['exercise_name'])?></p>
                <?php endif; ?>
                <?php if ($goal['last_logged_at'] !== null): ?>
                    <p class="muted small">Last updated <?=date('M j, Y', strtotime((string) $goal['last_logged_at']))?></p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
