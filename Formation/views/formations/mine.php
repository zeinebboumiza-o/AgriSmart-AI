<?php
$labels = ['a_venir' => 'À venir', 'en_attente' => 'En attente', 'terminee' => 'Terminées', 'refusee' => 'Refusées', 'annulee' => 'Annulées'];
$next = $groups['a_venir'][0] ?? null;
$daysLeft = $next ? max(0, (int) ceil((fm_ts($next['date_debut']) - time()) / 86400)) : 0;
$show = $filtre !== '' ? [$filtre => $groups[$filtre]] : $groups;
$titles = ['a_venir' => 'Mes prochaines formations', 'en_attente' => 'Demandes en attente de validation', 'terminee' => 'Formations terminées', 'refusee' => 'Demandes refusées', 'annulee' => 'Inscriptions annulées'];
?>
<?php if ($total === 0): ?>
  <div class="card empty"><div class="empty-state"><span class="es-ico"><svg class="ico big"><use href="#i-cap"/></svg></span>
    <b>Vous n'êtes inscrit(e) à aucune formation</b><span>Parcourez le catalogue : des formations pratiques vous attendent.</span>
    <a class="btn btn-primary" href="<?= e(url('formations')) ?>">Découvrir les formations</a></div></div>
<?php return; endif; ?>

<?php if ($next && $filtre === ''): ?>
<div class="fm-spot">
  <div class="fm-cover"><?= fm_cover($next) ?></div>
  <div class="fm-spot-body">
    <span class="fm-eyebrow"><svg class="ico"><use href="#i-check-circle"/></svg>Inscription confirmée</span>
    <h3><?= e($next['titre']) ?></h3>
    <div class="fm-countdown"><b><?= $daysLeft ?></b><span>jour<?= $daysLeft > 1 ? 's' : '' ?> avant le début</span></div>
    <ul class="fm-meta">
      <li><svg class="ico"><use href="#i-calendar"/></svg><?= e(fm_range($next['date_debut'], $next['date_fin'])) ?></li>
      <li><svg class="ico"><use href="#i-pin"/></svg><?= e($next['lieu']) ?></li>
      <li><svg class="ico"><use href="#i-clock"/></svg><?= e(fm_duree($next)) ?></li>
    </ul>
    <div style="margin-top:18px"><a class="btn btn-hero" href="<?= e(url('formation_show', ['id' => $next['id']])) ?>">Voir les informations pratiques</a></div>
  </div>
</div>
<?php endif; ?>

<nav class="fm-tabs" aria-label="Filtrer mes inscriptions">
  <a class="<?= $filtre === '' ? 'on' : '' ?>" href="<?= e(url('mes_formations')) ?>">Toutes <b><?= (int) $total ?></b></a>
  <?php foreach ($labels as $k => $l): if (!$groups[$k]) { continue; } ?>
    <a class="<?= $filtre === $k ? 'on' : '' ?>" href="<?= e(url('mes_formations', ['statut' => $k])) ?>"><?= e($l) ?> <b><?= count($groups[$k]) ?></b></a>
  <?php endforeach; ?>
</nav>

<?php foreach ($show as $key => $rows): if (!$rows) { continue; } ?>
<section class="fm-sec">
  <div class="fm-sec-head"><h2><?= e($titles[$key]) ?></h2></div>
  <div class="fm-list">
  <?php foreach ($rows as $r):
      $st = $r['insc_statut']; $can = fm_can_cancel(['statut' => $st], $r); ?>
    <article class="fm-row s-<?= e($st) ?>">
      <div class="fm-cover"><?= fm_cover($r) ?></div>
      <div>
        <span class="badge badge-<?= e(fm_insc_badge($st)) ?>"><?= $key === 'terminee' ? 'Terminée' : e(fm_insc_label($st)) ?></span>
        <h3><a href="<?= e(url('formation_show', ['id' => $r['id']])) ?>"><?= e($r['titre']) ?></a></h3>
        <ul class="fm-meta">
          <li><svg class="ico"><use href="#i-calendar"/></svg><?= e(fm_range($r['date_debut'], $r['date_fin'])) ?></li>
          <li><svg class="ico"><use href="#i-pin"/></svg><?= e($r['lieu']) ?></li>
          <?php if ($r['expl_nom']): ?><li><svg class="ico"><use href="#i-farm"/></svg><?= e($r['expl_nom']) ?><?= $r['parc_nom'] ? ' · ' . e($r['parc_nom']) : '' ?></li><?php endif; ?>
        </ul>
        <?php if ($st === 'confirmee' && $key === 'a_venir'): ?>
          <div class="fm-practical"><b>Informations pratiques :</b> arrivez 15 minutes avant le début.<?= $r['conditions'] ? ' ' . e($r['conditions']) : '' ?><?= $can ? ' Annulation possible jusqu\'au ' . e(fm_cancel_deadline($r)) . '.' : '' ?></div>
        <?php elseif ($st === 'en_attente'): ?>
          <div class="fm-practical warn">Demande envoyée le <?= e(fm_date($r['insc_date'])) ?> : vous serez informé(e) de la décision par SMS et e-mail.</div>
        <?php elseif ($st === 'refusee'): ?>
          <div class="fm-practical danger">Cette demande n'a pas été retenue.<?= $r['motif_refus'] ? ' Motif : ' . e($r['motif_refus']) : '' ?></div>
        <?php endif; ?>
      </div>
      <div class="fm-row-side">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('formation_show', ['id' => $r['id']])) ?>">Détails</a>
        <?php if ($can): ?>
          <form method="POST" action="<?= e(url('formation_cancel')) ?>" data-confirm="Annuler votre inscription à « <?= e($r['titre']) ?> » ? Votre place sera libérée.">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['insc_id'] ?>">
            <button class="btn btn-danger btn-sm" type="submit">Annuler mon inscription</button></form>
        <?php elseif (in_array($st, ['en_attente', 'confirmee'], true) && $key !== 'terminee'): ?>
          <span class="small muted">Annulation en ligne impossible<br>(délai dépassé)</span>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
