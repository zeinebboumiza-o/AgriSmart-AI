<?php  $f = $filters; ?>
<form class="card filters" method="GET" action="<?= e(url('specialists')) ?>">
  <input type="hidden" name="action" value="specialists">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label><input type="search" id="q" name="q" maxlength="100" placeholder="Nom, mot de la présentation…" value="<?= e($f['q']) ?>"></div>
    <div><label for="specialite">Spécialité</label>
      <select id="specialite" name="specialite"><option value="">Toutes</option>
        <?php foreach ($specialites as $s): ?><option value="<?= e($s) ?>" <?= $f['specialite'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
    <div><label for="zone">Zone</label>
      <select id="zone" name="zone"><option value="">Toutes</option>
        <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= $f['zone'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
    <div class="check"><label><input type="checkbox" name="dispo" value="1" <?= $f['dispo'] === '1' ? 'checked' : '' ?>> Disponibles</label></div>
    <button class="btn btn-primary btn-sm" type="submit">Rechercher</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('specialists')) ?>">Réinitialiser</a>
  </div>
</form>
<p class="muted"><b><?= (int) $total ?></b> spécialiste<?= $total > 1 ? 's' : '' ?></p>
<?php if (!$items): ?><div class="card empty"><p class="muted">Aucun spécialiste ne correspond à ces critères.</p></div><?php endif; ?>
<div class="spec-grid">
<?php foreach ($items as $s): ?>
  <div class="card spec-card">
    <div class="avatar"><?= e(initial($s->getNomComplet())) ?></div>
    <h3><?= e($s->getNomComplet()) ?></h3>
    <p><span class="badge badge-specialiste"><?= e($s->getSpecialite()) ?></span>
       <span class="badge badge-<?= $s->isDisponible() ? 'ok' : 'warn' ?>"><?= $s->isDisponible() ? 'Disponible' : 'Indisponible' ?></span></p>
    <p class="muted small"><?= (int) $s->getAnneesExperience() ?> an<?= $s->getAnneesExperience() > 1 ? 's' : '' ?> d'expérience · <?= e($s->getZoneGouvernorat() ?: 'Toute la Tunisie') ?></p>
    <?php if ($s->getBio() !== ''): ?><p><?= e($s->getBio()) ?></p><?php endif; ?>
    <p class="small muted"><svg class="ico xs" style="vertical-align:-2px"><use href="#i-mail"/></svg> <?= e($s->getEmail()) ?><?= $s->getTelephone() !== '' ? ' · ' . e($s->getTelephone()) : '' ?></p>
    <?php if (route_exists('consultation_create') && $s->isDisponible()): ?><div class="spec-actions"><a class="btn btn-primary btn-sm" href="<?= e(url('consultation_create', ['expert' => $s->getUserId()])) ?>"><svg class="ico"><use href="#i-chat"/></svg>Demander un avis</a></div><?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
  <?php $action = 'specialists'; require __DIR__ . '/../partials/pagination.php'; ?></div>
