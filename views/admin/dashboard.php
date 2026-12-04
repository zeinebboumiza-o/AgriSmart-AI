<div class="page-head">
  <div><h1>Tableau de bord</h1><p>Vue d'ensemble de l'activité de la plateforme · <?= e(fr_date_long()) ?></p></div>
  <div class="chip-row">
    <a class="btn btn-ghost btn-sm" href="<?= e(url('admin_reports')) ?>"><svg class="ico"><use href="#i-report"/></svg>Rapports</a>
    <a class="btn btn-primary btn-sm" href="<?= e(url('user_create')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Nouvel utilisateur</a>
  </div>
</div>

<div class="dash" style="margin-bottom:22px">
  <div class="c-8">
    <div class="kpis stagger" style="grid-template-columns:repeat(2,1fr);margin:0">
      <a class="kpi" href="<?= e(url('users')) ?>">
        <div class="kpi-top"><span class="kpi-ico"><svg class="ico"><use href="#i-users"/></svg></span><span class="trend <?= $stats['users_new'] > 0 ? 'up' : 'flat' ?>"><svg class="ico"><use href="#i-up"/></svg>+<?= (int) $stats['users_new'] ?> ce mois</span></div>
        <div class="kpi-label">Comptes utilisateurs</div>
        <div class="kpi-value" data-count="<?= (int) $stats['users'] ?>"><?= (int) $stats['users'] ?></div>
        <div class="kpi-foot"><?= (int) $stats['agriculteurs'] ?> agriculteurs · <?= (int) $stats['specialistes'] ?> experts · <?= (int) $stats['admins'] ?> admin<?= $stats['admins'] > 1 ? 's' : '' ?></div>
      </a>
      <a class="kpi tone-gold" href="<?= e(url('admin_exploitations')) ?>">
        <div class="kpi-top"><span class="kpi-ico"><svg class="ico"><use href="#i-farm"/></svg></span><span class="trend <?= $stats['exploitations_new'] > 0 ? 'up' : 'flat' ?>"><svg class="ico"><use href="#i-up"/></svg>+<?= (int) $stats['exploitations_new'] ?> / 30 j</span></div>
        <div class="kpi-label">Exploitations enregistrées</div>
        <div class="kpi-value" data-count="<?= (int) $stats['exploitations'] ?>"><?= (int) $stats['exploitations'] ?></div>
        <div class="kpi-foot"><?= e(num_fr($stats['surface'], 1)) ?> ha déclarés · <?= (int) $stats['parcelles'] ?> parcelles</div>
      </a>
      <a class="kpi tone-water" href="<?= e(url('admin_experts')) ?>">
        <div class="kpi-top"><span class="kpi-ico"><svg class="ico"><use href="#i-expert"/></svg></span><?php if ($stats['experts_attente'] > 0): ?><span class="trend warn"><?= (int) $stats['experts_attente'] ?> à valider</span><?php endif; ?></div>
        <div class="kpi-label">Experts actifs</div>
        <div class="kpi-value" data-count="<?= (int) $stats['specialistes'] ?>"><?= (int) $stats['specialistes'] ?></div>
        <div class="kpi-foot"><?= (int) $stats['suspendus'] ?> compte<?= $stats['suspendus'] > 1 ? 's' : '' ?> suspendu<?= $stats['suspendus'] > 1 ? 's' : '' ?> au total</div>
      </a>
      <a class="kpi tone-red" href="<?= e(url('admin_consultations', ['statut' => 'en_attente'])) ?>">
        <div class="kpi-top"><span class="kpi-ico"><svg class="ico"><use href="#i-chat"/></svg></span><span class="trend <?= $stats['cons_attente'] > 0 ? 'warn' : 'up' ?>"><?= $stats['cons_attente'] > 0 ? 'à traiter' : 'à jour' ?></span></div>
        <div class="kpi-label">Demandes en attente</div>
        <div class="kpi-value" data-count="<?= (int) $stats['cons_attente'] ?>"><?= (int) $stats['cons_attente'] ?></div>
        <div class="kpi-foot"><?= (int) $stats['cons_total'] ?> consultation<?= $stats['cons_total'] > 1 ? 's' : '' ?> au total · <?= (int) $stats['diagnostics'] ?> diagnostic<?= $stats['diagnostics'] > 1 ? 's' : '' ?></div>
      </a>
    </div>
  </div>
  <div class="c-4">
    <div class="promo" style="height:100%">
      <h3>Une agriculture plus verte, plus intelligente.</h3>
      <p>Bonjour <?= e($currentUser->getPrenom() ?: $currentUser->getUsername()) ?>, voici l'état de votre plateforme.</p>
      <?php if ($stats['experts_attente'] > 0): ?><a class="btn btn-primary btn-sm" href="<?= e(url('admin_experts', ['tab' => 'attente'])) ?>">Valider <?= (int) $stats['experts_attente'] ?> expert<?= $stats['experts_attente'] > 1 ? 's' : '' ?></a>
      <?php else: ?><a class="btn btn-primary btn-sm" href="<?= e(url('admin_alerts')) ?>">Envoyer une annonce</a><?php endif; ?>
      <?= illustration('auth-plant.jpg', '', 664, 882) ?>
    </div>
  </div>
</div>

<div class="dash">
  <section class="card c-5">
    <div class="card-head"><div><h2>Activité de la plateforme</h2><p>6 derniers mois</p></div><?= chart_legend($activity) ?></div>
    <?= chart_line($months, $activity) ?>
  </section>
  <section class="card c-4">
    <div class="card-head"><div><h2><?= e($repartition['title']) ?></h2><p>Données en temps réel</p></div></div>
    <?php if (array_sum($repartition['data']) > 0): ?><?= chart_donut($repartition['data'], null, $repartition['center']) ?>
    <?php else: ?><div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-pie"/></svg></span><b>Pas encore de données</b>Les exploitations apparaîtront ici.</div><?php endif; ?>
  </section>
  <section class="card c-3">
    <div class="card-head"><h2>Dernières alertes</h2><a class="link" href="<?= e(url('notifications')) ?>">Voir tout <svg class="ico"><use href="#i-arrow"/></svg></a></div>
    <?php if (!$notifs): ?><div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-bell"/></svg></span><b>Aucune notification</b></div>
    <?php else: ?><ul class="feed"><?php foreach ($notifs as $n): ?>
      <li class="<?= (int) $n['lu'] === 0 ? 'unread' : '' ?>"><span class="f-ico f-ico gold" style="background:var(--gold-100);color:#b07a07"><svg class="ico"><use href="#i-<?= e(notif_type_icon($n['type'])) ?>"/></svg></span>
        <div class="f-main"><b><?= e($n['titre']) ?></b><span><?= e(time_ago($n['created_at'])) ?></span></div></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>

  <section class="card c-8">
    <div class="card-head"><div><h2>Dernières inscriptions</h2><p>Comptes créés récemment</p></div><a class="link" href="<?= e(url('users')) ?>">Gérer les utilisateurs <svg class="ico"><use href="#i-arrow"/></svg></a></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Statut</th><th>Inscription</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): $nm = trim(($r['prenom'] ?? '') . ' ' . ($r['nom'] ?? '')) ?: $r['username']; ?>
        <tr><td><div class="cell-user"><span class="av sm r-<?= e($r['role']) ?>"><?= e(initial($nm)) ?></span><div><b><?= e($nm) ?></b><small><?= e($r['email']) ?></small></div></div></td>
            <td><span class="badge badge-<?= e($r['role']) ?>"><?= e(role_label($r['role'])) ?></span></td>
            <td><?php if ($r['role'] === 'specialiste' && $r['statut'] === 'suspendu' && empty($r['last_login_at'])): ?><span class="badge badge-gold">À valider</span><?php else: ?><span class="badge badge-<?= $r['statut'] === 'actif' ? 'ok' : 'warn' ?>"><?= e(statut_label($r['statut'])) ?></span><?php endif; ?></td>
            <td class="muted small" style="white-space:nowrap"><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
            <td class="right"><a class="btn btn-ghost btn-xs" href="<?= e(url('user_show', ['id' => $r['id']])) ?>">Voir</a></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
  <section class="card c-4">
    <div class="card-head"><div><h2>Activités récentes</h2><p>Journal des actions</p></div><?php if (route_exists('admin_reports')): ?><a class="link" href="<?= e(url('admin_reports')) ?>">Journal <svg class="ico"><use href="#i-arrow"/></svg></a><?php endif; ?></div>
    <?php if (!$audit): ?><div class="empty-state">Aucune activité.</div><?php else: ?>
    <ul class="feed"><?php foreach ($audit as $a): [$lbl, $ic] = audit_label($a['action']); ?>
      <li><span class="f-ico"><svg class="ico"><use href="#i-<?= e($ic) ?>"/></svg></span>
        <div class="f-main"><b><?= e($a['username'] ?: 'Visiteur') ?> · <?= e($lbl) ?></b><span><?= e($a['cible'] ?? '') ?></span></div><span class="f-time"><?= e(time_ago($a['created_at'])) ?></span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>

  <section class="card c-6">
    <div class="card-head"><div><h2>Agriculteurs par gouvernorat</h2><p>Top 6 des régions</p></div></div>
    <?= $byRegion ? chart_hbars($byRegion) : '<div class="empty-state">Aucun agriculteur inscrit pour le moment.</div>' ?>
  </section>
  <section class="card c-6">
    <div class="card-head"><h2>Raccourcis</h2></div>
    <div class="shortcuts" style="grid-template-columns:repeat(3,1fr)">
      <?php foreach ([['users', 'users', 'Utilisateurs'], ['admin_experts', 'expert', 'Experts'], ['admin_exploitations', 'farm', 'Exploitations'], ['admin_consultations', 'chat', 'Consultations'], ['admin_alerts', 'bell', 'Diffuser une alerte'], ['admin_settings', 'cog', 'Paramètres']] as [$r, $ic, $l]): if (!route_exists($r)) { continue; } ?>
        <a class="shortcut" href="<?= e(url($r)) ?>"><span class="s-ico"><svg class="ico"><use href="#i-<?= e($ic) ?>"/></svg></span><?= e($l) ?></a>
      <?php endforeach; ?>
    </div>
  </section>
</div>
