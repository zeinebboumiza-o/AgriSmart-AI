<?php  $a = trim(($c['prenom'] ?? '') . ' ' . ($c['nom'] ?? '')) ?: $c['username']; $s = trim(($c['sp_prenom'] ?? '') . ' ' . ($c['sp_nom'] ?? '')) ?: ($c['sp_username'] ?? ''); ?>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('admin_consultations')) ?>"><svg class="ico"><use href="#i-arrow-left"/></svg>Consultations</a></div>
<div class="dash">
  <section class="card c-8">
    <div class="card-head"><div><h2><?= e($c['sujet']) ?></h2><p><?= e(consultation_categories()[$c['categorie']] ?? '') ?> · <?= e(time_ago($c['created_at'])) ?></p></div><span class="badge badge-<?= e(consultation_statut_badge($c['statut'])) ?>"><?= e(consultation_statut_label($c['statut'])) ?></span></div>
    <div class="thread">
      <div class="msg"><span class="av"><?= e(initial($a)) ?></span><div class="bubble-msg"><div class="m-head"><b><?= e($a) ?></b><span><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></span></div><?= e($c['message']) ?></div></div>
      <?php if ($c['reponse']): ?><div class="msg from-expert"><span class="av r-specialiste"><?= e(initial($s ?: 'E')) ?></span><div class="bubble-msg"><div class="m-head"><b><?= e($s) ?></b><span><?= e($c['repondue_le'] ? date('d/m/Y H:i', strtotime($c['repondue_le'])) : '') ?></span></div><?= e($c['reponse']) ?><?php if ($c['recommandations']): ?><div class="reco"><b><svg class="ico sm"><use href="#i-sparkle"/></svg>Recommandations</b><?= e($c['recommandations']) ?></div><?php endif; ?></div></div><?php endif; ?>
    </div>
  </section>
  <aside class="c-4 stack">
    <div class="card"><div class="card-head"><h2>Informations</h2></div>
      <dl class="meta-list"><div><dt>Agriculteur</dt><dd><?= e($a) ?></dd></div><div><dt>Gouvernorat</dt><dd><?= e($c['gouvernorat'] ?: '—') ?></dd></div>
        <div><dt>Exploitation</dt><dd><?= $c['exploitation_ref'] ? '<a href="' . e(url('admin_exploitation', ['id' => $c['exploitation_ref']])) . '">' . e($c['exploitation_nom']) . '</a>' : '—' ?></dd></div>
        <div><dt>Expert</dt><dd><?= e($s ?: 'Non attribuée') ?></dd></div><div><dt>Priorité</dt><dd><?= $c['priorite'] === 'urgente' ? 'Urgente' : 'Normale' ?></dd></div></dl></div>
    <?php if (in_array($c['statut'], ['en_attente', 'en_cours'], true)): ?>
    <div class="card"><div class="card-head"><div><h2>Attribuer à un expert</h2><p>L'expert choisi sera notifié.</p></div></div>
      <form method="POST" action="<?= e(url('admin_consultation')) ?>"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <select name="specialiste_id" required aria-label="Expert"><option value="">-- Choisir un expert actif --</option><?php foreach ($experts as $x): ?><option value="<?= (int) $x['id'] ?>" <?= (int) $x['id'] === (int) $c['specialiste_id'] ? 'selected' : '' ?>><?= e(trim($x['prenom'] . ' ' . $x['nom']) ?: $x['username']) ?><?= $x['specialite'] ? ' · ' . e($x['specialite']) : '' ?></option><?php endforeach; ?></select>
        <button class="btn btn-primary btn-block" type="submit">Attribuer</button></form></div>
    <?php endif; ?>
  </aside>
</div>
