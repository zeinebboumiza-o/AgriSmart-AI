<?php
$de = $draft['erreurs'] ?? [];
$err = fn(string $k) => isset($de[$k]) ? '<span class="field-error">' . e($de[$k]) . '</span>' : '';
?>
<script src="<?= e(asset('js/sante.js')) ?>" defer></script>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('expert_observations')) ?>"><svg class="ico"><use href="#i-arrow-left"/></svg>Observations</a></div>

<div class="dash">
  <section class="c-5 stack"><?php $avecAgriculteur = true; require __DIR__ . '/_details.php'; ?>
    <p class="muted small"><svg class="ico xs"><use href="#i-shield"/></svg> Les coordonnées personnelles de l'agriculteur ne sont pas communiquées.</p>
    <?php require __DIR__ . '/_prediagnostic.php'; ?>
  </section>
  <section class="c-7 stack">
    <?php if ($peutConseiller): ?>
    <div class="card">
      <div class="card-head"><div><h2>Donner un conseil</h2><p>L'agriculteur sera notifié et pourra indiquer, après <?= (int) ConseilC::DELAI_RETOUR_JOURS ?> jours, si le conseil a fonctionné.</p></div></div>
      <?php if (!empty($de['general'])): ?><div class="alert alert-error"><?= e($de['general']) ?></div><?php endif; ?>
      <form method="POST" action="<?= e(url('conseil_create')) ?>" data-validate novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="observation_id" value="<?= (int) $obs['id'] ?>">
        <div class="field"><label for="type_conseil">Type de conseil *</label>
        <select id="type_conseil" name="type_conseil" required<?= isset($de['type_conseil']) ? ' class="invalid"' : '' ?>><option value="">-- Choisir --</option>
          <?php foreach (Conseil::TYPES as $k => $l): ?><option value="<?= e($k) ?>" <?= ($draft['type_conseil'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('type_conseil') ?></div>
        <div class="field"><label for="contenu">Conseil * <span class="counter" data-counter-for="contenu"></span></label>
        <textarea id="contenu" name="contenu" rows="6" required minlength="20" maxlength="2000" data-counter
                  placeholder="Diagnostic probable, actions à mener, dosage, calendrier, précautions…"<?= isset($de['contenu']) ? ' class="invalid"' : '' ?>><?= e($draft['contenu'] ?? '') ?></textarea><?= $err('contenu') ?></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Envoyer le conseil <svg class="ico ico-go"><use href="#i-send"/></svg></button></div>
      </form>
    </div>
    <?php else: ?>
      <div class="alert alert-info"><?= e($raisonRefus) ?></div>
    <?php endif; ?>
    <?php $mode = 'expert'; require __DIR__ . '/_conseils.php'; ?>
  </section>
</div>
