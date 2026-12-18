<?php
$err = fn(string $k) => isset($erreurs[$k]) ? '<span class="field-error">' . e($erreurs[$k]) . '</span>' : '';
?>
<script src="<?= e(asset('js/sante.js')) ?>" defer></script>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('mes_conseils')) ?>"><svg class="ico"><use href="#i-arrow-left"/></svg>Mes conseils</a></div>
<div class="card form-card">
  <?php if (!empty($erreurs['general'])): ?><div class="alert alert-error"><?= e($erreurs['general']) ?></div><?php endif; ?>

  <?php if (!$observations): ?>
    <div class="alert alert-info">Aucune observation en attente de conseil pour le moment.</div>
  <?php else: ?>
  <form method="POST" action="<?= e(url('conseil_add')) ?>" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

    <div class="field"><label for="observation_id">Observation concernée *</label>
      <select id="observation_id" name="observation_id" required<?= isset($erreurs['observation_id']) ? ' class="invalid"' : '' ?>>
        <option value="">-- Choisir une observation --</option>
        <?php foreach ($observations as $id => $o): ?>
          <option value="<?= (int) $id ?>" <?= $old['observation_id'] === (string) $id ? 'selected' : '' ?>>
            #<?= (int) $id ?> · <?= e(date('d/m/Y', strtotime($o['date_observation']))) ?> · <?= e($o['culture']) ?> · <?= e($o['parcelle']) ?>
            · <?= e(full_name($o['agri_prenom'], $o['agri_nom'], $o['agri_username'])) ?> (<?= e(observation_statut_label($o['statut'])) ?>)</option>
        <?php endforeach; ?>
      </select><?= $err('observation_id') ?>
      <p class="hint">Seules les observations non résolues sont proposées. Une observation ajoutée par un agriculteur apparaît ici immédiatement.</p></div>

    <div class="field"><label for="type_conseil">Type de conseil *</label>
      <select id="type_conseil" name="type_conseil" required<?= isset($erreurs['type_conseil']) ? ' class="invalid"' : '' ?>><option value="">-- Choisir --</option>
        <?php foreach ($types as $k => $l): ?><option value="<?= e($k) ?>" <?= $old['type_conseil'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('type_conseil') ?></div>

    <div class="field"><label for="contenu">Conseil * <span class="counter" data-counter-for="contenu"></span></label>
      <textarea id="contenu" name="contenu" rows="6" required minlength="20" maxlength="2000" data-counter
                placeholder="Diagnostic probable, actions à mener, dosage, calendrier…"<?= isset($erreurs['contenu']) ? ' class="invalid"' : '' ?>><?= e($old['contenu']) ?></textarea><?= $err('contenu') ?></div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Ajouter le conseil</button>
      <a class="btn btn-ghost" href="<?= e(url('mes_conseils')) ?>">Annuler</a>
    </div>
  </form>
  <?php endif; ?>
</div>
