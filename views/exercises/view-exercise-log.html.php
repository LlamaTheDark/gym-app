<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var string $groupBy */
/** @var string $displayMode */
/** @var array<string, array<int, array<string, mixed>>> $groups */
/** @var int $page */
/** @var bool $hasNewer */
/** @var bool $hasOlder */
/** @var string $rangeLabel */
$options = ['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'all' => 'All'];
$displayOptions = ['full' => 'Full', 'compact' => 'Compact'];
$timezone = new DateTimeZone('America/Denver');
$localDate = static fn (string $value): DateTimeImmutable => (new DateTimeImmutable($value))->setTimezone($timezone);
$formatWeight = static function (mixed $weight): string {
    if ($weight === null) {
        return 'BW';
    }

    $formatted = (str_contains((string) $weight, '.'))
        ? rtrim(rtrim((string) $weight, '0'), '.')
        : $weight;

    return $formatted === '' ? '0' : $formatted;
};
$formatRpe = static function (mixed $rpe): string {
    $formatted = str_contains((string) $rpe, '.')
        ? rtrim(rtrim((string) $rpe, '0'), '.')
        : (string) $rpe;

    return $formatted === '' ? '0' : $formatted;
};
$countsTowardGoals = static fn (mixed $value): bool => !in_array($value, [false, 0, '0', '', 'false', 'f'], true);
$pageUrl = static fn (int $targetPage): string => '/exercise-log?' . http_build_query([
    'group' => $groupBy,
    'view' => $displayMode,
    'page' => $targetPage,
]);
?>
<section class="page-heading split-heading">
    <div>
        <p class="eyebrow">Workout log</p>
        <h1>Exercise log</h1>
        <p class="muted">Review logged sets grouped by day, week, month, or all-time.</p>
    </div>
    <a class="button" href="/exercises/log">Log exercise</a>
</section>

<form class="filter-bar card" method="get" action="/exercise-log">
    <label>
        <span>Group by</span>
        <select name="group" data-auto-submit>
            <?php foreach ($options as $value => $label): ?>
                <option value="<?=$r->e($value)?>" <?=$groupBy === $value ? 'selected' : ''?>><?=$r->e($label)?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        <span>View</span>
        <select name="view" data-auto-submit>
            <?php foreach ($displayOptions as $value => $label): ?>
                <option value="<?=$r->e($value)?>" <?=$displayMode === $value ? 'selected' : ''?>><?=$r->e($label)?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="button secondary" type="submit">Apply</button>
</form>

<nav class="log-pagination" aria-label="Exercise log pages">
    <?php if ($hasNewer): ?>
        <a class="button secondary" href="<?=$r->e($pageUrl($page - 1))?>">← Newer</a>
    <?php else: ?>
        <span aria-hidden="true"></span>
    <?php endif; ?>
    <p><strong><?=$r->e($rangeLabel)?></strong></p>
    <?php if ($hasOlder): ?>
        <a class="button secondary" href="<?=$r->e($pageUrl($page + 1))?>">Older →</a>
    <?php else: ?>
        <span aria-hidden="true"></span>
    <?php endif; ?>
</nav>

<?php if ($groups === []): ?>
    <section class="empty-state card">
        <?php if ($hasNewer || $hasOlder): ?>
            <h2>No exercise logs in this period</h2>
        <?php else: ?>
            <h2>No exercise logs yet</h2>
            <p>Once you log exercises, they will appear here.</p>
        <?php endif; ?>
        <a class="button" href="/exercises/log">Log exercise</a>
    </section>
<?php else: ?>
    <div
        data-exercise-log-order
        data-reorder-url="/exercise-log/reorder"
        data-csrf-token="<?=$r->e($csrf->token())?>"
    >
        <p class="reorder-status muted small" data-reorder-status aria-live="polite" hidden>Use the ordering controls to move exercises from the same day.</p>
    <?php foreach ($groups as $label => $logs): ?>
        <?php
        $dayCounts = [];
        foreach ($logs as $groupLog) {
            $day = $localDate((string) $groupLog['exercise_time'])->format('Y-m-d');
            $dayCounts[$day] = ($dayCounts[$day] ?? 0) + 1;
        }
        $canReorder = $dayCounts !== [] && max($dayCounts) > 1;
        ?>
        <section class="card list-card log-group">
            <h2><?=$r->e($label)?></h2>

            <?php if ($displayMode === 'compact'): ?>
                <div class="responsive-table compact-log-table">
                    <table>
                        <thead>
                            <tr>
                                <?php if ($canReorder): ?><th data-reorder-column hidden>Order</th><?php endif; ?>
                                <th>Date</th>
                                <th>Exercise</th>
                                <th>Work</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <?php
                                $date = $localDate((string) $log['exercise_time']);
                                $work = $formatWeight($log['weight']) . ' × ' . $log['reps'] . ' × ' . $log['sets'];
                                if ($log['rpe'] !== null) {
                                    $work .= ' @ ' . $formatRpe($log['rpe']);
                                }
                                ?>
                                <tr data-exercise-log-row data-log-id="<?=$r->e((string) $log['id'])?>" data-log-day="<?=$r->e($date->format('Y-m-d'))?>">
                                    <?php if ($canReorder): ?>
                                        <td class="log-order-cell" data-label="Order" data-reorder-column hidden>
                                            <?php if (($dayCounts[$date->format('Y-m-d')] ?? 0) > 1): ?>
                                                <button class="log-reorder-handle" type="button" data-reorder-handle aria-label="Reorder <?=$r->e((string) $log['exercise_name'])?> on <?=$r->e($date->format('D, M j, Y'))?>" title="Drag to reorder; use arrow keys for keyboard ordering">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                        <circle cx="8" cy="7" r="1.5" /><circle cx="16" cy="7" r="1.5" />
                                                        <circle cx="8" cy="12" r="1.5" /><circle cx="16" cy="12" r="1.5" />
                                                        <circle cx="8" cy="17" r="1.5" /><circle cx="16" cy="17" r="1.5" />
                                                    </svg>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td data-label="Date"><?=$r->e($date->format('D, M j, Y'))?></td>
                                    <td data-label="Exercise"><strong><?=$r->e((string) $log['exercise_name'])?></strong></td>
                                    <td data-label="Work">
                                        <span class="compact-work"><?=$r->e($work)?></span>
                                        <?php if (!$countsTowardGoals($log['counts_toward_goals'])): ?>
                                            <span class="tag subtle">not counted</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Actions">
                                        <div class="row-actions">
                                            <?php if (($dayCounts[$date->format('Y-m-d')] ?? 0) > 1): ?>
                                                <div class="log-mobile-reorder" role="group" aria-label="Move <?=$r->e((string) $log['exercise_name'])?> within <?=$r->e($date->format('D, M j, Y'))?>">
                                                    <button type="button" data-reorder-step="-1" aria-label="Move <?=$r->e((string) $log['exercise_name'])?> up one row" title="Move up one row"><span aria-hidden="true">↑</span></button>
                                                    <button type="button" data-reorder-step="1" aria-label="Move <?=$r->e((string) $log['exercise_name'])?> down one row" title="Move down one row"><span aria-hidden="true">↓</span></button>
                                                </div>
                                            <?php endif; ?>
                                            <a class="icon-action" href="/exercise-log/<?=$r->e((string) $log['id'])?>/edit" aria-label="Edit log entry" title="Edit log entry">
                                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                    <path d="M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z" />
                                                    <path d="M13.5 6.5l4 4" />
                                                </svg>
                                            </a>
                                            <form method="post" action="/exercise-log/<?=$r->e((string) $log['id'])?>/delete" onsubmit="return confirm('Delete this log entry?');">
                                                <?=$csrf->field()?>
                                                <button class="icon-action danger" type="submit" aria-label="Delete log entry" title="Delete log entry">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                        <path d="M4 7h16" />
                                                        <path d="M10 11v6" />
                                                        <path d="M14 11v6" />
                                                        <path d="M6 7l1 13h10l1-13" />
                                                        <path d="M9 7V4h6v3" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="responsive-table">
                    <table>
                        <thead>
                            <tr>
                                <?php if ($canReorder): ?><th data-reorder-column hidden>Order</th><?php endif; ?>
                                <th>Time</th>
                                <th>Exercise</th>
                                <th>Sets</th>
                                <th>Reps</th>
                                <th>Weight</th>
                                <th>RPE</th>
                                <th>Note</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <?php $date = $localDate((string) $log['exercise_time']); ?>
                                <tr data-exercise-log-row data-log-id="<?=$r->e((string) $log['id'])?>" data-log-day="<?=$r->e($date->format('Y-m-d'))?>">
                                    <?php if ($canReorder): ?>
                                        <td class="log-order-cell" data-label="Order" data-reorder-column hidden>
                                            <?php if (($dayCounts[$date->format('Y-m-d')] ?? 0) > 1): ?>
                                                <button class="log-reorder-handle" type="button" data-reorder-handle aria-label="Reorder <?=$r->e((string) $log['exercise_name'])?> on <?=$r->e($date->format('D, M j, Y'))?>" title="Drag to reorder; use arrow keys for keyboard ordering">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                        <circle cx="8" cy="7" r="1.5" /><circle cx="16" cy="7" r="1.5" />
                                                        <circle cx="8" cy="12" r="1.5" /><circle cx="16" cy="12" r="1.5" />
                                                        <circle cx="8" cy="17" r="1.5" /><circle cx="16" cy="17" r="1.5" />
                                                    </svg>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td data-label="Time"><?=$r->e($date->format('D, M j, g:i A'))?></td>
                                    <td data-label="Exercise">
                                        <strong><?=$r->e((string) $log['exercise_name'])?></strong>
                                        <?php if (!$countsTowardGoals($log['counts_toward_goals'])): ?>
                                            <span class="tag subtle">not counted</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Sets"><?=$r->e((string) $log['sets'])?></td>
                                    <td data-label="Reps"><?=$r->e((string) $log['reps'])?></td>
                                    <td data-label="Weight"><?=$log['weight'] !== null ? $r->e((string) $log['weight']) : '<span class="muted">—</span>'?></td>
                                    <td data-label="RPE"><?=$log['rpe'] !== null ? $r->e($formatRpe($log['rpe'])) : '<span class="muted">—</span>'?></td>
                                    <td data-label="Note"><?=$log['note'] !== null ? $r->e((string) $log['note']) : '<span class="muted">—</span>'?></td>
                                    <td data-label="Actions">
                                        <div class="row-actions">
                                            <?php if (($dayCounts[$date->format('Y-m-d')] ?? 0) > 1): ?>
                                                <div class="log-mobile-reorder" role="group" aria-label="Move <?=$r->e((string) $log['exercise_name'])?> within <?=$r->e($date->format('D, M j, Y'))?>">
                                                    <button type="button" data-reorder-step="-1" aria-label="Move <?=$r->e((string) $log['exercise_name'])?> up one row" title="Move up one row"><span aria-hidden="true">↑</span></button>
                                                    <button type="button" data-reorder-step="1" aria-label="Move <?=$r->e((string) $log['exercise_name'])?> down one row" title="Move down one row"><span aria-hidden="true">↓</span></button>
                                                </div>
                                            <?php endif; ?>
                                            <a class="icon-action" href="/exercise-log/<?=$r->e((string) $log['id'])?>/edit" aria-label="Edit log entry" title="Edit log entry">
                                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                    <path d="M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z" />
                                                    <path d="M13.5 6.5l4 4" />
                                                </svg>
                                            </a>
                                            <form method="post" action="/exercise-log/<?=$r->e((string) $log['id'])?>/delete" onsubmit="return confirm('Delete this log entry?');">
                                                <?=$csrf->field()?>
                                                <button class="icon-action danger" type="submit" aria-label="Delete log entry" title="Delete log entry">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                        <path d="M4 7h16" />
                                                        <path d="M10 11v6" />
                                                        <path d="M14 11v6" />
                                                        <path d="M6 7l1 13h10l1-13" />
                                                        <path d="M9 7V4h6v3" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
