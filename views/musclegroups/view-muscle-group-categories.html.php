<?php
/** @var \App\Shared\View\Renderer $r */
/** @var \App\Shared\Http\Csrf $csrf */
/** @var array<int, array<string, mixed>> $categories */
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
                    <a class="text-link" href="/muscle-groups/categories/<?=$r->e((string) $category['id'])?>/edit">Edit</a>
                </div>

                <?php if ((int) $category['muscle_group_count'] > 0): ?>
                    <p><?=$r->e((string) $category['muscle_groups'])?></p>
                <?php else: ?>
                    <p class="muted">No muscle groups assigned yet.</p>
                <?php endif; ?>

                <div class="action-row compact category-actions">
                    <form method="post" action="/muscle-groups/categories/<?=$r->e((string) $category['id'])?>/delete" onsubmit="return confirm('Delete this category? Muscle groups will not be deleted.');">
                        <?=$csrf->field()?>
                        <button class="button danger small-button" type="submit">Delete</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
