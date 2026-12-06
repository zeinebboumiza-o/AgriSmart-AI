<?php
require_once __DIR__ . '/../../Controller/ActiviteController.php';
$liste = (new ActiviteController())->liste();
$title = 'Activités';
$currentPage = 'activite';
include __DIR__ . '/header.php';
$msgs = ['ajoute' => 'Ajout effectué.', 'modifie' => 'Modification enregistrée.', 'supprime' => 'Suppression effectuée.'];
?>
<?php if (isset($msgs[$_GET['msg'] ?? ''])): ?><div class="alert alert-success"><?= h($msgs[$_GET['msg']]) ?></div><?php endif; ?>
<div class="toolbar">
  <p class="muted"><b><?= count($liste) ?></b> activité<?= count($liste) > 1 ? 's' : '' ?></p>
  <a class="btn btn-primary btn-sm" href="addActivite.php"><?= ico('plus') ?>Ajouter une activité</a>
</div>
<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr><th>N°</th><th>Type</th><th>Parcelle / Culture</th><th>Date prévue</th><th>Statut</th><th class="right">Actions</th></tr></thead>
      <tbody>
      <?php if (!$liste): ?><tr><td colspan="6" class="empty-row">Aucune activité pour le moment. Cliquez sur « Ajouter une activité ».</td></tr><?php endif; ?>
      <?php foreach ($liste as $r): ?>
        <tr>
          <td><?= h($r['id_activite']) ?></td>
          <td><div class="sym-tags"><span class="sym-tag"><?= h($r['type_activite'] ?? '—') ?></span></div></td>
          <td><b><?= h($r['parcelle'] ?? '—') ?></b></td>
          <td><?= !empty($r['date_prevue']) ? h(date('d/m/Y', strtotime($r['date_prevue']))) : '—' ?></td>
          <td><span class="badge <?= h(badgeClass($r['statut'])) ?>"><?= h($r['statut']) ?></span></td>
          <td class="right actions">
            <a class="btn btn-outline btn-xs" href="updateActivite.php?id=<?= (int)$r['id_activite'] ?>">Modifier</a>
            <a class="btn btn-danger btn-xs" href="deleteActivite.php?id=<?= (int)$r['id_activite'] ?>" onclick="return confirm('Supprimer cette activité ?');">Supprimer</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
