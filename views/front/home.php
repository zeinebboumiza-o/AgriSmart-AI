
<section class="lp-hero">
  <div class="lp-wrap lp-hero-grid">
    <div>
      <span class="lp-badge"><svg class="ico"><use href="#i-sparkle"/></svg>Intelligence agricole alimentée par l'IA</span>
      <h1>Chaque domaine, <em class="g">compris.</em></h1>
      <p class="lp-lead">AgriSmart AI rassemble vos terres, vos cultures, votre eau et la santé de vos plantes en une seule image vivante — et vous met en relation avec des experts agricoles lorsqu'une décision est importante.</p>
      <div class="lp-cta">
        <a class="lp-btn lp-btn-dark" href="<?= e(url('register')) ?>">Commencez à devenir plus intelligent <svg class="ico"><use href="#i-arrow"/></svg></a>
        <a class="lp-btn lp-btn-light" href="#fonctionnement">Voyez comment ça fonctionne</a>
      </div>
      <div class="lp-checks">
        <span><svg class="ico"><use href="#i-check"/></svg>Gestion des exploitations et des parcelles</span>
        <span><svg class="ico"><use href="#i-check"/></svg>Détection des maladies des feuilles</span>
        <span><svg class="ico"><use href="#i-check"/></svg>Consultations d'experts</span>
      </div>
    </div>
    <div class="lp-art" data-tilt>
      <?php require __DIR__ . '/../partials/farm-iso.php'; ?>
      <div class="lp-float-card lp-humid" data-depth="1.2"><small>Humidité du sol</small><b>62%</b><div class="bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></div>
      <div class="lp-float-card lp-ai" data-depth="0.8"><small><svg class="ico"><use href="#i-scan"/></svg>Analyse de l'IA</small><b>Risque de mildiou accru dans la serre B</b><span>Aérez ce soir et inspectez les feuilles inférieures.</span></div>
      <div class="lp-art-note">Exemple illustratif</div>
    </div>
  </div>
</section>

<section class="lp-section" id="fonctionnalites">
  <div class="lp-wrap">
    <span class="lp-kicker reveal">La plateforme</span>
    <h2 class="lp-h2 reveal">Dix outils que les agriculteurs utilisent quotidiennement, réunis en un seul.</h2>
    <div class="lp-bento">
      <article class="lp-tile paper reveal">
        <svg class="ico t-ico"><use href="#i-map"/></svg>
        <h3>Fermes, terres et parcelles</h3>
        <p>Cartographiez chaque exploitation et parcelle avec sa superficie, sa culture et son état sanitaire, et visualisez l'ensemble de votre activité en un coup d'œil.</p>
        <div class="lp-swatches" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
      </article>
      <article class="lp-tile night reveal">
        <svg class="ico t-ico"><use href="#i-scan"/></svg>
        <h3>Détection de maladies à partir d'une photo</h3>
        <p>Photographiez une feuille. L'analyse d'image permet d'identifier la maladie probable, son degré de gravité et les mesures à prendre.</p>
        <div class="lp-chips"><span class="on">Mildiou tardif</span><span>Oïdium</span><span>Tache de feuille</span><span>Rouille</span><span>Chlorose</span></div>
      </article>
    </div>
    <div class="lp-trio">
      <article class="lp-tile c1 reveal"><svg class="ico t-ico"><use href="#i-sprout"/></svg><h3>Surveillance des cultures</h3><p>Suivez chaque culture, des semis à la récolte, en indiquant les stades de croissance et les scores de santé.</p></article>
      <article class="lp-tile c2 reveal"><svg class="ico t-ico"><use href="#i-drop"/></svg><h3>Gestion de l'irrigation</h3><p>Planifiez l'arrosage en fonction de l'humidité du sol et des précipitations afin de ne gaspiller aucune goutte.</p></article>
      <article class="lp-tile c3 reveal"><svg class="ico t-ico"><use href="#i-chat"/></svg><h3>Consultations d'experts</h3><p>Posez votre question à un expert agricole et obtenez des conseils concrets.</p></article>
    </div>
    <div class="lp-strip reveal">
      <div><span class="s-ico"><svg class="ico"><use href="#i-sparkle"/></svg></span><span><b>Recommandations IA</b><p>Étapes suivantes clairement définies : arrosage, fertilisation, protection et récolte.</p></span></div>
      <div><span class="s-ico"><svg class="ico"><use href="#i-bell"/></svg></span><span><b>Alertes agricoles</b><p>Alertes météo, maladies et irrigation avant qu'elles ne vous coûtent cher.</p></span></div>
      <div><span class="s-ico"><svg class="ico"><use href="#i-bars"/></svg></span><span><b>Statistiques et rapports</b><p>Graphiques et exportations pour les exploitations agricoles, les experts et l'ensemble de la plateforme.</p></span></div>
    </div>
  </div>
</section>

<section class="lp-section lp-dark" id="fonctionnement">
  <div class="lp-wrap">
    <span class="lp-kicker reveal">Comment ça marche</span>
    <h2 class="lp-h2 reveal">De la parcelle aux décisions prises avec assurance.</h2>
    <div class="lp-steps">
      <div class="lp-step reveal"><span class="n">01</span><b>Décrivez votre ferme</b><p>Ajoutez votre emplacement, vos cultures et vos conditions de culture grâce à une courte procédure guidée.</p></div>
      <div class="lp-step reveal"><span class="n">02</span><b>Surveillez chaque parcelle</b><p>Santé, humidité et stade de croissance sont étroitement liés pour l'ensemble de vos terres.</p></div>
      <div class="lp-step reveal"><span class="n">03</span><b>Suivez les instructions</b><p>Les recommandations et les alertes vous indiquent ce qui compte aujourd'hui.</p></div>
      <div class="lp-step reveal"><span class="n">04</span><b>Demandez à un expert</b><p>Posez une question et suivez la réponse dans votre historique.</p></div>
    </div>
    <div class="lp-spaces">
      <a class="lp-space reveal" href="<?= e(url('login', ['role' => 'agriculteur'])) ?>"><span class="sp-ico"><svg class="ico"><use href="#i-sprout"/></svg></span><span><small>Espace de travail</small><h3>Agriculteur</h3><p>Gérer les exploitations agricoles, les parcelles, l'irrigation et la santé des cultures.</p></span><svg class="ico go"><use href="#i-arrow"/></svg></a>
      <a class="lp-space reveal" href="<?= e(url('login', ['role' => 'specialiste'])) ?>"><span class="sp-ico"><svg class="ico"><use href="#i-expert"/></svg></span><span><small>Espace de travail</small><h3>Expert agricole</h3><p>Examiner les demandes et conseiller les agriculteurs.</p></span><svg class="ico go"><use href="#i-arrow"/></svg></a>
      <a class="lp-space reveal" href="<?= e(url('login', ['role' => 'admin'])) ?>"><span class="sp-ico"><svg class="ico"><use href="#i-shield"/></svg></span><span><small>Espace de travail</small><h3>Administrateur</h3><p>Superviser les comptes, les exploitations agricoles et l'activité de la plateforme.</p></span><svg class="ico go"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</section>

<section class="lp-section" id="ia">
  <div class="lp-wrap lp-intel">
    <div class="lp-phone reveal" aria-hidden="true">
      <svg class="leaf" viewBox="0 0 300 420">
        <path d="M150 8C70 80 40 170 46 250c6 90 54 150 104 162 50-12 98-72 104-162C260 170 230 80 150 8Z" fill="#36a64a"/>
        <path d="M150 8C110 90 96 180 102 260c4 70 22 120 48 152V8Z" fill="#2b8a3e" opacity=".75"/>
        <path d="M150 20V412" stroke="#1f6a30" stroke-width="5"/>
        <path d="M150 120 92 80M150 120l58-40M150 190 72 140M150 190l78-50M150 260 80 220M150 260l70-40M150 330 92 300M150 330l58-30" stroke="#1f6a30" stroke-width="4" stroke-linecap="round" fill="none"/>
        <rect x="186" y="172" width="70" height="70" rx="8" fill="none" stroke="#c8f25a" stroke-width="4" stroke-dasharray="14 8"/>
        <circle cx="214" cy="212" r="20" fill="#d4583c"/><circle cx="238" cy="190" r="8" fill="#d4583c"/><circle cx="84" cy="316" r="12" fill="#b0603c"/>
      </svg>
      <div class="lp-scan"></div>
      <div class="lp-result reveal"><small>Exemple de résultat</small><b>mildiou · modéré</b><div class="meter"><i></i></div><span>Correspondance à 91 %</span></div>
    </div>
    <div>
      <span class="lp-kicker reveal">L'intelligence</span>
      <h2 class="reveal">L'œil d'un agronome, sur chaque feuille.</h2>
      <p class="lp-lead reveal">AgriSmart AI interprète les signaux que dissimule une saison chargée — une photo de feuille, une baisse de l'humidité du sol, un changement de prévisions — et les transforme en conseils clairs et concis.</p>
      <div class="lp-feats">
        <div class="reveal"><span class="f-ico"><svg class="ico"><use href="#i-scan"/></svg></span><span><b>Analyse d'image</b><p>Téléchargez une photo de feuille pour identifier les maladies probables et leur gravité.</p></span></div>
        <div class="reveal"><span class="f-ico"><svg class="ico"><use href="#i-sparkle"/></svg></span><span><b>Des recommandations adaptées à votre ferme</b><p>Les conseils sont adaptés à votre situation géographique, votre sol, votre eau et vos cultures.</p></span></div>
        <div class="reveal"><span class="f-ico"><svg class="ico"><use href="#i-leaf"/></svg></span><span><b>L'expertise humaine quand elle compte</b><p>En cas d'incertitude, un expert agricole est consulté en un seul clic.</p></span></div>
      </div>
    </div>
  </div>
</section>

<section class="lp-wrap">
  <div class="lp-stats reveal">
    <div><b data-count="10">10</b><span class="lbl">modules de gestion agricole</span></div>
    <div><b data-count="3">3</b><span class="lbl">espaces de travail connectés</span></div>
    <div><b><span data-count="7">7</span><em>jours</em></b><span class="lbl">perspectives d'irrigation</span></div>
    <div><b>24/7</b><span class="lbl">surveillance des alertes</span></div>
  </div>
</section>

<section class="lp-section" id="avantages">
  <div class="lp-wrap">
    <div class="lp-why">
      <div>
        <span class="lp-kicker reveal">Pourquoi c'est important</span>
        <h2 class="reveal">Meilleures récoltes, empreinte écologique réduite.</h2>
        <p class="lp-lead reveal">Conçu pour répondre aux réalités du terrain : eau limitée, météo imprévisible et manque de temps.</p>
      </div>
      <div class="lp-why-grid">
        <div class="reveal"><h3>Utilisez moins d'eau</h3><p>Irriguer en fonction des besoins réels du sol et du ciel.</p></div>
        <div class="reveal"><h3>Détecter les problèmes tôt</h3><p>Les alertes et les analyses de feuilles permettent de détecter les problèmes avant qu'ils ne se propagent.</p></div>
        <div class="reveal"><h3>Décidez avec des preuves</h3><p>Les graphiques et les données historiques remplacent les conjectures.</p></div>
        <div class="reveal"><h3>Obtenez de l'aide plus rapidement</h3><p>Nos experts prennent en compte le contexte de votre exploitation pour chaque question.</p></div>
        <div class="reveal"><h3>Gardez tout ensemble</h3><p>Exploitations agricoles, parcelles, cultures et conseils, tout en un seul endroit.</p></div>
        <div class="reveal"><h3>Cultiver plus durablement</h3><p>Des sols plus sains et moins de gaspillage d'intrants, saison après saison.</p></div>
      </div>
    </div>

    <div class="lp-quotes">
      <figure class="lp-quote reveal"><svg class="ico q"><use href="#i-quote"/></svg><p>« Je consulte mes plans en prenant un café et je sais exactement par où commencer la journée. »</p><span>Scénario d'usage · Producteur d'agrumes</span></figure>
      <figure class="lp-quote dark reveal"><svg class="ico q"><use href="#i-quote"/></svg><p>« Les demandes arrivent avec le contexte de l'exploitation agricole en pièce jointe. Mes conseils sont plus rapides et plus précis. »</p><span>Scénario d'usage · Phytopathologiste</span></figure>
      <figure class="lp-quote reveal"><svg class="ico q"><use href="#i-quote"/></svg><p>« Un seul écran me permet de voir comment se porte l'ensemble du réseau d'exploitations agricoles et d'experts. »</p><span>Scénario d'usage · Directeur de coopérative</span></figure>
    </div>
  </div>
</section>

<section class="lp-final reveal">
  <h2>Mettez votre ferme en valeur.</h2>
  <p>Créez un compte, décrivez votre terrain et recevez vos premiers conseils personnalisés en quelques minutes.</p>
  <a class="lp-btn lp-btn-lime" href="<?= e(url('register')) ?>">Créez votre compte <svg class="ico"><use href="#i-arrow"/></svg></a>
</section>
