<?php
$de = $draft['erreurs'] ?? [];
$err = fn(string $k) => isset($de[$k]) ? '<span class="field-error">' . e($de[$k]) . '</span>' : '';
?>
<script src="<?= e(asset('js/sante.js')) ?>" defer></script>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('admin_observations')) ?>"><svg class="ico"><use href="#i-arrow-left"/></svg>Santé des cultures</a>
  <div class="actions">
    <a class="btn btn-primary btn-sm" href="<?= e(url('admin_observation_edit', ['id' => $obs['id']])) ?>">Modifier l'observation</a>
    <form class="inline" method="POST" action="<?= e(url('admin_observation_delete')) ?>" data-confirm="Supprimer cette observation et tous ses conseils ? L'agriculteur sera notifié.">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $obs['id'] ?>">
      <button class="btn btn-danger btn-sm" type="submit">Supprimer l'observation</button></form>
  </div>
</div>
<div class="dash">
  <section class="c-5 stack"><?php $avecAgriculteur = true; require __DIR__ . '/../observations/_details.php'; ?>
    <?php require __DIR__ . '/../observations/_prediagnostic.php'; ?></section>
  <section class="c-7 stack">
    <?php if ($peutConseiller): ?>
    <div class="card">
      <div class="card-head"><div><h2>Ajouter un conseil</h2><p>Publié au nom de l'administration ; l'agriculteur est notifié.</p></div></div>
      <?php if (!empty($de['general'])): ?><div class="alert alert-error"><?= e($de['general']) ?></div><?php endif; ?>
      <form method="POST" action="<?= e(url('admin_conseil_create')) ?>" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="observation_id" value="<?= (int) $obs['id'] ?>">
        <div class="field"><label for="type_conseil">Type de conseil *</label>
        <select id="type_conseil" name="type_conseil" required<?= isset($de['type_conseil']) ? ' class="invalid"' : '' ?>><option value="">-- Choisir --</option>
          <?php foreach (Conseil::TYPES as $k => $l): ?><option value="<?= e($k) ?>" <?= ($draft['type_conseil'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('type_conseil') ?></div>
        <div class="field"><label for="contenu">Conseil * <span class="counter" data-counter-for="contenu"></span></label>
        <textarea id="contenu" name="contenu" rows="5" required minlength="20" maxlength="2000" data-counter<?= isset($de['contenu']) ? ' class="invalid"' : '' ?>><?= e($draft['contenu'] ?? '') ?></textarea><?= $err('contenu') ?></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Ajouter le conseil</button></div>
      </form>
    </div>
    <?php else: ?>
      <div class="alert alert-info"><?= e($raisonRefus) ?></div>
    <?php endif; ?>
    <?php $mode = 'admin'; require __DIR__ . '/../observations/_conseils.php'; ?>
  </section>
</div>
