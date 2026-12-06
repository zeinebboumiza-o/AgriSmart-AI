<?php
$st = $r['statut'];
$tone = fm_insc_badge($st);
$sols = ['sableux' => 'Sableux', 'limoneux' => 'Limoneux', 'argileux' => 'Argileux', 'calcaire' => 'Calcaire', 'autre' => 'Autre'];
$irr = ['goutte_a_goutte' => 'Goutte-à-goutte', 'aspersion' => 'Aspersion', 'gravitaire' => 'Gravitaire', 'aucune' => 'Aucune'];
$who = full_name($r['prenom'], $r['nom'], $r['username']);
?>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('admin_inscriptions')) ?>"><svg class="ico sm"><use href="#i-arrow-left"/></svg>Toutes les inscriptions</a>
  <span class="badge badge-<?= e($tone) ?>" style="font-size:13px"><?= e(fm_insc_label($st)) ?></span></div>

<div class="fm-detail">
  <div style="display:grid;gap:18px">
    <div class="card"><div class="card-head"><h2>Participant</h2><?php if (route_exists('user_show')): ?><a class="link" href="<?= e(url('user_show', ['id' => $r['user_id']])) ?>">Voir le compte</a><?php endif; ?></div>
      <dl class="fm-kv">
        <dt>Nom et prénom</dt><dd><?= e($who) ?></dd>
        <dt>E-mail</dt><dd><?= e($r['email']) ?></dd>
        <dt>Téléphone</dt><dd><?= e($r['telephone'] ?: 'Non renseigné') ?></dd>
        <dt>Gouvernorat</dt><dd><?= e($r['gouvernorat'] ?: 'Non renseigné') ?></dd>
        <dt>Membre depuis</dt><dd><?= e(fm_date($r['user_since'])) ?></dd>
      </dl></div>

    <div class="card"><div class="card-head"><h2>Formation demandée</h2><a class="link" href="<?= e(url('admin_inscriptions', ['formation' => $r['formation_id']])) ?>">Tous les participants</a></div>
      <dl class="fm-kv">
        <dt>Titre</dt><dd><?= e($r['titre']) ?> <span class="muted">· <?= e(fm_cat_label($r['categorie'])) ?></span></dd>
        <dt>Date</dt><dd><?= e(fm_range($r['date_debut'], $r['date_fin'])) ?></dd>
        <dt>Lieu</dt><dd><?= e($r['lieu']) ?></dd>
        <dt>Places occupées</dt><dd><?= (int) $r['reserved'] ?> / <?= (int) $r['capacite_max'] ?></dd>
        <dt>Demande déposée</dt><dd><?= e(fm_date($r['created_at'])) ?> à <?= e(date('H:i', strtotime($r['created_at']))) ?><?= (int) $r['cycle'] > 1 ? ' (réinscription n°' . (int) $r['cycle'] . ')' : '' ?></dd>
      </dl></div>

    <div class="card"><div class="card-head"><h2>Exploitation et parcelle</h2></div>
      <?php if ($r['expl_nom']): ?><dl class="fm-kv">
        <dt>Exploitation</dt><dd><?= e($r['expl_nom']) ?> · <?= e($r['expl_gouv']) ?> · <?= e(num_fr($r['superficie_ha'], 1)) ?> ha</dd>
        <?php if ($r['parc_nom']): ?><dt>Parcelle</dt><dd><?= e($r['parc_nom']) ?> · <?= e(num_fr($r['surface_ha'], 1)) ?> ha</dd>
        <dt>Sol / irrigation</dt><dd><?= e($sols[$r['type_sol']] ?? '') ?> · <?= e($irr[$r['methode_irrigation']] ?? '') ?></dd>
        <dt>Cultures en cours</dt><dd><?= $cultures ? e(implode(', ', $cultures)) : '—' ?></dd><?php endif; ?></dl>
      <?php else: ?><p class="muted" style="margin:0">Aucune exploitation précisée par l'agriculteur.</p><?php endif; ?>
      <?php if ($r['motivation']): ?><hr style="border:0;border-top:1px solid var(--line);margin:16px 0"><b class="small">Motivation / besoin particulier</b><p style="margin:6px 0 0;white-space:pre-line"><?= e($r['motivation']) ?></p><?php endif; ?></div>

    <div class="card"><div class="card-head"><div><h2>Notifications envoyées</h2><p>E-mail et SMS liés à cette inscription.</p></div><a class="link" href="<?= e(url('admin_formations_notifs')) ?>">Historique complet</a></div>
      <?php if (!$notifs): ?><p class="muted" style="margin:0">Aucune notification pour le moment.</p><?php else: ?><div class="fm-log">
        <?php foreach ($notifs as $n): $nt = ['envoye' => 'ok', 'en_attente' => 'warn', 'echoue' => 'danger'][$n['statut']]; ?>
          <div><span class="ic"><svg class="ico sm"><use href="#i-<?= $n['canal'] === 'sms' ? 'phone' : 'mail' ?>"/></svg></span>
            <div><b><?= $n['canal'] === 'sms' ? 'SMS' : 'E-mail' ?> · <?= e(fm_events()[$n['evenement']]) ?></b><div class="small muted"><?= e($n['derniere_tentative_le'] ? fm_date($n['derniere_tentative_le']) . ' ' . date('H:i', strtotime($n['derniere_tentative_le'])) : 'jamais tenté') ?> · <?= (int) $n['tentatives'] ?> tentative(s)</div>
              <?php if ($n['erreur']): ?><div class="err"><?= e($n['erreur']) ?></div><?php endif; ?></div>
            <span class="badge badge-<?= $nt ?>"><?= ['envoye' => 'Envoyé', 'en_attente' => 'En attente', 'echoue' => 'Échoué'][$n['statut']] ?></span></div>
        <?php endforeach; ?></div><?php endif; ?></div>
  </div>

  <aside style="display:grid;gap:18px;position:sticky;top:90px" id="decision">
    <div class="card"><div class="card-head"><h2>Décision</h2></div>
      <?php if ($st === 'en_attente'): ?>
        <?php if ((int) $r['reserved'] > (int) $r['capacite_max']): ?><div class="alert alert-warn">La formation est en surréservation.</div><?php endif; ?>
        <form method="POST" action="<?= e(url('admin_inscription_decide')) ?>" data-confirm="Accepter cette inscription ? Une confirmation officielle sera envoyée par e-mail et SMS.">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="confirmer">
          <button class="btn btn-primary btn-block" style="margin-top:0" type="submit"><svg class="ico"><use href="#i-check"/></svg>Accepter l'inscription</button></form>
        <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
        <form method="POST" action="<?= e(url('admin_inscription_decide')) ?>" data-confirm="Refuser cette inscription ? Une notification polie sera envoyée à l'agriculteur.">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="refuser">
          <label for="motif" style="margin-top:0">Motif du refus (facultatif, visible de l'agriculteur)</label><input type="text" id="motif" name="motif" maxlength="255" placeholder="Ex. : profil non concerné par cette session">
          <button class="btn btn-danger btn-block" type="submit"><svg class="ico"><use href="#i-x"/></svg>Refuser l'inscription</button></form>
      <?php else: ?>
        <div class="fm-status-box <?= ['confirmee' => 'ok', 'refusee' => 'danger', 'annulee' => 'mute'][$st] ?>"><svg class="ico"><use href="#i-<?= $st === 'confirmee' ? 'check-circle' : 'x' ?>"/></svg><div><b><?= e(fm_insc_label($st)) ?></b><?php if ($r['traite_le']): ?><br><span class="small">le <?= e(fm_date($r['traite_le'])) ?><?= $r['t_username'] ? ' par ' . e(full_name($r['t_prenom'], $r['t_nom'], $r['t_username'])) : '' ?></span><?php elseif ($r['annule_le']): ?><br><span class="small">le <?= e(fm_date($r['annule_le'])) ?> (par l'agriculteur)</span><?php endif; ?></div></div>
        <?php if ($r['motif_refus']): ?><p class="small"><b>Motif :</b> <?= e($r['motif_refus']) ?></p><?php endif; ?>
        <?php if ($st === 'confirmee'): ?>
        <form method="POST" action="<?= e(url('admin_inscription_decide')) ?>" data-confirm="Annuler cette inscription confirmée ? L'agriculteur sera prévenu par e-mail et SMS.">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="decision" value="annuler">
          <button class="btn btn-danger btn-block" style="margin-top:0" type="submit">Annuler cette inscription</button></form><?php endif; ?>
      <?php endif; ?>
    </div>
    <?php if ($others): ?><div class="card"><div class="card-head"><h2>Autres inscriptions</h2></div>
      <?php foreach ($others as $o): ?><div class="row-between" style="padding:8px 0;border-bottom:1px solid var(--line);gap:10px"><a href="<?= e(url('admin_inscription', ['id' => $o['id']])) ?>" class="small"><?= e($o['titre']) ?></a><span class="badge badge-<?= e(fm_insc_badge($o['statut'])) ?>"><?= e(fm_insc_label($o['statut'])) ?></span></div><?php endforeach; ?></div><?php endif; ?>
  </aside>
</div>
