<section class="hero">
    <div class="shell hero-grid">
        <div class="hero-copy">
            <div class="eyebrow"><span class="eyebrow-dot"></span> Focus Group · Kinshasa</div>
            <h1>Sécurité, réseaux et énergie <em>pour votre bâtiment.</em></h1>
            <p>Des premiers plans jusqu’à la mise en service, nous vous accompagnons dans la conception et l’intégration de vos installations techniques.</p>
            <div class="hero-actions"><a class="button button-blue" href="<?= e(url('/site/projet')); ?>">Demander un accompagnement <span aria-hidden="true">↗</span></a><a class="text-link" href="<?= e(url('/site/realisations')); ?>">Voir nos réalisations <span aria-hidden="true">↗</span></a></div>
        </div>
        <div class="hero-art" aria-hidden="true"><div class="hero-art-grid"></div><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="orbit orbit-three"></div><div class="orbit-core"></div><div class="art-caption"><span>UNE VISION D’ENSEMBLE</span><strong>De l’idée<br>à la mise en service.</strong></div><span class="art-index">FG / 01</span></div>
    </div>
    <div class="shell hero-bottom"><span>DES ESPACES MIEUX PENSÉS</span><span>EXPLORER <span aria-hidden="true">↓</span></span></div>
</section>
<section class="section shell">
    <div class="section-heading"><div><div class="eyebrow"><span class="eyebrow-dot"></span> Nos expertises</div><h2>Quatre savoir-faire.<br><em>Une même vision.</em></h2></div><p>Des solutions complémentaires pour des lieux plus sûrs, mieux connectés et prêts pour demain.</p></div>
    <div class="expertise-grid">
        <?php foreach ($services as $key => $service): ?>
            <a class="expertise-card" href="<?= e(url('/site/services?domaine=' . $key)); ?>"><div class="card-top"><span><?= e($service['number']); ?> / EXPERTISE</span><span class="round-arrow" aria-hidden="true">↗</span></div><div><h3><?= e($service['title']); ?></h3><p><?= e($service['intro']); ?></p></div></a>
        <?php endforeach; ?>
    </div>
</section>
<section class="approach">
    <div class="shell approach-grid"><div><div class="eyebrow light"><span class="eyebrow-dot"></span> Notre approche</div><h2>Le bon moment<br>pour <em>anticiper.</em></h2></div><div><p class="approach-lead">Un bâtiment bien pensé commence avant la fermeture des murs.</p><p>Câblage, contrôle d’accès, alimentation de secours : nous vous aidons à intégrer les installations techniques dès les premières étapes de votre chantier.</p><a class="button button-light" href="<?= e(url('/site/projet')); ?>">Présenter mon projet <span aria-hidden="true">↗</span></a></div></div>
</section>
<section class="section shell">
    <div class="section-heading"><div><div class="eyebrow"><span class="eyebrow-dot"></span> Sur le terrain</div><h2>Des projets,<br><em>des solutions concrètes.</em></h2></div><p>Chaque lieu a ses contraintes. Notre approche commence par l’écoute de votre besoin.</p></div>
    <div class="feature-grid"><div class="feature-panel"><span class="panel-label">RÉALISATIONS / FOCUS GROUP</span><div><h3>Au service<br>de vos ambitions.</h3><p>Découvrez prochainement nos réalisations documentées.</p><a class="text-link" href="<?= e(url('/site/realisations')); ?>">Nos réalisations <span aria-hidden="true">↗</span></a></div><span class="panel-mark">↗</span></div><div class="feature-panel feature-panel-blue"><span class="panel-label">MATÉRIEL / SUR DEVIS</span><div><h3>Le matériel<br>qui vous correspond.</h3><p>Parlez-nous des équipements nécessaires à votre projet.</p><a class="text-link" href="<?= e(url('/site/produits')); ?>">Découvrir le catalogue <span aria-hidden="true">↗</span></a></div><span class="panel-mark">＋</span></div></div>
</section>
<section class="contact-band"><div class="shell contact-band-inner"><div><div class="eyebrow light"><span class="eyebrow-dot"></span> Parlons de votre projet</div><h2>La suite commence<br><em>par une conversation.</em></h2></div><a class="button button-light" href="<?= e(url('/site/contact')); ?>">Nous contacter <span aria-hidden="true">↗</span></a></div></section>
