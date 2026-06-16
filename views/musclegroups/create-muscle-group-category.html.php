<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $muscleGroups */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
$formAction = $formAction ?? '/muscle-groups/categories';
$heading = $heading ?? 'Create category';
$intro = $intro ?? 'Choose the muscle groups that belong in this category. A muscle group can belong to more than one category.';
$submitLabel = $submitLabel ?? 'Create category';
$cancelUrl = $cancelUrl ?? '/muscle-groups/categories';
$oldGroups = $old['muscle_group_ids'] ?? [];
if (!is_array($oldGroups)) {
    $oldGroups = [];
}
$oldGroups = array_map('strval', $oldGroups);
?>
<section class="page-heading">
    <p class="eyebrow">Muscle groups</p>
    <h1><?=$r->e($heading)?></h1>
    <p class="muted"><?=$r->e($intro)?></p>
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

<form class="card form-card" method="post" action="<?=$r->e($formAction)?>">
    <?=$csrf->field()?>

    <label>
        <span>Category name</span>
        <input type="text" name="name" value="<?=$r->e((string) ($old['name'] ?? ''))?>" required autocomplete="off" placeholder="Push">
    </label>

    <fieldset>
        <legend>Muscle groups in this category</legend>

        <?php if ($muscleGroups === []): ?>
            <p class="muted">Create muscle groups before assigning them to categories.</p>
            <a class="button secondary" href="/muscle-groups/create">Create muscle group</a>
        <?php else: ?>
            <div class="checkbox-grid">
                <?php foreach ($muscleGroups as $group): ?>
                    <?php
                        $id = (string) $group['id'];
                        $selected = in_array($id, $oldGroups, true);
                    ?>
                    <label class="checkbox-card">
                        <input type="checkbox" name="muscle_group_ids[]" value="<?=$r->e($id)?>" <?=$selected ? 'checked' : ''?>>
                        <span><?=$r->e((string) $group['name'])?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </fieldset>

    <div class="form-actions">
        <button class="button" type="submit"><?=$r->e($submitLabel)?></button>
        <a class="button ghost" href="<?=$r->e($cancelUrl)?>">Cancel</a>
    </div>
</form>
