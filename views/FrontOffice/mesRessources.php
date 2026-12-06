<?php
require_once __DIR__ . '/../../Controller/RessourceController.php';
$ctrl = new RessourceController();
$f = RessourceController::criteres($_GET);
$ress = $ctrl->rechercher($f);
$activites = $ctrl->options()['id_activite'];
$filtresActifs = ($f['q'] !== '' || $f['type'] !== '' || $f['activite'] > 0);
$nb = count($ress);
$parType = ['Engrais' => 0, 'Semence' => 0, 'Produit agricole' => 0];
foreach ($ress as $__r) { if (isset($parType[$__r['type_ressource']])) { $parType[$__r['type_ressource']]++; } }
// paramètres conservés dans les liens de tri des en-têtes
$params = ['q' => $f['q'], 'type' => $f['type'], 'activite' => $f['activite']];
$title = 'Mes ressources';
$currentPage = 'ressources';
include __DIR__ . '/header.php';
?>
<div class="kpis stagger">
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Ressources</span><span class="kpi-ico"><?= ico('flask') ?></span></div><div class="kpi-value" data-count="<?= $nb ?>"><?= $nb ?></div><div class="kpi-foot"><?= $filtresActifs ? 'selon votre recherche' : 'prévues au total' ?></div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Engrais</span><span class="kpi-ico"><?= ico('leaf') ?></span></div><div class="kpi-value" data-count="<?= $parType['Engrais'] ?>"><?= $parType['Engrais'] ?></div><div class="kpi-foot">pour vos fertilisations</div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Semences</span><span class="kpi-ico"><?= ico('sprout') ?></span></div><div class="kpi-value" data-count="<?= $parType['Semence'] ?>"><?= $parType['Semence'] ?></div><div class="kpi-foot">pour vos semis</div></div>
  <div class="kpi tone-violet"><div class="kpi-top"><span class="kpi-label">Produits agricoles</span><span class="kpi-ico"><?= ico('drop') ?></span></div><div class="kpi-value" data-count="<?= $parType['Produit agricole'] ?>"><?= $parType['Produit agricole'] ?></div><div class="kpi-foot">traitements, eau, etc.</div></div>
</div>

<div class="toolbar">
  <p class="muted"><b><?= $nb ?></b> ressource<?= $nb > 1 ? 's' : '' ?> <?= $filtresActifs ? 'correspondant à votre recherche' : 'au total' ?></p>
</div>

<form class="card filters" method="get" action="mesRessources.php" role="search" aria-label="Rechercher dans mes ressources">
  <input type="hidden" name="tri" value="<?= h($f['tri']) ?>">
  <input type="hidden" name="ordre" value="<?= h($f['ordre']) ?>">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label>
      <input type="search" id="q" name="q" value="<?= h($f['q']) ?>" maxlength="100" placeholder="Nom, type, activité…"></div>
    <div><label for="type">Type</label>
      <select id="type" name="type">
        <option value="">Tous</option>
        <?php foreach (RessourceController::$TYPES as $t): ?>
          <option value="<?= h($t) ?>" <?= $f['type'] === $t ? 'selected' : '' ?>><?= h($t) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label for="activite">Activité</label>
      <select id="activite" name="activite">
        <option value="">Toutes</option>
        <?php foreach ($activites as $o): ?>
          <option value="<?= h($o['v']) ?>" <?= (int)$o['v'] === $f['activite'] ? 'selected' : '' ?>><?= h($o['l']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="mesRessources.php">Réinitialiser</a>
  </div>
</form>

<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr>
        <th scope="col" aria-sort="<?= RechercheHelper::ariaSort('nom', $f['tri'], $f['ordre']) ?>"><?= RechercheHelper::lienTri('mesRessources.php', 'nom', 'Ressource', $f['tri'], $f['ordre'], $params) ?></th>
        <th scope="col" aria-sort="<?= RechercheHelper::ariaSort('type', $f['tri'], $f['ordre']) ?>"><?= RechercheHelper::lienTri('mesRessources.php', 'type', 'Type', $f['tri'], $f['ordre'], $params) ?></th>
        <th scope="col" aria-sort="<?= RechercheHelper::ariaSort('activite', $f['tri'], $f['ordre']) ?>"><?= RechercheHelper::lienTri('mesRessources.php', 'activite', 'Activité', $f['tri'], $f['ordre'], $params) ?></th>
        <th scope="col">Date prévue</th>
        <th scope="col" aria-sort="<?= RechercheHelper::ariaSort('quantite', $f['tri'], $f['ordre']) ?>"><?= RechercheHelper::lienTri('mesRessources.php', 'quantite', 'Quantité nécessaire', $f['tri'], $f['ordre'], $params) ?></th>
      </tr></thead>
      <tbody>
      <?php if (!$ress): ?><tr><td colspan="5" class="empty-row"><?= $filtresActifs ? 'Aucune ressource ne correspond à votre recherche.' : 'Aucune ressource prévue.' ?></td></tr><?php endif; ?>
      <?php foreach ($ress as $r): ?>
        <tr>
          <td><b><?= h($r['nom']) ?></b></td>
          <td><div class="sym-tags"><span class="sym-tag"><?= h($r['type_ressource']) ?></span></div></td>
          <td><?= h($r['activite']) ?></td>
          <td><?= h(date('d/m/Y', strtotime($r['date_prevue']))) ?></td>
          <td><?= h(rtrim(rtrim(number_format((float)$r['quantite_necessaire'], 2, ',', ' '), '0'), ',') . ' ' . $r['unite']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
