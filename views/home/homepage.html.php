<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $goals */
/** @var array<int, array<string, mixed>> $muscleGroups */
/** @var array<int, array<string, mixed>> $categories */
$icons = [
    'unpin' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 17v5" /><path d="M8 3h8l-1 6 4 4v2H5v-2l4-4-1-6Z" /><path d="M4 4l16 16" /></svg>',
];
$hasPins = $goals !== [] || $muscleGroups !== [] || $categories !== [];
$redirectTo = $_SERVER['REQUEST_URI'] ?? '/';
?>
<section class="page-heading split-heading dashboard-heading">
    <div>
        <p class="eyebrow">Dashboard</p>
        <h1>Home</h1>
        <p class="muted">Pinned goals, muscle-group categories, and muscle groups stay here for quick progress checks.</p>
    </div>
    <div class="action-row compact">
        <a class="button" href="/exercises/log">Log exercise</a>
        <a class="button secondary" href="/goals">Manage goals</a>
    </div>
</section>

<?php if (!$hasPins): ?>
    <section class="empty-state card dashboard-empty">
        <h2>No pinned dashboard items yet</h2>
        <p>Pin goals, muscle groups, or muscle group categories to turn this page into your training dashboard.</p>
        <div class="action-row compact">
            <a class="button" href="/goals">View goals</a>
            <a class="button secondary" href="/muscle-groups">View muscle groups</a>
            <a class="button secondary" href="/muscle-groups/categories">View categories</a>
        </div>
    </section>
<?php else: ?>
    <?php if ($goals !== []): ?>
        <section class="dashboard-section">
            <div class="section-heading-row">
                <h2>Pinned goals</h2>
                <a class="text-link" href="/goals">All goals</a>
            </div>

            <div class="dashboard-goal-grid">
                <?php foreach ($goals as $goal): ?>
                    <?php $percent = (int) $goal['percent']; ?>
                    <article class="card dashboard-goal-card">
                        <a class="dashboard-goal-link" href="/goals/<?=$r->e((string) $goal['id'])?>/update" aria-label="Open <?=$r->e((string) $goal['name'])?> goal">
                            <div class="circular-progress" style="--progress: <?=$r->e((string) $percent)?>" aria-label="<?=$r->e((string) $percent)?> percent complete">
                                <span><?=$r->e((string) $percent)?>%</span>
                            </div>
                            <div class="dashboard-goal-copy">
                                <h2><?=$r->e((string) $goal['name'])?></h2>
                                <p class="dashboard-goal-value">
                                    <?=$r->e((string) $goal['current_value_display'])?>
                                    <span>/ <?=$r->e((string) $goal['goal_value_display'])?></span>
                                </p>
                                <?php if ($goal['exercise_name'] !== null): ?>
                                    <p class="muted small"><?=$r->e((string) $goal['exercise_name'])?></p>
                                <?php endif; ?>
                                <?php if ($goal['status'] !== 'active'): ?>
                                    <p class="status-badge <?=$goal['status'] === 'retired' ? 'success' : ''?>"><?=$r->e(ucfirst((string) $goal['status']))?></p>
                                <?php endif; ?>
                            </div>
                        </a>
                        <form class="dashboard-unpin-form" method="post" action="/pins/delete">
                            <?=$csrf->field()?>
                            <input type="hidden" name="type" value="goal">
                            <input type="hidden" name="id" value="<?=$r->e((string) $goal['id'])?>">
                            <input type="hidden" name="redirect_to" value="<?=$r->e($redirectTo)?>">
                            <button class="icon-action" type="submit" aria-label="Unpin goal" title="Unpin goal"><?=$icons['unpin']?></button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($categories !== [] || $muscleGroups !== []): ?>
        <section class="dashboard-section">
            <div class="section-heading-row">
                <h2>Pinned muscle progress</h2>
                <a class="text-link" href="/muscle-groups">All muscle groups</a>
            </div>

            <div class="dashboard-progress-rows">
                <?php foreach ($categories as $category): ?>
                    <?php $percent = (int) $category['percent']; ?>
                    <article class="card dashboard-progress-row is-category">
                        <a class="dashboard-progress-link" href="/muscle-groups?group=category&amp;category=<?=$r->e((string) $category['id'])?>&amp;view=compact" aria-label="Open <?=$r->e((string) $category['name'])?> category progress">
                            <div class="dashboard-row-main">
                                <div>
                                    <p class="dashboard-row-kicker">Category</p>
                                    <h3><?=$r->e((string) $category['name'])?></h3>
                                </div>
                                <strong><?=$r->e((string) $percent)?>%</strong>
                            </div>
                            <div class="progress-bar" aria-label="<?=$r->e((string) $percent)?> percent complete">
                                <span style="width: <?=$r->e((string) $percent)?>%"></span>
                            </div>
                        </a>
                        <form class="dashboard-unpin-form" method="post" action="/pins/delete">
                            <?=$csrf->field()?>
                            <input type="hidden" name="type" value="muscle_group_category">
                            <input type="hidden" name="id" value="<?=$r->e((string) $category['id'])?>">
                            <input type="hidden" name="redirect_to" value="<?=$r->e($redirectTo)?>">
                            <button class="icon-action" type="submit" aria-label="Unpin category" title="Unpin category"><?=$icons['unpin']?></button>
                        </form>
                    </article>
                <?php endforeach; ?>

                <?php foreach ($muscleGroups as $group): ?>
                    <?php $percent = (int) $group['percent']; ?>
                    <article class="card dashboard-progress-row is-muscle-group">
                        <a class="dashboard-progress-link" href="/muscle-groups?view=compact#muscle-group-<?=$r->e((string) $group['id'])?>" aria-label="Open <?=$r->e((string) $group['name'])?> muscle group progress">
                            <div class="dashboard-row-main">
                                <div>
                                    <p class="dashboard-row-kicker">Muscle group</p>
                                    <h3><?=$r->e((string) $group['name'])?></h3>
                                    <?php if (($group['category_names'] ?? []) !== []): ?>
                                        <p class="muted small"><?=$r->e(implode(' · ', array_map('strval', $group['category_names'])))?></p>
                                    <?php endif; ?>
                                </div>
                                <strong>
                                    <?=$r->e((string) $group['sets_completed_display'])?>
                                    <span>/ <?=$r->e((string) $group['weekly_goal'])?></span>
                                </strong>
                            </div>
                            <div class="progress-bar" aria-label="<?=$r->e((string) $percent)?> percent complete">
                                <span style="width: <?=$r->e((string) $percent)?>%"></span>
                            </div>
                        </a>
                        <form class="dashboard-unpin-form" method="post" action="/pins/delete">
                            <?=$csrf->field()?>
                            <input type="hidden" name="type" value="muscle_group">
                            <input type="hidden" name="id" value="<?=$r->e((string) $group['id'])?>">
                            <input type="hidden" name="redirect_to" value="<?=$r->e($redirectTo)?>">
                            <button class="icon-action" type="submit" aria-label="Unpin muscle group" title="Unpin muscle group"><?=$icons['unpin']?></button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
