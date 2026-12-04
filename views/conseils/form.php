<?php
$err = fn(string $k) => isset($erreurs[$k]) ? '<span class="field-error">' . e($erreurs[$k]) . '</span>' : '';
?>
<script src="<?= e(asset('js/sante.js')) ?>" defer></script>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e($retourUrl) ?>"><svg class="ico"><use href="#i-arrow-left"/></svg>Retour à l'observation</a></div>
<div class="card form-card">
  <p class="muted">Observation du <?= e(date('d/m/Y', strtotime($c['date_observation']))) ?> · <?= e($c['culture']) ?> · conseil donné le <?= e(date('d/m/Y H:i', strtotime($c['date_conseil']))) ?></p>
  <?php if (!empty($erreurs['general'])): ?><div class="alert alert-error"><?= e($erreurs['general']) ?></div><?php endif; ?>
  <form method="POST" action="<?= e($formAction) ?>" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="field"><label for="type_conseil">Type de conseil *</label>
    <select id="type_conseil" name="type_conseil" required<?= isset($erreurs['type_conseil']) ? ' class="invalid"' : '' ?>>
      <?php foreach ($types as $k => $l): ?><option value="<?= e($k) ?>" <?= $old['type_conseil'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('type_conseil') ?></div>
    <div class="field"><label for="contenu">Conseil * <span class="counter" data-counter-for="contenu"></span></label>
    <textarea id="contenu" name="contenu" rows="7" required minlength="20" maxlength="2000" data-counter<?= isset($erreurs['contenu']) ? ' class="invalid"' : '' ?>><?= e($old['contenu']) ?></textarea><?= $err('contenu') ?></div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Enregistrer</button>
      <a class="btn btn-ghost" href="<?= e($retourUrl) ?>">Annuler</a>
    </div>
  </form>
</div>
