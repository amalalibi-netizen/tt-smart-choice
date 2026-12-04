<?php
/**
 * API de recommandation.
 *
 * Endpoint : POST /recommend.php
 * Content-Type : application/json
 *
 * Corps attendu (tous les champs sont obligatoires, "technology" peut etre
 * une chaine vide pour exprimer "aucune preference") :
 *
 *   {
 *     "budget": 60,
 *     "technology": "FIBRE",
 *     "household_size": 5,
 *     "uses": ["streaming", "gaming"],
 *     "devices": 10,
 *     "priority": "speed"
 *   }
 *
 * Le jeton CSRF est attendu dans l'en-tete "X-CSRF-Token" ou dans le champ
 * "csrf_token" du corps de la requete.
 *
 * Reponse 200 :
 *   { "success": true, "data": { "recommendation": {...}, "alternatives": [...],
 *     "analysis": {...}, "warnings": [...], "meta": {...} } }
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

if (request_method() !== 'POST') {
    header('Allow: POST');
    json_error('method_not_allowed', 'Cette interface n\'accepte que les requêtes POST.', 405);
}

$payload = read_json_body();
if ($payload === null) {
    json_error('invalid_json', 'Le corps de la requête doit être un objet JSON valide.', 400);
}

$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? null);
if (!csrf_check(is_string($token) ? $token : null)) {
    json_error('csrf_invalid', 'Jeton de sécurité invalide ou expiré. Rechargez la page puis réessayez.', 403);
}

$engine   = new RecommendationEngine(recommendation_rules());
$validated = $engine->validate($payload);

if ($validated['errors'] !== []) {
    json_error(
        'validation_error',
        'Certaines réponses sont invalides, merci de les corriger.',
        422,
        $validated['errors']
    );
}

$result = $engine->recommend($validated['answers']);

// Memorisation en session pour l'affichage server-side de la page de resultats.
$_SESSION['last_recommendation'] = [
    'answers' => $validated['answers'],
    'result'  => $result,
    'at'      => time(),
];

json_response([
    'success' => true,
    'data'    => $result,
]);
