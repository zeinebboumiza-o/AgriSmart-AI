<section class="lp-hero">
  <div class="lp-wrap lp-hero-grid">
    <div>
      <span class="lp-badge"><svg class="ico"><use href="#i-cap"/></svg>Formations agricoles</span>
      <h1>Se former, <em class="g">pour mieux cultiver.</em></h1>
      <p class="lp-lead">Découvrez des formations pratiques sur l'irrigation, les maladies des cultures, les sols, l'oliveraie ou le maraîchage, inscrivez-vous en ligne et suivez vos demandes. Les formations proposées dépendent de vos parcelles et de vos cultures.</p>
      <div class="lp-cta">
        <a class="lp-btn lp-btn-dark" href="<?= e(url('login')) ?>">Se connecter <svg class="ico"><use href="#i-arrow"/></svg></a>
        <?php if (!empty($formations)): ?><a class="lp-btn lp-btn-light" href="#formations">Voir les prochaines formations</a><?php endif; ?>
      </div>
      <div class="lp-checks">
        <span><svg class="ico"><use href="#i-check"/></svg>Catalogue avec recherche et filtres</span>
        <span><svg class="ico"><use href="#i-check"/></svg>Inscription en ligne et suivi des demandes</span>
        <span><svg class="ico"><use href="#i-check"/></svg>Confirmation par e-mail et SMS</span>
      </div>
    </div>
    <div class="lp-art" data-tilt>
      <?php require __DIR__ . '/../partials/farm-iso.php'; ?>
    </div>
  </div>
</section>

<?php if (!empty($formations)): ?>
<section class="lp-section fm-home" id="formations">
  <div class="lp-wrap">
    <span class="lp-kicker reveal">Formations agricoles</span>
    <h2 class="lp-h2 reveal">Apprenez de nouvelles pratiques, directement utiles à votre exploitation.</h2>
    <p class="lp-lead reveal" style="max-width:62ch">Irrigation, maladies, sols, oliviers, maraîchage : des formations concrètes, animées par des spécialistes, adaptées à la réalité des agriculteurs tunisiens.</p>
    <div class="fm-home-grid">
      <?php $public = true; foreach ($formations as $f) { include __DIR__ . '/../formations/_card.php'; } ?>
    </div>
    <div class="fm-home-cta reveal">
      <div><b>Connectez-vous à votre espace agriculteur</b>Découvrez les formations recommandées pour vos parcelles et inscrivez-vous en quelques clics.</div>
      <a class="lp-btn lp-btn-dark" href="<?= e(url(route_exists('register') ? 'register' : 'login')) ?>"><?= route_exists('register') ? 'Créer mon compte' : 'Se connecter' ?> <svg class="ico"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</section>
<?php endif; ?>
