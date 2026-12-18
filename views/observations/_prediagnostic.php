<?php
$urgente = $prediag['priorite'] === 'urgente';
?>
<div class="card">
  <div class="card-head">
    <div><h2><svg class="ico"><use href="#i-sparkle"/></svg> Pré-diagnostic IA</h2>
      <p>Calculé automatiquement à partir de la culture, des symptômes et de la description. Ce n'est pas un avis d'expert.</p></div>
    <span class="badge badge-<?= $urgente ? 'danger' : 'info' ?>">Priorité <?= $urgente ? 'urgente' : 'normale' ?></span>
  </div>

  <?php if (!$prediag['maladies']): ?>
    <div class="empty-state">Aucune maladie connue ne correspond à ces symptômes : attendez l'avis d'un expert.</div>
  <?php endif; ?>

  <?php foreach ($prediag['maladies'] as $i => $m): ?>
    <div style="margin-bottom:14px">
      <div style="display:flex;justify-content:space-between;gap:10px">
        <b><?= $i + 1 ?>. <?= e($m['nom']) ?></b>
        <span class="muted small"><?= e(str_replace('_', ' ', $m['type_cause'])) ?></span>
      </div>
      <div class="rate"><div class="rate-bar"><span style="width:<?= (int) $m['pourcentage'] ?>%"></span></div><b><?= (int) $m['pourcentage'] ?> %</b></div>
      <p class="muted small" style="margin:4px 0">Pourquoi : <?= e(implode(', ', $m['raisons'])) ?></p>
      <?php if ($i === 0 && $m['traitements']): ?>
        <p class="small" style="margin:4px 0"><b>Piste de traitement :</b>
          <?php foreach ($m['traitements'] as $t): ?><?= e($t['libelle']) ?> (<?= e($t['type']) ?>)<?= $t['precautions'] ? ' · ' . e($t['precautions']) : '' ?><br><?php endforeach; ?></p>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
