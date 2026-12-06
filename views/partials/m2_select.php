<?php
/** Module M2 : <option> à partir d'un tableau clé => libellé. Variables : $opts (array), $sel (valeur sélectionnée). */
foreach ($opts as $k => $lbl): ?><option value="<?= e($k) ?>" <?= (string) $sel === (string) $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach;
