<?php
/**
 * Catalogue des offres Internet.
 *
 * Le filtrage et le tri sont effectues cote serveur (parametres GET) afin que
 * la page reste fully fonctionnelle sans JavaScript. Le JavaScript ameliore
 * l'experience (soumission automatique du formulaire de filtres).
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/partials/layout.php';

$rules     = recommendation_rules();
$offers    = OfferRepository::all();
$techs     = $rules['technologies'];

/* --------------------------------------------------------------------------
   Lecture et normalisation des filtres
   -------------------------------------------------------------------------- */
$selectedTech  = strtoupper(trim((string) ($_GET['technology'] ?? '')));
$selectedTech  = isset($techs[$selectedTech]) ? $selectedTech : '';

$maxPrice      = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float) $_GET['max_price'] : null;
$sort          = (string) ($_GET['sort'] ?? 'price_asc');
$allowedSorts  = ['price_asc', 'price_desc', 'speed_desc', 'speed_asc', 'name_asc'];
$sort          = in_array($sort, $allowedSorts, true) ? $sort : 'price_asc';

/* --------------------------------------------------------------------------
   Comptage par technologie (pour les libelles de filtres)
   -------------------------------------------------------------------------- */
$counts = [];
foreach ($offers as $offer) {
    $tech = (string) $offer['technology'];
    $counts[$tech] = ($counts[$tech] ?? 0) + 1;
}

/* --------------------------------------------------------------------------
   Filtrage
   -------------------------------------------------------------------------- */
$filtered = array_values(array_filter($offers, function (array $offer) use ($selectedTech, $maxPrice): bool {
    if ($selectedTech !== '' && (string) $offer['technology'] !== $selectedTech) {
        return false;
    }
    if ($maxPrice !== null && (float) $offer['price_tnd'] > $maxPrice) {
        return false;
    }

    return true;
}));

/* --------------------------------------------------------------------------
   Tri
   -------------------------------------------------------------------------- */
usort($filtered, function (array $a, array $b) use ($sort): int {
    switch ($sort) {
        case 'price_desc':
            return (float) $b['price_tnd'] <=> (float) $a['price_tnd'];
        case 'speed_desc':
            return (int) $b['speed_mbps'] <=> (int) $a['speed_mbps'];
        case 'speed_asc':
            return (int) $a['speed_mbps'] <=> (int) $b['speed_mbps'];
        case 'name_asc':
            return strcasecmp((string) $a['name'], (string) $b['name']);
        case 'price_asc':
        default:
            return (float) $a['price_tnd'] <=> (float) $b['price_tnd'];
    }
});

$hasFilters = $selectedTech !== '' || $maxPrice !== null || $sort !== 'price_asc';

render_header([
    'title'       => 'Catalogue des offres Internet',
    'active'      => 'offres',
    'description' => 'Parcourez les offres ADSL, VDSL et fibre disponibles, filtrez par technologie et par budget, puis comparez jusqu’à trois formules.',
]);
?>

<section class="page-hero page-hero--compact">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <ol>
                <li><a href="index.php">Accueil</a></li>
                <li aria-current="page">Offres</li>
            </ol>
        </nav>
        <h1 class="page-hero__title">Catalogue des offres</h1>
        <p class="page-hero__lead">
            Toutes les formules référencées par le comparateur. Ajustez les filtres pour
            affiner, et cochez jusqu&rsquo;à trois offres pour les comparer côte à côte.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if (OfferRepository::isDemo()): ?>
            <div class="alert alert--warning" style="margin-bottom:2rem">
                <p>
                    <span class="alert__title">Données de démonstration</span>
                    Les offres ci-dessous sont fictives et servent uniquement à illustrer le
                    fonctionnement du comparateur. Elles ne correspondent à aucune offre
                    commerciale de Tunisie Telecom en cours.
                </p>
            </div>
        <?php endif; ?>

        <div class="catalog-layout">
            <!-- ================= FILTRES ================= -->
            <form class="filters" method="get" action="offres.php" data-filter-form>
                <h2 class="filters__title">Filtrer les offres</h2>

                <fieldset class="filters__group" style="border:0;padding:0;margin-inline:0">
                    <legend class="filters__legend">Technologie</legend>
                    <label class="filter-option">
                        <input type="radio" name="technology" value="" <?= $selectedTech === '' ? 'checked' : '' ?>>
                        Toutes les technologies
                        <span class="filter-option__count"><?= count($offers) ?></span>
                    </label>
                    <?php foreach ($techs as $key => $meta): ?>
                        <label class="filter-option">
                            <input type="radio" name="technology" value="<?= e($key) ?>" <?= $selectedTech === $key ? 'checked' : '' ?>>
                            <?= e($meta['label']) ?>
                            <span class="filter-option__count"><?= e((string) ($counts[$key] ?? 0)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <div class="filters__group">
                    <label class="filters__legend" for="max-price">Budget maximum</label>
                    <input type="number" id="max-price" name="max_price" min="0" step="5"
                           value="<?= $maxPrice !== null ? e((string) (int) $maxPrice) : '' ?>"
                           placeholder="Sans limite" inputmode="numeric">
                    <p class="form-help">Prix mensuel maximum, en TND.</p>
                </div>

                <div class="filters__group">
                    <label class="filters__legend" for="sort">Trier par</label>
                    <select id="sort" name="sort">
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Prix croissant</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                        <option value="speed_desc" <?= $sort === 'speed_desc' ? 'selected' : '' ?>>Débit décroissant</option>
                        <option value="speed_asc" <?= $sort === 'speed_asc' ? 'selected' : '' ?>>Débit croissant</option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Nom de l&rsquo;offre</option>
                    </select>
                </div>

                <div class="cluster" style="margin-top:1rem">
                    <button type="submit" class="btn btn--primary btn--sm">Appliquer</button>
                    <?php if ($hasFilters): ?>
                        <a class="btn btn--ghost btn--sm" href="offres.php">Réinitialiser</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- ================= LISTE ================= -->
            <div class="catalog">
                <div class="catalog__toolbar">
                    <p class="catalog__count">
                        <strong><?= count($filtered) ?></strong>
                        offre<?= count($filtered) > 1 ? 's' : '' ?> affichée<?= count($filtered) > 1 ? 's' : '' ?>
                        <?php if ($hasFilters): ?>
                            <span>(sur <?= count($offers) ?> au total)</span>
                        <?php endif; ?>
                    </p>
                    <p class="small muted" style="margin:0">
                        Cochez une offre pour l&rsquo;ajouter au comparateur (3 maximum).
                    </p>
                </div>

                <?php if ($filtered === []): ?>
                    <div class="empty-state">
                        <div class="empty-state__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                            </svg>
                        </div>
                        <h3>Aucune offre ne correspond à ces filtres</h3>
                        <p>
                            Essayez d&rsquo;élargir votre budget maximum ou de retirer le filtre
                            technologique pour afficher de nouveau le catalogue.
                        </p>
                        <div class="cluster" style="justify-content:center; margin-top:1.5rem">
                            <a class="btn btn--primary" href="offres.php">Réinitialiser les filtres</a>
                            <a class="btn btn--ghost" href="questionnaire.php">Obtenir une recommandation</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="offer-grid" data-offer-grid>
                        <?php foreach ($filtered as $offer): ?>
                            <article class="offer-card" id="offre-<?= e($offer['ref']) ?>" data-offer-card data-ref="<?= e($offer['ref']) ?>">
                                <div class="offer-card__top">
                                    <div>
                                        <h2 class="offer-card__name"><?= e($offer['name']) ?></h2>
                                        <span class="badge badge--tech"><?= e($offer['technology']) ?></span>
                                        <?php if ($offer['is_demo']): ?>
                                            <span class="badge badge--demo">Démo</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="offer-card__price">
                                    <span class="offer-card__amount"><?= e(number_format((float) $offer['price_tnd'], 0, ',', ' ')) ?></span>
                                    <span class="offer-card__period">TND / mois</span>
                                </div>

                                <div class="offer-card__specs">
                                    <div class="spec">
                                        <span class="spec__label">Débit max.</span>
                                        <span class="spec__value"><?= e((string) $offer['speed_mbps']) ?> Mbps</span>
                                    </div>
                                    <div class="spec">
                                        <span class="spec__label">Upload</span>
                                        <span class="spec__value"><?= e((string) $offer['upload_mbps']) ?> Mbps</span>
                                    </div>
                                    <div class="spec">
                                        <span class="spec__label">Engagement</span>
                                        <span class="spec__value"><?= e((string) $offer['commitment_months']) ?> mois</span>
                                    </div>
                                    <div class="spec">
                                        <span class="spec__label">Quota</span>
                                        <span class="spec__value">
                                            <?= $offer['quota_gb'] === null ? 'Illimité' : e((string) $offer['quota_gb']) . ' Go' ?>
                                        </span>
                                    </div>
                                </div>

                                <p class="offer-card__desc"><?= e($offer['description']) ?></p>

                                <?php if ($offer['benefits'] !== []): ?>
                                    <ul class="offer-card__benefits">
                                        <?php foreach (array_slice($offer['benefits'], 0, 3) as $benefit): ?>
                                            <li><?= e($benefit) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <p class="offer-card__profile">
                                    <strong>Idéal pour&nbsp;:</strong> <?= e($offer['ideal_profile']) ?>
                                </p>

                                <p class="offer-card__install">
                                    <strong>Installation&nbsp;:</strong> <?= e($offer['installation_note']) ?>
                                    <?php if ((float) $offer['installation_fee_tnd'] > 0): ?>
                                        (frais indiqués&nbsp;: <?= e(format_tnd((float) $offer['installation_fee_tnd'])) ?>)
                                    <?php else: ?>
                                        (frais de mise en service indiqués&nbsp;: 0,00 TND)
                                    <?php endif; ?>
                                </p>

                                <div class="offer-card__foot">
                                    <label class="compare-check">
                                        <input type="checkbox" data-compare-checkbox value="<?= e($offer['ref']) ?>">
                                        Ajouter au comparateur
                                    </label>
                                    <a class="btn btn--ghost btn--sm btn--block"
                                       href="comparaison.php?offres=<?= e($offer['ref']) ?>">
                                        Comparer cette offre
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php render_footer(); ?>
