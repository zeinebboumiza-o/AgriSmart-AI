<div class="toolbar">
  <p class="muted"><b><?= count($liste) ?></b> conseil<?= count($liste) > 1 ? 's' : '' ?></p>
  <a class="btn btn-primary btn-sm" href="<?= e(url('conseil_add')) ?>"><svg class="ico"><use href="#i-plus"/></svg>Ajouter un conseil</a>
</div>

<form class="card filters" method="GET" action="<?= e(url('mes_conseils')) ?>">
  <input type="hidden" name="action" value="mes_conseils">
  <div class="filter-row">
    <div class="grow"><label for="observation">Observation</label>
      <select id="observation" name="observation"><option value="">Toutes les observations</option>
        <?php foreach ($observations as $id => $o): ?>
          <option value="<?= (int) $id ?>" <?= $idObservation === (int) $id ? 'selected' : '' ?>>#<?= (int) $id ?> · <?= e(date('d/m/Y', strtotime($o['date_observation']))) ?> · <?= e($o['culture']) ?> · <?= e($o['parcelle']) ?></option>
        <?php endforeach; ?>
      </select></div>
    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('mes_conseils')) ?>">Réinitialiser</a>
  </div>
</form>

<div class="card">
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Observation (jointure)</th><th>Statut observation</th><th>Type</th><th>Conseil</th><th>Retour</th><th class="right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$liste): ?><tr><td colspan="7" class="empty-row">Aucun conseil.</td></tr><?php endif; ?>
    <?php foreach ($liste as $c): $aRetour = $c['date_retour'] !== null; ?>
      <tr>
        <td><?= e(date('d/m/Y H:i', strtotime($c['date_conseil']))) ?></td>
        <td><a href="<?= e(url('expert_observation', ['id' => $c['observation_id']])) ?>"><b>#<?= (int) $c['observation_id'] ?> · <?= e($c['culture']) ?></b></a>
          <br><small class="muted"><?= e($c['parcelle']) ?> · observée le <?= e(date('d/m/Y', strtotime($c['date_observation']))) ?></small>
          <div class="sym-tags"><?php foreach (symptomes_labels($c['symptomes']) as $s): ?><span class="sym-tag"><?= e($s) ?></span><?php endforeach; ?></div></td>
        <td><span class="badge badge-<?= e(observation_statut_badge($c['statut_observation'])) ?>"><?= e(observation_statut_label($c['statut_observation'])) ?></span></td>
        <td><?= e(conseil_type_label($c['type_conseil'])) ?></td>
        <td style="max-width:280px"><?= e(mb_strimwidth($c['contenu'], 0, 120, '…', 'UTF-8')) ?></td>
        <td><?php if (!$aRetour): ?><span class="muted small">en attente</span>
          <?php elseif ((int) $c['applique'] === 1): ?><span class="badge badge-<?= e(efficacite_badge($c['efficacite'])) ?>"><?= e(Conseil::EFFICACITES[$c['efficacite']] ?? $c['efficacite']) ?></span>
          <?php else: ?><span class="badge badge-mute">Non appliqué</span><?php endif; ?></td>
        <td class="right actions">
          <?php if (!$aRetour): ?>
            <a class="btn btn-outline btn-xs" href="<?= e(url('conseil_edit', ['id' => $c['id']])) ?>">Modifier</a>
            <form class="inline" method="POST" action="<?= e(url('conseil_delete')) ?>" data-confirm="Supprimer ce conseil ?">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <input type="hidden" name="retour" value="mes_conseils">
              <button class="btn btn-danger btn-xs" type="submit">Supprimer</button></form>
          <?php else: ?><span class="muted small">verrouillé</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
