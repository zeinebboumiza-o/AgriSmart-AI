<?php
require_once __DIR__ . '/../../Controller/RecolteController.php';
$liste = (new RecolteController())->liste();
$title = 'Récoltes';
$currentPage = 'recolte';
include __DIR__ . '/header.php';
$msgs = ['ajoute' => 'Ajout effectué.', 'modifie' => 'Modification enregistrée.', 'supprime' => 'Suppression effectuée.'];
?>
<?php if (isset($msgs[$_GET['msg'] ?? ''])): ?><div class="alert alert-success"><?= h($msgs[$_GET['msg']]) ?></div><?php endif; ?>
<div class="toolbar">
  <p class="muted"><b><?= count($liste) ?></b> récolte<?= count($liste) > 1 ? 's' : '' ?></p>
  <a class="btn btn-primary btn-sm" href="addRecolte.php"><?= ico('plus') ?>Ajouter une récolte</a>
</div>
<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr><th>N°</th><th>Parcelle / Culture</th><th>Date</th><th>Quantité</th><th>Unité</th><th>Qualité</th><th class="right">Actions</th></tr></thead>
      <tbody>
      <?php if (!$liste): ?><tr><td colspan="7" class="empty-row">Aucune récolte pour le moment. Cliquez sur « Ajouter une récolte ».</td></tr><?php endif; ?>
      <?php foreach ($liste as $r): ?>
        <tr>
          <td><?= h($r['id_recolte']) ?></td>
          <td><b><?= h($r['parcelle'] ?? '—') ?></b></td>
          <td><?= !empty($r['date_recolte']) ? h(date('d/m/Y', strtotime($r['date_recolte']))) : '—' ?></td>
          <td><?= h($r['quantite'] ?? '—') ?></td>
          <td><?= h($r['unite'] ?? '—') ?></td>
          <td><span class="badge badge-agriculteur"><?= h($r['qualite'] ?? '—') ?></span></td>
          <td class="right actions">
            <a class="btn btn-outline btn-xs" href="updateRecolte.php?id=<?= (int)$r['id_recolte'] ?>">Modifier</a>
            <a class="btn btn-danger btn-xs" href="deleteRecolte.php?id=<?= (int)$r['id_recolte'] ?>" onclick="return confirm('Supprimer cette récolte ?');">Supprimer</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
