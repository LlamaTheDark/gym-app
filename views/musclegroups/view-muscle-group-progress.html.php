<?php
/** @var \App\Shared\View\Renderer $r */
/** @var array<int, array<string, mixed>> $progress */
/** @var array<int, array{name: string, groups: array<int, array<string, mixed>>, is_uncategorized: bool}> $groupedProgress */
/** @var string $groupMode */
/** @var string $viewMode */
/** @var array<int, array<string, mixed>> $muscleGroups */
$groupOptions = ['none' => 'None', 'category' => 'Category'];
$viewOptions = ['cards' => 'Cards', 'compact' => 'Compact'];
$icons = [
    'edit' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z" /><path d="M13.5 6.5l4 4" /></svg>',
];
$isGrouped = $groupMode === 'category';
$isCompact = $viewMode === 'compact';
$sections = $isGrouped ? $groupedProgress : [[
    'name' => 'All muscle groups',
    'groups' => $progress,
    'is_uncategorized' => false,
]];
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
    <form class="filter-bar card muscle-group-display-controls" method="get" action="/muscle-groups">
        <label>
            <span>Group</span>
            <select name="group" data-auto-submit>
                <?php foreach ($groupOptions as $value => $label): ?>
                    <option value="<?=$r->e($value)?>" <?=$groupMode === $value ? 'selected' : ''?>><?=$r->e($label)?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            <span>View</span>
            <select name="view" data-auto-submit>
                <?php foreach ($viewOptions as $value => $label): ?>
                    <option value="<?=$r->e($value)?>" <?=$viewMode === $value ? 'selected' : ''?>><?=$r->e($label)?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="button secondary" type="submit">Apply</button>
    </form>

    <div class="muscle-group-progress <?=$isCompact ? 'is-compact' : 'is-cards'?> <?=$isGrouped ? 'is-grouped' : 'is-ungrouped'?>">
        <?php foreach ($sections as $section): ?>
            <?php if ($isGrouped): ?>
                <section class="category-section <?=$section['is_uncategorized'] ? 'is-uncategorized' : ''?>">
                    <div class="category-section-heading">
                        <h2><?=$r->e((string) $section['name'])?></h2>
                        <p class="muted"><?=count($section['groups'])?> muscle <?=count($section['groups']) === 1 ? 'group' : 'groups'?></p>
                    </div>
            <?php endif; ?>

            <?php if ($isCompact): ?>
                <section class="progress-row-list" aria-label="<?=$r->e((string) $section['name'])?>">
                    <?php foreach ($section['groups'] as $group): ?>
                        <?php $categoryNames = is_array($group['category_names'] ?? null) ? $group['category_names'] : []; ?>
                        <article class="card progress-row">
                            <div class="progress-row-topline">
                                <div class="progress-row-title">
                                    <h2><?=$r->e((string) $group['name'])?></h2>
                                    <?php if ($categoryNames !== []): ?>
                                        <div class="category-tags" aria-label="Categories">
                                            <?php foreach ($categoryNames as $categoryName): ?>
                                                <span class="tag"><?=$r->e((string) $categoryName)?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="progress-row-summary">
                                    <p class="compact-number">
                                        <?=$r->e((string) $group['sets_completed_display'])?>
                                        <span>/ <?=$r->e((string) $group['weekly_goal'])?> sets</span>
                                    </p>
                                    <a class="icon-action" href="/muscle-groups/<?=$r->e((string) $group['id'])?>/update" aria-label="Edit muscle group" title="Edit muscle group"><?=$icons['edit']?></a>
                                </div>
                            </div>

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
            <?php else: ?>
                <section class="grid cards-grid" aria-label="<?=$r->e((string) $section['name'])?>">
                    <?php foreach ($section['groups'] as $group): ?>
                        <?php $categoryNames = is_array($group['category_names'] ?? null) ? $group['category_names'] : []; ?>
                        <article class="card progress-card">
                            <div class="card-header-row">
                                <h2><?=$r->e((string) $group['name'])?></h2>
                                <a class="icon-action" href="/muscle-groups/<?=$r->e((string) $group['id'])?>/update" aria-label="Edit muscle group" title="Edit muscle group"><?=$icons['edit']?></a>
                            </div>

                            <?php if ($categoryNames !== []): ?>
                                <div class="category-tags" aria-label="Categories">
                                    <?php foreach ($categoryNames as $categoryName): ?>
                                        <span class="tag"><?=$r->e((string) $categoryName)?></span>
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

            <?php if ($isGrouped): ?>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
