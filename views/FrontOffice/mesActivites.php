<?php
require_once __DIR__ . '/../../Controller/ActiviteController.php';
$ctrl = new ActiviteController();
$f = ActiviteController::criteres($_GET);
$acts = $ctrl->rechercher($f);
$parcelles = $ctrl->options()['id_parcelle_culture'];
$filtresActifs = ($f['q'] !== '' || $f['type'] !== '' || $f['statut'] !== '' || $f['parcelle'] > 0 || $f['du'] !== '' || $f['au'] !== '');
$nb = count($acts);
$tous = $ctrl->liste();
$cpt = ['Planifiée' => 0, 'En cours' => 0, 'Terminée' => 0];
foreach ($tous as $__a) { if (isset($cpt[$__a['statut']])) { $cpt[$__a['statut']]++; } }
$__today = date('Y-m-d');
$aVenir = count(array_filter($tous, fn($a) => $a['date_prevue'] >= $__today && $a['statut'] !== 'Terminée'));
$title = 'Mes activités';
$currentPage = 'activites';
include __DIR__ . '/header.php';
?>
<div class="kpis stagger">
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Planifiées</span><span class="kpi-ico"><?= ico('clock') ?></span></div><div class="kpi-value" data-count="<?= $cpt['Planifiée'] ?>"><?= $cpt['Planifiée'] ?></div><div class="kpi-foot">en attente de réalisation</div></div>
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">En cours</span><span class="kpi-ico"><?= ico('tractor') ?></span></div><div class="kpi-value" data-count="<?= $cpt['En cours'] ?>"><?= $cpt['En cours'] ?></div><div class="kpi-foot">travaux en réalisation</div></div>
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Terminées</span><span class="kpi-ico"><?= ico('check-circle') ?></span></div><div class="kpi-value" data-count="<?= $cpt['Terminée'] ?>"><?= $cpt['Terminée'] ?></div></div>
  <div class="kpi tone-violet"><div class="kpi-top"><span class="kpi-label">À venir</span><span class="kpi-ico"><?= ico('calendar') ?></span></div><div class="kpi-value" data-count="<?= $aVenir ?>"><?= $aVenir ?></div><div class="kpi-foot">activités non terminées</div></div>
</div>

<div class="toolbar">
  <p class="muted"><b><?= $nb ?></b> activité<?= $nb > 1 ? 's' : '' ?> <?= $filtresActifs ? 'correspondant à votre recherche' : 'au total' ?></p>
</div>

<form class="card filters" method="get" action="mesActivites.php" role="search" aria-label="Rechercher dans mes activités">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label>
      <input type="search" id="q" name="q" value="<?= h($f['q']) ?>" maxlength="100" placeholder="Description, type, parcelle, culture…"></div>
    <div><label for="type">Type</label>
      <select id="type" name="type">
        <option value="">Tous</option>
        <?php foreach (ActiviteController::$TYPES as $t): ?>
          <option value="<?= h($t) ?>" <?= $f['type'] === $t ? 'selected' : '' ?>><?= h($t) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><label for="statut">Statut</label>
      <select id="statut" name="statut">
        <option value="">Tous</option>
        <?php foreach (ActiviteController::$STATUTS as $s): ?>
          <option value="<?= h($s) ?>" <?= $f['statut'] === $s ? 'selected' : '' ?>><?= h($s) ?></option>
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
    <div><label for="tri">Trier par</label>
      <select id="tri" name="tri">
        <option value="date" <?= $f['tri'] === 'date' ? 'selected' : '' ?>>Date prévue</option>
        <option value="type" <?= $f['tri'] === 'type' ? 'selected' : '' ?>>Type</option>
        <option value="statut" <?= $f['tri'] === 'statut' ? 'selected' : '' ?>>Statut</option>
        <option value="parcelle" <?= $f['tri'] === 'parcelle' ? 'selected' : '' ?>>Parcelle / Culture</option>
      </select></div>
    <div><label for="ordre">Ordre</label>
      <select id="ordre" name="ordre">
        <option value="asc" <?= $f['ordre'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
        <option value="desc" <?= $f['ordre'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
      </select></div>
    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="mesActivites.php">Réinitialiser</a>
  </div>
</form>
<?php if ($f['erreur'] !== ''): ?><div class="alert alert-warn" role="alert"><?= h($f['erreur']) ?></div><?php endif; ?>

<div class="card">
  <div class="table-wrap">
    <table class="users-table">
      <thead><tr><th>Date</th><th>Culture / parcelle</th><th>Type</th><th>Description</th><th>Statut</th></tr></thead>
      <tbody>
      <?php if (!$acts): ?><tr><td colspan="5" class="empty-row"><?= $filtresActifs ? 'Aucune activité ne correspond à votre recherche.' : 'Aucune activité enregistrée.' ?></td></tr><?php endif; ?>
      <?php foreach ($acts as $a): ?>
        <tr>
          <td><?= h(date('d/m/Y', strtotime($a['date_prevue']))) ?></td>
          <td><b><?= h($a['parcelle'] ?? '—') ?></b></td>
          <td><div class="sym-tags"><span class="sym-tag"><?= h($a['type_activite']) ?></span></div></td>
          <td class="muted"><?= h($a['description']) ?></td>
          <td><span class="badge <?= h(badgeClass($a['statut'])) ?>"><?= h($a['statut']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
