/* ==========================================================================
   TT Smart Choice — tests unitaires JavaScript (Node, sans dependance)
   --------------------------------------------------------------------------
   Usage : node tests/js.test.js
   Les fonctions testees sont exportees par app.js (module.exports).
   ========================================================================== */

'use strict';

var assert = require('node:assert');
var path = require('node:path');

var api = require(path.join(__dirname, '..', 'app.js'));

/* --------------------------------------------------------------------- */
/* Micro-runner                                                           */
/* --------------------------------------------------------------------- */

var results = [];
var currentGroup = 'Général';

function group(name) {
    currentGroup = name;
    console.log('\n\x1b[1m» ' + name + '\x1b[0m');
}

function test(name, fn) {
    try {
        fn();
        results.push({ group: currentGroup, name: name, ok: true, message: '' });
        console.log('  \x1b[32m✓\x1b[0m ' + name);
    } catch (error) {
        results.push({ group: currentGroup, name: name, ok: false, message: error.message });
        console.log('  \x1b[31m✗\x1b[0m ' + name);
        console.log('      \x1b[31m' + error.message + '\x1b[0m');
    }
}

/* --------------------------------------------------------------------- */
/* Données de référence                                                   */
/* --------------------------------------------------------------------- */

var validAnswers = {
    budget: 50,
    technology: '',
    household_size: 3,
    uses: ['browsing'],
    devices: 5,
    priority: 'price'
};

/* ====================================================================== */
group('Utilitaires purs');
/* ====================================================================== */

test('toNumber accepte les nombres et les chaînes numériques', function () {
    assert.strictEqual(api.toNumber(42), 42);
    assert.strictEqual(api.toNumber('42'), 42);
    assert.strictEqual(api.toNumber('42,5'), 42.5);
    assert.strictEqual(api.toNumber(0), 0);
});

test('toNumber renvoie null pour une valeur vide ou invalide', function () {
    assert.strictEqual(api.toNumber(''), null);
    assert.strictEqual(api.toNumber(null), null);
    assert.strictEqual(api.toNumber(undefined), null);
    assert.strictEqual(api.toNumber('abc'), null);
    assert.strictEqual(api.toNumber('Infinity'), null);
});

test('MAX_COMPARE vaut 3', function () {
    assert.strictEqual(api.MAX_COMPARE, 3);
});

/* ====================================================================== */
group('Validation étape par étape');
/* ====================================================================== */

test('validateStep(1) accepte un budget valide', function () {
    assert.deepStrictEqual(api.validateStep(1, { budget: 50 }), []);
});

test('validateStep(1) refuse un budget vide, nul, négatif ou > 1000', function () {
    assert.strictEqual(api.validateStep(1, { budget: '' }).length, 1);
    assert.strictEqual(api.validateStep(1, { budget: 0 }).length, 1);
    assert.strictEqual(api.validateStep(1, { budget: -5 }).length, 1);
    assert.strictEqual(api.validateStep(1, { budget: 1001 }).length, 1);
    assert.strictEqual(api.validateStep(1, {}).length, 1);
});

test('validateStep(1) accepte les bornes 1 et 1000', function () {
    assert.deepStrictEqual(api.validateStep(1, { budget: 1 }), []);
    assert.deepStrictEqual(api.validateStep(1, { budget: 1000 }), []);
});

test('validateStep(2) accepte "", ADSL, VDSL et FIBRE', function () {
    ['', 'ADSL', 'VDSL', 'FIBRE'].forEach(function (tech) {
        assert.deepStrictEqual(
            api.validateStep(2, { technology: tech }),
            [],
            'Technologie refusée : ' + tech
        );
    });
});

test('validateStep(2) refuse une technologie inconnue', function () {
    assert.strictEqual(api.validateStep(2, { technology: 'SATELLITE' }).length, 1);
});

test('validateStep(3) refuse un foyer hors bornes', function () {
    assert.deepStrictEqual(api.validateStep(3, { household_size: 1 }), []);
    assert.strictEqual(api.validateStep(3, { household_size: 0 }).length, 1);
    assert.strictEqual(api.validateStep(3, { household_size: 21 }).length, 1);
    assert.strictEqual(api.validateStep(3, {}).length, 1);
});

test('validateStep(4) exige au moins un usage connu', function () {
    assert.deepStrictEqual(api.validateStep(4, { uses: ['browsing'] }), []);
    assert.strictEqual(api.validateStep(4, { uses: [] }).length, 1);
    assert.strictEqual(api.validateStep(4, { uses: ['inconnu'] }).length, 1);
    assert.strictEqual(api.validateStep(4, {}).length, 1);
});

test('validateStep(5) refuse un nombre d\'appareils hors bornes', function () {
    assert.deepStrictEqual(api.validateStep(5, { devices: 1 }), []);
    assert.deepStrictEqual(api.validateStep(5, { devices: 100 }), []);
    assert.strictEqual(api.validateStep(5, { devices: 0 }).length, 1);
    assert.strictEqual(api.validateStep(5, { devices: 101 }).length, 1);
});

test('validateStep(6) refuse une priorité inconnue', function () {
    api.PRIORITIES.forEach(function (priority) {
        assert.deepStrictEqual(api.validateStep(6, { priority: priority }), []);
    });
    assert.strictEqual(api.validateStep(6, { priority: 'unknown' }).length, 1);
    assert.strictEqual(api.validateStep(6, {}).length, 1);
});

/* ====================================================================== */
group('Validation globale');
/* ====================================================================== */

test('validateAll n\'affiche aucune erreur sur un jeu de réponses complet', function () {
    assert.deepStrictEqual(api.validateAll(validAnswers), []);
});

test('validateAll cumule les erreurs de plusieurs étapes', function () {
    var errors = api.validateAll({
        budget: '',
        technology: 'PLASMA',
        household_size: 0,
        uses: [],
        devices: 0,
        priority: 'none'
    });

    var fields = errors.map(function (error) { return error.field; });
    ['budget', 'technology', 'household_size', 'uses', 'devices', 'priority'].forEach(function (field) {
        assert.ok(fields.indexOf(field) !== -1, 'Champ manquant dans les erreurs : ' + field);
    });
});

test('validateAll renvoie des objets {field, message}', function () {
    var errors = api.validateAll({});
    errors.forEach(function (error) {
        assert.strictEqual(typeof error.field, 'string');
        assert.strictEqual(typeof error.message, 'string');
        assert.ok(error.message.length > 0);
    });
});

/* ====================================================================== */
group('Sélection du comparateur');
/* ====================================================================== */

test('toggleSelection ajoute une offre et la marque comme ajoutée', function () {
    var result = api.toggleSelection([], 'DEMO-FIBRE-100');
    assert.deepStrictEqual(result.selection, ['DEMO-FIBRE-100']);
    assert.strictEqual(result.added, true);
    assert.strictEqual(result.rejected, false);
});

test('toggleSelection retire une offre déjà sélectionnée', function () {
    var result = api.toggleSelection(['DEMO-ADSL-10', 'DEMO-VDSL-50'], 'DEMO-VDSL-50');
    assert.deepStrictEqual(result.selection, ['DEMO-ADSL-10']);
    assert.strictEqual(result.added, false);
    assert.strictEqual(result.rejected, false);
});

test('toggleSelection refuse une 4e offre et le signale', function () {
    var selection = ['A', 'B', 'C'];
    var result = api.toggleSelection(selection, 'D');

    assert.deepStrictEqual(result.selection, selection);
    assert.strictEqual(result.added, false);
    assert.strictEqual(result.rejected, true);
    assert.ok(result.message.length > 0);
});

test('toggleSelection n\'altère pas le tableau d\'entrée', function () {
    var original = ['A'];
    api.toggleSelection(original, 'B');
    assert.deepStrictEqual(original, ['A']);
});

test('toggleSelection accepte une limite personnalisée', function () {
    var result = api.toggleSelection(['A', 'B'], 'C', 2);
    assert.strictEqual(result.rejected, true);
    assert.strictEqual(result.selection.length, 2);
});

/* ====================================================================== */
group('URL de comparaison');
/* ====================================================================== */

test('buildCompareUrl construit une URL encodée', function () {
    assert.strictEqual(
        api.buildCompareUrl(['DEMO-ADSL-10', 'DEMO-VDSL-50']),
        'comparaison.php?offres=DEMO-ADSL-10%2CDEMO-VDSL-50'
    );
});

test('buildCompareUrl accepte un chemin de base', function () {
    assert.strictEqual(
        api.buildCompareUrl(['A'], '/tt/comparaison.php'),
        '/tt/comparaison.php?offres=A'
    );
});

test('buildCompareUrl gère une sélection vide', function () {
    assert.strictEqual(api.buildCompareUrl([]), 'comparaison.php?offres=');
});

/* ====================================================================== */
group('Résumé');
/* ====================================================================== */

var failed = results.filter(function (result) { return !result.ok; });
var passed = results.length - failed.length;

console.log('\n' + '─'.repeat(64));
if (failed.length === 0) {
    console.log('\x1b[32m' + passed + '/' + results.length + ' tests JS réussis\x1b[0m');
} else {
    console.log('\x1b[31m' + failed.length + '/' + results.length + ' tests JS en échec\x1b[0m');
    failed.forEach(function (result) {
        console.log('  • [' + result.group + '] ' + result.name + ' : ' + result.message);
    });
}

process.exit(failed.length === 0 ? 0 : 1);
