<?php
/** @var \App\Shared\View\Renderer $r */
/** @var array<int, array<string, mixed>> $progress */
/** @var array<int, array<string, mixed>> $muscleGroups */
?>
<section class="page-heading split-heading">
    <div>
        <p class="eyebrow">Weekly volume</p>
        <h1>Muscle-group progress</h1>
        <p class="muted">Progress equals logged sets this week multiplied by each exercise's muscle-group set credit.</p>
    </div>
    <div class="heading-actions">
        <a class="button secondary" href="/muscle-groups/categories">Manage categories</a>
        <a class="button" href="/muscle-groups/create">Create group</a>
    </div>
</section>

<?php if ($progress === []): ?>
    <section class="empty-state card">
        <h2>No muscle groups yet</h2>
        <p>Create muscle groups, then link exercises to them.</p>
        <a class="button" href="/muscle-groups/create">Create muscle group</a>
    </section>
<?php else: ?>
    <section class="grid cards-grid">
        <?php foreach ($progress as $group): ?>
            <article class="card progress-card">
                <div class="card-header-row">
                    <h2><?=$r->e((string) $group['name'])?></h2>
                    <a class="text-link" href="/muscle-groups/<?=$r->e((string) $group['id'])?>/update">Edit</a>
                </div>

                <?php if (($group['categories'] ?? '') !== ''): ?>
                    <div class="category-tags" aria-label="Categories">
                        <?php foreach (explode(', ', (string) $group['categories']) as $categoryName): ?>
                            <span class="tag"><?=$r->e($categoryName)?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <p class="big-number">
                    <?=$r->e((string) $group['sets_completed_display'])?>
                    <span>/ <?=$r->e((string) $group['weekly_goal'])?> sets</span>
                </p>

                <div class="progress-bar" aria-label="<?=$r->e((string) $group['percent'])?> percent complete">
                    <span style="width: <?=$r->e((string) $group['percent'])?>%"></span>
                </div>

                <?php if ((int) $group['weekly_goal'] === 0): ?>
                    <p class="muted">No weekly target set.</p>
                <?php elseif ($group['is_complete']): ?>
                    <p class="status success">Weekly goal hit.</p>
                <?php else: ?>
                    <p class="status"><?=$r->e((string) $group['sets_remaining_display'])?> sets remaining this week.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
