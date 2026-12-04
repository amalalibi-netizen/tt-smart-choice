<?php
/**
 * Point d'entree commun de l'application.
 *
 * Ce fichier est charge par toutes les pages et tous les endpoints API.
 * Il :
 *   - charge la configuration (.env + config/config.php) ;
 *   - demarre la session (jeton CSRF) ;
 *   - enregistre les fonctions utilitaires ;
 *   - expose les regles de recommandation.
 *
 * Il ne doit produire aucune sortie (ni HTML, ni espace) avant l'envoi des
 * en-tetes HTTP.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

define('TT_SC_VERSION', '1.0.0');
define('TT_SC_ROOT', __DIR__);

require_once __DIR__ . '/lib/helpers.php';

// La configuration est chargee tres tot : elle pilote le fuseau horaire et
// l'encodage, necessaires avant tout affichage.
app_config_all();

require_once __DIR__ . '/lib/Database.php';
require_once __DIR__ . '/lib/OfferRepository.php';
require_once __DIR__ . '/lib/RecommendationEngine.php';
require_once __DIR__ . '/lib/ContactStore.php';

start_session();

/**
 * Regles de recommandation (centralisees dans config/recommendation.php).
 *
 * @return array<string,mixed>
 */
function recommendation_rules(): array
{
    static $rules = null;

    if ($rules === null) {
        $rules = require TT_SC_ROOT . '/config/recommendation.php';
    }

    return $rules;
}

/**
 * Regle de recommandation pour une priorite donnee.
 *
 * @return array<string,string>
 */
function priority_options(): array
{
    $options = [];
    foreach (recommendation_rules()['priorities'] as $key => $meta) {
        $options[(string) $key] = (string) $meta['label'];
    }

    return $options;
}

/**
 * Technologies disponibles.
 *
 * @return array<string,string>
 */
function technology_options(): array
{
    $options = [];
    foreach (recommendation_rules()['technologies'] as $key => $meta) {
        $options[(string) $key] = (string) $meta['label'];
    }

    return $options;
}

/**
 * Usages proposes dans le questionnaire.
 *
 * @return array<string,array<string,string>>
 */
function usage_options(): array
{
    return recommendation_rules()['usages'];
}
