<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $muscleGroups */
/** @var array<string, mixed> $old */
/** @var string[] $errors */
$formAction = $formAction ?? '/exercises';
$heading = $heading ?? 'Create exercise';
$intro = $intro ?? 'Each exercise must be linked to at least one muscle group so weekly set progress can be calculated.';
$submitLabel = $submitLabel ?? 'Create exercise';
$cancelUrl = $cancelUrl ?? '/exercises';
$oldGroups = $old['muscle_group_ids'] ?? [];
$oldCredits = $old['set_credits'] ?? [];
if (!is_array($oldGroups)) {
    $oldGroups = [];
}
if (!is_array($oldCredits)) {
    $oldCredits = [];
}
$oldGroups = array_map('strval', $oldGroups);
$presetCredits = ['1' => '1', '0.75' => '3/4', '0.5' => '1/2', '0.25' => '1/4'];
$normalizeCredit = static function (mixed $value): string {
    $value = trim((string) $value);
    if ($value === '') {
        return '1';
    }

    $number = round((float) $value, 2);
    return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
};
?>
<section class="page-heading">
    <p class="eyebrow">Exercises</p>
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
        <span>Exercise name</span>
        <input type="text" name="name" value="<?=$r->e((string) ($old['name'] ?? ''))?>" required autocomplete="off" placeholder="Bench press">
    </label>

    <fieldset>
        <legend>Muscle groups worked</legend>
        <p class="muted small">Use set credit to count a logged set partially for secondary muscle groups.</p>

        <?php if ($muscleGroups === []): ?>
            <p class="muted">Create a muscle group before creating exercises.</p>
            <a class="button secondary" href="/muscle-groups/create">Create muscle group</a>
        <?php else: ?>
            <div class="muscle-credit-list">
                <?php foreach ($muscleGroups as $group): ?>
                    <?php
                        $id = (string) $group['id'];
                        $selected = in_array($id, $oldGroups, true);
                        $credit = $normalizeCredit($oldCredits[$id] ?? $oldCredits[(int) $id] ?? '1');
                        $isPreset = array_key_exists($credit, $presetCredits);
                    ?>
                    <div class="muscle-credit-row<?=$selected ? ' is-selected' : ''?>" data-set-credit-row>
                        <label class="checkbox-card muscle-credit-check">
                            <input type="checkbox" name="muscle_group_ids[]" value="<?=$r->e($id)?>" data-set-credit-checkbox <?=$selected ? 'checked' : ''?>>
                            <span><?=$r->e((string) $group['name'])?></span>
                        </label>

                        <div class="credit-controls" data-set-credit-options>
                            <span class="small">Set credit</span>
                            <input type="hidden" name="set_credits[<?=$r->e($id)?>]" value="<?=$r->e($credit)?>" data-set-credit-input>

                            <div class="segmented-control" aria-label="Set credit for <?=$r->e((string) $group['name'])?>">
                                <?php foreach ($presetCredits as $value => $label): ?>
                                    <button class="segment-button<?=$credit === $value ? ' is-active' : ''?>" type="button" data-set-credit-option="<?=$r->e($value)?>" aria-pressed="<?=$credit === $value ? 'true' : 'false'?>">
                                        <?=$r->e($label)?>
                                    </button>
                                <?php endforeach; ?>
                                <button class="segment-button<?=!$isPreset ? ' is-active' : ''?>" type="button" data-set-credit-custom-toggle aria-pressed="<?=!$isPreset ? 'true' : 'false'?>">Custom</button>
                            </div>

                            <label class="custom-credit<?=!$isPreset ? '' : ' is-hidden'?>" data-set-credit-custom-wrap>
                                <span>Custom credit</span>
                                <input type="number" min="0.01" max="1" step="0.01" inputmode="decimal" value="<?=$r->e($credit)?>" data-set-credit-custom>
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </fieldset>

    <div class="form-actions">
        <button class="button" type="submit"><?=$r->e($submitLabel)?></button>
        <a class="button ghost" href="<?=$r->e($cancelUrl)?>">Cancel</a>
    </div>
</form>
