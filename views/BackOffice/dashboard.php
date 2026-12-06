<?php
require_once __DIR__ . '/../../Controller/ActiviteController.php';
require_once __DIR__ . '/../../Controller/RessourceController.php';
require_once __DIR__ . '/../../Controller/RecolteController.php';
$acts = (new ActiviteController())->liste();
$ress = (new RessourceController())->liste();
$recs = (new RecolteController())->liste();
$today = date('Y-m-d');
$aVenir = array_filter($acts, fn($a) => $a['date_prevue'] >= $today && $a['statut'] !== 'Terminée');
$parType = [];
foreach ($acts as $a) { $parType[$a['type_activite']] = ($parType[$a['type_activite']] ?? 0) + 1; }
$max = $parType ? max($parType) : 1;
$total = 0; foreach ($recs as $r) { $total += (float)$r['quantite']; }
$title = 'Tableau de bord';
$currentPage = 'dashboard';
include __DIR__ . '/header.php';
?>
<div class="page-head">
  <div><h1>Tableau de bord</h1><p>Vue d'ensemble du module Activités, Ressources et Récoltes · <?= h(dateLongue()) ?></p></div>
  <div class="chip-row">
    <a class="btn btn-ghost btn-sm" href="listRecolte.php"><?= ico('sprout') ?>Récoltes</a>
    <a class="btn btn-primary btn-sm" href="addActivite.php"><?= ico('plus') ?>Nouvelle activité</a>
  </div>
</div>

<div class="kpis stagger">
  <a class="kpi" href="listActivite.php"><div class="kpi-top"><span class="kpi-label">Activités planifiées</span><span class="kpi-ico"><?= ico('calendar') ?></span></div><div class="kpi-value" data-count="<?= count($acts) ?>"><?= count($acts) ?></div><div class="kpi-foot">au total</div></a>
  <a class="kpi tone-gold" href="listActivite.php"><div class="kpi-top"><span class="kpi-label">Activités à venir</span><span class="kpi-ico"><?= ico('clock') ?></span></div><div class="kpi-value" data-count="<?= count($aVenir) ?>"><?= count($aVenir) ?></div><div class="kpi-foot">en attente de réalisation</div></a>
  <a class="kpi tone-water" href="listRessource.php"><div class="kpi-top"><span class="kpi-label">Ressources prévues</span><span class="kpi-ico"><?= ico('flask') ?></span></div><div class="kpi-value" data-count="<?= count($ress) ?>"><?= count($ress) ?></div><div class="kpi-foot">engrais, semences, produits</div></a>
  <a class="kpi tone-violet" href="listRecolte.php"><div class="kpi-top"><span class="kpi-label">Récoltes enregistrées</span><span class="kpi-ico"><?= ico('sprout') ?></span></div><div class="kpi-value" data-count="<?= count($recs) ?>"><?= count($recs) ?></div><div class="kpi-foot">toutes parcelles</div></a>
</div>

<div class="dash">
  <div class="c-5">
    <section class="card">
      <div class="card-head"><div><h2>Activités par type</h2><p>Répartition des activités</p></div></div>
      <?php if ($parType): ?>
      <ul class="hbars">
        <?php foreach ($parType as $t => $n): ?>
          <li><div class="hb-top"><span><?= h($t) ?></span><b><?= (int)$n ?></b></div><div class="hb-track"><i style="--w:<?= round($n / $max * 100) ?>%"></i></div></li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <div class="empty-state"><span class="es-ico"><?= ico('calendar') ?></span><b>Aucune activité</b>Ajoutez une première activité.</div>
      <?php endif; ?>
    </section>
  </div>
  <div class="c-7">
    <section class="card">
      <div class="card-head"><div><h2>Dernières activités</h2><p>Quantité totale récoltée : <?= h($total) ?> (toutes unités confondues)</p></div>
        <a class="link" href="listActivite.php">Tout voir <?= ico('arrow') ?></a></div>
      <div class="table-wrap">
        <table class="users-table">
          <thead><tr><th>Activité</th><th>Date prévue</th><th>Statut</th></tr></thead>
          <tbody>
          <?php if (!$acts): ?><tr><td colspan="3" class="empty-row">Aucune activité.</td></tr><?php endif; ?>
          <?php foreach (array_slice(array_reverse($acts), 0, 5) as $a): ?>
            <tr>
              <td><b><?= h($a['type_activite']) ?></b><br><small class="muted"><?= h($a['parcelle'] ?? '—') ?></small></td>
              <td><?= h(date('d/m/Y', strtotime($a['date_prevue']))) ?></td>
              <td><span class="badge <?= h(badgeClass($a['statut'])) ?>"><?= h($a['statut']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
