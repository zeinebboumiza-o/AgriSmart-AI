<?php
/** Carte de formation. Variables : $f (avec reserved), $public (bool, optionnel). */
[$code, $elabel, $etone] = fm_etat($f);
$cap = max(1, (int) $f['capacite_max']);
$left = fm_places_left($f);
$pct = min(100, (int) round(fm_reserved($f) / $cap * 100));
$t = fm_ts($f['date_debut']);
$lv = ['debutant' => 1, 'intermediaire' => 2, 'avance' => 3][$f['niveau']] ?? 1;
$public = $public ?? false;
$href = $public ? url(route_exists('register') ? 'register' : 'login') : url('formation_show', ['id' => $f['id']]);
$meter = $code === 'complete' ? 'full' : ($left <= max(2, (int) ceil($cap * .2)) ? 'low' : '');
?>
<article class="fm-card">
  <?php if (!empty($f['mon_statut']) && in_array($f['mon_statut'], ['en_attente', 'confirmee'], true)): ?><span class="fm-mine-flag"><?= $f['mon_statut'] === 'confirmee' ? 'Vous êtes inscrit(e)' : 'Demande en attente' ?></span><?php endif; ?>
  <div class="fm-cover">
    <?= fm_cover($f) ?>
    <span class="fm-chip"><svg class="ico"><use href="#i-<?= e(fm_cat_icon($f['categorie'])) ?>"/></svg><?= e(fm_cat_label($f['categorie'])) ?></span>
    <span class="fm-state"><span class="badge badge-<?= e($etone) ?>"><?= e($elabel) ?></span></span>
    <span class="fm-date" aria-hidden="true"><b><?= date('j', $t) ?></b><span><?= e(fr_months()[(int) date('n', $t) - 1]) ?></span></span>
  </div>
  <div class="fm-body">
    <h3><a href="<?= e($href) ?>"><?= e($f['titre']) ?></a></h3>
    <p class="fm-desc"><?= e($f['description_courte']) ?></p>
    <ul class="fm-meta">
      <li><svg class="ico"><use href="#i-calendar"/></svg><?= e(fm_date($f['date_debut'])) ?></li>
      <li><svg class="ico"><use href="#i-clock"/></svg><?= e(fm_duree($f)) ?></li>
      <li><svg class="ico"><use href="#i-pin"/></svg><?= e($f['lieu']) ?></li>
      <li><span class="fm-level" aria-hidden="true"><i class="<?= $lv >= 1 ? 'on' : '' ?>"></i><i class="<?= $lv >= 2 ? 'on' : '' ?>"></i><i class="<?= $lv >= 3 ? 'on' : '' ?>"></i></span><?= e(fm_level_label($f['niveau'])) ?></li>
    </ul>
    <div class="fm-foot">
      <div class="fm-meter <?= $meter ?>">
        <div class="fm-meter-top"><span><?= $left > 0 ? $left . ' place' . ($left > 1 ? 's' : '') . ' restante' . ($left > 1 ? 's' : '') : 'Plus de place' ?></span><span class="muted"><?= (int) fm_reserved($f) ?>/<?= $cap ?></span></div>
        <div class="fm-meter-track"><i style="--w:<?= $pct ?>%"></i></div>
      </div>
      <a class="btn btn-primary" href="<?= e($href) ?>">Découvrir cette formation <svg class="ico ico-go"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</article>
