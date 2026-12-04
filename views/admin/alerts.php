<?php
$lvl = ['info' => ['Info', 'info'], 'attention' => ['Attention', 'warn'], 'danger' => ['Danger', 'danger']]; ?>
<div class="kpis stagger">
  <div class="kpi tone-water"><div class="kpi-top"><span class="kpi-label">Alertes « info »</span><span class="kpi-ico"><svg class="ico"><use href="#i-sun"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $byLevel['info'] ?>"><?= (int) $byLevel['info'] ?></div></div>
  <div class="kpi tone-gold"><div class="kpi-top"><span class="kpi-label">Alertes « attention »</span><span class="kpi-ico"><svg class="ico"><use href="#i-alert"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $byLevel['attention'] ?>"><?= (int) $byLevel['attention'] ?></div></div>
  <div class="kpi tone-red"><div class="kpi-top"><span class="kpi-label">Alertes « danger »</span><span class="kpi-ico"><svg class="ico"><use href="#i-alert"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $byLevel['danger'] ?>"><?= (int) $byLevel['danger'] ?></div></div>
  <div class="kpi"><div class="kpi-top"><span class="kpi-label">Notifications non lues</span><span class="kpi-ico"><svg class="ico"><use href="#i-bell"/></svg></span></div><div class="kpi-value" data-count="<?= (int) $unreadAll ?>"><?= (int) $unreadAll ?></div><div class="kpi-foot">tous comptes confondus</div></div>
</div>
<div class="dash">
  <section class="card c-7">
    <div class="card-head"><div><h2>Alertes météo des exploitations</h2><p>Enregistrées par le module irrigation & météo (M2)</p></div>
      <div class="chip-row"><?php foreach (['' => 'Toutes', 'info' => 'Info', 'attention' => 'Attention', 'danger' => 'Danger'] as $k => $l): ?><a class="chip <?= $niveau === $k ? 'active' : '' ?>" href="<?= e(url('admin_alerts', array_filter(['niveau' => $k]))) ?>"><?= e($l) ?></a><?php endforeach; ?></div></div>
    <?php if (!$alertes): ?>
      <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-sun"/></svg></span><b>Aucune alerte météo</b>Les alertes apparaîtront ici dès que le module météo les enregistrera.</div>
    <?php else: foreach ($alertes as $a): ?>
      <div class="alert-card lvl-<?= e($a['niveau']) ?>"><span class="ac-ico"><svg class="ico"><use href="#i-alert"/></svg></span>
        <div style="flex:1"><b><?= e($a['message']) ?></b><span><?= e($a['exploitation_nom']) ?> (<?= e($a['gouvernorat']) ?>) · <?= e(trim(($a['prenom'] ?? '') . ' ' . ($a['nom'] ?? '')) ?: $a['username']) ?> · <?= e(date('d/m/Y', strtotime($a['date_alerte']))) ?></span></div>
        <span class="badge badge-<?= e($lvl[$a['niveau']][1]) ?>"><?= e($lvl[$a['niveau']][0]) ?></span></div>
    <?php endforeach; endif; ?>
  </section>
  <aside class="c-5 stack">
    <section class="card">
      <div class="card-head"><div><h2>Diffuser une notification</h2><p>Annonce, alerte météo ou rappel d'irrigation</p></div><span class="kpi-ico"><svg class="ico"><use href="#i-send"/></svg></span></div>
      <?php if ($bErrors): ?><div class="alert alert-error"><div><?php foreach ($bErrors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
      <form method="POST" action="<?= e(url('admin_broadcast')) ?>" data-validate novalidate data-confirm="Envoyer cette notification aux destinataires choisis ?">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="grid-2">
          <div><label for="cible">Destinataires</label><select id="cible" name="cible"><?php foreach (['tous' => 'Tous les comptes actifs', 'agriculteur' => 'Agriculteurs', 'specialiste' => 'Experts', 'admin' => 'Administrateurs'] as $k => $l): ?><option value="<?= e($k) ?>" <?= ($old['cible'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
          <div><label for="type">Type</label><select id="type" name="type"><?php foreach (['systeme' => 'Annonce', 'meteo' => 'Météo', 'irrigation' => 'Irrigation'] as $k => $l): ?><option value="<?= e($k) ?>" <?= ($old['type'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        </div>
        <label for="titre">Titre *</label><input type="text" id="titre" name="titre" required minlength="3" maxlength="150" value="<?= e($old['titre'] ?? '') ?>" placeholder="Ex. : Vague de chaleur prévue ce week-end">
        <label for="message">Message</label><textarea id="message" name="message" maxlength="500" rows="3" placeholder="Détails, conseils…"><?= e($old['message'] ?? '') ?></textarea>
        <button class="btn btn-primary btn-block" type="submit"><svg class="ico"><use href="#i-send"/></svg>Envoyer</button>
      </form>
    </section>
    <section class="card">
      <div class="card-head"><h2>Dernières diffusions</h2></div>
      <?php if (!$sent): ?><div class="empty-state">Aucune diffusion pour le moment.</div><?php else: ?>
      <ul class="feed"><?php foreach ($sent as $s): ?><li><span class="f-ico"><svg class="ico"><use href="#i-bell"/></svg></span><div class="f-main"><b><?= e($s['cible']) ?></b><span>par <?= e($s['username'] ?? '—') ?></span></div><span class="f-time"><?= e(time_ago($s['created_at'])) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </aside>
</div>
