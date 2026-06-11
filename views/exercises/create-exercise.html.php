<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $muscleGroups */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
$oldGroups = $old['muscle_group_ids'] ?? [];
if (!is_array($oldGroups)) {
    $oldGroups = [];
}
?>
<section class="page-heading">
    <p class="eyebrow">Exercises</p>
    <h1>Create exercise</h1>
    <p class="muted">Each exercise must be linked to at least one muscle group so weekly set progress can be calculated.</p>
</section>

<?php if ($errors !== []): ?>
    <div class="error-list" role="alert">
        <strong>Fix these first:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?=$r->e($error)?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="card form-card" method="post" action="/exercises">
    <?=$csrf->field()?>

    <label>
        <span>Exercise name</span>
        <input type="text" name="name" value="<?=$r->e((string) ($old['name'] ?? ''))?>" required autocomplete="off" placeholder="Bench press">
    </label>

    <fieldset>
        <legend>Muscle groups worked</legend>
        <?php if ($muscleGroups === []): ?>
            <p class="muted">Create a muscle group before creating exercises.</p>
            <a class="button secondary" href="/muscle-groups/create">Create muscle group</a>
        <?php else: ?>
            <div class="checkbox-grid">
                <?php foreach ($muscleGroups as $group): ?>
                    <?php $id = (string) $group['id']; ?>
                    <label class="checkbox-card">
                        <input type="checkbox" name="muscle_group_ids[]" value="<?=$r->e($id)?>" <?=in_array($id, array_map('strval', $oldGroups), true) ? 'checked' : ''?>>
                        <span><?=$r->e((string) $group['name'])?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </fieldset>

    <div class="form-actions">
        <button class="button" type="submit">Create exercise</button>
        <a class="button ghost" href="/exercises">Cancel</a>
    </div>
</form>
