<div class="dash">
  <section class="card c-8">
    <div class="card-head"><div><h2>Paramètres de calcul</h2><p>Tarifs, seuils et modes utilisés par les modules</p></div><span class="kpi-ico"><svg class="ico"><use href="#i-cog"/></svg></span></div>
    <?php if ($errors): ?><div class="alert alert-error"><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
    <form method="POST" action="<?= e(url('admin_settings')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <?php if (!$rows): ?><div class="empty-state">Aucun paramètre en base.</div><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <div class="setting-row">
          <div><code><?= e($r['cle']) ?></code> <span class="badge badge-<?= $r['statut_valeur'] === 'valide' ? 'ok' : 'gold' ?>"><?= $r['statut_valeur'] === 'valide' ? 'Validé' : 'Hypothèse de démonstration' ?></span><p><?= e($r['description'] ?? '') ?></p></div>
          <div><?php if ($r['cle'] === 'diagnostic_mode'): ?>
            <select name="valeurs[<?= e($r['cle']) ?>]" aria-label="<?= e($r['cle']) ?>"><option value="demo" <?= $r['valeur'] === 'demo' ? 'selected' : '' ?>>demo (valeurs fictives étiquetées)</option><option value="ia" <?= $r['valeur'] === 'ia' ? 'selected' : '' ?>>ia (moteur externe configuré)</option></select>
          <?php else: ?><input type="text" name="valeurs[<?= e($r['cle']) ?>]" maxlength="255" value="<?= e($r['valeur']) ?>" aria-label="<?= e($r['cle']) ?>"><?php endif; ?></div>
        </div>
      <?php endforeach; ?>
      <div class="form-actions"><button class="btn btn-primary" type="submit"><svg class="ico"><use href="#i-check"/></svg>Enregistrer les modifications</button></div>
    </form>
  </section>
  <aside class="c-4 stack">
    <div class="promo"><h3>Hypothèses transparentes</h3><p>Chaque modification est tracée dans le journal d'audit.</p><?= illustration('auth-plant.jpg', '', 664, 882) ?></div>
    <div class="card"><div class="card-head"><h2>Autres réglages</h2></div>
      <div class="shortcuts">
        <a class="shortcut" href="<?= e(url('users')) ?>"><span class="s-ico"><svg class="ico"><use href="#i-users"/></svg></span>Utilisateurs<small>Comptes et rôles</small></a>
        <a class="shortcut" href="<?= e(url('admin_experts')) ?>"><span class="s-ico"><svg class="ico"><use href="#i-expert"/></svg></span>Experts<small>Validation</small></a>
        <a class="shortcut" href="<?= e(url('admin_alerts')) ?>"><span class="s-ico"><svg class="ico"><use href="#i-bell"/></svg></span>Alertes<small>Diffusion</small></a>
        <a class="shortcut" href="<?= e(url('profil')) ?>"><span class="s-ico"><svg class="ico"><use href="#i-user"/></svg></span>Mon profil<small>Mot de passe</small></a>
      </div></div>
  </aside>
</div>
