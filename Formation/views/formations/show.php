<?php
[$code, $elabel, $etone, $open] = fm_etat($f);
$cap = max(1, (int) $f['capacite_max']);
$left = fm_places_left($f);
$pct = min(100, (int) round(fm_reserved($f) / $cap * 100));
$meter = $code === 'complete' ? 'full' : ($left <= max(2, (int) ceil($cap * .2)) ? 'low' : '');
$objectifs = fm_lines($f['objectifs']);
$programme = fm_lines($f['programme']);
$canCancel = $insc && fm_can_cancel($insc, $f);
?>
<div class="fm-banner">
  <?= fm_cover($f) ?>
  <div class="fm-banner-in">
    <span class="fm-chip"><svg class="ico"><use href="#i-<?= e(fm_cat_icon($f['categorie'])) ?>"/></svg><?= e(fm_cat_label($f['categorie'])) ?></span>
    <span class="badge badge-<?= e($etone) ?>" style="background:#fff;margin-left:6px"><?= e($elabel) ?></span>
    <h1><?= e($f['titre']) ?></h1>
    <ul class="fm-meta">
      <li><svg class="ico"><use href="#i-calendar"/></svg><?= e(fm_range($f['date_debut'], $f['date_fin'])) ?></li>
      <li><svg class="ico"><use href="#i-clock"/></svg><?= e(fm_duree($f)) ?></li>
      <li><svg class="ico"><use href="#i-pin"/></svg><?= e($f['lieu']) ?><?= $f['gouvernorat'] ? ', ' . e($f['gouvernorat']) : '' ?></li>
      <li><svg class="ico"><use href="#i-star"/></svg>Niveau <?= e(mb_strtolower(fm_level_label($f['niveau']))) ?></li>
    </ul>
  </div>
</div>

<div class="fm-layout">
  <div class="fm-prose">
    <?php if ($why): ?>
    <section><ul class="fm-why" style="font-size:14px"><li class="fm-why-title">Recommandée pour votre exploitation</li>
      <?php foreach ($why as $w): ?><li><svg class="ico"><use href="#i-leaf"/></svg><span><?= e($w) ?></span></li><?php endforeach; ?></ul></section>
    <?php endif; ?>
    <section><h2>À propos de cette formation</h2>
      <p><?= e($f['description_detaillee'] ?: $f['description_courte']) ?></p>
      <?php if ($cultures): ?><div class="fm-tags" aria-label="Cultures concernées"><?php foreach ($cultures as $c): ?><span class="fm-tag"><?= e($c) ?></span><?php endforeach; ?></div><?php endif; ?></section>
    <?php if ($objectifs): ?><section><h2>Ce que vous saurez faire</h2>
      <ul class="fm-checks"><?php foreach ($objectifs as $o): ?><li><svg class="ico"><use href="#i-check-circle"/></svg><span><?= e($o) ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
    <?php if ($programme): ?><section><h2>Programme détaillé</h2>
      <ol class="fm-timeline"><?php foreach ($programme as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ol></section><?php endif; ?>
    <?php if ($f['public_cible']): ?><section><h2>À qui s'adresse-t-elle ?</h2><p><?= e($f['public_cible']) ?></p></section><?php endif; ?>
    <?php if ($f['formateur']): ?><section><h2>Votre intervenant</h2>
      <div class="fm-trainer"><span class="av"><?= e(initial($f['formateur'])) ?></span><div><b><?= e($f['formateur']) ?></b></div></div></section><?php endif; ?>
    <?php if ($f['conditions']): ?><section><h2>Conditions et informations pratiques</h2><p><?= e($f['conditions']) ?></p></section><?php endif; ?>
    <?php if ($similar): ?><section><h2>Dans le même domaine</h2><div class="fm-grid"><?php $public = false; foreach ($similar as $s) { $f2 = $f; $f = $s; include __DIR__ . '/_card.php'; $f = $f2; } ?></div></section><?php endif; ?>
  </div>

  <aside class="fm-book" aria-label="Réservation">
    <?php if ($insc && in_array($insc['statut'], ['en_attente', 'confirmee', 'refusee'], true)): $tone = ['en_attente' => 'warn', 'confirmee' => 'ok', 'refusee' => 'danger'][$insc['statut']]; ?>
      <div class="fm-status-box <?= $tone ?>"><svg class="ico"><use href="#i-<?= $insc['statut'] === 'confirmee' ? 'check-circle' : ($insc['statut'] === 'refusee' ? 'x' : 'clock') ?>"/></svg>
        <div><b><?= ['en_attente' => 'Demande en attente de validation', 'confirmee' => 'Inscription confirmée', 'refusee' => 'Demande non retenue'][$insc['statut']] ?></b></div></div>
    <?php endif; ?>
    <dl>
      <div><dt><svg class="ico"><use href="#i-calendar"/></svg>Date</dt><dd><?= e(fm_range($f['date_debut'], $f['date_fin'])) ?></dd></div>
      <div><dt><svg class="ico"><use href="#i-clock"/></svg>Durée</dt><dd><?= e(fm_duree($f)) ?></dd></div>
      <div><dt><svg class="ico"><use href="#i-pin"/></svg>Lieu</dt><dd><?= e($f['lieu']) ?></dd></div>
    </dl>
    <div class="fm-meter <?= $meter ?>">
      <div class="fm-meter-top"><span><?= $left > 0 ? $left . ' place' . ($left > 1 ? 's' : '') . ' disponible' . ($left > 1 ? 's' : '') : 'Formation complète' ?></span><span class="muted"><?= (int) fm_reserved($f) ?>/<?= $cap ?></span></div>
      <div class="fm-meter-track"><i style="--w:<?= $pct ?>%"></i></div>
    </div>
    <?php if ($insc && in_array($insc['statut'], ['en_attente', 'confirmee'], true)): ?>
      <a class="btn btn-primary" href="<?= e(url('mes_formations')) ?>">Voir mes formations</a>
      <?php if ($canCancel): ?><p class="fm-book-note">Annulation possible jusqu'au <?= e(fm_cancel_deadline($f)) ?>.</p><?php endif; ?>
    <?php elseif ($insc && $insc['statut'] === 'refusee'): ?>
      <a class="btn btn-ghost" href="<?= e(url('formations')) ?>">Voir d'autres formations</a>
    <?php elseif ($open): ?>
      <a class="btn btn-gold btn-lg" href="<?= e(url('formation_register', ['id' => $f['id']])) ?>"><?= $insc ? 'Me réinscrire' : 'M\'inscrire à cette formation' ?></a>
      <p class="fm-book-note">Gratuit pour les agriculteurs inscrits. Votre demande est validée par l'équipe AgriSmart AI.</p>
    <?php else: ?>
      <div class="fm-status-box mute"><svg class="ico"><use href="#i-lock"/></svg><div><b><?= e($elabel) ?></b><br><span class="small"><?= $code === 'bientot' ? 'Ouverture des inscriptions le ' . e(fm_date($f['ouverture_inscriptions_le'])) . '.' : ($code === 'complete' ? 'Toutes les places sont prises.' : 'Les inscriptions ne sont pas ouvertes.') ?></span></div></div>
      <a class="btn btn-ghost" href="<?= e(url('formations')) ?>">Voir d'autres formations</a>
    <?php endif; ?>
  </aside>
</div>
