<?php /** Page d'accueil publique. Contenu issu de la présentation du projet. */ ?>
<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-text">
      <span class="pill">Transition écologique · Agriculture · Gestion durable des ressources</span>
      <h1>Votre terre a <span class="hl">des réponses</span>.</h1>
      <p class="lead">AgriSmart AI aide les petits et moyens agriculteurs tunisiens à gérer leur exploitation, économiser l'eau et décider avec des données, grâce à une plateforme centralisée intégrant l'intelligence artificielle.</p>
      <div class="cta-row">
        <a class="btn btn-gold btn-lg" href="<?= e(url('register')) ?>">Commencer gratuitement</a>
        <a class="btn btn-outline btn-lg" href="#modules">Découvrir les fonctionnalités</a>
      </div>
      <p class="tagline">Écouter la terre. Décider mieux. Préserver demain.</p>
    </div>
    <div class="hero-art" aria-hidden="true">
      <svg viewBox="0 0 520 420" xmlns="http://www.w3.org/2000/svg">
        <circle cx="400" cy="90" r="46" fill="#F9A825"/><circle cx="400" cy="90" r="62" fill="#F9A825" opacity=".18"/>
        <path d="M0 250C90 215 170 225 260 245S430 240 520 205V420H0Z" fill="#8DBB6B"/>
        <path d="M0 295C110 262 200 280 300 295S440 285 520 262V420H0Z" fill="#2E7D32"/>
        <path d="M0 345C130 318 240 335 340 348S470 338 520 322V420H0Z" fill="#1B5E20"/>
        <g class="sway"><rect x="118" y="215" width="9" height="46" rx="3" fill="#7A4B2A"/><circle cx="122" cy="205" r="30" fill="#7FA45C"/><circle cx="104" cy="220" r="20" fill="#6B9250"/><circle cx="142" cy="220" r="20" fill="#6B9250"/></g>
        <g class="sway d2"><rect x="252" y="240" width="9" height="40" rx="3" fill="#7A4B2A"/><circle cx="256" cy="230" r="26" fill="#9BC477"/><circle cx="240" cy="243" r="17" fill="#7FA45C"/><circle cx="273" cy="243" r="17" fill="#7FA45C"/></g>
        <g class="sway d3"><rect x="372" y="236" width="9" height="42" rx="3" fill="#7A4B2A"/><circle cx="376" cy="226" r="28" fill="#7FA45C"/><circle cx="358" cy="240" r="18" fill="#6B9250"/><circle cx="395" cy="240" r="18" fill="#6B9250"/></g>
        <g transform="translate(300 250)"><circle r="56" fill="#fff" opacity=".96"/><circle r="50" fill="#2E7D32"/>
          <path d="M0-26C22-24 30-3 23 17 17 29-1 33-16 26-23 10-18-13 0-26Z" fill="#fff"/><path d="M-14 27 19-21" stroke="#2E7D32" stroke-width="5" stroke-linecap="round"/>
          <circle cx="-7" cy="5" r="5" fill="#F9A825"/><circle cx="13" cy="-6" r="5" fill="#F9A825"/><circle cx="1" cy="15" r="5" fill="#F9A825"/></g>
      </svg>
    </div>
  </div>
</section>

<section class="section" id="concept">
  <div class="wrap">
    <h2 class="section-title reveal">Cinq problèmes. Un seul homme. <span class="hl">Aucune vue d'ensemble.</span></h2>
    <p class="section-sub reveal">Le quotidien d'un agriculteur, entre intuition et informations dispersées.</p>
    <div class="cards-5">
      <?php foreach ([
        ['drop','Quand irriguer ?','Il décide au flair.'],
        ['coin','Des dépenses qui montent','Sans vision claire des coûts.'],
        ['leaf','Des feuilles qui changent','Maladie ou simple stress ?'],
        ['bars','Des infos dispersées','Carnet, messages, mémoire.'],
        ['sun','Des décisions à l\'aveugle','Quelles conséquences demain ?'],
      ] as [$ic,$t,$d]): ?>
        <article class="problem reveal"><svg class="ico big"><use href="#i-<?= e($ic) ?>"/></svg><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
      <?php endforeach; ?>
    </div>
    <div class="goals">
      <div class="goal reveal"><b>Centraliser</b><span>Un seul espace pour toute l'exploitation</span></div>
      <div class="goal reveal"><b>Économiser</b><span>Eau, ressources et dépenses</span></div>
      <div class="goal reveal"><b>Décider</b><span>Des données aux recommandations</span></div>
    </div>
  </div>
</section>

<section class="section alt" id="eau">
  <div class="wrap">
    <h2 class="section-title reveal">Une eau rare, des décisions critiques</h2>
    <div class="facts">
      <div class="fact reveal"><div class="num">80 %</div><p>des prélèvements d'eau douce sont destinés à l'agriculture</p></div>
      <div class="fact reveal"><div class="num">390 m³</div><p>d'eau renouvelable par habitant et par an (2020)</p></div>
      <div class="fact reveal"><div class="num">96 %</div><p>de niveau de stress hydrique atteint en 2019</p></div>
    </div>
    <p class="callout reveal">Dans un pays en stress hydrique, chaque irrigation est une décision stratégique.</p>
    <p class="source">Source : FAO, Water Scarcity Initiative NENA – Tunisie (fao.org/in-action/water-scarcity-initiative-nena/countries/tunisia/en)</p>
  </div>
</section>

<section class="section" id="modules">
  <div class="wrap">
    <h2 class="section-title reveal">Une plateforme, quatre piliers</h2>
    <p class="section-sub reveal">Notre innovation : la combinaison.</p>
    <div class="modules">
      <article class="module reveal"><span class="mbadge m1">M1</span><h3>Gestion de l'exploitation</h3><p>Comptes, profils et exploitations. Parcelles, cultures et surfaces au même endroit.</p></article>
      <article class="module reveal"><span class="mbadge m2">M2</span><h3>Irrigation et ressources</h3><p>Calendrier d'irrigation, alertes météo, suivi des volumes et du risque de stress hydrique.</p></article>
      <article class="module reveal"><span class="mbadge m3">M3</span><h3>Diagnostic par photo</h3><p>Photographiez une feuille : causes possibles, niveau de confiance, première mesure et avis d'un spécialiste.</p></article>
      <article class="module reveal"><span class="mbadge m4">M4</span><h3>Simulateur « Et si… ? »</h3><p>Et si je réduisais mon irrigation de 20 % ? Comparez eau, dépenses et risque avant de décider.</p></article>
      <article class="module reveal"><span class="mbadge m5">M5</span><h3>Récoltes, dépenses & rapports</h3><p>Suivez vos récoltes et vos coûts, obtenez un rapport de rentabilité et vos indicateurs d'impact durable.</p></article>
    </div>
  </div>
</section>

<section class="section alt" id="parcours">
  <div class="wrap">
    <h2 class="section-title reveal">Le parcours en 7 étapes</h2>
    <ol class="steps">
      <?php foreach (['Enregistrer','Suivre','Irriguer','Photographier','Recevoir','Simuler','Comprendre'] as $i => $s): ?>
        <li class="reveal"><span><?= $i + 1 ?></span><?= e($s) ?></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section class="section" id="avantages">
  <div class="wrap">
    <h2 class="section-title reveal">Les avantages d'AgriSmart AI</h2>
    <div class="adv">
      <div class="adv-item reveal"><svg class="ico"><use href="#i-check"/></svg><div><b>Meilleurs rendements</b><p>Diagnostic précoce et conseils ciblés.</p></div></div>
      <div class="adv-item reveal"><svg class="ico"><use href="#i-check"/></svg><div><b>Moins de pertes</b><p>Maladies repérées avant de se propager.</p></div></div>
      <div class="adv-item reveal"><svg class="ico"><use href="#i-check"/></svg><div><b>Eau et intrants économisés</b><p>Irrigation et traitements au bon moment.</p></div></div>
      <div class="adv-item reveal"><svg class="ico"><use href="#i-check"/></svg><div><b>Décisions éclairées</b><p>Des données claires, pas des intuitions.</p></div></div>
    </div>
    <h3 class="odd-title reveal">Notre contribution aux Objectifs de développement durable</h3>
    <div class="odds">
      <?php foreach ([[2,'Faim zéro','Suivre les récoltes et repérer tôt les maladies','#D39A1E'],[6,'Eau propre et assainissement','Suivre et réduire l\'eau d\'irrigation','#26A5D3'],[12,'Consommation et production responsables','Maîtriser ressources et dépenses','#B98227'],[13,'Lutte contre les changements climatiques','S\'adapter avec météo et scénarios','#3E7E46'],[15,'Vie terrestre','Limiter la surexploitation et les traitements inutiles','#4FAE2C']] as [$n,$t,$d,$c]): ?>
        <div class="odd reveal"><span class="odd-n" style="background:<?= e($c) ?>"><?= (int) $n ?></span><b><?= e($t) ?></b><p><?= e($d) ?></p></div>
      <?php endforeach; ?>
    </div>
    <p class="source">Une contribution, pas une garantie : l'impact dépend de l'usage réel par les agriculteurs.</p>
  </div>
</section>

<section class="cta-band">
  <div class="wrap">
    <h2>« L'agriculture intelligente n'est pas un luxe, c'est une nécessité. »</h2>
    <a class="btn btn-gold btn-lg" href="<?= e(url('register')) ?>">Créer mon compte</a>
  </div>
</section>
