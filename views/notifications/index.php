<?php
$typeLabel = ['irrigation' => 'Irrigation', 'meteo' => 'Météo', 'diagnostic' => 'Diagnostic', 'systeme' => 'Système', 'finance' => 'Finance'];
?>
<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> notification<?= $total > 1 ? 's' : '' ?></p>
  <form class="inline" method="POST" action="<?= e(url('notifications_readall')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <button class="btn btn-outline btn-sm" type="submit">Tout marquer comme lu</button>
  </form>
</div>
<form class="card filters" method="GET" action="<?= e(url('notifications')) ?>">
  <input type="hidden" name="action" value="notifications">
  <div class="filter-row">
    <div><label for="filter">Afficher</label>
      <select id="filter" name="filter"><option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Toutes</option><option value="unread" <?= $filter === 'unread' ? 'selected' : '' ?>>Non lues</option></select></div>
    <div><label for="type">Type</label>
      <select id="type" name="type"><option value="">Tous</option>
        <?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($typeLabel[$t] ?? $t) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('notifications')) ?>">Réinitialiser</a>
  </div>
</form>
<div class="card">
  <?php if (!$items): ?><p class="empty-row">Aucune notification.</p><?php endif; ?>
  <ul class="notif-list">
  <?php foreach ($items as $n): ?>
    <li class="<?= (int) $n['lu'] === 0 ? 'unread' : '' ?>">
      <div class="notif-main">
        <span class="badge badge-specialiste"><?= e($typeLabel[$n['type']] ?? $n['type']) ?></span>
        <b><?= e($n['titre']) ?></b>
        <?php if (!empty($n['message'])): ?><p><?= e($n['message']) ?></p><?php endif; ?>
        <small class="muted"><?= e($n['created_at']) ?></small>
      </div>
      <div class="actions">
        <form class="inline" method="POST" action="<?= e(url('notification_read')) ?>">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
          <button class="btn btn-ghost btn-xs" type="submit"><?= !empty($n['lien']) ? 'Ouvrir' : ((int) $n['lu'] === 0 ? 'Marquer lue' : 'Lue') ?></button>
        </form>
        <form class="inline" method="POST" action="<?= e(url('notification_delete')) ?>">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
          <button class="btn btn-danger btn-xs" type="submit">Supprimer</button>
        </form>
      </div>
    </li>
  <?php endforeach; ?>
  </ul>
  <div class="table-foot"><span class="muted small">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = 'notifications'; require __DIR__ . '/../partials/pagination.php'; ?></div>
</div>
