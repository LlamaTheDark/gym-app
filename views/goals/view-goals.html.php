<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $goals */
/** @var string $status */
/** @var string $sort */
/** @var int[] $pinnedGoalIds */
$statusOptions = ['active' => 'Active', 'archived' => 'Archived', 'retired' => 'Retired', 'all' => 'All'];
$sortOptions = ['updated' => 'Recently updated', 'name' => 'Name', 'progress' => 'Progress'];
$icons = [
    'edit' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z" /><path d="M13.5 6.5l4 4" /></svg>',
    'archive' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 8h18v13H3V8Z" /><path d="M1 3h22v5H1V3Z" /><path d="M10 12h4" /></svg>',
    'restore' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 8h18v13H3V8Z" /><path d="M1 3h22v5H1V3Z" /><path d="M12 18v-7" /><path d="M8.5 14.5L12 11l3.5 3.5" /></svg>',
    'undo' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7v6h6" /><path d="M4 13a8 8 0 1 0 2.35-5.65L4 9.7" /></svg>',
    'delete' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16" /><path d="M10 11v6" /><path d="M14 11v6" /><path d="M6 7l1 13h10l1-13" /><path d="M9 7V4h6v3" /></svg>',
    'pin' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 17v5" /><path d="M8 3h8l-1 6 4 4v2H5v-2l4-4-1-6Z" /></svg>',
    'unpin' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 17v5" /><path d="M8 3h8l-1 6 4 4v2H5v-2l4-4-1-6Z" /><path d="M4 4l16 16" /></svg>',
];
$pinnedGoalIdSet = array_flip(array_map('intval', $pinnedGoalIds));
$redirectTo = $_SERVER['REQUEST_URI'] ?? '/goals';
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

<form class="filter-bar card" method="get" action="/goals">
    <label>
        <span>Status</span>
        <select name="status" data-auto-submit>
            <?php foreach ($statusOptions as $value => $label): ?>
                <option value="<?=$r->e($value)?>" <?=$status === $value ? 'selected' : ''?>><?=$r->e($label)?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        <span>Sort</span>
        <select name="sort" data-auto-submit>
            <?php foreach ($sortOptions as $value => $label): ?>
                <option value="<?=$r->e($value)?>" <?=$sort === $value ? 'selected' : ''?>><?=$r->e($label)?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="button secondary" type="submit">Apply</button>
</form>

<?php if ($goals === []): ?>
    <section class="empty-state card">
        <h2>No <?=$r->e($status)?> goals</h2>
        <p>Create a goal or choose a different status filter.</p>
        <a class="button" href="/goals/create">Create goal</a>
    </section>
<?php else: ?>
    <section class="grid cards-grid">
        <?php foreach ($goals as $goal): ?>
            <?php
                $current = $goal['current_value'] === null ? 0 : (float) $goal['current_value'];
                $target = (float) $goal['goal_value'];
                $id = (string) $goal['id'];
                $isPinned = isset($pinnedGoalIdSet[(int) $goal['id']]);
            ?>
            <article class="card progress-card <?=$goal['is_active'] ? '' : 'is-inactive'?>">
                <div class="card-header-row">
                    <h2><?=$r->e((string) $goal['name'])?></h2>
                    <div class="row-actions">
                        <?php if ($goal['is_archived']): ?>
                            <span class="status-badge">Archived</span>
                        <?php elseif ($goal['is_retired']): ?>
                            <span class="status-badge success">Retired</span>
                        <?php endif; ?>
                        <form method="post" action="<?=$isPinned ? '/pins/delete' : '/pins'?>">
                            <?=$csrf->field()?>
                            <input type="hidden" name="type" value="goal">
                            <input type="hidden" name="id" value="<?=$r->e($id)?>">
                            <input type="hidden" name="redirect_to" value="<?=$r->e($redirectTo)?>">
                            <button class="icon-action <?=$isPinned ? 'is-active' : ''?>" type="submit" aria-label="<?=$isPinned ? 'Unpin goal' : 'Pin goal'?>" title="<?=$isPinned ? 'Unpin goal' : 'Pin goal'?>"><?=$isPinned ? $icons['unpin'] : $icons['pin']?></button>
                        </form>
                    </div>
                </div>

                <p class="big-number"><?=number_format($current, 1)?> <span>/ <?=number_format($target, 1)?></span></p>
                <div class="progress-bar" aria-label="<?=$r->e((string) $goal['percent'])?> percent complete">
                    <span style="width: <?=$r->e((string) $goal['percent'])?>%"></span>
                </div>
                <p class="muted"><?=$r->e((string) $goal['percent'])?>% complete</p>

                <?php if ($goal['exercise_name'] !== null): ?>
                    <p class="tag">Exercise: <?=$r->e((string) $goal['exercise_name'])?></p>
                <?php endif; ?>
                <?php if ($goal['last_logged_at'] !== null): ?>
                    <p class="muted small">Last updated <?=date('M j, Y', strtotime((string) $goal['last_logged_at']))?></p>
                <?php endif; ?>

                <div class="goal-actions">
                    <?php if ($goal['is_active']): ?>
                        <div class="goal-main-actions">
                            <a class="button secondary goal-primary-button" href="/goals/<?=$r->e($id)?>/update">Update</a>
                            <?php if ((int) $goal['percent'] >= 100): ?>
                                <form method="post" action="/goals/<?=$r->e($id)?>/retire">
                                    <?=$csrf->field()?>
                                    <input type="hidden" name="status" value="<?=$r->e($status)?>">
                                    <button class="button secondary goal-primary-button" type="submit">Retire</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <div class="goal-icon-actions">
                            <a class="icon-action" href="/goals/<?=$r->e($id)?>/edit" aria-label="Edit goal" title="Edit goal"><?=$icons['edit']?></a>
                            <form method="post" action="/goals/<?=$r->e($id)?>/archive">
                                <?=$csrf->field()?>
                                <input type="hidden" name="status" value="<?=$r->e($status)?>">
                                <button class="icon-action" type="submit" aria-label="Archive goal" title="Archive goal"><?=$icons['archive']?></button>
                            </form>
                            <form method="post" action="/goals/<?=$r->e($id)?>/delete" data-confirm="Delete this goal and all of its progress history?">
                                <?=$csrf->field()?>
                                <input type="hidden" name="status" value="<?=$r->e($status)?>">
                                <button class="icon-action danger" type="submit" aria-label="Delete goal" title="Delete goal"><?=$icons['delete']?></button>
                            </form>
                        </div>
                    <?php elseif ($goal['is_archived']): ?>
                        <div class="goal-icon-actions">
                            <form method="post" action="/goals/<?=$r->e($id)?>/unarchive">
                                <?=$csrf->field()?>
                                <input type="hidden" name="status" value="<?=$r->e($status)?>">
                                <button class="icon-action" type="submit" aria-label="Unarchive goal" title="Unarchive goal"><?=$icons['restore']?></button>
                            </form>
                            <form method="post" action="/goals/<?=$r->e($id)?>/delete" data-confirm="Delete this goal and all of its progress history?">
                                <?=$csrf->field()?>
                                <input type="hidden" name="status" value="<?=$r->e($status)?>">
                                <button class="icon-action danger" type="submit" aria-label="Delete goal" title="Delete goal"><?=$icons['delete']?></button>
                            </form>
                        </div>
                    <?php elseif ($goal['is_retired']): ?>
                        <div class="goal-icon-actions">
                            <form method="post" action="/goals/<?=$r->e($id)?>/unretire">
                                <?=$csrf->field()?>
                                <input type="hidden" name="status" value="<?=$r->e($status)?>">
                                <button class="icon-action" type="submit" aria-label="Unretire goal" title="Unretire goal"><?=$icons['undo']?></button>
                            </form>
                            <form method="post" action="/goals/<?=$r->e($id)?>/delete" data-confirm="Delete this goal and all of its progress history?">
                                <?=$csrf->field()?>
                                <input type="hidden" name="status" value="<?=$r->e($status)?>">
                                <button class="icon-action danger" type="submit" aria-label="Delete goal" title="Delete goal"><?=$icons['delete']?></button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
