<?php
/**
 * Page FAQ : questions fréquentes accessibles (accordéon).
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/partials/layout.php';

$faq = [
    [
        'id'    => 'fonctionnement',
        'group' => 'Le comparateur',
        'q'     => 'Comment fonctionne la recommandation ?',
        'a'     => [
            'Le moteur fonctionne en cinq étapes, toutes déterministes et vérifiables :',
            '1. Vos réponses sont validées (budget, technologie, taille du foyer, usages, appareils, priorité).',
            '2. La bande passante nécessaire est estimée à partir de vos usages, du nombre d’appareils et du nombre de personnes.',
            '3. La consommation mensuelle volumétrique est estimée de la même façon.',
            '4. Les offres sont filtrées : budget respecté, débit minimum atteint, technologie préférée si elle est disponible.',
            '5. Chaque offre éligible est notée sur six critères pondérés selon votre priorité, puis classée.',
            'C’est un système à base de règles explicites, et non un modèle d’intelligence artificielle entraîné. Les poids et les seuils sont centralisés dans un fichier de configuration et documentés dans le code.',
        ],
    ],
    [
        'id'    => 'technologies',
        'group' => 'Les technologies',
        'q'     => 'Quelle différence entre ADSL, VDSL et fibre ?',
        'a'     => [
            'ADSL utilise la paire cuivre téléphonique. C’est la technologie la plus répandue mais la plus limitée : quelques dizaines de Mbit/s, et la débit baisse avec la distance entre votre boîtier et le central.',
            'VDSL (Very-high-speed DSL) exploite la même paire cuivre mais sur une fréquence plus élevée. On obtient facilement plusieurs centaines de Mbit/s, à condition d’être assez proche du central.',
            'La fibre optique (FTTH) remplace le cuivre par des fibres de verre jusqu’à l’immeuble. Elle offre le débit le plus élevé, un débit upload symétrique, une latence faible et une excellente stabilité.',
            'En pratique : l’ADSL convient à un usage léger, le VDSL à un usage intensif sur cuivre, la fibre à un foyer très connecté ou à un usage simultané important.',
        ],
    ],
    [
        'id'    => 'vitesse',
        'group' => 'Comprendre les chiffres',
        'q'     => 'Comment comprendre un débit annoncé ?',
        'a'     => [
            'Le débit indiqué est le débit maximal théorique en download. Il s’exprime en Mbit/s (mégabits par seconde), et non en Mbytes/s : un débit de 100 Mbit/s correspond à environ 12,5 Mbytes/s en pratique.',
            'Le débit réellement ressenti dépend de votre équipement (routeur, câblage, Wi-Fi), de la distance au central, de l’heure d’utilisation et de l’occupation du réseau.',
            'Une connexion à 100 Mbit/s ne signifie pas que 100 Mbit/s sont disponibles pour chaque appareil : la bande passante est partagée entre les usages simultanés.',
            'C’est pourquoi le moteur estime un « débit recommandé » supérieur à la somme simple de vos usages : il applique un coefficient de simultanéité et une marge de sécurité.',
        ],
    ],
    [
        'id'    => 'consommation',
        'group' => 'Comprendre les chiffres',
        'q'     => 'Comment la consommation mensuelle est-elle estimée ?',
        'a'     => [
            'La consommation retenue est un ordre de grandeur mensuel, calculé ainsi : un volume de base par personne, un volume par appareil connecté, puis les volumes propres à chaque usage déclaré (streaming, gaming, visioconférence, télétravail, téléchargements).',
            'Quelques repères usuels : une heure de streaming en haute définition consomme environ 3 Go, une visioconférence environ 0,5 Go par participant et par heure.',
            'Ce chiffre sert principalement à vérifier qu’une offre avec quota ne sera pas saturée, ou qu’une offre « illimitée » apporte un avantage réel dans votre cas.',
            'Il s’agit d’une estimation moyenne : un usage réel plus intense augmentera votre consommation, et les dépassements éventuels dépendent des conditions de l’offre concernée.',
        ],
    ],
    [
        'id'    => 'disponibilite',
        'group' => 'Offres & éligibilité',
        'q'     => 'Une offre est-elle disponible chez moi ?',
        'a'     => [
            'La disponibilité technique dépend de votre adresse : infrastructure en place, longueur de la paire cuivre, fibre collective ou non, et éligibilité géographique à chaque offre.',
            'Le comparateur ne peut pas vérifier ces informations : il ne connaît pas votre adresse et n&rsquo;a pas accès aux outils de couverture de l&rsquo;opérateur.',
            'La seule source fiable reste la vérification de l&rsquo;éligibilité par l&rsquo;opérateur lui-même, lors de la commande ou via ses outils de test en ligne.',
            'Le site vous aide à comparer ce qui est comparable : le prix, le débit, l&rsquo;engagement, l&rsquo;installation et le quota.',
        ],
    ],
    [
        'id'    => 'eligibilite',
        'group' => 'Offres & éligibilité',
        'q'     => 'Comment savoir si je suis éligible à une offre ?',
        'a'     => [
            'L’éligibilité se vérifie au moment de la souscription : l’opérateur teste votre ligne et votre adresse avant d’activer le service.',
            'Points qui influencent l’éligibilité : la technologie disponible à votre adresse, la présence ou non de fibre dans l’immeuble, et pour le cuivre, la qualité de la paire de téléphone.',
            'Ces informations ne sont pas communiquées à ce comparateur, qui reste un outil d’aide à la décision indépendant.',
        ],
    ],
    [
        'id'    => 'prix',
        'group' => 'Offres & éligibilité',
        'q'     => 'Comment vérifier les prix et les conditions officielles ?',
        'a'     => [
            'Les tarifs, frais d’installation, durées d’engagement, conditions de résiliation et promotions éventuelles sont visibles uniquement sur les canaux officiels de l’opérateur : site institutionnel, boutique physique, service client et documentation contractuelle.',
            'Sur ce site de démonstration, les offres sont fictives. Elles servent à illustrer le fonctionnement de l’outil et ne correspondent à aucun catalogue en cours.',
            'Une recommandation même bien argumentée ne remplace pas la lecture des conditions contractuelles avant signature.',
        ],
    ],
    [
        'id'    => 'recommandation',
        'group' => 'Le comparateur',
        'q'     => 'Pourquoi l’offre recommandée n’est-elle pas la plus rapide ?',
        'a'     => [
            'Parce que le moteur ne classe pas uniquement sur le débit. Le prix, l’adéquation au budget, la technologie et le rapport débit/prix pèsent selon la priorité que vous avez choisie.',
            'Une offre à 500 Mbps n’est pas pertinente si votre budget est de 30 TND par mois : elle serait hors budget, et la recommandation en tient compte.',
            'Les raisons affichées sous chaque recommandation expliquent précisément les critères qui l’ont favorisée.',
        ],
    ],
    [
        'id'    => 'alternatives',
        'group' => 'Le comparateur',
        'q'     => 'Que signifient les alternatives proposées ?',
        'a'     => [
            'Ce sont les offres classées juste après la recommandation, selon le même score et les mêmes règles de pondération.',
            'Elles servent à deux usages : vérifier qu’un choix légèrement différent ne changerait pas grand-chose, ou comparer le prix, le débit et l’engagement avant de trancher.',
            'Vous pouvez les comparer côte à côte avec la recommandation dans le comparateur, qui accepte jusqu’à trois offres.',
        ],
    ],
    [
        'id'    => 'donnees',
        'group' => 'Vos données',
        'q'     => 'Que deviennent les données que je saisis ?',
        'a'     => [
            'Les réponses au questionnaire ne sont conservées que le temps de votre session : elles servent à calculer la recommandation et à afficher la page de résultat.',
            'Le formulaire de contact ne collecte que votre nom, votre adresse e-mail, le numéro de téléphone éventuellement fourni et le contenu du message. Aucune donnée bancaire n’est attendue.',
            'Les demandes sont enregistrées dans la base de données de l’application, ou dans un fichier local si la base n’est pas disponible. Elles ne sont transmises à aucun tiers.',
        ],
    ],
];

$groups = [];
foreach ($faq as $entry) {
    $groups[$entry['group']][] = $entry;
}

render_header([
    'title'       => 'Questions fréquentes',
    'active'      => 'faq',
    'description' => 'Comment fonctionne la recommandation, quelles différences entre ADSL, VDSL et fibre, comment lire un débit, comment est estimée la consommation et où vérifier les prix officiels.',
]);
?>

<section class="page-hero page-hero--compact">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <ol>
                <li><a href="index.php">Accueil</a></li>
                <li aria-current="page">FAQ</li>
            </ol>
        </nav>
        <h1 class="page-hero__title">Questions fréquentes</h1>
        <p class="page-hero__lead">
            Tout ce qu’il faut savoir sur le fonctionnement du comparateur, les technologies
            disponibles et la lecture des estimations.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="faq-layout">
            <nav class="faq-nav" aria-label="Sommaire des questions">
                <h2 class="faq-nav__title">Sommaire</h2>
                <ul>
                    <?php foreach ($groups as $groupName => $entries): ?>
                        <li><a href="#faq-<?= e((string) $entries[0]['id']) ?>"><?= e($groupName) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="contact.php">Poser une question</a></li>
                </ul>
            </nav>

            <div>
                <div class="accordion" data-accordion>
                    <?php foreach ($faq as $index => $entry): ?>
                        <div class="accordion__item<?= $index === 0 ? ' is-open' : '' ?>" id="faq-<?= e($entry['id']) ?>">
                            <h3>
                                <button type="button" class="accordion__trigger"
                                        aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>"
                                        aria-controls="panel-<?= e($entry['id']) ?>"
                                        id="trigger-<?= e($entry['id']) ?>">
                                    <?= e($entry['q']) ?>
                                    <span class="accordion__icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                                    </span>
                                </button>
                            </h3>
                            <div class="accordion__panel" id="panel-<?= e($entry['id']) ?>"
                                 role="region" aria-labelledby="trigger-<?= e($entry['id']) ?>">
                                <?php foreach ($entry['a'] as $paragraph): ?>
                                    <p><?= e($paragraph) ?></p>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card card--soft" style="margin-top:2rem">
                    <h2 class="card__title">Vous ne trouvez pas votre réponse&nbsp;?</h2>
                    <p class="card__text">
                        Écrivez-nous : nous vous aiderons à clarifier votre besoin et à comparer
                        les offres qui correspondent à votre situation.
                    </p>
                    <div class="cluster" style="margin-top:1rem">
                        <a class="btn btn--primary btn--sm" href="contact.php">Nous contacter</a>
                        <a class="btn btn--ghost btn--sm" href="questionnaire.php">Refaire le questionnaire</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php render_footer(); ?>
