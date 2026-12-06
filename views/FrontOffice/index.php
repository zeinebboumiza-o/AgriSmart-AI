<?php
require_once __DIR__ . '/../../Controller/ActiviteController.php';
require_once __DIR__ . '/../../Controller/RecolteController.php';
require_once __DIR__ . '/../../Controller/RessourceController.php';
$acts = (new ActiviteController())->liste();
$recs = (new RecolteController())->liste();
$ress = (new RessourceController())->liste();
$today = date('Y-m-d');
$prochaines = array_values(array_filter($acts, fn($a) => $a['date_prevue'] >= $today && $a['statut'] !== 'Terminée'));
$prochaine = $prochaines[0] ?? null;
$alerte = null;
foreach ($prochaines as $a) {
    if ($a['type_activite'] === 'Irrigation' && strtotime($a['date_prevue']) <= strtotime('+3 days')) { $alerte = $a; break; }
}
$parParcelle = [];
foreach ($recs as $r) { $k = $r['parcelle'] ?? 'Sans parcelle'; $parParcelle[$k] = ($parParcelle[$k] ?? 0) + (float)$r['quantite']; }
$max = $parParcelle ? max($parParcelle) : 1;
$title = 'Mon exploitation';
$currentPage = 'accueil';
include __DIR__ . '/header.php';
?>
<section class="welcome">
  <div>
    <h1>Bonjour <em><?= h($nomUtilisateur) ?></em> !</h1>
    <p>Voici un aperçu de votre exploitation aujourd'hui, calculé à partir de vos activités et de vos récoltes.</p>
    <div class="w-actions">
      <a class="btn btn-gold btn-sm" href="mesActivites.php"><?= ico('calendar') ?>Mes activités</a>
      <a class="btn btn-ghost btn-sm" href="mesRessources.php"><?= ico('flask') ?>Mes ressources</a>
      <a class="btn btn-ghost btn-sm" href="mesRecoltes.php"><?= ico('sprout') ?>Mes récoltes</a>
    </div>
  </div>
  <div class="w-side"><span class="date-pill"><?= ico('calendar') ?><?= h(ucfirst(dateLongue())) ?></span></div>
</section>

<div class="kpis stagger">
  <a class="kpi tone-gold" href="mesActivites.php">
    <div class="kpi-top"><span class="kpi-label">Prochaine activité</span><span class="kpi-ico"><?= ico('clock') ?></span></div>
    <div class="kpi-value" style="font-size:24px"><?= $prochaine ? h($prochaine['type_activite']) : 'Aucune' ?></div>
    <div class="kpi-foot"><?= $prochaine ? h(date('d/m/Y', strtotime($prochaine['date_prevue']))) : 'rien de planifié' ?></div>
  </a>
  <a class="kpi tone-water" href="mesActivites.php">
    <div class="kpi-top"><span class="kpi-label">Activités à venir</span><span class="kpi-ico"><?= ico('calendar') ?></span></div>
    <div class="kpi-value" data-count="<?= count($prochaines) ?>"><?= count($prochaines) ?></div>
    <div class="kpi-foot">à réaliser prochainement</div>
  </a>
  <a class="kpi" href="mesRecoltes.php">
    <div class="kpi-top"><span class="kpi-label">Dernière récolte</span><span class="kpi-ico"><?= ico('sprout') ?></span></div>
    <div class="kpi-value" style="font-size:24px"><?= $recs ? h($recs[0]['quantite'] . ' ' . $recs[0]['unite']) : '—' ?></div>
    <div class="kpi-foot"><?= $recs ? h($recs[0]['parcelle'] ?? '') : 'aucune récolte' ?></div>
  </a>
  <a class="kpi tone-violet" href="mesRessources.php">
    <div class="kpi-top"><span class="kpi-label">Ressources prévues</span><span class="kpi-ico"><?= ico('flask') ?></span></div>
    <div class="kpi-value" data-count="<?= count($ress) ?>"><?= count($ress) ?></div>
    <div class="kpi-foot">engrais, semences, produits</div>
  </a>
</div>
<?php if ($alerte): ?>
<div class="alert alert-warn"><?= ico('drop') ?><div><b>Alerte irrigation</b> · arrosage prévu le <?= h(date('d/m/Y', strtotime($alerte['date_prevue']))) ?><?= !empty($alerte['parcelle']) ? ' - ' . h($alerte['parcelle']) : '' ?></div></div>
<?php endif; ?>

<div class="dash">
  <div class="c-6">
    <section class="card">
      <div class="card-head"><div><h2>Prochains travaux</h2><p><?= count($prochaines) ?> activité<?= count($prochaines) > 1 ? 's' : '' ?> à venir</p></div>
        <a class="link" href="mesActivites.php">Tout voir <?= ico('arrow') ?></a></div>
      <?php if ($prochaines): ?>
      <ul class="feed">
        <?php foreach (array_slice($prochaines, 0, 5) as $a): ?>
          <li>
            <span class="f-ico"><?= ico($a['type_activite'] === 'Irrigation' ? 'drop' : 'leaf') ?></span>
            <div class="f-main"><b><?= h($a['type_activite']) ?></b><span><?= h($a['parcelle'] ?? '') ?></span></div>
            <span class="f-time"><?= h(date('d/m/Y', strtotime($a['date_prevue']))) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <div class="empty-state"><span class="es-ico"><?= ico('calendar') ?></span><b>Aucun travail prévu</b>Les prochaines activités apparaîtront ici.</div>
      <?php endif; ?>
    </section>
  </div>
  <div class="c-6">
    <section class="card">
      <div class="card-head"><div><h2>Récoltes par parcelle</h2><p>Quantités cumulées</p></div>
        <a class="link" href="mesRecoltes.php">Tout voir <?= ico('arrow') ?></a></div>
      <?php if ($parParcelle): ?>
      <ul class="hbars">
        <?php foreach ($parParcelle as $p => $q): ?>
          <li><div class="hb-top"><span><?= h($p) ?></span><b><?= h($q) ?></b></div><div class="hb-track"><i style="--w:<?= round($q / $max * 100) ?>%"></i></div></li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <div class="empty-state"><span class="es-ico"><?= ico('sprout') ?></span><b>Aucune récolte enregistrée</b>Vos récoltes apparaîtront ici.</div>
      <?php endif; ?>
    </section>
  </div>
  <div class="c-12">
    <section class="card">
      <div class="card-head"><div><h2>Ressources à prévoir</h2><p><?= count($ress) ?> ressource<?= count($ress) > 1 ? 's' : '' ?> liée<?= count($ress) > 1 ? 's' : '' ?> à vos activités</p></div>
        <a class="link" href="mesRessources.php">Tout voir <?= ico('arrow') ?></a></div>
      <?php if ($ress): ?>
      <ul class="feed">
        <?php foreach (array_slice($ress, 0, 5) as $r): ?>
          <li>
            <span class="f-ico"><?= ico($r['type_ressource'] === 'Semence' ? 'sprout' : ($r['type_ressource'] === 'Engrais' ? 'leaf' : 'flask')) ?></span>
            <div class="f-main"><b><?= h($r['nom']) ?></b><span><?= h($r['type_ressource']) ?> · <?= h($r['activite']) ?></span></div>
            <span class="f-time"><?= h(rtrim(rtrim(number_format((float)$r['quantite_necessaire'], 2, ',', ' '), '0'), ',') . ' ' . $r['unite']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <div class="empty-state"><span class="es-ico"><?= ico('flask') ?></span><b>Aucune ressource prévue</b>Les ressources de vos activités apparaîtront ici.</div>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
