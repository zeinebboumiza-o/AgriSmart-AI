<?php /** Attend : $farmer, $exploitations */ ?>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('agri_data')) ?>">‹ Données agricoles</a></div>
<div class="two-col">
  <div class="card profile-head">
    <div class="avatar"><?= e(initial($title)) ?></div>
    <h2><?= e($title) ?></h2>
    <p><span class="badge badge-agriculteur">Agriculteur</span></p>
    <table class="kv"><tr><th>Gouvernorat</th><td><?= e($farmer['gouvernorat'] ?: '—') ?></td></tr>
      <tr><th>Inscrit depuis</th><td><?= e(substr((string) $farmer['created_at'], 0, 10)) ?></td></tr></table>
  </div>
  <div class="card">
    <h2>Exploitations (<?= count($exploitations) ?>)</h2>
    <?php if (!$exploitations): ?><p class="muted">Cet agriculteur n'a pas encore enregistré d'exploitation.</p><?php else: ?>
    <table><thead><tr><th>Nom</th><th>Gouvernorat</th><th>Surface (ha)</th><th>Parcelles</th></tr></thead><tbody>
    <?php foreach ($exploitations as $x): ?>
      <tr><td><b><?= e($x['nom']) ?></b><?php if (!empty($x['description'])): ?><br><span class="muted small"><?= e($x['description']) ?></span><?php endif; ?></td>
        <td><?= e($x['gouvernorat']) ?><?= $x['localite'] ? ' · ' . e($x['localite']) : '' ?></td>
        <td><?= e(number_format((float) $x['superficie_ha'], 2, ',', ' ')) ?></td><td><?= (int) $x['nb_parcelles'] ?></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?>
  </div>
</div>
