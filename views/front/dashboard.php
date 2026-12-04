<?php
$first = $currentUser->getPrenom() ?: $currentUser->getUsername();
$hasIrr = array_sum($irrigation) > 0;
$alertIco = ['canicule' => 'sun', 'gel' => 'sparkle', 'vent' => 'water', 'pluie' => 'drop', 'sechesse' => 'sun'];
?>
<section class="welcome">
  <div>
    <h1><?= e(greeting()) ?> <em><?= e($first) ?></em> !</h1>
    <p>Voici un aperçu de votre exploitation aujourd'hui, calculé à partir de vos données.</p>
    <div class="w-actions">
      <?php if (route_exists('exploitation_create')): ?><a class="btn btn-gold btn-sm" href="<?= e(url('exploitation_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Ajouter une exploitation</a><?php endif; ?>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('consultation_create')) ?>"><svg class="ico"><use href="#i-chat"/></svg>Demander un avis</a>
    </div>
  </div>
  <div class="w-side">
    <span class="date-pill"><svg class="ico"><use href="#i-calendar"/></svg><?= e(ucfirst(fr_date_long())) ?></span>
    <?= illustration('auth-plant.jpg', '', 664, 882, 'w-art') ?>
  </div>
</section>

<div class="kpis stagger">
  <a class="kpi" href="<?= e(url('exploitations')) ?>">
    <div class="kpi-top"><span class="kpi-label">Exploitations</span><span class="kpi-ico"><svg class="ico"><use href="#i-farm"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $stats['exploitations'] ?>"><?= (int) $stats['exploitations'] ?></div>
    <div class="kpi-foot">Voir mes exploitations <svg class="ico xs"><use href="#i-arrow"/></svg></div>
  </a>
  <div class="kpi tone-gold">
    <div class="kpi-top"><span class="kpi-label">Parcelles</span><span class="kpi-ico"><svg class="ico"><use href="#i-leaf"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $stats['parcelles'] ?>"><?= (int) $stats['parcelles'] ?></div>
    <div class="kpi-foot"><?= $stats['parcelles'] > 0 ? e(num_fr($stats['surface'], 2)) . ' ha en parcelles' : 'Module parcelles à venir' ?></div>
  </div>
  <div class="kpi tone-water">
    <div class="kpi-top"><span class="kpi-label">Surface totale</span><span class="kpi-ico"><svg class="ico"><use href="#i-field"/></svg></span></div>
    <div class="kpi-value"><span data-count="<?= e((string) round($stats['surface_declaree'], 2)) ?>" data-dec="2"><?= e(num_fr($stats['surface_declaree'], 2)) ?></span><small>ha</small></div>
    <div class="kpi-foot">Superficie déclarée des exploitations</div>
  </div>
  <a class="kpi tone-violet" href="<?= e(url('consultations')) ?>">
    <div class="kpi-top"><span class="kpi-label">Demandes d'avis</span><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $stats['demandes'] ?>"><?= (int) $stats['demandes'] ?></div>
    <div class="kpi-foot"><?php if ($stats['reponses'] > 0): ?><span class="trend up"><?= (int) $stats['reponses'] ?> réponse<?= $stats['reponses'] > 1 ? 's' : '' ?></span> à lire<?php else: ?>en attente ou en cours<?php endif; ?></div>
  </a>
</div>

<div class="dash">

  <div class="c-8 stack">
    <section class="card">
      <div class="card-head"><div><h2>Mes exploitations</h2><p><?= (int) $stats['exploitations'] ?> exploitation<?= $stats['exploitations'] > 1 ? 's' : '' ?> · <?= e(num_fr($stats['surface_declaree'], 2)) ?> ha</p></div>
        <a class="link" href="<?= e(url('exploitations')) ?>">Tout voir <svg class="ico"><use href="#i-arrow"/></svg></a></div>
      <div class="farm-cards">
        <?php foreach ($exploitations as $x): ?>
          <a class="farm" href="<?= e(url('exploitation_show', ['id' => $x['id']])) ?>">
            <div class="fa-top"><span class="fa-ico"><svg class="ico"><use href="#i-farm"/></svg></span><span class="badge badge-agriculteur"><?= e($x['gouvernorat']) ?></span></div>
            <h3><?= e($x['nom']) ?></h3>
            <span class="fa-loc"><svg class="ico"><use href="#i-pin"/></svg><?= e($x['localite'] ?: $x['gouvernorat']) ?></span>
            <div class="fa-stats"><div><b><?= e(num_fr($x['superficie_ha'], 2)) ?></b><span>hectares</span></div><div><b><?= (int) $x['nb_parcelles'] ?></b><span>parcelle<?= $x['nb_parcelles'] > 1 ? 's' : '' ?></span></div></div>
          </a>
        <?php endforeach; ?>
        <?php if (route_exists('exploitation_create')): ?>
          <a class="farm add" href="<?= e(url('exploitation_create')) ?>"><div><span class="fa-ico"><svg class="ico"><use href="#i-plus"/></svg></span><b>Ajouter une exploitation</b><br><span class="small">Nom, localisation, superficie</span></div></a>
        <?php endif; ?>
      </div>
    </section>

    <div class="dash" style="gap:20px">
      <section class="card c-6 keep">
        <div class="card-head"><div><h2>Répartition des surfaces</h2><p>Superficie par exploitation (ha)</p></div></div>
        <?php if ($exploitations): ?>
          <?= chart_hbars(array_combine(array_column($exploitations, 'nom'), array_map(fn($x) => (float) $x['superficie_ha'], $exploitations)), 'ha') ?>
        <?php else: ?>
          <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-field"/></svg></span><b>Aucune exploitation</b>Ajoutez votre première exploitation pour voir sa répartition.</div>
        <?php endif; ?>
      </section>
      <section class="card c-6 keep">
        <div class="card-head"><div><h2>Suivi de l'irrigation</h2><p>Volumes réalisés (m³), 6 derniers mois</p></div><span class="badge badge-info"><svg class="ico xs"><use href="#i-drop"/></svg> eau</span></div>
        <?php $chart = chart_line($months, [['name' => 'Volume', 'color' => '#3a9bd1', 'values' => $irrigation]], 210); ?>
        <?php if ($hasIrr): ?><?= $chart ?>
        <?php else: ?>
          <div class="chart-empty"><?= $chart ?><div class="ce-msg"><div><b>Pas encore d'irrigation enregistrée</b>Le graphique se remplira avec vos irrigations.</div></div></div>
        <?php endif; ?>
      </section>
    </div>

    <section class="card">
      <div class="card-head"><div><h2>Mes demandes d'avis</h2><p>Vos échanges avec les experts agricoles</p></div>
        <a class="btn btn-soft btn-sm" href="<?= e(url('consultation_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvelle demande</a></div>
      <?php if (!$consultations): ?>
        <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-chat"/></svg></span><b>Une question sur vos cultures ?</b><?= (int) $experts ?> expert<?= $experts > 1 ? 's' : '' ?> disponible<?= $experts > 1 ? 's' : '' ?> pour vous conseiller.</div>
      <?php else: foreach ($consultations as $c): ?>
        <a class="req" href="<?= e(url('consultation_show', ['id' => $c['id']])) ?>">
          <span class="kpi-ico" style="width:40px;height:40px"><svg class="ico"><use href="#i-chat"/></svg></span>
          <div class="r-main"><b><?= e($c['sujet']) ?></b>
            <div class="r-meta"><span><svg class="ico"><use href="#i-clock"/></svg><?= e(time_ago($c['created_at'])) ?></span><span><svg class="ico"><use href="#i-expert"/></svg><?= e(trim(($c['sp_prenom'] ?? '') . ' ' . ($c['sp_nom'] ?? '')) ?: 'Tous les experts') ?></span></div></div>
          <span class="badge badge-<?= e(consultation_statut_badge($c['statut'])) ?>"><?= e(consultation_statut_label($c['statut'])) ?></span>
        </a>
      <?php endforeach; endif; ?>
    </section>
  </div>

  <aside class="c-4 stack">
    <section class="card">
      <div class="card-head"><h2>Raccourcis</h2></div>
      <div class="shortcuts">
        <?php foreach ([
          ['exploitation_create', 'plus', 'Nouvelle exploitation', 'Enregistrer'],
          ['specialists', 'expert', 'Trouver un spécialiste', 'Annuaire'],
          ['consultation_create', 'chat', 'Demander un avis', 'À un expert'],
          ['profil', 'user', 'Mon profil', 'Coordonnées'],
          ['irrigations', 'drop', 'Irrigation', 'Planifier'],
          ['diagnostics', 'scan', 'Diagnostic', 'Photo'],
        ] as [$r, $ic, $l, $s]): if (!route_exists($r)) { continue; } ?>
          <a class="shortcut" href="<?= e(url($r)) ?>"><span class="s-ico"><svg class="ico"><use href="#i-<?= e($ic) ?>"/></svg></span><?= e($l) ?><small><?= e($s) ?></small></a>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="card">
      <div class="card-head"><div><h2>Alertes importantes</h2><p>7 derniers jours</p></div><span class="kpi-ico tone-gold" style="width:36px;height:36px;background:var(--gold-100);color:#b07a07"><svg class="ico"><use href="#i-alert"/></svg></span></div>
      <?php if (!$alertes): ?>
        <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-check-circle"/></svg></span><b>Aucune alerte</b>Rien à signaler sur vos exploitations.</div>
      <?php else: foreach ($alertes as $a): ?>
        <div class="alert-card lvl-<?= e($a['niveau']) ?>"><span class="ac-ico"><svg class="ico"><use href="#i-<?= e($alertIco[$a['type']] ?? 'alert') ?>"/></svg></span>
          <div><b><?= e($a['message']) ?></b><span><?= e($a['exploitation']) ?> · <?= e(date('d/m/Y', strtotime($a['date_alerte']))) ?></span></div></div>
      <?php endforeach; endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><h2>Dernières notifications</h2><a class="link" href="<?= e(url('notifications')) ?>">Tout voir <svg class="ico"><use href="#i-arrow"/></svg></a></div>
      <?php if (!$notifs): ?>
        <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-bell"/></svg></span><b>Aucune notification</b>Vous êtes à jour.</div>
      <?php else: ?>
        <ul class="feed"><?php foreach ($notifs as $n): ?>
          <li class="<?= (int) $n['lu'] === 0 ? 'unread' : '' ?>"><span class="f-ico"><svg class="ico"><use href="#i-<?= e(notif_type_icon($n['type'])) ?>"/></svg></span>
            <div class="f-main"><b><?= e($n['titre']) ?></b><span><?= e(time_ago($n['created_at'])) ?></span></div></li>
        <?php endforeach; ?></ul>
      <?php endif; ?>
    </section>

    <section class="promo">
      <h3>Besoin d'un conseil ?</h3>
      <p>Des experts agricoles vous répondent depuis votre espace.</p>
      <a class="btn btn-primary btn-sm" href="<?= e(url('specialists')) ?>">Trouver un spécialiste</a>
      <?= illustration('auth-plant.jpg', '', 664, 882) ?>
    </section>
  </aside>
</div>
