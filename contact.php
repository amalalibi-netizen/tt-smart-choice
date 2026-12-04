<?php
/**
 * Page + API du formulaire de contact.
 *
 * - GET  /contact.php  -> affiche la page contenant le formulaire.
 * - POST /contact.php  -> traite la soumission (JSON) et renvoie un résultat JSON.
 *
 * Corps JSON attendu :
 *   { "name": "...", "email": "...", "phone": "...", "subject": "...",
 *     "message": "...", "website": "", "rendered_at": 1700000000 }
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/partials/layout.php';

/* ========================================================================= */
/* Mode API : traitement de la soumission                                     */
/* ========================================================================= */
if (request_method() === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');

    $payload = read_json_body();
    if ($payload === null) {
        json_error('invalid_json', 'Le corps de la requête doit être un objet JSON valide.', 400);
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? null);
    if (!csrf_check(is_string($token) ? $token : null)) {
        json_error('csrf_invalid', 'Jeton de sécurité invalide ou expiré. Rechargez la page puis réessayez.', 403);
    }

    // Limitation de debit : maximum N envois par IP et par fenetre glissante.
    $limit  = (int) app_config('security.contact_rate_limit', 5);
    $window = (int) app_config('security.contact_rate_window', 3600);
    if (!rate_limit('contact-' . md5(client_ip()), $limit, $window)) {
        json_error(
            'rate_limited',
            'Trop de demandes envoyées depuis ce poste. Merci de réessayer dans quelques instants.',
            429
        );
    }

    $validated = ContactStore::validate($payload);

    if ($validated['errors'] !== []) {
        $spam = isset($validated['errors']['website']) || isset($validated['errors']['rendered_at']);
        json_error(
            $spam ? 'spam_detected' : 'validation_error',
            $spam
                ? 'Requête rejetée par la protection anti-spam.'
                : 'Votre message n’a pas pu être envoyé : merci de corriger les champs signalés.',
            $spam ? 422 : 422,
            $validated['errors']
        );
    }

    $result = ContactStore::save($validated['data']);

    if (!$result['ok']) {
        json_error('storage_failure', $result['message'], 500);
    }

    json_response([
        'success' => true,
        'data'    => [
            'id'      => $result['id'],
            'storage' => $result['storage'],
            'message' => $result['message'],
            'notice'  => 'Vos informations ne sont pas transmises à des tiers et servent uniquement au traitement de votre demande.',
        ],
    ]);
}

if (request_method() !== 'GET' && request_method() !== 'HEAD') {
    header('Allow: GET, POST');
    json_error('method_not_allowed', 'Méthode HTTP non prise en charge.', 405);
}

/* ========================================================================= */
/* Mode page                                                                  */
/* ========================================================================= */

render_header([
    'title'       => 'Contact',
    'active'      => 'contact',
    'description' => 'Une question sur une offre Internet ? Envoyez-nous un message : TT Smart Choice vous répond.',
]);
?>

<section class="page-hero page-hero--compact">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <ol>
                <li><a href="index.php">Accueil</a></li>
                <li aria-current="page">Contact</li>
            </ol>
        </nav>
        <h1 class="page-hero__title">Nous contacter</h1>
        <p class="page-hero__lead">
            Une question sur la technologie, le budget ou l’installation ? Envoyez-nous votre
            demande : nous vous aidons à y voir clair.
        </p>
    </div>
</section>

<section class="section section--contact">
    <div class="container contact-layout">
        <div class="contact-layout__main">
            <div class="card card--form">
                <h2 class="card__title">Votre demande</h2>
                <p class="card__lead">Les champs marqués d’un astérisque (*) sont obligatoires.</p>
                <?php require __DIR__ . '/partials/contact-form.php'; ?>
            </div>
        </div>

        <aside class="contact-layout__aside" aria-label="Informations complémentaires">
            <div class="card card--soft">
                <h2 class="card__title">Avant de nous écrire</h2>
                <ul class="check-list">
                    <li>
                        <strong>Besoin d&rsquo;un conseil personnalisé&nbsp;?</strong>
                        <a href="questionnaire.php">Lancez le questionnaire</a> pour obtenir une
                        recommandation détaillée en moins d&rsquo;une minute.
                    </li>
                    <li>
                        <strong>Comparer deux offres&nbsp;?</strong>
                        <a href="comparaison.php">Utilisez le comparateur</a> pour juxtaposer jusqu&rsquo;à
                        trois formules.
                    </li>
                    <li>
                        <strong>Question sur un contrat réel&nbsp;?</strong>
                        Rapprochez-vous des canaux officiels de Tunisie Telecom (boutique, site
                        institutionnel, service client).
                    </li>
                </ul>
            </div>

            <div class="card card--soft">
                <h2 class="card__title">Traitement des données</h2>
                <p class="card__text">
                    Nous ne collectons que votre nom, votre adresse e-mail, le numéro de téléphone
                    éventuellement fourni et le contenu de votre message. Aucune donnée bancaire,
                    aucune donnée de localisation précise.
                </p>
                <p class="card__text card__text--muted">
                    Les demandes sont conservées de façon sécurisée ; l&rsquo;outil de démonstration
                    utilise un stockage local lorsque la base de données n&rsquo;est pas disponible.
                </p>
            </div>
        </aside>
    </div>
</section>

<?php render_footer(); ?>
