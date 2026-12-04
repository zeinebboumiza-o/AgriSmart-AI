<?php
$avecAgriculteur = $avecAgriculteur ?? false;
?>
<div class="card">
  <div class="card-head">
    <div><h2><?= e($obs['culture']) ?> · <?= e($obs['parcelle']) ?></h2>
      <p><?= e($obs['exploitation']) ?> (<?= e($obs['gouvernorat']) ?>) · observée le <?= e(date('d/m/Y', strtotime($obs['date_observation']))) ?></p></div>
    <span class="badge badge-<?= e(observation_statut_badge($obs['statut'])) ?>"><?= e(observation_statut_label($obs['statut'])) ?></span>
  </div>
  <h3 class="small muted" style="margin:0 0 6px">Symptômes</h3>
  <div class="sym-tags" style="margin-bottom:14px"><?php foreach (symptomes_labels($obs['symptomes']) as $s): ?><span class="sym-tag"><?= e($s) ?></span><?php endforeach; ?></div>
  <h3 class="small muted" style="margin:0 0 6px">Description</h3>
  <p style="margin:0 0 14px;white-space:pre-line"><?= e($obs['description']) ?></p>
  <?php if ($obs['photo']): ?>
    <a href="<?= e(url('observation_photo', ['id' => $obs['id']])) ?>" target="_blank" rel="noopener"><img class="obs-photo" src="<?= e(url('observation_photo', ['id' => $obs['id']])) ?>" alt="Photo de l'observation"></a>
  <?php else: ?><p class="muted small">Aucune photo jointe.</p><?php endif; ?>
  <dl class="meta-list" style="margin-top:16px">
    <?php if ($avecAgriculteur): ?><div><dt>Agriculteur</dt><dd><?= e(full_name($obs['agri_prenom'], $obs['agri_nom'], $obs['agri_username'])) ?></dd></div><?php endif; ?>
    <?php if (isset($obs['stade'])): ?><div><dt>Stade de la culture</dt><dd><?= e(ucfirst($obs['stade'])) ?></dd></div><?php endif; ?>
    <?php if (isset($obs['date_semis'])): ?><div><dt>Semis</dt><dd><?= e(date('d/m/Y', strtotime($obs['date_semis']))) ?></dd></div><?php endif; ?>
    <div><dt>Conseils reçus</dt><dd><?= (int) $obs['nb_conseils'] ?></dd></div>
  </dl>
</div>
