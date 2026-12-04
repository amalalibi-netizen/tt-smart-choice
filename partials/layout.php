<?php
/**
 * Gabarit de mise en page partage (en-tete, navigation, pied de page).
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

if (!defined('TT_SC_ROOT')) {
    require_once dirname(__DIR__) . '/bootstrap.php';
}

/**
 * Bandeau d'avertissement "donnees de demonstration".
 */
function render_demo_banner(): void
{
    if (!OfferRepository::isDemo()) {
        return;
    }
    ?>
    <div class="demo-banner" role="status">
        <svg class="demo-banner__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <path d="M12 3 2.5 20h19L12 3Zm0 6.2 5.6 10.2H6.4L12 9.2ZM11 11h2v5h-2v-5Zm0 6h2v2h-2v-2Z" fill="currentColor"/>
        </svg>
        <p>
            <strong>Site de démonstration.</strong>
            Les offres, prix, débits et quotas présentés sont des
            <strong>données d’exemple fictives</strong>, créées pour illustrer le fonctionnement de l’outil.
            Ils ne correspondent à aucun catalogue commercial en cours et ne constituent pas une offre contractuelle.
        </p>
    </div>
    <?php
}

/**
 * En-tete du site + navigation responsive.
 *
 * @param array<string,string> $options title, active, description
 */
function render_header(array $options = []): void
{
    $title       = $options['title'] ?? (string) app_config('app.name', 'TT Smart Choice');
    $active      = $options['active'] ?? '';
    $description = $options['description'] ?? 'Comparez les offres Internet et trouvez la formule adaptede a votre foyer.';

    $nav = [
        'accueil'      => ['label' => 'Accueil',    'href' => 'index.php'],
        'offres'       => ['label' => 'Offres',     'href' => 'offres.php'],
        'questionnaire'=> ['label' => 'Conseiller',  'href' => 'questionnaire.php'],
        'faq'          => ['label' => 'FAQ',        'href' => 'faq.php'],
        'contact'      => ['label' => 'Contact',    'href' => 'contact.php'],
    ];
    ?>
    <!DOCTYPE html>
    <html lang="fr" dir="ltr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> — <?= e((string) app_config('app.name', 'TT Smart Choice')) ?></title>
        <meta name="description" content="<?= e($description) ?>">
        <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
        <meta name="color-scheme" content="light">
        <meta name="theme-color" content="#00539b">
        <meta property="og:title" content="<?= e($title) ?>">
        <meta property="og:description" content="<?= e($description) ?>">
        <meta property="og:type" content="website">
        <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
        <link rel="stylesheet" href="style.css">
    </head>
    <body class="page page--<?= e($active !== '' ? $active : 'default') ?>">
    <a class="skip-link" href="#contenu">Aller au contenu principal</a>

    <header class="site-header" data-header>
        <div class="container site-header__inner">
            <a class="brand" href="index.php" aria-label="<?= e((string) app_config('app.name', 'TT Smart Choice')) ?> — accueil">
                <span class="brand__mark" aria-hidden="true">
                    <svg viewBox="0 0 44 44" role="presentation" focusable="false">
                        <rect width="44" height="44" rx="12" fill="#00539b"/>
                        <path d="M11 27.5a14 14 0 0 1 22 0" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round"/>
                        <path d="M16 32.5a8.5 8.5 0 0 1 12 0" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round"/>
                        <circle cx="22" cy="36" r="2.6" fill="#ffc72c"/>
                    </svg>
                </span>
                <span class="brand__text">
                    <span class="brand__name">TT Smart Choice</span>
                    <span class="brand__tagline">Le bon choix d&rsquo;Internet</span>
                </span>
            </a>

            <nav class="site-nav" id="site-nav" aria-label="Navigation principale" data-nav>
                <ul class="site-nav__list">
                    <?php foreach ($nav as $key => $item): ?>
                        <li>
                            <a class="site-nav__link<?= $active === $key ? ' is-active' : '' ?>"
                               href="<?= e($item['href']) ?>"
                               <?= $active === $key ? 'aria-current="page"' : '' ?>>
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="site-nav__actions">
                    <a class="btn btn--primary btn--sm" href="questionnaire.php">Comparer les offres</a>
                </div>
            </nav>

            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
                <span class="nav-toggle__bar" aria-hidden="true"></span>
                <span class="nav-toggle__bar" aria-hidden="true"></span>
                <span class="nav-toggle__bar" aria-hidden="true"></span>
                <span class="sr-only">Ouvrir le menu</span>
            </button>
        </div>
    </header>

    <?php render_demo_banner(); ?>

    <main id="contenu" tabindex="-1">
    <?php
}

/**
 * Pied de page.
 */
function render_footer(): void
{
    $year = date('Y');
    ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="site-footer__grid">
                <div class="site-footer__brand">
                    <span class="brand brand--footer">
                        <span class="brand__mark" aria-hidden="true">
                            <svg viewBox="0 0 44 44" role="presentation" focusable="false">
                                <rect width="44" height="44" rx="12" fill="#ffffff"/>
                                <path d="M11 27.5a14 14 0 0 1 22 0" fill="none" stroke="#00539b" stroke-width="3.2" stroke-linecap="round"/>
                                <path d="M16 32.5a8.5 8.5 0 0 1 12 0" fill="none" stroke="#00539b" stroke-width="3.2" stroke-linecap="round"/>
                                <circle cx="22" cy="36" r="2.6" fill="#ffc72c"/>
                            </svg>
                        </span>
                        <span class="brand__text">
                            <span class="brand__name">TT Smart Choice</span>
                            <span class="brand__tagline">Le bon choix d&rsquo;Internet</span>
                        </span>
                    </span>
                    <p class="site-footer__pitch">
                        Un comparateur de offres Internet simple et transparent, pour choisir en toute
                        connaissance de cause. Projet de démonstration technique.
                    </p>
                    <p class="site-footer__legal-note">
                        Les offres affichées sont des <strong>données de démonstration fictives</strong>.
                        Les tarifs, conditions et disponibilités réels doivent être vérifiés auprès des
                        canaux officiels de Tunisie Telecom.
                    </p>
                </div>

                <nav class="site-footer__column" aria-label="Offres">
                    <h2 class="site-footer__title">Offres</h2>
                    <ul>
                        <li><a href="offres.php">Catalogue complet</a></li>
                        <li><a href="offres.php?technology=ADSL">ADSL</a></li>
                        <li><a href="offres.php?technology=VDSL">VDSL</a></li>
                        <li><a href="offres.php?technology=FIBRE">Fibre</a></li>
                        <li><a href="comparaison.php">Comparer les offres</a></li>
                    </ul>
                </nav>

                <nav class="site-footer__column" aria-label="Guides">
                    <h2 class="site-footer__title">Guides</h2>
                    <ul>
                        <li><a href="questionnaire.php">Questionnaire</a></li>
                        <li><a href="faq.php">Questions fréquentes</a></li>
                        <li><a href="faq.php#vitesse">Comprendre le débit</a></li>
                        <li><a href="faq.php#disponibilite">Éligibilité et couverture</a></li>
                    </ul>
                </nav>

                <div class="site-footer__column">
                    <h2 class="site-footer__title">Contact</h2>
                    <ul>
                        <li><a href="contact.php">Nous écrire</a></li>
                        <li><a href="questionnaire.php">Être conseillé</a></li>
                    </ul>
                    <p class="site-footer__hint">
                        Pour toute question sur un contrat réel, utilisez les canaux officiels
                        de Tunisie Telecom (boutique, site web, centre d&rsquo;appel).
                    </p>
                </div>
            </div>

            <div class="site-footer__bottom">
                <p>&copy; <?= e($year) ?> TT Smart Choice — projet de démonstration.</p>
                <p class="site-footer__disclaimer">
                    Aucun lien commercial avec Tunisie Telecom. Les informations affichées ne
                    constituent ni une offre ni un conseil contractuel.
                </p>
            </div>
        </div>
    </footer>

    <script src="app.js" defer></script>
    </body>
    </html>
    <?php
}
