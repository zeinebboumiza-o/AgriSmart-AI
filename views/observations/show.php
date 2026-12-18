<script src="<?= e(asset('js/sante.js')) ?>" defer></script>
<div class="toolbar"><a class="btn btn-ghost btn-sm" href="<?= e(url('observations')) ?>"><svg class="ico"><use href="#i-arrow-left"/></svg>Mes observations</a>
  <?php if ($modifiable): ?>
  <div class="actions">
    <a class="btn btn-primary btn-sm" href="<?= e(url('observation_edit', ['id' => $obs['id']])) ?>">Modifier</a>
    <form class="inline" method="POST" action="<?= e(url('observation_delete')) ?>" data-confirm="Supprimer cette observation ?">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $obs['id'] ?>">
      <button class="btn btn-danger btn-sm" type="submit">Supprimer</button></form>
  </div>
  <?php else: ?>
  <span class="muted small"><svg class="ico xs"><use href="#i-lock"/></svg> Observation verrouillée : elle a déjà reçu un conseil.</span>
  <?php endif; ?>
</div>

<?php if ($obs['statut'] === 'ouverte' && (int) $obs['nb_conseils'] > 0): ?>
  <div class="alert alert-info">Observation <b>rouverte</b> : le conseil précédent n'a pas fonctionné, les experts peuvent proposer une autre solution.</div>
<?php elseif ($obs['statut'] === 'resolue'): ?>
  <div class="alert alert-success">Problème résolu grâce à un conseil jugé efficace.</div>
<?php endif; ?>

<div class="dash">
  <section class="c-5 stack"><?php $avecAgriculteur = false; require __DIR__ . '/_details.php'; ?>
    <?php require __DIR__ . '/_prediagnostic.php'; ?></section>
  <section class="c-7 stack"><?php $mode = 'farmer'; require __DIR__ . '/_conseils.php'; ?></section>
</div>
