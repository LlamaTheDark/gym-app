<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<string, mixed> $plan */
/** @var array<int, array<string, mixed>> $categoryProjections */
?>
<section class="page-heading split-heading">
    <div>
        <p class="eyebrow">Workout plan</p>
        <h1><?=$r->e((string) $plan['name'])?></h1>
        <p class="muted"><?=count($plan['items'])?> exercises in plan order.</p>
    </div>
    <div class="form-actions">
        <a class="button" href="/workout-plans/<?=$r->e((string) $plan['id'])?>/enact">Enact plan</a>
        <a class="button secondary" href="/workout-plans/<?=$r->e((string) $plan['id'])?>/edit">Edit</a>
    </div>
</section>

<section class="card list-card">
    <h2>Exercises</h2>
    <div class="responsive-table">
        <table>
            <thead><tr><th>Order</th><th>Exercise</th><th>Sets</th><th>Reps</th></tr></thead>
            <tbody>
                <?php foreach ($plan['items'] as $index => $item): ?>
                    <tr>
                        <td data-label="Order"><?=$index + 1?></td>
                        <td data-label="Exercise"><strong><?=$r->e((string) $item['exercise_name'])?></strong></td>
                        <td data-label="Sets"><?=$r->e((string) $item['sets'])?></td>
                        <td data-label="Reps"><?=$r->e((string) $item['reps'])?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="workout-plan-impact" aria-labelledby="plan-impact-heading">
    <div class="section-heading">
        <p class="eyebrow">Current week</p>
        <h2 id="plan-impact-heading">Pinned category impact</h2>
        <p class="muted">Projected progress assumes this plan is logged now. Each muscle group is capped at its weekly goal.</p>
    </div>
    <?php if ($categoryProjections === []): ?>
        <div class="empty-state card">
            <h2>No pinned categories</h2>
            <p>Pin muscle-group categories on the category page to preview them here.</p>
        </div>
    <?php else: ?>
        <div class="workout-plan-impact-list">
            <?php foreach ($categoryProjections as $category): ?>
                <article class="card progress-card">
                    <div class="card-header-row">
                        <div>
                            <h2><?=$r->e((string) $category['name'])?></h2>
                            <p class="muted"><?=$r->e((string) $category['current_sets_display'])?> → <?=$r->e((string) $category['projected_sets_display'])?> / <?=$r->e((string) $category['weekly_goal'])?> sets</p>
                        </div>
                        <span class="tag">+<?=$r->e((string) $category['added_sets_display'])?></span>
                    </div>
                    <div class="progress-bar workout-plan-projection-bar" aria-label="Projected <?=$r->e((string) $category['projected_percent'])?> percent">
                        <span class="workout-plan-current-progress" style="width: <?=$r->e((string) $category['current_percent'])?>%"></span>
                        <span class="workout-plan-added-progress" style="width: <?=$r->e((string) max(0, $category['projected_percent'] - $category['current_percent']))?>%"></span>
                    </div>
                    <p class="muted small"><?=$r->e((string) $category['current_percent'])?>% now · <?=$r->e((string) $category['projected_percent'])?>% projected</p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="form-actions workout-plan-footer-actions">
    <a class="button ghost" href="/workout-plans">All workout plans</a>
    <form method="post" action="/workout-plans/<?=$r->e((string) $plan['id'])?>/delete" data-confirm="Delete this workout plan?">
        <?=$csrf->field()?>
        <button class="button danger" type="submit">Delete plan</button>
    </form>
</div>
