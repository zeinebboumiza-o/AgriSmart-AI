<?php
$f = $filters;
$stkIsAdmin = ($space ?? 'farmer') === 'admin';
$listAction = $stkIsAdmin ? 'admin_intrants' : 'intrants';
$stocksAction = $stkIsAdmin ? 'admin_stocks' : 'stocks';
$th = function (string $key, string $label) use ($f, $query, $listAction) {
    $active = $f['sort'] === $key;
    $dir = $active && $f['dir'] === 'asc' ? 'desc' : 'asc';
    $arrow = $active ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<th><a class="sort" href="' . e(list_url($listAction, $query, ['sort' => $key, 'dir' => $dir, 'page' => null])) . '">' . e($label) . $arrow . '</a></th>';
};
$cut = function (string $s, int $n = 70): string { return str_len($s) > $n && preg_match('/^.{' . $n . '}/us', $s, $m) ? $m[0] . '…' : $s; };
$filtered = $f['q'] !== '' || $f['categorie'] !== '';
require __DIR__ . '/_tabs.php';
?>
<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> intrant<?= $total > 1 ? 's' : '' ?><?= $filtered ? ' correspondant aux critères' : '' ?></p>
  <?php if (!$stkIsAdmin): ?>
  <a class="btn btn-primary btn-sm" href="<?= e(url('intrant_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvel intrant</a>
  <?php endif; ?>
</div>

<form class="card filters" method="GET" action="<?= e(url($listAction)) ?>">
  <input type="hidden" name="action" value="<?= e($listAction) ?>">
  <div class="filter-row">
    <div class="grow"><label for="q">Rechercher par nom</label>
      <input type="search" id="q" name="q" maxlength="100" placeholder="Ex. engrais, semences de blé…" value="<?= e($f['q']) ?>"></div>
    <div><label for="categorie">Catégorie</label>
      <select id="categorie" name="categorie"><option value="">Toutes</option>
        <?php foreach (Intrant::CATEGORIES as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $f['categorie'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
    <div><label for="per">Par page</label>
      <select id="per" name="per"><?php foreach ($perChoices as $n): ?><option value="<?= (int) $n ?>" <?= $f['per'] === $n ? 'selected' : '' ?>><?= (int) $n ?></option><?php endforeach; ?></select></div>
    <input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><input type="hidden" name="dir" value="<?= e($f['dir']) ?>">
    <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url($listAction)) ?>">Réinitialiser</a>
  </div>
</form>

<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr><?= $th('nom', 'Intrant') ?><?= $th('categorie', 'Catégorie') ?><?= $th('unite', 'Unité') ?><th>Description</th><th>Stocks</th><?php if (!$stkIsAdmin): ?><th class="right">Actions</th><?php endif; ?></tr></thead>
      <tbody>
      <?php if (!$items): ?>
        <tr><td colspan="<?= $stkIsAdmin ? 5 : 6 ?>" class="empty-row"><?= $filtered ? 'Aucun intrant pour ces critères.' : 'Aucun intrant pour l\'instant.' . ($stkIsAdmin ? '' : ' Cliquez sur « Nouvel intrant » pour commencer.') ?></td></tr>
      <?php endif; ?>
      <?php foreach ($items as $x): ?>
        <tr>
          <td><b><?= e($x->getNom()) ?></b></td>
          <td><span class="badge badge-mute plain"><?= e($x->getCategorieLabel()) ?></span></td>
          <td><?= e($x->getUnite()) ?></td>
          <td class="muted"><?= $x->getDescription() !== '' ? e($cut($x->getDescription())) : '—' ?></td>
          <td><?php if ($x->getNbStocks() > 0): ?><a href="<?= e(url($stocksAction, ['q' => $x->getNom()])) ?>"><?= (int) $x->getNbStocks() ?></a><?php else: ?><span class="muted">0</span><?php endif; ?></td>
          <?php if (!$stkIsAdmin): ?>
          <td class="right actions stk-actions">
            <a class="btn btn-ghost btn-xs" href="<?= e(url('stock_create', ['intrant' => $x->getId()])) ?>">+ Stock</a>
            <a class="btn btn-outline btn-xs" href="<?= e(url('intrant_edit', ['id' => $x->getId()])) ?>">Modifier</a>
            <form class="inline" method="POST" action="<?= e(url('intrant_delete')) ?>" data-confirm="Supprimer l'intrant « <?= e($x->getNom()) ?> » ?">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $x->getId() ?>">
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
