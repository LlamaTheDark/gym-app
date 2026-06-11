<?php
/** @var \App\Shared\View\Renderer $r */
/** @var string $groupBy */
/** @var array<string, array<int, array<string, mixed>>> $groups */
$options = ['goal' => 'Goal', 'day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'all' => 'All'];
?>
<section class="page-heading split-heading">
    <div>
        <p class="eyebrow">Goal history</p>
        <h1>Goals log</h1>
        <p class="muted">This is the history table used to determine each goal’s current progress.</p>
    </div>
    <div class="action-row compact">
        <a class="button secondary" href="/goals">Goals</a>
        <a class="button" href="/goals/create">Create goal</a>
    </div>
</section>

<form class="filter-bar card" method="get" action="/goals/log">
    <label>
        <span>Group by</span>
        <select name="group" data-auto-submit>
            <?php foreach ($options as $value => $label): ?>
                <option value="<?=$r->e($value)?>" <?=$groupBy === $value ? 'selected' : ''?>><?=$r->e($label)?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="button secondary" type="submit">Apply</button>
</form>

<?php if ($groups === []): ?>
    <section class="empty-state card">
        <h2>No goal updates yet</h2>
        <p>Create a goal or update goal progress to see history here.</p>
        <div class="action-row compact">
        <a class="button secondary" href="/goals">Goals</a>
        <a class="button" href="/goals/create">Create goal</a>
    </div>
    </section>
<?php else: ?>
    <?php foreach ($groups as $label => $logs): ?>
        <section class="card list-card log-group">
            <h2><?=$r->e($label)?></h2>
            <div class="responsive-table">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Goal</th>
                            <th>Value</th>
                            <th>Target</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td data-label="Date"><?=date('M j, Y g:i A', strtotime((string) $log['date_logged']))?></td>
                                <td data-label="Goal"><strong><?=$r->e((string) $log['goal_name'])?></strong></td>
                                <td data-label="Value"><?=$r->e((string) $log['new_value'])?></td>
                                <td data-label="Target"><?=$r->e((string) $log['goal_value'])?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
