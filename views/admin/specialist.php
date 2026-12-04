<div class="page-head">
  <div><h1><?= e(greeting()) ?>, <?= e($currentUser->getPrenom() ?: $currentUser->getUsername()) ?></h1><p>Votre activité de conseil · <?= e(fr_date_long()) ?></p></div>
  <a class="btn btn-primary btn-sm" href="<?= e(url('expert_requests')) ?>"><svg class="ico"><use href="#i-inbox"/></svg>Traiter les demandes</a>
</div>

<?php if (!$profil): ?>
<div class="alert alert-warn"><svg class="ico sm"><use href="#i-alert"/></svg><div>Votre profil professionnel n'est pas encore renseigné : <a href="<?= e(url('specialist_profile')) ?>">complétez-le</a> pour apparaître dans l'annuaire des agriculteurs.</div></div>
<?php endif; ?>

<div class="kpis stagger">
  <a class="kpi tone-gold" href="<?= e(url('expert_requests', ['tab' => 'ouvertes'])) ?>">
    <div class="kpi-top"><span class="kpi-label">Demandes à traiter</span><span class="kpi-ico"><svg class="ico"><use href="#i-inbox"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $stats['ouvertes'] ?>"><?= (int) $stats['ouvertes'] ?></div>
    <div class="kpi-foot">en attente d'un expert</div>
  </a>
  <a class="kpi tone-water" href="<?= e(url('expert_requests', ['tab' => 'miennes'])) ?>">
    <div class="kpi-top"><span class="kpi-label">Consultations en cours</span><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $stats['en_cours'] ?>"><?= (int) $stats['en_cours'] ?></div>
    <div class="kpi-foot">prises en charge par vous</div>
  </a>
  <a class="kpi" href="<?= e(url('expert_history')) ?>">
    <div class="kpi-top"><span class="kpi-label">Réponses envoyées</span><span class="kpi-ico"><svg class="ico"><use href="#i-send"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $stats['repondues'] ?>"><?= (int) $stats['repondues'] ?></div>
    <div class="kpi-foot"><?= (int) $stats['suivis'] ?> agriculteur<?= $stats['suivis'] > 1 ? 's' : '' ?> accompagné<?= $stats['suivis'] > 1 ? 's' : '' ?></div>
  </a>
  <div class="kpi tone-violet">
    <div class="kpi-top"><span class="kpi-label">Diagnostics à valider</span><span class="kpi-ico"><svg class="ico"><use href="#i-scan"/></svg></span></div>
    <div class="kpi-value" data-count="<?= (int) $stats['attente'] ?>"><?= (int) $stats['attente'] ?></div>
    <div class="kpi-foot"><?= (int) $stats['valides'] ?> traité<?= $stats['valides'] > 1 ? 's' : '' ?> par vous · <?= (int) $stats['total'] ?> au total</div>
  </div>
</div>

<div class="dash">
  <div class="c-7 stack">
  <section class="card">
    <div class="card-head"><div><h2>Demandes prioritaires</h2><p>Urgentes d'abord, puis les plus récentes</p></div><a class="link" href="<?= e(url('expert_requests')) ?>">Toutes les demandes <svg class="ico"><use href="#i-arrow"/></svg></a></div>
    <?php if (!$queue): ?>
      <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-check-circle"/></svg></span><b>Aucune demande en attente</b>Les nouvelles demandes des agriculteurs apparaîtront ici.</div>
    <?php else: foreach ($queue as $q): $nm = trim(($q['prenom'] ?? '') . ' ' . ($q['nom'] ?? '')) ?: $q['username']; ?>
      <a class="req <?= $q['priorite'] === 'urgente' ? 'urgent' : '' ?>" href="<?= e(url('expert_request', ['id' => $q['id']])) ?>">
        <span class="av"><?= e(initial($nm)) ?></span>
        <div class="r-main"><b><?= e($q['sujet']) ?></b>
          <div class="r-meta"><span><svg class="ico"><use href="#i-user"/></svg><?= e($nm) ?></span><?php if ($q['exploitation_nom']): ?><span><svg class="ico"><use href="#i-farm"/></svg><?= e($q['exploitation_nom']) ?></span><?php endif; ?>
            <span><svg class="ico"><use href="#i-pin"/></svg><?= e($q['gouvernorat'] ?: '—') ?></span><span><svg class="ico"><use href="#i-clock"/></svg><?= e(time_ago($q['created_at'])) ?></span></div></div>
        <div style="display:grid;gap:6px;justify-items:end"><span class="badge badge-<?= e(consultation_statut_badge($q['statut'])) ?>"><?= e(consultation_statut_label($q['statut'])) ?></span><?php if ($q['priorite'] === 'urgente'): ?><span class="badge badge-danger">Urgent</span><?php endif; ?></div>
      </a>
    <?php endforeach; endif; ?>
  </section>
  <section class="card">
    <div class="card-head"><div><h2>Mon activité</h2><p>6 derniers mois</p></div><?= chart_legend($activity) ?></div>
    <?= chart_line($months, $activity) ?>
  </section>
  </div>
  <aside class="c-5 stack">
    <section class="card">
      <div class="card-head"><div><h2>Mon profil expert</h2><p>Visible par les agriculteurs</p></div><a class="link" href="<?= e(url('specialist_profile')) ?>">Modifier <svg class="ico"><use href="#i-arrow"/></svg></a></div>
      <?php if ($profil): ?>
        <div class="cell-user" style="margin-bottom:16px"><span class="av lg r-specialiste"><?= e(initial($currentUser->getFullName())) ?></span><div><b style="font-size:16px"><?= e($currentUser->getFullName()) ?></b><small><?= e($profil['specialite']) ?></small></div></div>
        <dl class="meta-list">
          <div><dt>Expérience</dt><dd><?= (int) $profil['annees_experience'] ?> an<?= $profil['annees_experience'] > 1 ? 's' : '' ?></dd></div>
          <div><dt>Zone</dt><dd><?= e($profil['zone_gouvernorat'] ?: 'Toute la Tunisie') ?></dd></div>
          <div><dt>Disponibilité</dt><dd><span class="badge badge-<?= (int) $profil['disponible'] === 1 ? 'ok' : 'warn' ?>"><?= (int) $profil['disponible'] === 1 ? 'Disponible' : 'Indisponible' ?></span></dd></div>
        </dl>
      <?php else: ?><div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-expert"/></svg></span><b>Profil à compléter</b><a class="btn btn-primary btn-sm" href="<?= e(url('specialist_profile')) ?>">Compléter</a></div><?php endif; ?>
    </section>
    <section class="card">
      <div class="card-head"><h2>Notifications</h2><a class="link" href="<?= e(url('notifications')) ?>">Tout voir <svg class="ico"><use href="#i-arrow"/></svg></a></div>
      <?php if (!$notifs): ?><div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-bell"/></svg></span><b>Vous êtes à jour</b></div>
      <?php else: ?><ul class="feed"><?php foreach ($notifs as $n): ?>
        <li class="<?= (int) $n['lu'] === 0 ? 'unread' : '' ?>"><span class="f-ico"><svg class="ico"><use href="#i-<?= e(notif_type_icon($n['type'])) ?>"/></svg></span><div class="f-main"><b><?= e($n['titre']) ?></b><span><?= e(time_ago($n['created_at'])) ?></span></div></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="card">
    <div class="card-head"><div><h2>Mes consultations par thème</h2><p>Toutes périodes</p></div></div>
    <?php if ($byCat): ?><?= chart_donut($byCat, null, 'demandes') ?>
    <?php else: ?><div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-pie"/></svg></span><b>Pas encore de consultation</b>Prenez en charge une demande pour démarrer.</div><?php endif; ?>
  </section>
  </aside>

  <section class="card c-12">
    <div class="card-head"><div><h2>Données agricoles</h2><p>Consultation en lecture seule des exploitations</p></div></div>
    <div class="shortcuts" style="grid-template-columns:repeat(4,1fr)">
      <a class="shortcut" href="<?= e(url('agri_data')) ?>"><span class="s-ico"><svg class="ico"><use href="#i-users"/></svg></span><?= (int) $stats['agriculteurs'] ?> agriculteurs actifs<small>Parcourir les fiches</small></a>
      <a class="shortcut" href="<?= e(url('agri_data', ['sort' => 'surface', 'dir' => 'desc'])) ?>"><span class="s-ico"><svg class="ico"><use href="#i-farm"/></svg></span><?= (int) $stats['exploitations'] ?> exploitations<small>Triées par surface</small></a>
      <a class="shortcut" href="<?= e(url('expert_history')) ?>"><span class="s-ico"><svg class="ico"><use href="#i-history"/></svg></span>Historique<small>Mes interventions</small></a>
      <a class="shortcut" href="<?= e(url('specialist_profile')) ?>"><span class="s-ico"><svg class="ico"><use href="#i-expert"/></svg></span>Profil professionnel<small>Spécialité, zone</small></a>
    </div>
  </section>
</div>
