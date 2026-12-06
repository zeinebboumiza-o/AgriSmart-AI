<?php
$f = $filters;
$hasFilter = $filtered;
$nx = $kpi['prochaine'];
$daysLeft = $nx ? max(0, (int) ceil((fm_ts($nx['date_debut']) - time()) / 86400)) : 0;
$noProfile = !$profile['parcelles'] && !$profile['exploitations'];
$public = false;
?>
<section class="fm-hero" aria-labelledby="fm-h1">
  <div class="fm-hero-grid">
    <div>
      <span class="fm-eyebrow"><svg class="ico"><use href="#i-cap"/></svg>Formations agricoles AgriSmart AI</span>
      <h1 id="fm-h1">Investissez dans votre savoir, développez votre exploitation.</h1>
      <p class="lead">Découvrez des formations pratiques pour améliorer vos cultures, maîtriser vos ressources et augmenter la performance de votre exploitation.</p>
      <a class="btn btn-hero btn-lg" href="#catalogue">Découvrir les formations <svg class="ico ico-go"><use href="#i-arrow"/></svg></a>
      <a class="btn btn-ghost-light btn-lg" href="<?= e(url('mes_formations')) ?>">Mes formations</a>
    </div>
    <div class="fm-hero-art">
      <?php if ($nx): ?>
        <a class="fm-next" href="<?= e(url('formation_show', ['id' => $nx['id']])) ?>" style="display:block;text-decoration:none">
          <small><svg class="ico sm"><use href="#i-calendar"/></svg>Votre prochaine formation</small>
          <b><?= e($nx['titre']) ?></b>
          <div class="when"><div class="days"><?= $daysLeft ?></div><span>jour<?= $daysLeft > 1 ? 's' : '' ?> avant<br>le <?= e(fm_date($nx['date_debut'])) ?></span></div>
          <small style="margin-top:10px"><svg class="ico sm"><use href="#i-pin"/></svg><?= e($nx['lieu']) ?></small>
        </a>
      <?php else: ?>
        <div class="fm-next empty"><small style="color:#bcd6b1"><svg class="ico sm"><use href="#i-calendar"/></svg>Votre prochaine formation</small><b>Aucune formation confirmée pour le moment</b><span style="font-size:13.5px">Choisissez une formation ci-dessous : votre place sera confirmée après validation.</span></div>
      <?php endif; ?>
    </div>
  </div>
  <div class="fm-hero-kpis">
    <div class="fm-hk"><b data-count="<?= (int) $kpi['disponibles'] ?>"><?= (int) $kpi['disponibles'] ?></b><span>formation<?= $kpi['disponibles'] > 1 ? 's' : '' ?> disponible<?= $kpi['disponibles'] > 1 ? 's' : '' ?></span></div>
    <div class="fm-hk"><b data-count="<?= (int) $kpi['inscriptions'] ?>"><?= (int) $kpi['inscriptions'] ?></b><span>de vos inscriptions (hors annulées)</span></div>
    <div class="fm-hk"><b data-count="<?= (int) $kpi['suivies'] ?>"><?= (int) $kpi['suivies'] ?></b><span>formation<?= $kpi['suivies'] > 1 ? 's' : '' ?> suivie<?= $kpi['suivies'] > 1 ? 's' : '' ?></span></div>
  </div>
</section>

<?php if (!$hasFilter && $page === 1): ?>
<section class="fm-sec" aria-labelledby="fm-reco-h">
  <div class="fm-sec-head"><div><h2 id="fm-reco-h">Formations recommandées pour votre exploitation</h2>
    <p>Sélection établie à partir de vos exploitations, de vos parcelles et de vos cultures en cours.</p></div></div>
  <?php if ($recos): ?>
    <div class="fm-recos">
      <?php foreach ($recos as $r): [, $el, $et] = fm_etat($r); ?>
        <article class="fm-reco">
          <div class="fm-reco-cover"><?= fm_cover($r) ?></div>
          <div class="fm-reco-body">
            <div><span class="badge badge-<?= e($et) ?>"><?= e($el) ?></span> <span class="muted small"><?= e(fm_date($r['date_debut'])) ?> · <?= e($r['lieu']) ?></span></div>
            <h3><a href="<?= e(url('formation_show', ['id' => $r['id']])) ?>"><?= e($r['titre']) ?></a></h3>
            <ul class="fm-why"><li class="fm-why-title">Pourquoi cette formation ?</li>
              <?php foreach ($r['reasons'] as $why): ?><li><svg class="ico"><use href="#i-leaf"/></svg><span><?= e($why) ?></span></li><?php endforeach; ?>
            </ul>
            <a class="btn btn-soft btn-sm" href="<?= e(url('formation_show', ['id' => $r['id']])) ?>">Voir la formation</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="fm-recos-note">Recommandations fondées sur des règles agronomiques simples appliquées à vos données (cultures, sol, irrigation, gouvernorat, observations). Ce n'est pas de l'intelligence artificielle.</p>
  <?php elseif ($noProfile): ?>
    <div class="fm-profile-tip"><svg class="ico"><use href="#i-farm"/></svg><div><b>Recevez des recommandations adaptées à vos terres.</b><br>Ajoutez votre exploitation<?= $hasParcelles ? ', vos parcelles et vos cultures' : '' ?> : nous mettrons en avant les formations utiles pour vos cultures, votre sol et votre irrigation.
      <?php if (route_exists('exploitation_create')): ?><a href="<?= e(url('exploitation_create')) ?>"><b>Ajouter mon exploitation</b></a><?php endif; ?></div></div>
  <?php else: ?>
    <div class="fm-profile-tip"><svg class="ico"><use href="#i-sprout"/></svg><div><b>Aucune recommandation forte pour l'instant.</b><br>Aucune des formations à venir ne correspond nettement à vos parcelles actuelles. Parcourez le catalogue ci-dessous : de nouvelles formations sont publiées régulièrement.</div></div>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="fm-sec" id="catalogue" aria-labelledby="fm-cat-h">
  <div class="fm-sec-head"><div><h2 id="fm-cat-h">Catalogue des formations</h2><p>Trouvez la formation qui répond à votre besoin : par thème, niveau, date ou disponibilité.</p></div>
    <span class="fm-count"><b><?= (int) $total ?></b> formation<?= $total > 1 ? 's' : '' ?><?= $hasFilter ? ' correspondante' . ($total > 1 ? 's' : '') : '' ?></span></div>

  <form class="card fm-filters" method="GET" action="<?= e(url('formations')) ?>" data-autofilter>
    <input type="hidden" name="action" value="formations">
    <div class="fm-f-wide"><label for="q">Recherche par mot-clé</label>
      <div class="fm-search"><svg class="ico"><use href="#i-search"/></svg><input type="search" id="q" name="q" maxlength="100" placeholder="Olivier, irrigation, maladies, sol…" value="<?= e($f['q']) ?>"></div></div>
    <div><label for="categorie">Domaine agricole</label>
      <select id="categorie" name="categorie"><option value="">Tous les domaines</option>
        <?php foreach (fm_categories() as $k => $c): ?><option value="<?= e($k) ?>" <?= $f['categorie'] === $k ? 'selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?></select></div>
    <div><label for="niveau">Niveau</label>
      <select id="niveau" name="niveau"><option value="">Tous les niveaux</option>
        <?php foreach (fm_levels() as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['niveau'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div><label for="dispo">Disponibilité</label>
      <select id="dispo" name="dispo"><option value="">Toutes</option>
        <?php foreach ($dispos as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['dispo'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div><label for="du">À partir du</label><input type="date" id="du" name="du" value="<?= e($f['du']) ?>"></div>
    <div><label for="au">Jusqu'au</label><input type="date" id="au" name="au" value="<?= e($f['au']) ?>"></div>
    <div><label for="tri">Trier par</label>
      <select id="tri" name="tri"><?php foreach ($sorts as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['tri'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="fm-f-actions">
      <span></span>
      <span><a class="btn btn-ghost btn-sm" href="<?= e(url('formations')) ?>#catalogue">Réinitialiser</a> <button class="btn btn-primary btn-sm" type="submit">Appliquer les filtres</button></span>
    </div>
  </form>

  <?php if (!$items): ?>
    <div class="card empty"><div class="empty-state"><span class="es-ico"><svg class="ico big"><use href="#i-search"/></svg></span>
      <b><?= $hasFilter ? 'Aucune formation ne correspond à votre recherche' : 'Aucune formation à venir pour le moment' ?></b>
      <span><?= $hasFilter ? 'Essayez d\'élargir les critères ou de retirer un filtre.' : 'De nouvelles formations seront bientôt publiées. Revenez nous voir !' ?></span>
      <?php if ($hasFilter): ?><a class="btn btn-soft btn-sm" href="<?= e(url('formations')) ?>#catalogue">Voir toutes les formations</a><?php endif; ?></div></div>
  <?php else: ?>
    <div class="fm-grid"><?php foreach ($items as $f2): $f = $f2; include __DIR__ . '/_card.php'; endforeach; $f = $filters; ?></div>
    <div class="table-foot" style="margin-top:26px;justify-content:center"><?php $action = 'formations'; include __DIR__ . '/../partials/pagination.php'; ?></div>
  <?php endif; ?>
</section>
