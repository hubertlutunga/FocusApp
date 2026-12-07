<div class="page-hero"><div><h1 class="h3">Préparer un bulletin</h1><p class="text-muted">Paie mensuelle en USD. Primes et retenues sont saisies manuellement.</p></div><a href="<?= e(url('/hr')) ?>" class="btn btn-outline-secondary">Retour</a></div>
<div class="card border-0 shadow-sm"><div class="card-body">
<form method="post" action="<?= e(url('/hr/payroll/create')) ?>" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-md-8"><label class="form-label">Agent actif *</label><select class="form-select" name="employee_id" required><option value="">Choisir</option><?php foreach ($employees as $employee): ?><?php if ((int) $employee['is_active'] === 1): ?><option value="<?= e((string) $employee['id']) ?>"><?= e($employee['employee_number'] . ' — ' . $employee['full_name'] . ' (' . $employee['base_salary'] . ' USD)') ?></option><?php endif; ?><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Mois *</label><input class="form-control" type="month" name="period" value="<?= e(date('Y-m')) ?>" required></div>
    <?php foreach (['bonus' => 'Primes', 'deduction' => 'Retenues'] as $kind => $label): ?>
    <div class="col-md-6"><h2 class="h5 mt-3"><?= e($label) ?></h2><p class="small text-muted">Laisser vide les lignes inutilisées.</p>
        <?php for ($i = 0; $i < 5; $i++): ?>
        <div class="row g-2 mb-2"><div class="col-8"><input class="form-control" name="<?= e($kind) ?>_label[]" maxlength="150" placeholder="Libellé"></div><div class="col-4"><input class="form-control" name="<?= e($kind) ?>_amount[]" inputmode="decimal" placeholder="USD"></div></div>
        <?php endfor; ?>
    </div>
    <?php endforeach; ?>
    <div class="col-12"><div class="alert alert-warning">Aucun impôt ni aucune cotisation ne sont calculés automatiquement. Vérifiez les montants avant validation.</div><button class="btn btn-primary">Créer le brouillon</button></div>
</form></div></div>
