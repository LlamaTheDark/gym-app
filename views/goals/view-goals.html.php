<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $goals */
/** @var string $status */
/** @var string $sort */
$statusOptions = ['active' => 'Active', 'archived' => 'Archived', 'retired' => 'Retired', 'all' => 'All'];
$sortOptions = ['updated' => 'Recently updated', 'name' => 'Name', 'progress' => 'Progress'];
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
            ?>
            <article class="card progress-card <?=$goal['is_active'] ? '' : 'is-inactive'?>">
                <div class="card-header-row">
                    <h2><?=$r->e((string) $goal['name'])?></h2>
                    <?php if ($goal['is_archived']): ?>
                        <span class="status-badge">Archived</span>
                    <?php elseif ($goal['is_retired']): ?>
                        <span class="status-badge success">Retired</span>
                    <?php endif; ?>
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
                        <a class="button secondary small-button" href="/goals/<?=$r->e($id)?>/update">Update</a>
                        <a class="button ghost small-button" href="/goals/<?=$r->e($id)?>/edit">Edit</a>
                        <form method="post" action="/goals/<?=$r->e($id)?>/archive">
                            <?=$csrf->field()?>
                            <input type="hidden" name="status" value="<?=$r->e($status)?>">
                            <button class="button ghost small-button" type="submit">Archive</button>
                        </form>
                        <?php if ((int) $goal['percent'] >= 100): ?>
                            <form method="post" action="/goals/<?=$r->e($id)?>/retire">
                                <?=$csrf->field()?>
                                <input type="hidden" name="status" value="<?=$r->e($status)?>">
                                <button class="button secondary small-button" type="submit">Retire</button>
                            </form>
                        <?php endif; ?>
                    <?php elseif ($goal['is_archived']): ?>
                        <form method="post" action="/goals/<?=$r->e($id)?>/unarchive">
                            <?=$csrf->field()?>
                            <input type="hidden" name="status" value="<?=$r->e($status)?>">
                            <button class="button secondary small-button" type="submit">Unarchive</button>
                        </form>
                    <?php elseif ($goal['is_retired']): ?>
                        <form method="post" action="/goals/<?=$r->e($id)?>/unretire">
                            <?=$csrf->field()?>
                            <input type="hidden" name="status" value="<?=$r->e($status)?>">
                            <button class="button secondary small-button" type="submit">Unretire</button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="/goals/<?=$r->e($id)?>/delete" data-confirm="Delete this goal and all of its progress history?">
                        <?=$csrf->field()?>
                        <input type="hidden" name="status" value="<?=$r->e($status)?>">
                        <button class="button ghost danger small-button" type="submit">Delete</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
