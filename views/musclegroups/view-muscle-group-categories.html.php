<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $categories */
$icons = [
    'edit' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 20h4l11-11a2.8 2.8 0 0 0-4-4L4 16v4Z" /><path d="M13.5 6.5l4 4" /></svg>',
    'delete' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7h16" /><path d="M10 11v6" /><path d="M14 11v6" /><path d="M6 7l1 13h10l1-13" /><path d="M9 7V4h6v3" /></svg>',
];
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
            <article class="card progress-card category-card">
                <div class="card-header-row">
                    <h2><?=$r->e((string) $category['name'])?></h2>
                    <div class="row-actions">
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
