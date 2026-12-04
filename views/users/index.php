<?php
$f = $filters;
$returnQs = http_build_query(array_filter($query + ($page > 1 ? ['page' => $page] : []), fn($v) => $v !== '' && $v !== null));

$th = function (string $key, string $label) use ($f, $query) {
    $active = $f['sort'] === $key;
    $dir = $active && $f['dir'] === 'asc' ? 'desc' : 'asc';
    $arrow = $active ? ($f['dir'] === 'asc' ? ' ▲' : ' ▼') : '';
    return '<th><a class="sort" href="' . e(list_url('users', $query, ['sort' => $key, 'dir' => $dir, 'page' => null])) . '">' . e($label) . $arrow . '</a></th>';
};
$advanced = $f['gouvernorat'] !== '' || $f['from'] !== '' || $f['to'] !== '' || $f['never'] === '1';
?>
<div class="toolbar">
  <p class="muted"><b><?= (int) $total ?></b> utilisateur<?= $total > 1 ? 's' : '' ?> trouvé<?= $total > 1 ? 's' : '' ?></p>
  <a class="btn btn-primary btn-sm" href="<?= e(url('user_create')) ?>">+ Nouvel utilisateur</a>
</div>

<form class="card filters" method="GET" action="<?= e(url('users')) ?>">
  <input type="hidden" name="action" value="users">
  <div class="filter-row">
    <div class="grow"><label for="q">Recherche</label>
      <input type="search" id="q" name="q" maxlength="100" placeholder="Nom d'utilisateur, e-mail, nom, prénom, téléphone…" value="<?= e($f['q']) ?>"></div>
    <div><label for="role">Rôle</label>
      <select id="role" name="role"><option value="">Tous</option>
        <?php foreach ($roles as $r): ?><option value="<?= e($r) ?>" <?= $f['role'] === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select></div>
    <div><label for="statut">Statut</label>
      <select id="statut" name="statut"><option value="">Tous</option>
        <?php foreach ($statuts as $s): ?><option value="<?= e($s) ?>" <?= $f['statut'] === $s ? 'selected' : '' ?>><?= e(statut_label($s)) ?></option><?php endforeach; ?></select></div>
  </div>
  <details class="more" <?= $advanced ? 'open' : '' ?>>
    <summary>Filtres avancés</summary>
    <div class="filter-row">
      <div><label for="gouvernorat">Gouvernorat</label>
        <select id="gouvernorat" name="gouvernorat"><option value="">Tous</option>
          <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= $f['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
      <div><label for="from">Inscrit à partir du</label><input type="date" id="from" name="from" value="<?= e($f['from']) ?>"></div>
      <div><label for="to">Inscrit jusqu'au</label><input type="date" id="to" name="to" value="<?= e($f['to']) ?>"></div>
      <div class="check"><label><input type="checkbox" name="never" value="1" <?= $f['never'] === '1' ? 'checked' : '' ?>> Jamais connectés</label></div>
    </div>
  </details>
  <div class="filter-row end">
    <div><label for="per">Par page</label>
      <select id="per" name="per"><?php foreach ($perChoices as $n): ?><option value="<?= (int) $n ?>" <?= $f['per'] === $n ? 'selected' : '' ?>><?= (int) $n ?></option><?php endforeach; ?></select></div>
    <input type="hidden" name="sort" value="<?= e($f['sort']) ?>"><input type="hidden" name="dir" value="<?= e($f['dir']) ?>">
    <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('users')) ?>">Réinitialiser</a>
  </div>
</form>

<div class="card">
  <div class="table-wrap">
  <table class="users-table">
    <thead><tr>
      <?= $th('id', 'ID') ?><?= $th('username', 'Utilisateur') ?><?= $th('role', 'Rôle') ?><?= $th('statut', 'Statut') ?>
      <th>Gouvernorat</th><?= $th('last_login_at', 'Dernière connexion') ?><?= $th('created_at', 'Inscrit le') ?><th class="right">Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><?= (int) $u->getId() ?></td>
        <td><a href="<?= e(url('user_show', ['id' => $u->getId()])) ?>"><b><?= e($u->getUsername()) ?></b></a>
            <?= $u->getId() === $me ? '<span class="badge badge-ok">vous</span>' : '' ?><br>
            <small class="muted"><?= e($u->getEmail()) ?></small></td>
        <td><span class="badge badge-<?= e($u->getRole()) ?>"><?= e(role_label($u->getRole())) ?></span></td>
        <td><span class="badge badge-<?= $u->isActive() ? 'ok' : 'warn' ?>"><?= e(statut_label($u->getStatut())) ?></span></td>
        <td><?= e($u->getGouvernorat() ?: '—') ?></td>
        <td><?= e($u->getLastLoginAt() ?: 'Jamais') ?></td>
        <td><?= e(substr($u->getCreatedAt(), 0, 10)) ?></td>
        <td class="right actions">
          <a class="btn btn-ghost btn-xs" href="<?= e(url('user_edit', ['id' => $u->getId()])) ?>">Modifier</a>
          <?php if ($u->getId() !== $me): ?>
          <form class="inline" method="POST" action="<?= e(url('user_toggle')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
            <input type="hidden" name="return" value="<?= e($returnQs) ?>">
            <button class="btn btn-outline btn-xs" type="submit"><?= $u->isActive() ? 'Désactiver' : 'Activer' ?></button>
          </form>
          <form class="inline" method="POST" action="<?= e(url('user_delete')) ?>"
                data-confirm="Supprimer définitivement « <?= e($u->getUsername()) ?> » et toutes ses données (exploitations, etc.) ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $u->getId() ?>">
            <button class="btn btn-danger btn-xs" type="submit">Supprimer</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="8" class="empty-row">Aucun utilisateur ne correspond à votre recherche.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <div class="table-foot">
    <span class="muted">Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php $action = 'users'; require __DIR__ . '/../partials/pagination.php'; ?>
  </div>
</div>
