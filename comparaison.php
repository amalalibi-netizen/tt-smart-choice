<?php
/**
 * Comparateur d'offres (jusqu'a 3 offres juxtaposees).
 *
 * Les offres sont designees par le parametre GET "offres" (liste de references
 * separees par des virgules). Le serveur applique lui-meme la limite de 3
 * offres, en plus de la limite cote client.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/partials/layout.php';

const MAX_COMPARE = 3;

/* --------------------------------------------------------------------------
   Selection des offres
   -------------------------------------------------------------------------- */
$requested = $_GET['offres'] ?? '';
$refs      = [];

if (is_string($requested) && $requested !== '') {
    foreach (explode(',', $requested) as $candidate) {
        $candidate = trim($candidate);
        if ($candidate !== '' && !in_array($candidate, $refs, true)) {
            $refs[] = $candidate;
        }
    }
}

$truncated = count($refs) > MAX_COMPARE;
$refs      = array_slice($refs, 0, MAX_COMPARE);

$selected = OfferRepository::findManyByRefs($refs);

/* --------------------------------------------------------------------------
   Mise en evidence des ecarts utiles
   -------------------------------------------------------------------------- */
$bestPrice   = null;
$bestSpeed   = null;
$bestQuota   = null;
$bestUpload  = null;

foreach ($selected as $offer) {
    $bestPrice  = $bestPrice === null ? (float) $offer['price_tnd'] : min($bestPrice, (float) $offer['price_tnd']);
    $bestSpeed  = $bestSpeed === null ? (int) $offer['speed_mbps'] : max($bestSpeed, (int) $offer['speed_mbps']);
    $bestUpload = $bestUpload === null ? (int) $offer['upload_mbps'] : max($bestUpload, (int) $offer['upload_mbps']);
}

$allUnlimited = true;
foreach ($selected as $offer) {
    if ($offer['quota_gb'] !== null) {
        $allUnlimited = false;
        break;
    }
}
if ($allUnlimited && $selected !== []) {
    $bestQuota = null; // tous identiques
}

/**
 * Indique si une offre est la meilleure pour un critere donne.
 */
$isBest = static function ($value, $best, $mode): bool {
    if ($best === null || count($GLOBALS['selected']) < 2) {
        return false;
    }

    if ($mode === 'min') {
        return (float) $value === (float) $best;
    }

    return (float) $value === (float) $best;
};

render_header([
    'title'       => 'Comparer les offres',
    'active'      => 'offres',
    'description' => 'Comparez jusqu’à trois offres Internet côte à côte : prix, débit, technologie, engagement, installation et profil idéal.',
]);
?>

<section class="page-hero page-hero--compact">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <ol>
                <li><a href="index.php">Accueil</a></li>
                <li aria-current="page">Comparateur</li>
            </ol>
        </nav>
        <h1 class="page-hero__title">Comparer les offres</h1>
        <p class="page-hero__lead">
            juxtaposez jusqu&rsquo;à trois formules et identifiez immédiatement ce qui les
            distingue. Les meilleures valeurs sont signalées, mais les écarts restent
            clairement affichés.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($truncated): ?>
            <div class="alert alert--warning" style="margin-bottom:1.5rem">
                <p>
                    <span class="alert__title">Trois offres maximum</span>
                    Seules les trois premières offres ont été conservées pour la comparaison.
                </p>
            </div>
        <?php endif; ?>

        <?php if ($selected === []): ?>
            <!-- ================= ÉTAT VIDE ================= -->
            <div class="empty-state">
                <div class="empty-state__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 6h16M7 12h10M10 18h4"/>
                    </svg>
                </div>
                <h3>Aucune offre sélectionnée</h3>
                <p>
                    Sélectionnez jusqu&rsquo;à trois offres dans le catalogue pour les comparer
                    ligne par ligne.
                </p>
                <div class="cluster" style="justify-content:center; margin-top:1.5rem">
                    <a class="btn btn--primary" href="offres.php">Parcourir le catalogue</a>
                    <a class="btn btn--ghost" href="questionnaire.php">Obtenir une recommandation</a>
                </div>
            </div>
        <?php else: ?>

            <p class="compare-scroll-hint">
                Faites défiler le tableau horizontalement pour voir toutes les colonnes.
            </p>

            <div class="compare-table-wrap">
                <table class="compare-table">
                    <caption class="sr-only">
                        Comparaison de <?= count($selected) ?> offres Internet
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Critère</th>
                            <?php foreach ($selected as $offer): ?>
                                <th scope="col">
                                    <span class="compare-head__name"><?= e($offer['name']) ?></span>
                                    <span class="compare-head__price">
                                        <?= e(number_format((float) $offer['price_tnd'], 0, ',', ' ')) ?> TND
                                    </span>
                                    <span class="badge badge--tech"><?= e($offer['technology']) ?></span>
                                    <?php if ($offer['is_demo']): ?>
                                        <span class="badge badge--demo">Démo</span>
                                    <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">Prix mensuel</th>
                            <?php foreach ($selected as $offer): ?>
                                <td>
                                    <?= e(format_tnd((float) $offer['price_tnd'])) ?>
                                    <?php if ($isBest((float) $offer['price_tnd'], $bestPrice, 'min')): ?>
                                        <span class="compare-best">Prix le plus bas</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Débit download</th>
                            <?php foreach ($selected as $offer): ?>
                                <td>
                                    <strong><?= e((string) $offer['speed_mbps']) ?> Mbps</strong>
                                    <?php if ($isBest((int) $offer['speed_mbps'], $bestSpeed, 'max')): ?>
                                        <span class="compare-best">Débit le plus élevé</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Débit upload</th>
                            <?php foreach ($selected as $offer): ?>
                                <td>
                                    <?= e((string) $offer['upload_mbps']) ?> Mbps
                                    <?php if ($isBest((int) $offer['upload_mbps'], $bestUpload, 'max')): ?>
                                        <span class="compare-best">Meilleur upload</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Technologie</th>
                            <?php foreach ($selected as $offer): ?>
                                <td><?= e($offer['technology']) ?></td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Engagement</th>
                            <?php foreach ($selected as $offer): ?>
                                <td><?= e((string) $offer['commitment_months']) ?> mois</td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Quota mensuel</th>
                            <?php foreach ($selected as $offer): ?>
                                <td>
                                    <?= $offer['quota_gb'] === null
                                        ? 'Illimité'
                                        : e(number_format((int) $offer['quota_gb'], 0, ',', ' ')) . ' Go' ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Frais de mise en service</th>
                            <?php foreach ($selected as $offer): ?>
                                <td><?= e(format_tnd((float) $offer['installation_fee_tnd'])) ?></td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Installation</th>
                            <?php foreach ($selected as $offer): ?>
                                <td class="small"><?= e($offer['installation_note']) ?></td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Profil idéal</th>
                            <?php foreach ($selected as $offer): ?>
                                <td class="small"><?= e($offer['ideal_profile']) ?></td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Description</th>
                            <?php foreach ($selected as $offer): ?>
                                <td class="small"><?= e($offer['description']) ?></td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Points forts</th>
                            <?php foreach ($selected as $offer): ?>
                                <td>
                                    <ul class="offer-card__benefits" style="margin:0">
                                        <?php foreach ($offer['benefits'] as $benefit): ?>
                                            <li><?= e($benefit) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <tr>
                            <th scope="row">Actions</th>
                            <?php foreach ($selected as $offer): ?>
                                <td>
                                    <a class="btn btn--ghost btn--sm"
                                       href="questionnaire.php">Conseiller cette offre</a>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="notice-box" style="margin-top:2rem">
                <h3>Comment lire ce tableau</h3>
                <p>
                    Les étiquettes « prix le plus bas » ou « débit le plus élevé » signalent
                    simplement la meilleure valeur <em>parmi les offres comparées</em>. Elles ne
                    signifient pas que l&rsquo;offre est la meilleure pour votre usage : la
                    recommandation du moteur tient compte du budget, du débit nécessaire et de vos
                    priorités. Une offre plus rapide peut être plus chère qu&rsquo;une offre
                    parfaitement adaptée.
                </p>
            </div>

            <div class="cluster" style="margin-top:2rem">
                <a class="btn btn--primary" href="offres.php">Modifier la sélection</a>
                <a class="btn btn--ghost" href="questionnaire.php">Refaire le questionnaire</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php render_footer(); ?>
