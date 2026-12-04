<?php
$value = static fn (string $key): string => is_string($old[$key] ?? null) ? $old[$key] : '';
$selected = is_array($old['domains'] ?? null) ? $old['domains'] : [];
$preselected = is_string($_GET['domaine'] ?? null) ? $_GET['domaine'] : '';
if ($selected === [] && isset($domains[$preselected])) {
    $selected = [$preselected];
}
?>
<section class="page-intro shell"><div class="eyebrow"><span class="eyebrow-dot"></span> Votre projet</div><h1>Parlez-nous<br><em>de votre projet.</em></h1><p>Décrivez votre site et vos besoins. Notre équipe pourra ensuite vous contacter pour en discuter.</p></section>
<section class="section shell section-tight">
    <?php if ($success !== ''): ?>
        <div class="form-notice success" role="status"><strong>Votre demande a bien été reçue. Notre équipe vous contactera pour discuter de votre projet.</strong><p>Référence : <?= e($success); ?></p></div>
    <?php else: ?>
        <?php if ($errors !== ''): ?><div class="form-notice error" role="alert"><?= e($errors); ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('/site/projet')); ?>" enctype="multipart/form-data" class="project-form">
            <?= csrf_field(); ?>
            <input type="hidden" name="source" value="<?= e($value('source') ?: $preselected); ?>">
            <div class="honeypot" aria-hidden="true"><label>Site web<input name="website" tabindex="-1" autocomplete="off"></label></div>
            <fieldset><legend><span>01</span> Décrire le site</legend><div class="form-grid">
                <label>Type de site *<select name="site_type" required><option value="">Sélectionner</option><?php foreach ($types as $type): ?><option value="<?= e($type); ?>" <?= $value('site_type') === $type ? 'selected' : ''; ?>><?= e(ucfirst($type)); ?></option><?php endforeach; ?></select></label>
                <label>Avancement *<select name="progress" required><option value="">Sélectionner</option><?php foreach ($progressOptions as $progress): ?><option value="<?= e($progress); ?>" <?= $value('progress') === $progress ? 'selected' : ''; ?>><?= e(ucfirst($progress)); ?></option><?php endforeach; ?></select></label>
                <label>Ville *<input name="city" maxlength="120" value="<?= e($value('city')); ?>" required></label>
                <label>Commune *<input name="municipality" maxlength="120" value="<?= e($value('municipality')); ?>" required></label>
            </div></fieldset>
            <fieldset><legend><span>02</span> Exprimer le besoin</legend><p>Quels domaines concernent votre projet ? *</p><div class="checkbox-grid"><?php foreach ($domains as $key => $label): ?><label><input type="checkbox" name="domains[]" value="<?= e($key); ?>" <?= in_array($key, $selected, true) ? 'checked' : ''; ?>> <?= e($label); ?></label><?php endforeach; ?></div>
                <label>Décrivez votre besoin *<textarea name="description" rows="5" maxlength="10000" required><?= e($value('description')); ?></textarea></label>
                <label>Plan PDF ou photo (facultatif, 5 Mo maximum)<input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"></label>
            </fieldset>
            <fieldset><legend><span>03</span> Vos coordonnées</legend><div class="form-grid">
                <label>Nom et prénom *<input name="contact_name" maxlength="150" value="<?= e($value('contact_name')); ?>" autocomplete="name" required></label>
                <label>Entreprise (facultatif)<input name="company" maxlength="150" value="<?= e($value('company')); ?>" autocomplete="organization"></label>
                <label>Téléphone<input type="tel" name="phone" maxlength="50" value="<?= e($value('phone')); ?>" autocomplete="tel"></label>
                <label>Email<input type="email" name="email" maxlength="150" value="<?= e($value('email')); ?>" autocomplete="email"></label>
                <label>Moyen de contact préféré *<select name="preferred_contact" required><option value="">Sélectionner</option><option value="telephone" <?= $value('preferred_contact') === 'telephone' ? 'selected' : ''; ?>>Téléphone</option><option value="email" <?= $value('preferred_contact') === 'email' ? 'selected' : ''; ?>>Email</option></select></label>
            </div><p>Renseignez au moins le moyen de contact préféré choisi.</p></fieldset>
            <button type="submit" class="button button-blue">Envoyer ma demande <span aria-hidden="true">↗</span></button>
        </form>
    <?php endif; ?>
</section>
