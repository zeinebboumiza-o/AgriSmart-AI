<?php
require_once __DIR__ . '/../../Controller/RecolteController.php';
$ctrl = new RecolteController();
$f = RecolteController::criteres($_GET);
$recs = $ctrl->rechercher($f);
$parcelles = $ctrl->options()['id_parcelle_culture'];
$filtresActifs = ($f['q'] !== '' || $f['qualite'] !== '' || $f['parcelle'] > 0 || $f['du'] !== '' || $f['au'] !== '');
$nb = count($recs);
$totalQte = 0; foreach ($recs as $__r) { $totalQte += (float)$__r['quantite']; }
$parcellesRec = []; foreach ($recs as $__r) { $parcellesRec[$__r['parcelle'] ?? ''] = true; }
// paramètres conservés dans les liens de tri des en-têtes
$params = ['q' => $f['q'], 'qualite' => $f['qualite'], 'parcelle' => $f['parcelle'], 'du' => $f['du'], 'au' => $f['au']];
$title = 'Mes récoltes';
$currentPage = 'recoltes';
include __DIR__ . '/header.php';
?>
<div class="kpis stagger">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Récoltes</span><span class="kpi-ico"><?= ico('sprout') ?></span></div><div class="kpi-value" data-count="<?= $nb ?>"><?= $nb ?></div><div class="kpi-foot"><?= $filtresActifs ? 'selon votre recherche' : 'enregistrées au total' ?></div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Quantité récoltée</span><span class="kpi-ico"><?= ico('leaf') ?></span></div><div class="kpi-value"><?= h(rtrim(rtrim(number_format($totalQte, 2, ',', ' '), '0'), ',')) ?></div><div class="kpi-foot">toutes unités confondues</div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Parcelles</span><span class="kpi-ico"><?= ico('field') ?></span></div><div class="kpi-value" data-count="<?= count($parcellesRec) ?>"><?= count($parcellesRec) ?></div><div class="kpi-foot">avec au moins une récolte</div></div>
</div>

<div class="toolbar">
  <p class="muted"><b><?= $nb ?></b> récolte<?= $nb > 1 ? 's' : '' ?> <?= $filtresActifs ? 'correspondant à votre recherche' : 'au total' ?></p>
</div>

<form class="card filters" method="get" action="mesRecoltes.php" role="search" aria-label="Rechercher dans mes récoltes">
  <input type="hidden" name="tri" value="<?= h($f['tri']) ?>">
  <input type="hidden" name="ordre" value="<?= h($f['ordre']) ?>">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label>
      <input type="search" id="q" name="q" value="<?= h($f['q']) ?>" maxlength="100" placeholder="Parcelle, culture, qualité…"></div>
    <div><label for="qualite">Qualité</label>
      <select id="qualite" name="qualite">
        <option value="">Toutes</option>
        <?php foreach (RecolteController::$QUALITES as $qu): ?>
          <option value="<?= h($qu) ?>" <?= $f['qualite'] === $qu ? 'selected' : '' ?>><?= h($qu) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label for="parcelle">Parcelle / Culture</label>
      <select id="parcelle" name="parcelle">
        <option value="">Toutes</option>
        <?php foreach ($parcelles as $o): ?>
          <option value="<?= h($o['v']) ?>" <?= (int)$o['v'] === $f['parcelle'] ? 'selected' : '' ?>><?= h($o['l']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label for="du">Du</label><input type="date" id="du" name="du" value="<?= h($f['du']) ?>"></div>
    <div><label for="au">Au</label><input type="date" id="au" name="au" value="<?= h($f['au']) ?>"></div>
    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="mesRecoltes.php">Réinitialiser</a>
  </div>
</form>
<?php if ($f['erreur'] !== ''): ?><div class="alert alert-warn" role="alert"><?= h($f['erreur']) ?></div><?php endif; ?>

<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr>
        <th scope="col" aria-sort="<?= RechercheHelper::ariaSort('date', $f['tri'], $f['ordre']) ?>"><?= RechercheHelper::lienTri('mesRecoltes.php', 'date', 'Date', $f['tri'], $f['ordre'], $params) ?></th>
        <th scope="col" aria-sort="<?= RechercheHelper::ariaSort('parcelle', $f['tri'], $f['ordre']) ?>"><?= RechercheHelper::lienTri('mesRecoltes.php', 'parcelle', 'Parcelle / Culture', $f['tri'], $f['ordre'], $params) ?></th>
        <th scope="col" aria-sort="<?= RechercheHelper::ariaSort('quantite', $f['tri'], $f['ordre']) ?>"><?= RechercheHelper::lienTri('mesRecoltes.php', 'quantite', 'Quantité', $f['tri'], $f['ordre'], $params) ?></th>
        <th scope="col" aria-sort="<?= RechercheHelper::ariaSort('qualite', $f['tri'], $f['ordre']) ?>"><?= RechercheHelper::lienTri('mesRecoltes.php', 'qualite', 'Qualité', $f['tri'], $f['ordre'], $params) ?></th>
      </tr></thead>
      <tbody>
      <?php if (!$recs): ?><tr><td colspan="4" class="empty-row"><?= $filtresActifs ? 'Aucune récolte ne correspond à votre recherche.' : 'Aucune récolte enregistrée.' ?></td></tr><?php endif; ?>
      <?php foreach ($recs as $r): ?>
        <tr>
          <td><?= h(date('d/m/Y', strtotime($r['date_recolte']))) ?></td>
          <td><b><?= h($r['parcelle'] ?? '—') ?></b></td>
          <td><?= h($r['quantite'] . ' ' . $r['unite']) ?></td>
          <td><span class="badge badge-agriculteur"><?= h($r['qualite']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
