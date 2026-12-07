<?php
$employee = $employee ?? null;
$value = static fn (string $key, string $default = ''): string => e((string) ($employee[$key] ?? $default));
?>
<div class="page-hero"><div><h1 class="h3"><?= $employee ? 'Modifier l’agent' : 'Nouvel agent' ?></h1><p class="text-muted">Fiche et contrat — accès réservé aux administrateurs.</p></div><a class="btn btn-outline-secondary" href="<?= e(url('/hr')) ?>">Retour</a></div>
<div class="card border-0 shadow-sm"><div class="card-body">
<form method="post" action="<?= e(url('/hr/employee')) ?>" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $value('id', '0') ?>">
    <div class="col-md-4"><label class="form-label">Matricule *</label><input class="form-control" name="employee_number" maxlength="50" value="<?= $value('employee_number') ?>" required></div>
    <div class="col-md-8"><label class="form-label">Nom complet *</label><input class="form-control" name="full_name" maxlength="150" value="<?= $value('full_name') ?>" required></div>
    <div class="col-md-6"><label class="form-label">Téléphone</label><input class="form-control" name="phone" maxlength="50" value="<?= $value('phone') ?>"></div>
    <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" maxlength="150" value="<?= $value('email') ?>"></div>
    <div class="col-md-6"><label class="form-label">Fonction *</label><input class="form-control" name="job_title" maxlength="150" value="<?= $value('job_title') ?>" required></div>
    <div class="col-md-6"><label class="form-label">Type de contrat *</label><input class="form-control" name="contract_type" maxlength="100" value="<?= $value('contract_type') ?>" placeholder="CDI, CDD..." required></div>
    <div class="col-md-4"><label class="form-label">Début du contrat *</label><input type="date" class="form-control" name="start_date" value="<?= $value('start_date') ?>" required></div>
    <div class="col-md-4"><label class="form-label">Fin du contrat</label><input type="date" class="form-control" name="end_date" value="<?= $value('end_date') ?>"></div>
    <div class="col-md-4"><label class="form-label">Salaire de base mensuel (USD) *</label><input class="form-control" name="base_salary" inputmode="decimal" value="<?= $value('base_salary', '0.00') ?>" required></div>
    <div class="col-12"><label><input type="checkbox" name="is_active" value="1" <?= !$employee || (int) $employee['is_active'] === 1 ? 'checked' : '' ?>> Agent actif</label></div>
    <div class="col-12"><button class="btn btn-primary">Enregistrer</button></div>
</form></div></div>
