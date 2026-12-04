<?php
/**
 * Questionnaire de recommandation en 6 etapes.
 *
 * Fonctionnement :
 *  - Sans JavaScript : le formulaire est envoye en POST a cette page, le
 *    calcul est realise cote serveur et l'utilisateur est redirige vers
 *    resultats.php (renvoi HTTP 303).
 *  - Avec JavaScript : l'envoi se fait en JSON vers recommend.php (Fetch API)
 *    puis redirection vers resultats.php. La page n'est jamais rechargee.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/partials/layout.php';

$rules     = recommendation_rules();
$usages    = $rules['usages'];
$techs     = $rules['technologies'];
$priorities = $rules['priorities'];

/* --------------------------------------------------------------------------
   Traitement POST (fallback sans JavaScript)
   -------------------------------------------------------------------------- */
$errors  = [];
$answers = [
    'budget'         => '',
    'technology'     => '',
    'household_size' => '',
    'uses'           => [],
    'devices'        => '',
    'priority'       => '',
];

if (request_method() === 'POST') {
    $payload = [
        'budget'         => $_POST['budget'] ?? '',
        'technology'     => $_POST['technology'] ?? '',
        'household_size' => $_POST['household_size'] ?? '',
        'uses'           => $_POST['uses'] ?? [],
        'devices'        => $_POST['devices'] ?? '',
        'priority'       => $_POST['priority'] ?? '',
    ];

    // Protection CSRF : le meme jeton que l'API JSON, mais en mode formulaire.
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_check(is_string($token) ? $token : null)) {
        $errors['csrf_token'] = 'Votre session a expiré ou la requête n\'a pas pu être vérifiée. Rechargez la page et réessayez.';
    }

    $engine    = new RecommendationEngine($rules);
    $validated = $engine->validate($payload);

    if ($errors !== [] || $validated['errors'] !== []) {
        $errors  = array_merge($errors, $validated['errors']);
        $answers = [
            'budget'         => (string) $payload['budget'],
            'technology'     => (string) $payload['technology'],
            'household_size' => (string) $payload['household_size'],
            'uses'           => is_array($payload['uses']) ? array_map('strval', $payload['uses']) : [],
            'devices'        => (string) $payload['devices'],
            'priority'       => (string) $payload['priority'],
        ];
    } else {
        $result = $engine->recommend($validated['answers']);

        $_SESSION['last_recommendation'] = [
            'answers' => $validated['answers'],
            'result'  => $result,
            'at'      => time(),
        ];

        header('Location: resultats.php', true, 303);
        exit;
    }
}

/* Valeurs par defaut proposees a l'utilisateur */
$defaultBudget    = 50;
$defaultHousehold = 3;
$defaultDevices   = 5;

render_header([
    'title'       => 'Questionnaire : trouvez votre offre Internet',
    'active'      => 'questionnaire',
    'description' => 'Six questions sur votre budget, votre foyer, vos usages et vos priorités : notre moteur de recommandation vous propose l’offre la plus adaptée.',
]);
?>

<section class="page-hero page-hero--compact">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <ol>
                <li><a href="index.php">Accueil</a></li>
                <li aria-current="page">Questionnaire</li>
            </ol>
        </nav>
        <h1 class="page-hero__title">Votre recommandation en 6 questions</h1>
        <p class="page-hero__lead">
            Répondez honnêtement : le moteur compare ensuite chaque offre à votre profil.
            Aucun compte, aucune donnée enregistrée.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="wizard">
            <!-- ================= PROGRESSION ================= -->
            <div class="wizard__progress">
                <div class="wizard__progress-head">
                    <span>Étape <strong data-step-current>1</strong> sur 6</span>
                    <span data-step-name>Budget mensuel</span>
                </div>
                <div class="wizard__track">
                    <div class="wizard__fill" data-progress-fill></div>
                </div>
                <ul class="wizard__steps" aria-hidden="true">
                    <li class="wizard__step-dot is-current"></li>
                    <li class="wizard__step-dot"></li>
                    <li class="wizard__step-dot"></li>
                    <li class="wizard__step-dot"></li>
                    <li class="wizard__step-dot"></li>
                    <li class="wizard__step-dot"></li>
                </ul>
                <p class="sr-only" role="status" aria-live="polite" data-step-announce></p>
            </div>

            <form class="wizard__panel" method="post" action="questionnaire.php" data-wizard novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <?php if ($errors !== []): ?>
                    <div class="alert alert--error" style="margin-bottom:1.5rem">
                        <p>
                            <span class="alert__title">Le formulaire n&rsquo;a pas pu être envoyé</span>
                            Merci de corriger les points signalés puis de relancer la recommandation.
                        </p>
                        <ul class="form-error-list">
                            <?php foreach ($errors as $field => $message): ?>
                                <li><?= e((string) $message) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- ================= ÉTAPE 1 : BUDGET ================= -->
                <section class="wizard__step is-active" data-step="1" aria-labelledby="step-1-title">
                    <h2 class="wizard__step-title" id="step-1-title">Quel est votre budget mensuel&nbsp;?</h2>
                    <p class="wizard__step-lead">
                        Le montant que vous êtes prêt à payer chaque mois pour votre connexion,
                        frais d’installation éventuels compris.
                    </p>

                    <div class="wizard__amount">
                        <input type="number" id="budget" name="budget" min="1" max="1000" step="1"
                               inputmode="numeric" required
                               value="<?= e((string) ($answers['budget'] !== '' ? $answers['budget'] : $defaultBudget)) ?>"
                               data-field="budget" aria-describedby="budget-error budget-help">
                        <span>TND</span>
                    </div>
                    <p class="form-help" id="budget-help">Entre 1 et 1 000 TND par mois.</p>
                    <p class="form-error" id="budget-error" data-error-for="budget" role="alert"></p>

                    <ul class="wizard__hint-list">
                        <li>Une connexion ADSL de base démarre autour de 19 TND/mois dans le catalogue de démonstration.</li>
                        <li>La fibre premium du catalogue dépasse 100 TND/mois : au-delà de votre budget, elle ne sera pas recommandée.</li>
                    </ul>
                </section>

                <!-- ================= ÉTAPE 2 : TECHNOLOGIE ================= -->
                <section class="wizard__step" data-step="2" aria-labelledby="step-2-title">
                    <h2 class="wizard__step-title" id="step-2-title">Quelle technologie préférez-vous&nbsp;?</h2>
                    <p class="wizard__step-lead">
                        Sans préférence, nous vous proposerons la meilleure combinaison débit / prix
                        disponible.
                    </p>

                    <div class="wizard__options">
                        <label class="option">
                            <input type="radio" name="technology" value="" <?= $answers['technology'] === '' ? 'checked' : '' ?>>
                            <span class="option__marker" aria-hidden="true"></span>
                            <span>
                                <span class="option__title">Aucune préférence</span>
                                <span class="option__hint">Laissez le moteur trancher pour moi</span>
                            </span>
                        </label>

                        <?php foreach ($techs as $key => $meta): ?>
                            <label class="option">
                                <input type="radio" name="technology" value="<?= e($key) ?>"
                                    <?= $answers['technology'] === $key ? 'checked' : '' ?>>
                                <span class="option__marker" aria-hidden="true"></span>
                                <span>
                                    <span class="option__title"><?= e($meta['label']) ?></span>
                                    <span class="option__hint"><?= e($meta['description']) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-error" data-error-for="technology" role="alert"></p>
                </section>

                <!-- ================= ÉTAPE 3 : FOYER ================= -->
                <section class="wizard__step" data-step="3" aria-labelledby="step-3-title">
                    <h2 class="wizard__step-title" id="step-3-title">Combien de personnes habitent chez vous&nbsp;?</h2>
                    <p class="wizard__step-lead">
                        Le nombre d&rsquo;habitants influence directement le besoin en bande passante.
                    </p>

                    <div class="wizard__options">
                        <?php foreach ([1, 2, 3, 4, 5, 6] as $count): ?>
                            <label class="option">
                                <input type="radio" name="household_size" value="<?= e((string) $count) ?>"
                                    <?= (string) $answers['household_size'] === (string) $count ? 'checked' : '' ?>>
                                <span class="option__marker" aria-hidden="true"></span>
                                <span>
                                    <span class="option__title">
                                        <?= $count === 1 ? '1 personne' : $count . ' personnes' ?>
                                    </span>
                                    <span class="option__hint">
                                        <?= $count === 1 ? 'Usage personnel' : ($count <= 2 ? 'Couple' : 'Foyer') ?>
                                    </span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-help">Pour plus de 6 personnes, indiquez 6 : l&rsquo;estimation reste valable.</p>
                    <p class="form-error" data-error-for="household_size" role="alert"></p>
                </section>

                <!-- ================= ÉTAPE 4 : USAGES ================= -->
                <section class="wizard__step" data-step="4" aria-labelledby="step-4-title">
                    <h2 class="wizard__step-title" id="step-4-title">À quoi sert surtout votre connexion&nbsp;?</h2>
                    <p class="wizard__step-lead">Sélectionnez tous les usages qui vous correspondent.</p>

                    <div class="wizard__options">
                        <?php foreach ($usages as $key => $meta): ?>
                            <label class="option option--check">
                                <input type="checkbox" name="uses[]" value="<?= e($key) ?>"
                                    <?= in_array($key, $answers['uses'], true) ? 'checked' : '' ?>>
                                <span class="option__marker" aria-hidden="true"></span>
                                <span>
                                    <span class="option__title"><?= e($meta['label']) ?></span>
                                    <span class="option__hint"><?= e($meta['hint']) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-error" data-error-for="uses" role="alert"></p>
                </section>

                <!-- ================= ÉTAPE 5 : APPAREILS ================= -->
                <section class="wizard__step" data-step="5" aria-labelledby="step-5-title">
                    <h2 class="wizard__step-title" id="step-5-title">Combien d&rsquo;appareils sont connectés en même temps&nbsp;?</h2>
                    <p class="wizard__step-lead">
                        Ordinateurs, téléphones, tablettes, TV connectées, objets connectés…
                    </p>

                    <div class="wizard__amount">
                        <input type="number" id="devices" name="devices" min="1" max="100" step="1"
                               inputmode="numeric" required
                               value="<?= e((string) ($answers['devices'] !== '' ? $answers['devices'] : $defaultDevices)) ?>"
                               data-field="devices" aria-describedby="devices-error devices-help">
                        <span>appareils</span>
                    </div>
                    <p class="form-help" id="devices-help">Entre 1 et 100 appareils simultanés.</p>
                    <p class="form-error" id="devices-error" data-error-for="devices" role="alert"></p>

                    <ul class="wizard__hint-list">
                        <li>Un foyer de 3 personnes possède généralement 8 à 15 appareils connectés.</li>
                        <li>Les appareils inactifs ne consomment pas de bande passante : comptez ceux qui l&rsquo;utilisent simultanément.</li>
                    </ul>
                </section>

                <!-- ================= ÉTAPE 6 : PRIORITÉ ================= -->
                <section class="wizard__step" data-step="6" aria-labelledby="step-6-title">
                    <h2 class="wizard__step-title" id="step-6-title">Qu&rsquo;est-ce qui compte le plus pour vous&nbsp;?</h2>
                    <p class="wizard__step-lead">
                        Cette priorité détermine le poids de chaque critère dans la notation finale.
                    </p>

                    <div class="wizard__options">
                        <?php foreach ($priorities as $key => $meta): ?>
                            <label class="option">
                                <input type="radio" name="priority" value="<?= e($key) ?>"
                                    <?= $answers['priority'] === $key ? 'checked' : '' ?>>
                                <span class="option__marker" aria-hidden="true"></span>
                                <span>
                                    <span class="option__title"><?= e($meta['label']) ?></span>
                                    <span class="option__hint"><?= e($meta['hint']) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-error" data-error-for="priority" role="alert"></p>

                    <div class="card card--soft" style="margin-top:1.5rem">
                        <h3 class="card__title">Récapitulatif</h3>
                        <dl class="wizard__summary" data-summary></dl>
                    </div>
                </section>

                <!-- ================= NAVIGATION ================= -->
                <div class="wizard__nav">
                    <button type="button" class="btn btn--ghost" data-prev hidden>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <path d="M19 12H5M11 18l-6-6 6-6"/>
                        </svg>
                        Précédent
                    </button>
                    <div class="cluster" style="margin-left:auto">
                        <button type="button" class="btn btn--primary" data-next>
                            Suivant
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="M5 12h14M13 6l6 6-6 6"/>
                            </svg>
                        </button>
                        <button type="submit" class="btn btn--accent" data-submit hidden>
                            <span class="btn__label">Voir ma recommandation</span>
                            <span class="btn__spinner" aria-hidden="true"></span>
                        </button>
                    </div>
                </div>

                <div class="loading-overlay" data-loading>
                    <span class="loading-overlay__spinner" aria-hidden="true"></span>
                    <p>Calcul de votre recommandation…</p>
                </div>

                <div class="form-status" data-form-status role="alert" aria-live="assertive"></div>
            </form>
        </div>
    </div>
</section>

<?php render_footer(); ?>
