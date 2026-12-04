<?php
/**
 * Page de resultats : recommandation principale, alternatives et analyse.
 *
 * Les donnees proviennent de la session (renseignee par recommend.php ou par
 * le traitement POST de questionnaire.php). Si aucune recommandation n'est
 * disponible, un etat vide invite a lancer le questionnaire.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/partials/layout.php';

$payload = $_SESSION['last_recommendation'] ?? null;
$rules   = recommendation_rules();

/* --------------------------------------------------------------------------
   Preparation des donnees d'affichage
   -------------------------------------------------------------------------- */
$recommendation = null;
$alternatives   = [];
$analysis       = [];
$warnings       = [];
$answers        = [];

if (is_array($payload) && isset($payload['result']) && is_array($payload['result'])) {
    $result         = $payload['result'];
    $recommendation = $result['recommendation'] ?? null;
    $alternatives   = $result['alternatives'] ?? [];
    $analysis       = $result['analysis'] ?? [];
    $warnings       = $result['warnings'] ?? [];
    $answers        = $payload['answers'] ?? [];
}

/**
 * Libelle d'une technologie.
 */
$techLabel = static function (string $tech) use ($rules): string {
    return (string) ($rules['technologies'][$tech]['label'] ?? $tech);
};

/**
 * Libelle d'un quota.
 */
$quotaLabel = static function ($quota): string {
    return $quota === null ? 'Illimité' : number_format((int) $quota, 0, ',', ' ') . ' Go';
};

$comparisonRefs = [];
if (is_array($recommendation)) {
    $comparisonRefs[] = (string) $recommendation['offer']['ref'];
}
foreach ($alternatives as $alternative) {
    if (count($comparisonRefs) >= 3) {
        break;
    }
    $comparisonRefs[] = (string) $alternative['offer']['ref'];
}

render_header([
    'title'       => 'Votre recommandation',
    'active'      => 'questionnaire',
    'description' => 'Le résultat de votre recommandation : une offre principale justifiée, deux alternatives et les estimations associées.',
]);
?>

<?php if ($recommendation === null): ?>

    <!-- ================= ÉTAT VIDE ================= -->
    <section class="page-hero page-hero--compact">
        <div class="container">
            <nav class="breadcrumb" aria-label="Fil d'Ariane">
                <ol>
                    <li><a href="index.php">Accueil</a></li>
                    <li aria-current="page">Résultat</li>
                </ol>
            </nav>
            <h1 class="page-hero__title">Aucune recommandation pour l&rsquo;instant</h1>
            <p class="page-hero__lead">
                Le questionnaire n&rsquo;a pas encore été complété dans cette session.
                Lancez-le pour obtenir votre recommandation personnalisée.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="empty-state">
                <div class="empty-state__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3 2.5 20h19L12 3Z"/><path d="M12 10v4M12 17h.01"/>
                    </svg>
                </div>
                <h3>Lancez le questionnaire</h3>
                <p>
                    Six questions suffisent : budget, technologie, taille du foyer, usages,
                    appareils et priorité. Votre recommandation s&rsquo;affichera immédiatement.
                </p>
                <div class="cluster" style="justify-content:center; margin-top:1.5rem">
                    <a class="btn btn--primary" href="questionnaire.php">Commencer le questionnaire</a>
                    <a class="btn btn--ghost" href="offres.php">Parcourir les offres</a>
                </div>
            </div>
        </div>
    </section>

<?php else: ?>

    <?php $offer = $recommendation['offer']; ?>

    <!-- ================= EN-TÊTE RÉSULTAT ================= -->
    <section class="result-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Fil d'Ariane">
                <ol>
                    <li><a href="index.php">Accueil</a></li>
                    <li><a href="questionnaire.php">Questionnaire</a></li>
                    <li aria-current="page">Résultat</li>
                </ol>
            </nav>

            <p class="result-hero__label">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="m5 13 4 4L19 7"/>
                </svg>
                Recommandation calculée
            </p>

            <h1>Votre offre Internet recommandée</h1>
            <p class="lead">
                D&rsquo;après vos réponses : <strong><?= e((string) $analysis['technology_preference_label']) ?></strong>
                comme technologie, budget de <?= e(number_format((float) $analysis['budget'], 0, ',', ' ')) ?> TND,
                priorité <?= e((string) $analysis['priority_label']) ?>.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <!-- ================= ALERTES ================= -->
            <?php if ($warnings !== []): ?>
                <div class="stack" style="margin-bottom:2rem">
                    <?php foreach ($warnings as $warning): ?>
                        <div class="alert alert--warning">
                            <p><?= e((string) $warning) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- ================= OFFRE RECOMMANDÉE ================= -->
            <article class="reco-card" aria-labelledby="reco-title">
                <div class="reco-card__head">
                    <div>
                        <p class="reco-card__eyebrow">Offre recommandée</p>
                        <h2 class="reco-card__name" id="reco-title"><?= e($offer['name']) ?></h2>
                        <p class="reco-card__meta">
                            <?= e($techLabel((string) $offer['technology'])) ?> ·
                            <?= e((string) $offer['speed_mbps']) ?> Mbps ·
                            engagement <?= e((string) $offer['commitment_months']) ?> mois
                        </p>
                    </div>
                    <div class="reco-card__score">
                        <span class="reco-card__score-value"><?= e(number_format((float) $recommendation['score'], 0, ',', ' ')) ?></span>
                        <span class="reco-card__score-label">points / 100</span>
                    </div>
                </div>

                <div class="reco-card__body">
                    <div class="reco-grid">
                        <div class="reco-metric">
                            <span class="reco-metric__label">Prix mensuel</span>
                            <span class="reco-metric__value"><?= e(format_tnd((float) $offer['price_tnd'])) ?></span>
                            <span class="reco-metric__hint">hors frais d&rsquo;installation</span>
                        </div>
                        <div class="reco-metric">
                            <span class="reco-metric__label">Débit download</span>
                            <span class="reco-metric__value"><?= e((string) $offer['speed_mbps']) ?> Mbps</span>
                            <span class="reco-metric__hint">upload <?= e((string) $offer['upload_mbps']) ?> Mbps</span>
                        </div>
                        <div class="reco-metric">
                            <span class="reco-metric__label">Engagement</span>
                            <span class="reco-metric__value"><?= e((string) $offer['commitment_months']) ?> mois</span>
                            <span class="reco-metric__hint">reconduction tacite</span>
                        </div>
                        <div class="reco-metric">
                            <span class="reco-metric__label">Quota</span>
                            <span class="reco-metric__value"><?= e($quotaLabel($offer['quota_gb'])) ?></span>
                            <span class="reco-metric__hint"><?= $offer['quota_gb'] === null ? 'aucune limite de volume' : 'volume mensuel' ?></span>
                        </div>
                        <div class="reco-metric">
                            <span class="reco-metric__label">Débit recommandé</span>
                            <span class="reco-metric__value"><?= e((string) $analysis['required_bandwidth_mbps']) ?> Mbps</span>
                            <span class="reco-metric__hint">estimé pour votre usage</span>
                        </div>
                        <div class="reco-metric">
                            <span class="reco-metric__label">Consommation</span>
                            <span class="reco-metric__value"><?= e((string) $analysis['estimated_monthly_consumption_gb']) ?> Go</span>
                            <span class="reco-metric__hint">par mois, estimation</span>
                        </div>
                    </div>

                    <div class="grid grid--2" style="align-items:start; gap:2rem">
                        <div>
                            <h3 class="card__title">Pourquoi cette offre&nbsp;?</h3>
                            <ul class="reasons">
                                <?php foreach ($recommendation['reasons'] as $reason): ?>
                                    <li><?= e((string) $reason) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="stack">
                            <div>
                                <h3 class="card__title">Ce que comprend l&rsquo;offre</h3>
                                <p class="card__text"><?= e((string) $offer['description']) ?></p>
                                <?php if ($offer['benefits'] !== []): ?>
                                    <ul class="offer-card__benefits" style="margin-top:1rem">
                                        <?php foreach ($offer['benefits'] as $benefit): ?>
                                            <li><?= e((string) $benefit) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>

                            <div class="card card--soft">
                                <h3 class="card__title">Installation</h3>
                                <p class="card__text"><?= e((string) $offer['installation_note']) ?></p>
                                <p class="card__text card__text--muted">
                                    Frais de mise en service indiqués :
                                    <strong><?= e(format_tnd((float) $offer['installation_fee_tnd'])) ?></strong>
                                </p>
                            </div>

                            <div class="card card--soft">
                                <h3 class="card__title">Profil idéal</h3>
                                <p class="card__text"><?= e((string) $offer['ideal_profile']) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="cluster" style="margin-top:2rem">
                        <a class="btn btn--primary" href="questionnaire.php">
                            Recommencer le questionnaire
                        </a>
                        <a class="btn btn--ghost"
                           href="comparaison.php?offres=<?= e(implode(',', $comparisonRefs)) ?>">
                            Comparer avec les alternatives
                        </a>
                        <a class="btn btn--ghost" href="contact.php">Poser une question</a>
                    </div>
                </div>
            </article>

            <!-- ================= ALTERNATIVES ================= -->
            <?php if ($alternatives !== []): ?>
                <div class="section__head" style="margin-top:3.5rem; margin-bottom:1.5rem">
                    <h2>Les alternatives retenues</h2>
                    <p class="lead">
                        Classées juste après la recommandation, selon le même score et les mêmes règles.
                    </p>
                </div>

                <div class="alt-list">
                    <?php foreach ($alternatives as $alternative): $altOffer = $alternative['offer']; ?>
                        <article class="alt-card">
                            <div>
                                <h3 class="alt-card__name">
                                    <?= e((string) $altOffer['name']) ?>
                                    <span class="badge badge--grey">#<?= e((string) $alternative['rank']) ?></span>
                                </h3>
                                <p class="small muted" style="margin:0">
                                    <?= e($techLabel((string) $altOffer['technology'])) ?> ·
                                    <?= e((string) $altOffer['speed_mbps']) ?> Mbps ·
                                    engagement <?= e((string) $altOffer['commitment_months']) ?> mois ·
                                    quota <?= e($quotaLabel($altOffer['quota_gb'])) ?>
                                </p>

                                <ul class="alt-card__reasons">
                                    <?php foreach (array_slice($alternative['reasons'], 0, 4) as $reason): ?>
                                        <li><?= e((string) $reason) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <div style="text-align:right">
                                <p class="alt-card__price" style="margin:0">
                                    <?= e(number_format((float) $altOffer['price_tnd'], 0, ',', ' ')) ?> <span class="small muted">TND</span>
                                </p>
                                <p class="small muted" style="margin:2px 0 10px">
                                    <?= e(number_format((float) $alternative['score'], 0, ',', ' ')) ?> points / 100
                                </p>
                                <a class="btn btn--ghost btn--sm"
                                   href="comparaison.php?offres=<?= e(implode(',', $comparisonRefs)) ?>">Comparer</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- ================= ANALYSE ================= -->
            <div class="grid grid--2" style="margin-top:3.5rem; align-items:start">
                <div class="card">
                    <h2 class="card__title">Le calcul en détail</h2>
                    <p class="card__lead">Comment la bande passante et la consommation ont été estimées.</p>

                    <table class="analysis-table">
                        <caption class="sr-only">Paramètres du calcul de recommandation</caption>
                        <tbody>
                            <tr>
                                <th scope="row">Budget mensuel</th>
                                <td><?= e(format_tnd((float) $analysis['budget'])) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Technologie préférée</th>
                                <td><?= e((string) $analysis['technology_preference_label']) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Personnes dans le foyer</th>
                                <td><?= e((string) $analysis['household_size']) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Appareils simultanés</th>
                                <td><?= e((string) $analysis['devices']) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Usages déclarés</th>
                                <td>
                                    <?= e(implode(', ', array_map(static fn ($u) => (string) $u['label'], $analysis['uses'] ?? []))) ?>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">Priorité</th>
                                <td><?= e((string) $analysis['priority_label']) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Débit recommandé</th>
                                <td><?= e((string) $analysis['required_bandwidth_mbps']) ?> Mbps</td>
                            </tr>
                            <tr>
                                <th scope="row">Consommation mensuelle estimée</th>
                                <td><?= e((string) $analysis['estimated_monthly_consumption_gb']) ?> Go</td>
                            </tr>
                        </tbody>
                    </table>

                    <p class="form-help" style="margin-top:1rem">
                        <?= e((string) ($analysis['bandwidth_basis'] ?? '')) ?>
                    </p>
                </div>

                <div class="stack">
                    <div class="card">
                        <h2 class="card__title">Hypothèses du moteur</h2>
                        <p class="card__lead">
                            Le moteur de recommandation est un système à base de règles
                            (et non un modèle d&rsquo;intelligence artificielle).
                        </p>
                        <ul class="check-list">
                            <?php foreach ($analysis['assumptions'] ?? [] as $assumption): ?>
                                <li><?= e((string) $assumption) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="notice-box">
                        <h3>Avant de vous engager</h3>
                        <p>
                            Cette recommandation est indicative. La couverture réelle, la disponibilité
                            technique sur votre adresse, les tarifs, la durée d&rsquo;engagement et les
                            conditions de résiliation doivent être <strong>confirmés auprès des canaux
                            officiels de Tunisie Telecom</strong> (boutique, site institutionnel, service
                            client) avant toute souscription.
                        </p>
                        <?php if (OfferRepository::isDemo()): ?>
                            <p style="margin-top:.75rem">
                                <strong>Site de démonstration&nbsp;:</strong> les offres référencées sont
                                fictives et ne constituent pas une offre commerciale.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php endif; ?>

<?php render_footer(); ?>
