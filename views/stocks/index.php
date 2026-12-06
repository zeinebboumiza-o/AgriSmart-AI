<?php
$f = $filters;
$stkIsAdmin = ($space ?? 'farmer') === 'admin';
$listAction = $stkIsAdmin ? 'admin_stocks' : 'stocks';
$th = function (string $key, string $label) use ($f, $query, $listAction) {
    $active = $f['sort'] === $key;
    $dir = $active && $f['dir'] === 'asc' ? 'desc' : 'asc';
    $arrow = $active ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<th><a class="sort" href="' . e(list_url($listAction, $query, ['sort' => $key, 'dir' => $dir, 'page' => null])) . '">' . e($label) . $arrow . '</a></th>';
};
$statuts = ['' => 'Tous', 'alerte' => 'Alertes (faible + rupture)', 'faible' => 'Stock faible', 'rupture' => 'Rupture de stock', 'normal' => 'Stock normal'];
$filtered = $f['q'] !== '' || $f['exploitation'] > 0 || $f['statut'] !== '';
require __DIR__ . '/_tabs.php';
require __DIR__ . '/_alert_banner.php';
?>
<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> stock<?= $total > 1 ? 's' : '' ?><?= $filtered ? ' correspondant aux critères' : '' ?></p>
  <?php if (!$stkIsAdmin): ?>
  <a class="btn btn-primary btn-sm" href="<?= e(url('stock_create', $f['exploitation'] > 0 ? ['exploitation' => $f['exploitation']] : [])) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouveau stock</a>
  <?php endif; ?>
</div>

<form class="card filters" method="GET" action="<?= e(url($listAction)) ?>">
  <input type="hidden" name="action" value="<?= e($listAction) ?>">
  <div class="filter-row">
    <div class="grow"><label for="q">Intrant</label>
      <input type="search" id="q" name="q" maxlength="100" placeholder="Nom de l'intrant…" value="<?= e($f['q']) ?>"></div>
    <div><label for="exploitation">Exploitation</label>
      <select id="exploitation" name="exploitation"><option value="">Toutes</option>
        <?php foreach ($exploitations as $ex): ?><option value="<?= (int) $ex['id'] ?>" <?= $f['exploitation'] === (int) $ex['id'] ? 'selected' : '' ?>><?= e($ex['nom']) ?></option><?php endforeach; ?></select></div>
    <div><label for="statut">État du stock</label>
      <select id="statut" name="statut"><?php foreach ($statuts as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
    <div><label for="per">Par page</label>
      <select id="per" name="per"><?php foreach ($perChoices as $n): ?><option value="<?= (int) $n ?>" <?= $f['per'] === $n ? 'selected' : '' ?>><?= (int) $n ?></option><?php endforeach; ?></select></div>
    <input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><input type="hidden" name="dir" value="<?= e($f['dir']) ?>">
    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url($listAction)) ?>">Réinitialiser</a>
  </div>
</form>

<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr><?= $th('intrant', 'Intrant') ?><?= $th('exploitation', 'Exploitation') ?><?= $th('quantite', 'Quantité disponible') ?><th>Seuil d'alerte</th><th>État</th><?= $th('maj', 'Mis à jour') ?><?php if (!$stkIsAdmin): ?><th class="right">Actions</th><?php endif; ?></tr></thead>
      <tbody>
      <?php if (!$items): ?>
        <tr><td colspan="<?= $stkIsAdmin ? 6 : 7 ?>" class="empty-row"><?= $filtered ? 'Aucun stock pour ces critères.' : ('Aucun stock pour l\'instant.' . ($stkIsAdmin ? '' : ' Cliquez sur « Nouveau stock » pour enregistrer vos intrants par exploitation.')) ?></td></tr>
      <?php endif; ?>
      <?php foreach ($items as $s):
        $st = $s->getStatut();
        $pct = $s->getSeuil() > 0 ? min(100, $s->getQuantite() / ($s->getSeuil() * 2) * 100) : ($s->getQuantite() > 0 ? 100 : 0);
      ?>
        <tr class="stk-row-<?= e($st) ?>">
          <td class="stk-name"><b><?= e($s->getIntrantNom()) ?></b><small><?= e($s->getCategorieLabel()) ?></small></td>
          <td><?= e($s->getExploitationNom()) ?></td>
          <td class="stk-qty"><b><?= e(qty_fr($s->getQuantite())) ?></b> <?= e($s->getUnite()) ?>
            <div class="stk-bar is-<?= e($st) ?>" aria-hidden="true"><i style="width:<?= (int) round($pct) ?>%"></i></div></td>
          <td><?= e(qty_fr($s->getSeuil())) ?> <?= e($s->getUnite()) ?></td>
          <td><span class="badge badge-<?= e(stock_statut_badge($st)) ?>"><?= e(stock_statut_label($st)) ?></span></td>
          <td class="small muted"><?= e(date('d/m/Y H:i', (int) strtotime($s->getDateMiseAJour()))) ?></td>
          <?php if (!$stkIsAdmin): ?>
          <td class="right actions stk-actions">
            <form class="stk-adjust" method="POST" action="<?= e(url('stock_adjust')) ?>">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $s->getId() ?>">
              <input type="text" inputmode="decimal" name="ajout" required placeholder="+ qté" aria-label="Quantité à ajouter à <?= e($s->getIntrantNom()) ?>">
              <button class="btn btn-soft btn-xs" type="submit" title="Ajouter cette quantité au stock">Ajouter</button>
            </form>
            <a class="btn btn-outline btn-xs" href="<?= e(url('stock_edit', ['id' => $s->getId()])) ?>">Modifier</a>
            <form class="inline" method="POST" action="<?= e(url('stock_delete')) ?>" data-confirm="Supprimer le stock de « <?= e($s->getIntrantNom()) ?> » pour « <?= e($s->getExploitationNom()) ?> » ?">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $s->getId() ?>">
              <button class="btn btn-danger btn-xs" type="submit">Supprimer</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = $listAction; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
