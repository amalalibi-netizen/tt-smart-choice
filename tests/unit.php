<?php
/**
 * Tests unitaires : moteur de recommandation, validation du contact,
 * depot des offres.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/bootstrap.php';

use TestRunner as T;

/* ==========================================================================
   Depot des offres
   ========================================================================== */
T::group('Dépôt des offres');

T::test('Le catalogue expose des offres actives', function (): void {
    $offers = OfferRepository::all();
    assert_not_empty($offers, 'Aucune offre disponible.');
    assert_true(count($offers) >= 5, 'Le catalogue doit contenir au moins 5 offres.');
});

T::test('Chaque offre expose les champs attendus', function (): void {
    foreach (OfferRepository::all() as $offer) {
        foreach (['ref', 'name', 'technology', 'speed_mbps', 'price_tnd', 'commitment_months',
                  'installation_note', 'description', 'benefits', 'ideal_profile', 'quota_gb',
                  'is_demo', 'active'] as $field) {
            assert_true(array_key_exists($field, $offer), 'Champ manquant : ' . $field);
        }
        assert_true(in_array($offer['technology'], ['ADSL', 'VDSL', 'FIBRE'], true), 'Technologie invalide.');
        assert_true($offer['speed_mbps'] > 0, 'Débit invalide.');
        assert_true($offer['price_tnd'] > 0, 'Prix invalide.');
        assert_true(is_array($offer['benefits']), 'benefits doit être un tableau.');
    }
});

T::test('Les données de démonstration sont signalées', function (): void {
    $offers = OfferRepository::all();
    $demo   = array_filter($offers, static fn ($o) => !empty($o['is_demo']));

    assert_true(count($demo) > 0, 'Les offres de démonstration doivent être marquées is_demo.');
});

T::test('Les références sont uniques', function (): void {
    $refs = array_map(static fn ($o) => (string) $o['ref'], OfferRepository::all());
    assert_same(count($refs), count(array_unique($refs)), 'Références dupliquées.');
});

T::test('Le repli data/offers.php est cohérent avec la base', function (): void {
    $fallback = require dirname(__DIR__) . '/data/offers.php';
    assert_true(isset($fallback['offers']), 'Le fichier de secours doit exposer un tableau offers.');
    assert_true(count($fallback['offers']) === count(OfferRepository::all()),
        'Le jeu de secours doit contenir le même nombre d\'offres que la source active.');
});

/* ==========================================================================
   Validation des réponses
   ========================================================================== */
T::group('Validation du questionnaire');

$engine = new RecommendationEngine(recommendation_rules());

T::test('Une réponse complète ne produit aucune erreur', function () use ($engine): void {
    $result = $engine->validate([
        'budget'         => 60,
        'technology'     => 'FIBRE',
        'household_size' => 4,
        'uses'           => ['streaming'],
        'devices'        => 8,
        'priority'       => 'speed',
    ]);
    assert_same([], $result['errors']);
});

T::test('Le budget est obligatoire', function () use ($engine): void {
    $result = $engine->validate(['budget' => '', 'household_size' => 2, 'uses' => ['browsing'], 'devices' => 2, 'priority' => 'price']);
    assert_true(isset($result['errors']['budget']), 'Erreur budget attendue.');
});

T::test('Le budget doit être strictement positif', function () use ($engine): void {
    $result = $engine->validate(['budget' => 0, 'household_size' => 2, 'uses' => ['browsing'], 'devices' => 2, 'priority' => 'price']);
    assert_true(isset($result['errors']['budget']), 'Erreur budget attendue.');
});

T::test('Au moins un usage est obligatoire', function () use ($engine): void {
    $result = $engine->validate(['budget' => 40, 'household_size' => 2, 'uses' => [], 'devices' => 2, 'priority' => 'price']);
    assert_true(isset($result['errors']['uses']), 'Erreur uses attendue.');
});

T::test('Le nombre de personnes est obligatoire et borné', function () use ($engine): void {
    $result = $engine->validate(['budget' => 40, 'household_size' => 0, 'uses' => ['browsing'], 'devices' => 2, 'priority' => 'price']);
    assert_true(isset($result['errors']['household_size']), 'Erreur household_size attendue.');
});

T::test('Le nombre d\'appareils est borné', function () use ($engine): void {
    $result = $engine->validate(['budget' => 40, 'household_size' => 2, 'uses' => ['browsing'], 'devices' => 500, 'priority' => 'price']);
    assert_true(isset($result['errors']['devices']), 'Erreur devices attendue.');
});

T::test('La priorité doit être connue', function () use ($engine): void {
    $result = $engine->validate(['budget' => 40, 'household_size' => 2, 'uses' => ['browsing'], 'devices' => 2, 'priority' => 'inconnu']);
    assert_true(isset($result['errors']['priority']), 'Erreur priority attendue.');
});

T::test('Une technologie inconnue est rejetée', function () use ($engine): void {
    $result = $engine->validate(['budget' => 40, 'technology' => 'SATELLITE', 'household_size' => 2, 'uses' => ['browsing'], 'devices' => 2, 'priority' => 'price']);
    assert_true(isset($result['errors']['technology']), 'Erreur technology attendue.');
});

T::test('Une usage inconnu est ignoré', function () use ($engine): void {
    $result = $engine->validate(['budget' => 40, 'household_size' => 2, 'uses' => ['teletransport', 'browsing'], 'devices' => 2, 'priority' => 'price']);
    assert_same(['browsing'], $result['answers']['uses']);
});

/* ==========================================================================
   Moteur de recommandation
   ========================================================================== */
T::group('Moteur de recommandation');

$base = ['budget' => 60, 'technology' => '', 'household_size' => 3, 'uses' => ['browsing'], 'devices' => 5, 'priority' => 'price'];

T::test('Une recommandation principale est toujours renvoyée', function () use ($engine, $base): void {
    $result = $engine->recommend($engine->validate($base)['answers']);
    assert_not_empty($result['recommendation'], 'Aucune recommandation.');
    assert_true(isset($result['recommendation']['offer']['ref']), 'Offre absente.');
});

T::test('Le nombre d\'alternatives est limité à deux', function () use ($engine, $base): void {
    $result = $engine->recommend($engine->validate($base)['answers']);
    assert_true(count($result['alternatives']) <= 2, 'Trop d\'alternatives.');
});

T::test('Des alternatives sont proposées quand le catalogue le permet', function () use ($engine, $base): void {
    $result = $engine->recommend($engine->validate($base)['answers']);
    assert_true(count($result['alternatives']) === 2, 'Deux alternatives attendues.');
});

T::test('Les alternatives sont différentes de la recommandation', function () use ($engine, $base): void {
    $result = $engine->recommend($engine->validate($base)['answers']);
    $mainRef = (string) $result['recommendation']['offer']['ref'];
    foreach ($result['alternatives'] as $alternative) {
        assert_true((string) $alternative['offer']['ref'] !== $mainRef, 'Alternative identique à la recommandation.');
    }
});

T::test('Un budget faible avec priorité prix reçoit une offre abordable', function () use ($engine): void {
    $answers = $engine->validate([
        'budget' => 25, 'technology' => '', 'household_size' => 2,
        'uses' => ['browsing'], 'devices' => 3, 'priority' => 'price',
    ])['answers'];

    $result   = $engine->recommend($answers);
    $offer    = $result['recommendation']['offer'];
    $cheapest = null;

    foreach (OfferRepository::all() as $candidate) {
        if ($cheapest === null || (float) $candidate['price_tnd'] < (float) $cheapest['price_tnd']) {
            $cheapest = $candidate;
        }
    }

    assert_same((string) $cheapest['ref'], (string) $offer['ref'],
        'Avec la priorité prix et un budget faible, l\'offre la moins chère doit être retenue.');
    assert_true((float) $offer['price_tnd'] <= 25.0, 'Le prix doit rester dans le budget.');
});

T::test('Une grande famille avec streaming et gaming obtient une offre rapide', function () use ($engine): void {
    $answers = $engine->validate([
        'budget' => 120, 'technology' => '', 'household_size' => 5,
        'uses' => ['streaming', 'gaming', 'browsing', 'video_calls'], 'devices' => 12, 'priority' => 'speed',
    ])['answers'];

    $result    = $engine->recommend($answers);
    $offer     = $result['recommendation']['offer'];
    $required  = (int) $result['analysis']['required_bandwidth_mbps'];

    assert_true($required >= 90, 'Le débit estimé doit être élevé pour 5 personnes et 12 appareils, obtenu : ' . $required);
    assert_true((int) $offer['speed_mbps'] >= 100, 'Une offre d\'au moins 100 Mbps est attendue, obtenu : ' . $offer['speed_mbps']);
});

T::test('La préférence technologique modifie le classement', function () use ($engine): void {
    $answers = [
        'budget' => 120, 'technology' => 'FIBRE', 'household_size' => 4,
        'uses' => ['streaming', 'gaming'], 'devices' => 10, 'priority' => 'speed',
    ];

    $withPreference    = $engine->recommend($engine->validate($answers)['answers']);
    $withoutPreference = $engine->recommend($engine->validate(array_merge($answers, ['technology' => '']))['answers']);

    assert_same('FIBRE', (string) $withPreference['recommendation']['offer']['technology'],
        'La préférence fibre doit être respectée.');

    $withoutRefs = array_map(static fn ($a) => (string) $a['offer']['ref'], array_merge(
        [$withoutPreference['recommendation']],
        $withoutPreference['alternatives']
    ));
    $withRefs = array_map(static fn ($a) => (string) $a['offer']['ref'], array_merge(
        [$withPreference['recommendation']],
        $withPreference['alternatives']
    ));

    assert_true($withoutRefs !== $withRefs, 'Le classement doit changer avec la préférence technologique.');
});

T::test('La priorité stabilité favorise la fibre', function () use ($engine): void {
    $answers = $engine->validate([
        'budget' => 120, 'technology' => '', 'household_size' => 4,
        'uses' => ['streaming', 'remote_work'], 'devices' => 9, 'priority' => 'stability',
    ])['answers'];

    $result = $engine->recommend($answers);
    assert_same('FIBRE', (string) $result['recommendation']['offer']['technology'],
        'La priorité stabilité doit recommander la fibre.');
});

T::test('La priorité illimité favorise une offre sans quota', function () use ($engine): void {
    $answers = $engine->validate([
        'budget' => 120, 'technology' => '', 'household_size' => 3,
        'uses' => ['downloads', 'streaming'], 'devices' => 6, 'priority' => 'unlimited',
    ])['answers'];

    $result = $engine->recommend($answers);
    assert_same(null, $result['recommendation']['offer']['quota_gb'],
        'Une offre illimitée doit être recommandée.');
});

T::test('Une offre hors budget n\'est jamais recommandée quand une alternative existe', function () use ($engine): void {
    $answers = $engine->validate([
        'budget' => 30, 'technology' => '', 'household_size' => 2,
        'uses' => ['browsing'], 'devices' => 3, 'priority' => 'price',
    ])['answers'];

    $result = $engine->recommend($answers);
    assert_true((float) $result['recommendation']['offer']['price_tnd'] <= 30.0, 'Prix hors budget.');
});

T::test('Un budget impossible est signalé par un avertissement', function () use ($engine): void {
    $answers = $engine->validate([
        'budget' => 5, 'technology' => '', 'household_size' => 2,
        'uses' => ['browsing'], 'devices' => 3, 'priority' => 'price',
    ])['answers'];

    $result = $engine->recommend($answers);
    assert_not_empty($result['warnings'], 'Un avertissement est attendu pour un budget irréaliste.');
    assert_not_empty($result['recommendation'], 'Une offre de repli doit être proposée.');
});

T::test('L\'analyse renvoie la bande passante et la consommation', function () use ($engine, $base): void {
    $result = $engine->recommend($engine->validate($base)['answers']);
    $analysis = $result['analysis'];

    assert_true($analysis['required_bandwidth_mbps'] > 0, 'Bande passante absente.');
    assert_true($analysis['estimated_monthly_consumption_gb'] > 0, 'Consommation absente.');
    assert_not_empty($analysis['bandwidth_basis'], 'Le calcul de la bande passante doit être expliqué.');
    assert_not_empty($analysis['assumptions'], 'Les hypothèses doivent être listées.');
});

T::test('La consommation augmente avec les usages déclarés', function () use ($engine, $base): void {
    $light = $engine->recommend($engine->validate(array_merge($base, ['uses' => ['browsing']]))['answers']);
    $heavy = $engine->recommend($engine->validate(array_merge($base, ['uses' => ['streaming', 'gaming', 'downloads']]))['answers']);

    assert_true(
        $heavy['analysis']['estimated_monthly_consumption_gb'] > $light['analysis']['estimated_monthly_consumption_gb'],
        'La consommation doit augmenter avec les usages.'
    );
    assert_true(
        $heavy['analysis']['required_bandwidth_mbps'] > $light['analysis']['required_bandwidth_mbps'],
        'La bande passante requise doit augmenter avec les usages.'
    );
});

T::test('La recommandation motive ses choix', function () use ($engine, $base): void {
    $result = $engine->recommend($engine->validate($base)['answers']);
    assert_true(count($result['recommendation']['reasons']) >= 3, 'Au moins trois raisons sont attendues.');
});

T::test('Le résultat est déterministe', function () use ($engine, $base): void {
    $answers = $engine->validate($base)['answers'];
    $first   = $engine->recommend($answers);
    $second  = $engine->recommend($answers);

    assert_same(
        (string) $first['recommendation']['offer']['ref'],
        (string) $second['recommendation']['offer']['ref'],
        'Deux exécutions doivent produire le même résultat.'
    );
});

/* ==========================================================================
   Validation du formulaire de contact
   ========================================================================== */
T::group('Formulaire de contact');

T::test('Une demande valide est acceptée', function (): void {
    $result = ContactStore::validate([
        'name'    => 'Amel Trabelsi',
        'email'   => 'amel.trabelsi@example.tn',
        'phone'   => '+216 20 123 456',
        'message' => 'Bonjour, je souhaite des informations sur les offres fibre.',
    ]);
    assert_same([], $result['errors']);
    assert_same('Amel Trabelsi', $result['data']['name']);
});

T::test('Le nom est obligatoire', function (): void {
    $result = ContactStore::validate(['name' => '', 'email' => 'a@b.tn', 'message' => 'Un message assez long']);
    assert_true(isset($result['errors']['name']), 'Erreur name attendue.');
});

T::test('L\'e-mail est obligatoire et validé', function (): void {
    $result = ContactStore::validate(['name' => 'Test', 'email' => 'pas-un-email', 'message' => 'Un message assez long']);
    assert_true(isset($result['errors']['email']), 'Erreur email attendue.');
});

T::test('Le message doit avoir une longueur minimale', function (): void {
    $result = ContactStore::validate(['name' => 'Test', 'email' => 'a@b.tn', 'message' => 'court']);
    assert_true(isset($result['errors']['message']), 'Erreur message attendue.');
});

T::test('Les longueurs sont bornées', function (): void {
    $result = ContactStore::validate([
        'name'    => str_repeat('a', 200),
        'email'   => str_repeat('b', 200) . '@example.tn',
        'message' => str_repeat('c', 2500),
    ]);
    assert_true(isset($result['errors']['name']), 'Erreur name attendue.');
    assert_true(isset($result['errors']['email']), 'Erreur email attendue.');
    assert_true(isset($result['errors']['message']), 'Erreur message attendue.');
});

T::test('Le champ anti-spam est détecté', function (): void {
    $result = ContactStore::validate([
        'name' => 'Test', 'email' => 'a@b.tn', 'message' => 'Un message assez long', 'website' => 'http://spam.example',
    ]);
    assert_true(isset($result['errors']['website']), 'Erreur website attendue.');
});

T::test('Le piège temporel est détecté', function (): void {
    $result = ContactStore::validate([
        'name' => 'Test', 'email' => 'a@b.tn', 'message' => 'Un message assez long', 'rendered_at' => time(),
    ]);
    assert_true(isset($result['errors']['rendered_at']), 'Erreur rendered_at attendue.');
});

T::test('Le téléphone facultatif peut être omis', function (): void {
    $result = ContactStore::validate(['name' => 'Test', 'email' => 'a@b.tn', 'message' => 'Un message assez long']);
    assert_same([], $result['errors']);
    assert_same(null, $result['data']['phone']);
});

/* ==========================================================================
   Resume de la suite
   ========================================================================== */

exit(TestRunner::summary());
