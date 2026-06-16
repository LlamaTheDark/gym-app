<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $categories */
/** @var int[] $pinnedCategoryIds */
$icons = [
    'edit' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z" /><path d="M13.5 6.5l4 4" /></svg>',
    'delete' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16" /><path d="M10 11v6" /><path d="M14 11v6" /><path d="M6 7l1 13h10l1-13" /><path d="M9 7V4h6v3" /></svg>',
    'pin' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 17v5" /><path d="M8 3h8l-1 6 4 4v2H5v-2l4-4-1-6Z" /></svg>',
    'unpin' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 17v5" /><path d="M8 3h8l-1 6 4 4v2H5v-2l4-4-1-6Z" /><path d="M4 4l16 16" /></svg>',
];
$pinnedCategoryIdSet = array_flip(array_map('intval', $pinnedCategoryIds));
$redirectTo = $_SERVER['REQUEST_URI'] ?? '/muscle-groups/categories';
?>
<section class="page-heading split-heading">
    <div>
        <p class="eyebrow">Muscle groups</p>
        <h1>Categories</h1>
        <p class="muted">Organize muscle groups into categories like Push, Pull, Legs, or Upper Body.</p>
    </div>
    <div class="heading-actions">
        <a class="button secondary" href="/muscle-groups">View progress</a>
        <a class="button" href="/muscle-groups/categories/create">Create category</a>
    </div>
</section>

<?php if ($categories === []): ?>
    <section class="empty-state card">
        <h2>No categories yet</h2>
        <p>Create categories to group related muscle groups together.</p>
        <a class="button" href="/muscle-groups/categories/create">Create category</a>
    </section>
<?php else: ?>
    <section class="grid category-grid">
        <?php foreach ($categories as $category): ?>
            <?php $isPinned = isset($pinnedCategoryIdSet[(int) $category['id']]); ?>
            <article class="card progress-card category-card">
                <div class="card-header-row">
                    <h2><?=$r->e((string) $category['name'])?></h2>
                    <div class="row-actions">
                        <form method="post" action="<?=$isPinned ? '/pins/delete' : '/pins'?>">
                            <?=$csrf->field()?>
                            <input type="hidden" name="type" value="muscle_group_category">
                            <input type="hidden" name="id" value="<?=$r->e((string) $category['id'])?>">
                            <input type="hidden" name="redirect_to" value="<?=$r->e($redirectTo)?>">
                            <button class="icon-action <?=$isPinned ? 'is-active' : ''?>" type="submit" aria-label="<?=$isPinned ? 'Unpin category' : 'Pin category'?>" title="<?=$isPinned ? 'Unpin category' : 'Pin category'?>"><?=$isPinned ? $icons['unpin'] : $icons['pin']?></button>
                        </form>
                        <a class="icon-action" href="/muscle-groups/categories/<?=$r->e((string) $category['id'])?>/edit" aria-label="Edit category" title="Edit category"><?=$icons['edit']?></a>
                        <form method="post" action="/muscle-groups/categories/<?=$r->e((string) $category['id'])?>/delete" data-confirm="Delete this category? Muscle groups will not be deleted.">
                            <?=$csrf->field()?>
                            <button class="icon-action danger" type="submit" aria-label="Delete category" title="Delete category"><?=$icons['delete']?></button>
                        </form>
                    </div>
                </div>

                <?php if ((int) $category['muscle_group_count'] > 0): ?>
                    <p><?=$r->e((string) $category['muscle_groups'])?></p>
                <?php else: ?>
                    <p class="muted">No muscle groups assigned yet.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
