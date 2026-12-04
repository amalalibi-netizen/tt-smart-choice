<?php
/**
 * Page d'accueil de TT Smart Choice.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/partials/layout.php';

$allOffers = OfferRepository::all();
$preview   = array_slice($allOffers, 0, 3);

$faqPreview = [
    [
        'q' => 'Comment fonctionne la recommandation ?',
        'a' => 'Un moteur à base de règles — et non un modèle d\'intelligence artificielle — estime la bande passante nécessaire à partir de votre foyer, de vos appareils et de vos usages, puis classe les offres selon votre budget, votre technologie préférée et votre priorité (prix, débit, stabilité ou illimité).',
    ],
    [
        'q' => 'Quelle différence entre ADSL, VDSL et fibre ?',
        'a' => 'L\'ADSL utilise la paire cuivre telefonique, le VDSL exploite la même paire mais sur une fréquence plus élevée, et la fibre optique remplace le cuivre par des fibres de verre. La fibre offre le meilleur débit, la meilleure latence et la plus grande stabilité.',
    ],
    [
        'q' => 'Comment est estimée la consommation mensuelle ?',
        'a' => 'Nous additionnons un volume de base par personne et par appareil, puis les volumes propres à chaque usage déclaré (streaming, gaming, visioconférence…). Le résultat est un ordre de grandeur, pas une facture.',
    ],
    [
        'q' => 'Les prix affichés sont-ils les prix officiels ?',
        'a' => 'Non. Ce site est une démonstration technique : les offres sont fictives. Seuls les canaux officiels de Tunisie Telecom peuvent vous confirmer un tarif, un engagement ou une disponibilité.',
    ],
];

render_header([
    'title'       => 'Choisir son offre Internet en toute confiance',
    'active'      => 'accueil',
    'description' => 'TT Smart Choice compare les offres Internet (ADSL, VDSL, fibre) et vous recommande la formule adaptée à votre foyer, votre budget et vos usages.',
]);
?>

<!-- ================= HERO ================= -->
<section class="hero" aria-labelledby="hero-title">
    <div class="container hero__inner">
        <div class="hero__content">
            <p class="eyebrow">Comparateur d&rsquo;offres Internet</p>
            <h1 class="hero__title" id="hero-title">
                Le bon choix d&rsquo;Internet,<br>
                <strong>en 6 questions simples.</strong>
            </h1>
            <p class="hero__lead">
                TT Smart Choice analyse votre budget, la taille de votre foyer, vos usages et vos
                priorités, puis vous propose l&rsquo;offre la plus adaptée — avec des explications
                claires et des alternatives comparables.
            </p>

            <div class="hero__actions">
                <a class="btn btn--primary btn--lg" href="questionnaire.php">
                    Comparer les offres
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </a>
                <a class="btn btn--ghost btn--lg" href="offres.php">Découvrir les offres</a>
            </div>

            <div class="hero__proof">
                <div class="hero__proof-item">
                    <strong><?= count($allOffers) ?></strong>
                    <span>offres comparées</span>
                </div>
                <div class="hero__proof-item">
                    <strong>3</strong>
                    <span>technologies (ADSL, VDSL, fibre)</span>
                </div>
                <div class="hero__proof-item">
                    <strong>≈ 1 min</strong>
                    <span>pour obtenir une recommandation</span>
                </div>
            </div>
        </div>

        <div class="hero__visual">
            <div class="hero__panel">
                <div class="hero__panel-head">
                    <p class="hero__panel-title">Débits comparés</p>
                    <span class="badge badge--demo">Démo</span>
                </div>
                <div class="hero__bars">
                    <div class="hero__bar">
                        <span class="hero__bar-label"><span>ADSL 20</span><span>20 Mbps</span></span>
                        <span class="hero__bar-track"><span class="hero__bar-fill" style="width: 12%"></span></span>
                    </div>
                    <div class="hero__bar">
                        <span class="hero__bar-label"><span>ADSL 40</span><span>40 Mbps</span></span>
                        <span class="hero__bar-track"><span class="hero__bar-fill" style="width: 22%"></span></span>
                    </div>
                    <div class="hero__bar">
                        <span class="hero__bar-label"><span>VDSL 100</span><span>100 Mbps</span></span>
                        <span class="hero__bar-track"><span class="hero__bar-fill" style="width: 48%"></span></span>
                    </div>
                    <div class="hero__bar hero__bar--accent">
                        <span class="hero__bar-label"><span>Fibre 500</span><span>500 Mbps</span></span>
                        <span class="hero__bar-track"><span class="hero__bar-fill" style="width: 96%"></span></span>
                    </div>
                </div>
                <p class="small muted" style="margin-top:1.25rem">
                    Comparaison visuelle sur la base du catalogue de démonstration.
                </p>
            </div>
            <div class="hero__visual-tag">
                <span>6</span>
                questions, pas plus
            </div>
        </div>
    </div>
</section>

<!-- ================= COMMENT ÇA MARCHE ================= -->
<section class="section" id="comment-ca-marche" aria-labelledby="steps-title">
    <div class="container">
        <div class="section__head section__head--center">
            <p class="eyebrow">Comment ça marche</p>
            <h2 id="steps-title">Trois étapes, une recommandation argumentée</h2>
            <p class="lead">
                Pas de jargon, pas de devis à remplir. Vous répondez à quelques questions,
                nous faisons le calcul et nous justifions le résultat.
            </p>
        </div>

        <div class="steps grid grid--3">
            <article class="step">
                <h3 class="step__title">Vous décrivez votre usage</h3>
                <p class="step__text">
                    Budget, nombre de personnes, nombre d&rsquo;appareils, usages principaux et
                    priorité : six questions, environ une minute.
                </p>
            </article>
            <article class="step">
                <h3 class="step__title">Le moteur calcule</h3>
                <p class="step__text">
                    Bande passante nécessaire et consommation mensuelle sont estimées, puis chaque
                    offre est notée selon des règles explicites et pondérées.
                </p>
            </article>
            <article class="step">
                <h3 class="step__title">Vous décidez</h3>
                <p class="step__text">
                    Une recommandation principale, deux alternatives, les raisons de chaque choix
                    et un comparateur pour trancher par vous-même.
                </p>
            </article>
        </div>
    </div>
</section>

<!-- ================= FONCTIONNALITÉS ================= -->
<section class="section section--alt" id="fonctionnalites" aria-labelledby="features-title">
    <div class="container">
        <div class="section__head">
            <p class="eyebrow">Ce que vous obtenez</p>
            <h2 id="features-title">Un comparateur pensé pour être clair</h2>
        </div>

        <div class="grid grid--4">
            <article class="feature">
                <div class="feature__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3v18h18"/><path d="m7 14 3-4 3 3 5-7"/>
                    </svg>
                </div>
                <h3 class="feature__title">Filtres et tri</h3>
                <p class="feature__text">
                    Filtrez par technologie, par budget et classez par prix ou par débit pour
                    retrouver l&rsquo;offre qui vous ressemble.
                </p>
            </article>

            <article class="feature">
                <div class="feature__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3 2.5 20h19L12 3Z"/><path d="M9.5 13.5 12 11l2.5 2.5"/>
                    </svg>
                </div>
                <h3 class="feature__title">Explications systématiques</h3>
                <p class="feature__text">
                    Chaque recommandation est motivée : budget, débit, technologie, quota et
                    rapport débit/prix sont détaillés.
                </p>
            </article>

            <article class="feature">
                <div class="feature__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="9" r="6"/><circle cx="17" cy="17" r="3"/><path d="m13.5 13.5 2 2"/>
                    </svg>
                </div>
                <h3 class="feature__title">Comparateur à trois</h3>
                <p class="feature__text">
                    juxtaposez jusqu&rsquo;à trois offres côte à côte, avec les écarts mis en
                    évidence.
                </p>
            </article>

            <article class="feature">
                <div class="feature__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/>
                    </svg>
                </div>
                <h3 class="feature__title">Transparence totale</h3>
                <p class="feature__text">
                    Les hypothèses du calcul, les estimations et les limites sont affichées : vous
                    savez exactement d&rsquo;où viennent les chiffres.
                </p>
            </article>
        </div>
    </div>
</section>

<!-- ================= APERÇU DES OFFRES ================= -->
<section class="section" id="offres" aria-labelledby="preview-title">
    <div class="container">
        <div class="section__head section__head--center">
            <p class="eyebrow">Le catalogue</p>
            <h2 id="preview-title">Un aperçu des offres disponibles</h2>
            <p class="lead">
                <?= count($allOffers) ?> formules de démonstration réparties sur trois
                technologies, de l&rsquo;ADSL d&rsquo;entrée de gamme à la fibre premium.
            </p>
        </div>

        <div class="offer-grid">
            <?php foreach ($preview as $offer): ?>
                <article class="offer-card">
                    <div class="offer-card__top">
                        <div>
                            <h3 class="offer-card__name"><?= e($offer['name']) ?></h3>
                            <span class="badge badge--tech"><?= e($offer['technology']) ?></span>
                        </div>
                        <span class="badge badge--demo">Démo</span>
                    </div>

                    <div class="offer-card__price">
                        <span class="offer-card__amount"><?= e(number_format((float) $offer['price_tnd'], 0, ',', ' ')) ?></span>
                        <span class="offer-card__period">TND / mois</span>
                    </div>

                    <div class="offer-card__specs">
                        <div class="spec">
                            <span class="spec__label">Débit</span>
                            <span class="spec__value"><?= e((string) $offer['speed_mbps']) ?> Mbps</span>
                        </div>
                        <div class="spec">
                            <span class="spec__label">Engagement</span>
                            <span class="spec__value"><?= e((string) $offer['commitment_months']) ?> mois</span>
                        </div>
                    </div>

                    <p class="offer-card__desc"><?= e($offer['description']) ?></p>

                    <div class="offer-card__foot">
                        <a class="btn btn--ghost btn--sm btn--block" href="offres.php#offre-<?= e($offer['ref']) ?>">Voir le détail</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="cluster" style="justify-content:center; margin-top:2rem">
            <a class="btn btn--primary" href="offres.php">Voir toutes les offres</a>
            <a class="btn btn--ghost" href="questionnaire.php">Trouver la mienne</a>
        </div>
    </div>
</section>

<!-- ================= BÉNÉFICES ================= -->
<section class="section section--alt" aria-labelledby="benefits-title">
    <div class="container">
        <div class="grid grid--2" style="align-items:center; gap:3rem">
            <div>
                <p class="eyebrow">Pourquoi ce comparateur</p>
                <h2 id="benefits-title">Choisir sans se tromper, sans perdre de temps</h2>
                <p class="lead">
                    Comparer des offres Internet, c&rsquo;est juxtaposer des prix, des débits, des
                    engagements et des quotas. Nous le faisons à votre place, et nous vous
                    expliquons le calcul.
                </p>
                <div class="cluster" style="margin-top:1.5rem">
                    <a class="btn btn--primary" href="questionnaire.php">Commencer le questionnaire</a>
                </div>
            </div>

            <div class="stack">
                <div class="benefit">
                    <span class="benefit__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
                    </span>
                    <div>
                        <h3 class="benefit__title">Une recommandation qui explique</h3>
                        <p class="benefit__text">Pas de simple « voici la meilleure offre » : chaque critère est justifié.</p>
                    </div>
                </div>

                <div class="benefit">
                    <span class="benefit__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
                    </span>
                    <div>
                        <h3 class="benefit__title">Des estimations honnêtes</h3>
                        <p class="benefit__text">La consommation et le débit recommandé sont présentés comme des ordres de grandeur, avec leurs hypothèses.</p>
                    </div>
                </div>

                <div class="benefit">
                    <span class="benefit__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
                    </span>
                    <div>
                        <h3 class="benefit__title">Un comparateur intégré</h3>
                        <p class="benefit__text">Jusqu&rsquo;à trois offres côte à côte, avec les différences utiles surlignées.</p>
                    </div>
                </div>

                <div class="benefit">
                    <span class="benefit__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
                    </span>
                    <div>
                        <h3 class="benefit__title">Aucun engagement</h3>
                        <p class="benefit__text">L&rsquo;outil est informatif : la souscription se fait auprès de l&rsquo;opérateur, dans ses propres canaux.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ================= FAQ (aperçu) ================= -->
<section class="section" id="faq" aria-labelledby="faq-title">
    <div class="container">
        <div class="section__head section__head--center">
            <p class="eyebrow">Questions fréquentes</p>
            <h2 id="faq-title">Les réponses essentielles</h2>
        </div>

        <div class="accordion" data-accordion>
            <?php foreach ($faqPreview as $i => $item): ?>
                <div class="accordion__item<?= $i === 0 ? ' is-open' : '' ?>">
                    <h3>
                        <button type="button" class="accordion__trigger" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="faq-preview-<?= e((string) $i) ?>" id="faq-preview-trigger-<?= e((string) $i) ?>">
                            <?= e($item['q']) ?>
                            <span class="accordion__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                            </span>
                        </button>
                    </h3>
                    <div class="accordion__panel" id="faq-preview-<?= e((string) $i) ?>" role="region" aria-labelledby="faq-preview-trigger-<?= e((string) $i) ?>">
                        <p><?= e($item['a']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="cluster" style="justify-content:center; margin-top:2rem">
            <a class="btn btn--ghost" href="faq.php">Voir toutes les questions fréquentes</a>
        </div>
    </div>
</section>

<!-- ================= CTA ================= -->
<section class="section section--tight">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Prêt à connaître votre offre idéale&nbsp;?</h2>
                <p>
                    Six questions, une recommandation argumentée et deux alternatives à comparer.
                    Sans inscription, sans engagement.
                </p>
            </div>
            <div class="cta-band__actions">
                <a class="btn btn--accent btn--lg" href="questionnaire.php">Comparer les offres</a>
                <a class="btn btn--light btn--lg" href="offres.php">Découvrir les offres</a>
            </div>
        </div>
    </div>
</section>

<?php render_footer(); ?>
