<?php
require_once __DIR__ . '/../../Controller/RessourceController.php';
$liste = (new RessourceController())->liste();
$title = 'Ressources';
$currentPage = 'ressource';
include __DIR__ . '/header.php';
$msgs = ['ajoute' => 'Ajout effectué.', 'modifie' => 'Modification enregistrée.', 'supprime' => 'Suppression effectuée.'];
?>
<?php if (isset($msgs[$_GET['msg'] ?? ''])): ?><div class="alert alert-success"><?= h($msgs[$_GET['msg']]) ?></div><?php endif; ?>
<div class="toolbar">
  <p class="muted"><b><?= count($liste) ?></b> ressource<?= count($liste) > 1 ? 's' : '' ?></p>
  <a class="btn btn-primary btn-sm" href="addRessource.php"><?= ico('plus') ?>Ajouter une ressource</a>
</div>
<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr><th>N°</th><th>Ressource</th><th>Type</th><th>Activité</th><th>Quantité</th><th>Unité</th><th class="right">Actions</th></tr></thead>
      <tbody>
      <?php if (!$liste): ?><tr><td colspan="7" class="empty-row">Aucune ressource pour le moment. Cliquez sur « Ajouter une ressource ».</td></tr><?php endif; ?>
      <?php foreach ($liste as $r): ?>
        <tr>
          <td><?= h($r['id_ressource']) ?></td>
          <td><b><?= h($r['nom'] ?? '—') ?></b></td>
          <td><div class="sym-tags"><span class="sym-tag"><?= h($r['type_ressource'] ?? '—') ?></span></div></td>
          <td><?= h($r['activite'] ?? '—') ?></td>
          <td><?= h($r['quantite_necessaire'] ?? '—') ?></td>
          <td><?= h($r['unite'] ?? '—') ?></td>
          <td class="right actions">
            <a class="btn btn-outline btn-xs" href="updateRessource.php?id=<?= (int)$r['id_ressource'] ?>">Modifier</a>
            <a class="btn btn-danger btn-xs" href="deleteRessource.php?id=<?= (int)$r['id_ressource'] ?>" onclick="return confirm('Supprimer cette ressource ?');">Supprimer</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
