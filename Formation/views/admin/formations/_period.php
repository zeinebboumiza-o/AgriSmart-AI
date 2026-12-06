<?php
/** Sélecteur de période. Variables : $per, $periodAction (route). */
$opts = ['today' => 'Aujourd\'hui', 'week' => 'Cette semaine', 'month' => 'Ce mois', 'year' => 'Cette année', 'all' => 'Depuis le début'];
?>
<div class="card fm-period">
  <div class="fm-seg" role="group" aria-label="Période">
    <?php foreach ($opts as $pk => $pl): ?><a class="<?= $per['code'] === $pk ? 'on' : '' ?>" href="<?= e(url($periodAction, ['periode' => $pk])) ?>"<?= $per['code'] === $pk ? ' aria-current="true"' : '' ?>><?= e($pl) ?></a><?php endforeach; ?>
  </div>
  <form class="fm-custom" method="GET" action="<?= e(url($periodAction)) ?>">
    <input type="hidden" name="action" value="<?= e($periodAction) ?>"><input type="hidden" name="periode" value="custom">
    <label for="du" class="small" style="margin:0">Période personnalisée</label>
    <input type="date" id="du" name="du" value="<?= e($per['du']) ?>" aria-label="Du"><span class="muted">→</span>
    <input type="date" id="au" name="au" value="<?= e($per['au']) ?>" aria-label="Au">
    <button class="btn btn-soft btn-sm" type="submit">Appliquer</button>
  </form>
</div>
