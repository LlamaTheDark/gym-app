<?php
/** @var \App\Shared\View\Renderer $r */
/** @var array<int, array<string, mixed>> $exercises */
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

<?php if ($exercises === []): ?>
    <section class="empty-state card">
        <h2>No exercises yet</h2>
        <p>Create your first exercise and link it to the muscle groups it works.</p>
        <a class="button" href="/exercises/create">Create exercise</a>
    </section>
<?php else: ?>
    <section class="card list-card">
        <div class="responsive-table">
            <table>
                <thead>
                    <tr>
                        <th>Exercise</th>
                        <th>Muscle groups</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($exercises as $exercise): ?>
                        <tr>
                            <td data-label="Exercise"><strong><?=$r->e((string) $exercise['name'])?></strong></td>
                            <td data-label="Muscle groups"><?=$exercise['muscle_groups'] !== '' ? $r->e((string) $exercise['muscle_groups']) : '<span class="muted">None</span>'?></td>
                            <td data-label="Actions"><a class="text-link" href="/exercises/<?=$r->e((string) $exercise['id'])?>/edit">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
