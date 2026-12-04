<?php $selectedDomains = json_decode($project['domains'], true, 512, JSON_THROW_ON_ERROR); ?>
<div class="card border-0 shadow-sm"><div class="card-body p-4">
    <a href="<?= e(url('/website-admin/projects')); ?>">← Retour aux demandes</a><h1 class="h4 mt-3"><?= e($project['reference']); ?></h1>
    <p><strong>Site :</strong> <?= e($project['site_type']); ?> — <?= e($project['city']); ?>, <?= e($project['municipality']); ?></p>
    <p><strong>Avancement :</strong> <?= e($project['progress']); ?></p>
    <p><strong>Domaines :</strong> <?= e(implode(', ', array_map(static fn ($key) => $domains[$key] ?? $key, $selectedDomains))); ?></p>
    <p><strong>Besoin :</strong><br><?= nl2br(e($project['description'])); ?></p>
    <p><strong>Contact :</strong> <?= e($project['contact_name']); ?> <?= e($project['company']); ?><br><?= e($project['phone']); ?> <?= e($project['email']); ?><br>Préférence : <?= e($project['preferred_contact']); ?></p>
    <?php if ($project['attachment_path']): ?><p><a href="<?= e(url('/website-admin/project/file?id=' . $project['id'])); ?>">Télécharger la pièce jointe</a></p><?php endif; ?>
    <form method="post" action="<?= e(url('/website-admin/project/status')); ?>" class="d-flex gap-2 flex-wrap align-items-end"><?= csrf_field(); ?><input type="hidden" name="id" value="<?= e((string) $project['id']); ?>"><label>Statut<select name="status" class="form-select"><?php foreach ($statuses as $key => $label): ?><option value="<?= e($key); ?>" <?= $project['status'] === $key ? 'selected' : ''; ?>><?= e($label); ?></option><?php endforeach; ?></select></label><button class="btn btn-primary" type="submit">Enregistrer</button></form>
    <h2 class="h5 mt-4">Historique</h2><?php if ($history === []): ?><p>Aucune modification de statut.</p><?php else: ?><ul><?php foreach ($history as $item): ?><li><?= e($item['created_at']); ?> — <?= e($statuses[$item['status']] ?? $item['status']); ?> — <?= e($item['full_name']); ?></li><?php endforeach; ?></ul><?php endif; ?>
</div></div>
