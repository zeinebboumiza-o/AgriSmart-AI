<?php
$stkIsAdmin = ($space ?? 'farmer') === 'admin';
$intrantsAction = $stkIsAdmin ? 'admin_intrants' : 'intrants';
$stocksAction = $stkIsAdmin ? 'admin_stocks' : 'stocks';
require __DIR__ . '/_tabs.php';
?>

<div class="kpis stagger">
  <a class="kpi" href="<?= e(url($intrantsAction)) ?>">
    <div class="kpi-top"><span class="kpi-label">Intrants</span><span class="kpi-ico"><svg class="ico"><use href="#i-flask"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $nbIntrants ?>"><?= (int) $nbIntrants ?></div>
    <div class="kpi-foot"><?= $stkIsAdmin ? 'Voir les intrants' : 'Voir mes intrants' ?> <svg class="ico xs"><use href="#i-arrow"/></svg></div>
  </a>
  <a class="kpi tone-water" href="<?= e(url($stocksAction)) ?>">
    <div class="kpi-top"><span class="kpi-label">Stocks</span><span class="kpi-ico"><svg class="ico"><use href="#i-box"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $nbStocks ?>"><?= (int) $nbStocks ?></div>
    <div class="kpi-foot">Toutes exploitations <svg class="ico xs"><use href="#i-arrow"/></svg></div>
  </a>
  <a class="kpi tone-gold" href="<?= e(url($stocksAction, ['statut' => 'faible'])) ?>">
    <div class="kpi-top"><span class="kpi-label">Stocks faibles</span><span class="kpi-ico"><svg class="ico"><use href="#i-alert"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $nbFaibles ?>"><?= (int) $nbFaibles ?></div>
    <div class="kpi-foot">Seuil d'alerte atteint</div>
  </a>
  <a class="kpi tone-red" href="<?= e(url($stocksAction, ['statut' => 'rupture'])) ?>">
    <div class="kpi-top"><span class="kpi-label">Stocks en rupture</span><span class="kpi-ico"><svg class="ico"><use href="#i-x"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $nbRuptures ?>"><?= (int) $nbRuptures ?></div>
    <div class="kpi-foot">Quantité disponible à 0</div>
  </a>
</div>

<div class="toolbar">
  <p class="muted"><?= $stkIsAdmin ? 'Suivez les intrants et les stocks de tous les agriculteurs.' : 'Suivez vos intrants exploitation par exploitation et soyez alerté avant la rupture.' ?></p>
  <?php if (!$stkIsAdmin): ?>
  <div class="actions">
    <a class="btn btn-ghost btn-sm" href="<?= e(url('intrant_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvel intrant</a>
    <a class="btn btn-primary btn-sm" href="<?= e(url('stock_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouveau stock</a>
  </div>
  <?php endif; ?>
</div>

<div class="two-col">
  <section class="card">
    <div class="card-head"><div><h2>Alertes de stock</h2><p><?= count($alertes) ?> alerte<?= count($alertes) > 1 ? 's' : '' ?> en cours</p></div>
      <?php if ($alertes): ?><a class="link" href="<?= e(url($stocksAction, ['statut' => 'alerte'])) ?>">Tout voir <svg class="ico"><use href="#i-arrow"/></svg></a><?php endif; ?></div>
    <?php if (!$alertes): ?>
      <p class="stk-ok"><svg class="ico"><use href="#i-check-circle"/></svg><span><?= $nbStocks > 0 ? ('Aucune alerte : tous ' . ($stkIsAdmin ? 'les' : 'vos') . ' stocks sont au-dessus de leur seuil.') : 'Aucun stock enregistré pour le moment.' ?></span></p>
    <?php else: ?>
    <div class="stk-alerts">
      <?php foreach ($alertes as $s): $st = $s->getStatut(); ?>
        <div class="stk-alert is-<?= e($st) ?>">
          <span class="ac-ico"><svg class="ico"><use href="#i-<?= $st === 'rupture' ? 'x' : 'alert' ?>"/></svg></span>
          <div class="info">
            <b><?= e($s->getIntrantNom()) ?> <span class="badge badge-<?= e(stock_statut_badge($st)) ?>"><?= e(stock_statut_label($st)) ?></span></b>
            <span><?= e($s->getExploitationNom()) ?> · <?= e(qty_fr($s->getQuantite())) ?> <?= e($s->getUnite()) ?> (seuil : <?= e(qty_fr($s->getSeuil())) ?>)</span>
          </div>
          <?php if ($stkIsAdmin): ?>
            <a class="btn btn-outline btn-xs" href="<?= e(url($stocksAction, ['q' => $s->getIntrantNom()])) ?>">Voir</a>
          <?php else: ?>
            <a class="btn btn-outline btn-xs" href="<?= e(url('stock_edit', ['id' => $s->getId()])) ?>">Réapprovisionner</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head"><div><h2>Par exploitation</h2><p>Répartition <?= $stkIsAdmin ? 'des stocks' : 'de vos stocks' ?></p></div></div>
    <?php if (!$parExploitation): ?>
      <p class="muted"><?= $stkIsAdmin ? 'Aucune exploitation.' : 'Aucune exploitation. <a href="' . e(url('exploitation_create')) . '">Créez votre première exploitation</a> pour y suivre vos stocks.' ?></p>
    <?php else: ?>
    <div class="table-wrap"><table class="users-table">
      <thead><tr><th>Exploitation</th><th>Stocks</th><th>Alertes</th><th class="right">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($parExploitation as $x): ?>
        <tr>
          <td><b><?= e($x['nom']) ?></b><br><small class="muted"><?= e($x['gouvernorat']) ?></small></td>
          <td><?= (int) $x['nb_stocks'] ?></td>
          <td><?php if ((int) $x['nb_alertes'] > 0): ?><span class="badge badge-warn"><?= (int) $x['nb_alertes'] ?></span><?php else: ?><span class="muted">—</span><?php endif; ?></td>
          <td class="right stk-actions">
            <a class="btn btn-ghost btn-xs" href="<?= e(url($stocksAction, ['exploitation' => $x['id']])) ?>">Stocks</a>
            <?php if (!$stkIsAdmin): ?><a class="btn btn-outline btn-xs" href="<?= e(url('stock_create', ['exploitation' => $x['id']])) ?>">+ Stock</a><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>
