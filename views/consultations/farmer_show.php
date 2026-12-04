<?php  $sp = trim(($c['sp_prenom'] ?? '') . ' ' . ($c['sp_nom'] ?? '')) ?: ($c['sp_username'] ?? ''); ?>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('consultations')) ?>"><svg class="ico"><use href="#i-arrow-left"/></svg>Mes demandes</a>
  <?php if ($c['statut'] !== 'cloturee'): ?>
  <form method="POST" action="<?= e(url('consultation_close')) ?>" data-confirm="Clôturer cette demande ?"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
    <button class="btn btn-outline btn-sm" type="submit"><svg class="ico"><use href="#i-check"/></svg>Clôturer la demande</button></form>
  <?php endif; ?></div>
<div class="dash">
  <section class="card c-8">
    <div class="card-head"><div><h2><?= e($c['sujet']) ?></h2><p><?= e(consultation_categories()[$c['categorie']] ?? '') ?> · envoyée <?= e(time_ago($c['created_at'])) ?></p></div>
      <span class="badge badge-<?= e(consultation_statut_badge($c['statut'])) ?>"><?= e(consultation_statut_label($c['statut'])) ?></span></div>
    <div class="thread">
      <div class="msg"><span class="av"><?= e(initial($c['prenom'] ?: $c['username'])) ?></span><div class="bubble-msg"><div class="m-head"><b>Vous</b><span><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></span></div><?= e($c['message']) ?></div></div>
      <?php if ($c['reponse']): ?>
        <div class="msg from-expert"><span class="av r-specialiste"><?= e(initial($sp ?: 'E')) ?></span><div class="bubble-msg"><div class="m-head"><b><?= e($sp) ?> · <?= e($c['sp_specialite'] ?? 'Expert') ?></b><span><?= e($c['repondue_le'] ? date('d/m/Y H:i', strtotime($c['repondue_le'])) : '') ?></span></div><?= e($c['reponse']) ?>
          <?php if ($c['recommandations']): ?><div class="reco"><b><svg class="ico sm"><use href="#i-sparkle"/></svg>Recommandations</b><?= e($c['recommandations']) ?></div><?php endif; ?></div></div>
      <?php else: ?>
        <div class="empty-state"><span class="es-ico"><svg class="ico"><use href="#i-clock"/></svg></span><b><?= $c['statut'] === 'en_cours' ? 'Un expert étudie votre demande' : 'En attente d\'un expert' ?></b>Vous recevrez une notification dès la réponse.</div>
      <?php endif; ?>
    </div>
  </section>
  <aside class="c-4 card">
    <div class="card-head"><h2>Détails</h2></div>
    <dl class="meta-list">
      <div><dt>Référence</dt><dd>#<?= (int) $c['id'] ?></dd></div>
      <div><dt>Priorité</dt><dd><span class="badge badge-<?= $c['priorite'] === 'urgente' ? 'danger' : 'mute' ?>"><?= $c['priorite'] === 'urgente' ? 'Urgente' : 'Normale' ?></span></dd></div>
      <div><dt>Expert</dt><dd><?= e($sp ?: 'Tous les experts') ?></dd></div>
      <div><dt>Exploitation</dt><dd><?= e($c['exploitation_nom'] ?: '—') ?></dd></div>
      <?php if ($c['exploitation_nom']): ?><div><dt>Superficie</dt><dd><?= e(num_fr($c['superficie_ha'], 2)) ?> ha</dd></div><?php endif; ?>
    </dl>
  </aside>
</div>
