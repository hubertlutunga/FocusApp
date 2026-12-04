<?php
$publicRoot = defined('FOCUS_PUBLIC_ENTRY');
$websiteHome = $publicRoot ? '/' : url('/site');
$websiteAsset = static function (string $path) use ($publicRoot): string {
    return $publicRoot ? '/app/' . ltrim($path, '/') : project_asset($path);
};
$websiteAssetVersion = static function (string $path) use ($websiteAsset): string {
    $file = base_path($path);
    return $websiteAsset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
};
$siteNav = [
    '/site/services' => 'Nos services',
    '/site/realisations' => 'Nos réalisations',
    '/site/produits' => 'Nos produits',
    '/site/a-propos' => 'À propos',
    '/site/contact' => 'Contact',
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle); ?> | Focus Group</title>
    <meta name="description" content="Focus Group accompagne vos projets de sécurité électronique, réseaux et énergie à Kinshasa.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle); ?> | Focus Group">
    <meta property="og:description" content="Sécurité, réseaux et énergie pour votre bâtiment.">
    <meta property="og:image" content="https://focusgroup.cd/app/images/logo_focusprojet_bleu.png">
    <link rel="icon" href="<?= e($websiteAsset('images/logo_focusprojet_1.png')); ?>" type="image/png">
    <link rel="stylesheet" href="<?= e($websiteAssetVersion('public/assets/css/website.css')); ?>">
    <script defer src="<?= e($websiteAssetVersion('public/assets/js/website.js')); ?>"></script>
</head>
<body>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="<?= e($websiteHome); ?>" aria-label="Focus Group — accueil">
            <img src="<?= e($websiteAsset('images/logo_focusprojet_bleu.png')); ?>" alt="Focus Group" width="1013" height="421">
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-menu"><span></span><span></span><span class="sr-only">Ouvrir le menu</span></button>
        <nav class="site-nav" id="site-menu" aria-label="Navigation principale">
            <a href="<?= e($websiteHome); ?>">Accueil</a>
            <?php foreach ($siteNav as $href => $label): ?>
                <a href="<?= e(url($href)); ?>"><?= e($label); ?></a>
            <?php endforeach; ?>
            <a class="button button-dark mobile-action" href="<?= e(url('/site/projet')); ?>">Demander un accompagnement <span aria-hidden="true">↗</span></a>
        </nav>
        <a class="button button-dark header-action" href="<?= e(url('/site/projet')); ?>">Demander un accompagnement <span aria-hidden="true">↗</span></a>
    </div>
</header>
<main id="contenu"><?= $content; ?></main>
<footer class="site-footer">
    <div class="shell">
        <div class="footer-top">
            <div class="footer-brand">
                <img src="<?= e($websiteAsset('images/logo_focusprojet_Blanc.png')); ?>" alt="Focus Group" width="1013" height="421">
                <p>Les bonnes connexions<br>pour aller plus loin.</p>
            </div>
            <div><h2>Explorer</h2><a href="<?= e($websiteHome); ?>">Accueil</a><?php foreach ($siteNav as $href => $label): ?><a href="<?= e(url($href)); ?>"><?= e($label); ?></a><?php endforeach; ?></div>
            <div><h2>Nous contacter</h2><a href="tel:+243810644641">081 064 46 41</a><a href="mailto:support@focusgroup.cd">support@focusgroup.cd</a><p>Avenue Mutombo Katshi n°5<br>Réf. Kavali Center<br>Kinshasa, RDC</p></div>
        </div>
        <div class="footer-bottom"><span>© <?= e(date('Y')); ?> Focus Group</span><span>Kinshasa, République démocratique du Congo</span></div>
    </div>
</footer>
</body>
</html>
