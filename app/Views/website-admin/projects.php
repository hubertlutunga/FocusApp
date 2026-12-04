<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 pt-4 px-4"><h1 class="h4">Demandes de projet du site</h1><p class="text-muted">Suivi des demandes reçues depuis le site public.</p></div>
    <div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Référence</th><th>Contact</th><th>Ville</th><th>Statut</th><th>Date</th><th></th></tr></thead><tbody>
    <?php foreach ($projects as $project): ?><tr><td><?= e($project['reference']); ?></td><td><?= e($project['contact_name']); ?></td><td><?= e($project['city']); ?></td><td><?= e($statuses[$project['status']] ?? $project['status']); ?></td><td><?= e($project['created_at']); ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('/website-admin/project?id=' . $project['id'])); ?>">Voir</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php if ($projects === []): ?><p>Aucune demande pour le moment.</p><?php endif; ?></div>
</div>
