<?php
/** @var \App\Shared\View\Renderer $r */
/** @var array<int, array<string, mixed>> $exercises */
/** @var array<int, array{id: ?int, name: string, exercises: array<int, array<string, mixed>>, is_uncategorized: bool}> $groupedExercises */
/** @var string $groupMode */
/** @var array<int, array<string, mixed>> $muscleGroups */
/** @var array<int, array<string, mixed>> $categories */
/** @var ?int $selectedMuscleGroupId */
/** @var ?int $selectedCategoryId */
/** @var ?array<string, mixed> $selectedMuscleGroup */
/** @var ?array<string, mixed> $selectedCategory */
$groupOptions = ['none' => 'None', 'muscle_group' => 'Muscle group', 'category' => 'Muscle group category'];
$icons = [
    'edit' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z" /><path d="M13.5 6.5l4 4" /></svg>',
];
$isGrouped = $groupMode !== 'none';
$hasFilters = $selectedMuscleGroupId !== null || $selectedCategoryId !== null || $groupMode !== 'none';
$renderRows = static function (array $rows) use ($r, $icons): void {
    foreach ($rows as $exercise):
        $muscleGroups = (string) ($exercise['muscle_groups'] ?? '');
        $categories = (string) ($exercise['categories'] ?? '');
?>
        <tr>
            <td data-label="Exercise"><strong><?=$r->e((string) $exercise['name'])?></strong></td>
            <td data-label="Muscle groups"><?=$muscleGroups !== '' ? $r->e($muscleGroups) : '<span class="muted">None</span>'?></td>
            <td data-label="Categories"><?=$categories !== '' ? $r->e($categories) : '<span class="muted">Uncategorized</span>'?></td>
            <td data-label="Actions">
                <div class="row-actions">
                    <a class="icon-action" href="/exercises/<?=$r->e((string) $exercise['id'])?>/edit" aria-label="Edit exercise" title="Edit exercise"><?=$icons['edit']?></a>
                </div>
            </td>
        </tr>
<?php
    endforeach;
};
?>
<section class="page-heading split-heading">
    <div>
        <p class="eyebrow">Exercises</p>
        <h1>Exercise library</h1>
        <p class="muted">Exercises are connected to muscle groups through <code>groups_worked</code>. Partial set credits appear as multipliers.</p>
    </div>
    <div class="action-row compact">
        <a class="button" href="/exercises/create">Create</a>
        <a class="button secondary" href="/exercises/log">Log</a>
    </div>
</section>

<form class="filter-bar card exercise-display-controls" method="get" action="/exercises">
    <label>
        <span>Group</span>
        <select name="group">
            <?php foreach ($groupOptions as $value => $label): ?>
                <option value="<?=$r->e($value)?>" <?=$groupMode === $value ? 'selected' : ''?>><?=$r->e($label)?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        <span>Muscle group</span>
        <select name="muscle_group">
            <option value="">Any muscle group</option>
            <?php foreach ($muscleGroups as $muscleGroup): ?>
                <?php $id = (int) $muscleGroup['id']; ?>
                <option value="<?=$r->e((string) $id)?>" <?=$selectedMuscleGroupId === $id ? 'selected' : ''?>><?=$r->e((string) $muscleGroup['name'])?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        <span>Category</span>
        <select name="category">
            <option value="">Any category</option>
            <?php foreach ($categories as $category): ?>
                <?php $id = (int) $category['id']; ?>
                <option value="<?=$r->e((string) $id)?>" <?=$selectedCategoryId === $id ? 'selected' : ''?>><?=$r->e((string) $category['name'])?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <div class="filter-actions">
        <button class="button secondary" type="submit">Apply</button>
        <?php if ($hasFilters): ?>
            <a class="button ghost" href="/exercises">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($selectedMuscleGroup !== null || $selectedCategory !== null): ?>
    <section class="card selected-filter-callout">
        <p class="muted">Showing exercises matching</p>
        <div class="category-tags">
            <?php if ($selectedMuscleGroup !== null): ?>
                <span class="tag">Muscle group: <?=$r->e((string) $selectedMuscleGroup['name'])?></span>
            <?php endif; ?>
            <?php if ($selectedCategory !== null): ?>
                <span class="tag">Category: <?=$r->e((string) $selectedCategory['name'])?></span>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($exercises === []): ?>
    <section class="empty-state card">
        <?php if ($hasFilters): ?>
            <h2>No matching exercises</h2>
            <p>Try clearing the grouping or filters.</p>
            <a class="button secondary" href="/exercises">Clear filters</a>
        <?php else: ?>
            <h2>No exercises yet</h2>
            <p>Create your first exercise and link it to the muscle groups it works.</p>
            <a class="button" href="/exercises/create">Create exercise</a>
        <?php endif; ?>
    </section>
<?php elseif ($isGrouped): ?>
    <div class="exercise-group-list">
        <?php foreach ($groupedExercises as $section): ?>
            <section class="category-section exercise-group-section <?=$section['is_uncategorized'] ? 'is-uncategorized' : ''?>">
                <div class="category-section-heading">
                    <h2><?=$r->e((string) $section['name'])?></h2>
                    <p class="muted"><?=count($section['exercises'])?> <?=count($section['exercises']) === 1 ? 'exercise' : 'exercises'?></p>
                </div>
                <div class="card list-card">
                    <div class="responsive-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Exercise</th>
                                    <th>Muscle groups</th>
                                    <th>Categories</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $renderRows($section['exercises']); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="card list-card">
        <div class="responsive-table">
            <table>
                <thead>
                    <tr>
                        <th>Exercise</th>
                        <th>Muscle groups</th>
                        <th>Categories</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $renderRows($exercises); ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
