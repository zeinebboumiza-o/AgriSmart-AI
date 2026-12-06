<?php
/** Modèle d'e-mail des inscriptions aux formations. Variables fournies par FormationNotifier::renderEmail(). */
$tones = [
    'ok'     => ['#e5f4e1', '#1e6427'], 'warn' => ['#fcf1d6', '#87590a'],
    'danger' => ['#fde8e4', '#a3302a'], 'mute' => ['#eef0ec', '#5e6b62'],
];
[$pillBg, $pillFg] = $tones[$tone] ?? $tones['mute'];
$row = static fn(string $k, string $v): string =>
    '<tr><td style="padding:10px 0;border-bottom:1px solid #e7ebe1;font-size:13px;color:#6c7b70;width:34%;vertical-align:top">' . e($k)
    . '</td><td style="padding:10px 0;border-bottom:1px solid #e7ebe1;font-size:14.5px;color:#152419;font-weight:600;vertical-align:top">' . e($v) . '</td></tr>';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="color-scheme" content="light">
<title><?= e($heading) ?></title>
</head>
<body style="margin:0;padding:0;background:#f2f1ea;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-text-size-adjust:100%">
<div style="display:none;max-height:0;overflow:hidden;opacity:0"><?= e($heading) ?> : <?= e($titre) ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f1ea"><tr><td align="center" style="padding:28px 12px">
  <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:22px;overflow:hidden;border:1px solid #e2e6da">

    <tr><td style="background:#0d3b22;background-image:linear-gradient(135deg,#0d3b22 0%,#14532d 100%);padding:28px 32px">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
        <td width="52" style="vertical-align:middle"><img src="cid:agrismart-logo" width="46" height="46" alt="AgriSmart AI" style="display:block;border-radius:50%;border:0"></td>
        <td style="vertical-align:middle;padding-left:12px;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-.01em">AgriSmart <span style="color:#c8f25a">IA</span><br><span style="font-size:12px;font-weight:500;color:#b6d3a8;letter-spacing:.02em">Formations agricoles</span></td>
      </tr></table>
    </td></tr>

    <tr><td style="padding:34px 32px 8px">
      <span style="display:inline-block;background:<?= $pillBg ?>;color:<?= $pillFg ?>;font-size:12.5px;font-weight:700;padding:6px 13px;border-radius:999px"><?= e($statut) ?></span>
      <h1 style="margin:16px 0 10px;font-family:Georgia,'Times New Roman',serif;font-size:27px;line-height:1.2;color:#082416;font-weight:700"><?= e($heading) ?></h1>
      <p style="margin:0 0 6px;font-size:15px;line-height:1.65;color:#3a4a3f">Bonjour <?= e($prenom) ?>,</p>
      <p style="margin:0;font-size:15px;line-height:1.65;color:#3a4a3f"><?= e($intro) ?></p>
    </td></tr>

    <tr><td style="padding:22px 32px 4px">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbfaf5;border:1px solid #e7ebe1;border-radius:16px"><tr><td style="padding:8px 22px 10px">
        <div style="padding:14px 0 4px;font-size:12px;font-weight:700;color:#14532d;letter-spacing:.08em;text-transform:uppercase">Votre formation</div>
        <div style="font-family:Georgia,'Times New Roman',serif;font-size:19px;line-height:1.3;color:#082416;font-weight:700;padding-bottom:6px"><?= e($titre) ?></div>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
          <?= $row('Date', $date) ?>
          <?= $row('Durée', $duree) ?>
          <?= $row('Lieu', $lieu) ?>
          <?= $row('Statut', $statut) ?>
          <?php if ($motif !== ''): ?><?= $row('Motif', $motif) ?><?php endif; ?>
        </table>
      </td></tr></table>
    </td></tr>

    <?php if ($event === 'confirmation'): ?>
    <tr><td style="padding:22px 32px 4px">
      <div style="font-size:15px;font-weight:700;color:#082416;margin-bottom:8px">Informations pratiques</div>
      <ul style="margin:0;padding-left:20px;font-size:14px;line-height:1.75;color:#3a4a3f">
        <li>Merci d'arriver 15 minutes avant le début<?= $debut_heure !== '' ? ' (' . e($debut_heure) . ')' : '' ?> pour l'accueil.</li>
        <?php if (trim($conditions) !== ''): ?><li><?= e($conditions) ?></li><?php endif; ?>
        <li>Un empêchement ? Vous pouvez annuler votre inscription depuis « Mes formations » jusqu'à <?= (int) $annulation_jours ?> jour<?= $annulation_jours > 1 ? 's' : '' ?> avant le début, afin de libérer votre place pour un autre agriculteur.</li>
      </ul>
    </td></tr>
    <?php endif; ?>

    <?php if ($cta_url !== ''): ?>
    <tr><td align="center" style="padding:28px 32px 8px">
      <a href="<?= e($cta_url) ?>" style="display:inline-block;background:#14532d;color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;padding:14px 30px;border-radius:999px"><?= e($cta_label) ?></a>
    </td></tr>
    <?php endif; ?>

    <tr><td style="padding:26px 32px 30px">
      <p style="margin:0;font-size:14px;line-height:1.65;color:#3a4a3f">Bienvenue dans la communauté AgriSmart AI : <span style="font-style:italic">ensemble pour une agriculture plus performante et durable.</span></p>
    </td></tr>

    <tr><td style="background:#fbfaf5;border-top:1px solid #e7ebe1;padding:18px 32px;text-align:center;font-size:12px;line-height:1.6;color:#6c7b70">
      © <?= e($year) ?> AgriSmart AI · Gestion agricole intelligente<br>
      Vous recevez ce message car vous avez une demande d'inscription sur la plateforme. Merci de ne pas répondre à cet e-mail automatique.
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
