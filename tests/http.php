<?php
/**
 * Tests d'integration HTTP de TT Smart Choice.
 *
 * Le fichier suppose qu'un serveur tourne deja sur l'adresse de base (par
 * defaut http://127.0.0.1:8080). Un second serveur est demarre par le test
 * lui-meme sur le port 8099 avec une base injoignable afin de valider le
 * mode de repli (mode demonstration + stockage JSONL).
 *
 * Variables d'environnement reconnues :
 *   TT_BASE_URL     URL de base du serveur principal
 *   TT_SKIP_SERVER  si "1", ne demarre pas le serveur de repli
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/bootstrap.php';

/* ========================================================================= */
/* Client HTTP minimal (couteaux + pots de cookies)                         */
/* ========================================================================= */

final class HttpResponse
{
    public int $status = 0;
    /** @var array<string,string> En-tetes normalises (cle en minuscules). */
    public array $headers = [];
    /** @var array<int,string> Valeurs brutes des en-tetes Set-Cookie. */
    public array $rawHeaders = [];
    public string $body = '';
    /** @var array<string,mixed>|null */
    public ?array $json = null;

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function json(): array
    {
        if ($this->json === null) {
            $decoded = json_decode($this->body, true);
            $this->json = is_array($decoded) ? $decoded : [];
        }

        return $this->json;
    }
}

final class HttpClient
{
    private string $baseUrl;
    /** @var array<string,string> */
    private array $cookies = [];

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Execute une requete HTTP.
     *
     * @param array{headers?:array<string,string>,json?:array<string,mixed>|string,form?:array<string,mixed>,timeout?:int} $options
     */
    public function request(string $method, string $path, array $options = []): HttpResponse
    {
        $url     = str_starts_with($path, 'http') ? $path : $this->baseUrl . '/' . ltrim($path, '/');
        $headers = $options['headers'] ?? [];

        $body = null;
        if (array_key_exists('json', $options)) {
            $body    = is_string($options['json']) ? $options['json'] : (string) json_encode($options['json']);
            $headers['Content-Type'] = 'application/json; charset=utf-8';
        } elseif (array_key_exists('form', $options)) {
            $body    = http_build_query($options['form']);
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
        }

        if ($this->cookies !== []) {
            $pairs = [];
            foreach ($this->cookies as $name => $value) {
                $pairs[] = $name . '=' . $value;
            }
            $headers['Cookie'] = implode('; ', $pairs);
        }

        $headers['User-Agent'] = 'TT-Smart-Choice-Tests/1.0';
        $headers['Accept']     = $options['headers']['Accept'] ?? '*/*';

        $context = stream_context_create([
            'http' => [
                'method'          => strtoupper($method),
                'header'          => $this->buildHeaderString($headers),
                'content'         => $body,
                'timeout'         => (int) ($options['timeout'] ?? 20),
                'follow_location' => 0,
                'ignore_errors'   => true,
                'protocol_version' => 1.1,
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false,
            ],
        ]);

        $response = new HttpResponse();

        set_error_handler(static function (): bool {
            return true;
        });

        $rawBody = @file_get_contents($url, false, $context);
        $rawHeaders = $http_response_header ?? [];

        restore_error_handler();

        $response->rawHeaders = $rawHeaders;

        foreach ($rawHeaders as $line) {
            $position = strpos($line, ':');
            if ($position === false) {
                if (preg_match('#^HTTP/\d(?:\.\d)?\s+(\d{3})#', $line, $matches)) {
                    $response->status = (int) $matches[1];
                }
                continue;
            }

            $name  = strtolower(trim(substr($line, 0, $position)));
            $value = trim(substr($line, $position + 1));

            if ($name === 'set-cookie') {
                $this->storeCookie($value);
                continue;
            }

            $response->headers[$name] = $value;
        }

        $response->body = is_string($rawBody) ? $rawBody : '';

        if (isset($response->headers['content-type']) && strpos($response->headers['content-type'], 'json') !== false) {
            $decoded = json_decode($response->body, true);
            $response->json = is_array($decoded) ? $decoded : null;
        }

        return $response;
    }

    /**
     * @param array<string,string> $headers
     */
    private function buildHeaderString(array $headers): string
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        return implode("\r\n", $lines);
    }

    private function storeCookie(string $value): void
    {
        $pair = explode(';', $value)[0];
        $parts = explode('=', $pair, 2);
        if (count($parts) !== 2) {
            return;
        }

        $name = trim($parts[0]);
        if ($name === '') {
            return;
        }

        $this->cookies[$name] = trim($parts[1]);
    }

    /**
     * Recupere le jeton CSRF d'une page (meta ou champ cache).
     */
    public function csrf(string $path = 'index.php'): string
    {
        $response = $this->request('GET', $path);
        $body     = $response->body;

        if (preg_match('/name="csrf-token"\s+content="([^"]+)"/', $body, $matches)) {
            return $matches[1];
        }

        if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $body, $matches)) {
            return $matches[1];
        }

        return '';
    }
}

/* ========================================================================= */
/* Utilitaires de test                                                       */
/* ========================================================================= */

/**
 * Verifie qu'une page ne contient aucune trace d'erreur PHP.
 */
function assert_no_php_error(HttpResponse $response, string $context): void
{
    foreach (['Fatal error', 'Parse error', 'Warning:', 'Notice:', 'Deprecated:', 'Uncaught', 'Stack trace'] as $needle) {
        assert_true(
            stripos($response->body, $needle) === false,
            $context . ' : la page contient « ' . $needle . ' »'
        );
    }
}

/**
 * Compte les occurrences d'un motif dans un corps de reponse.
 */
function count_matches(string $haystack, string $needle): int
{
    return substr_count($haystack, $needle);
}

/**
 * Supprime le compteur de requetes du formulaire de contact.
 */
function reset_contact_rate_limit(string $storageDir = 'storage'): void
{
    $root = dirname(__DIR__);
    $dir  = $root . DIRECTORY_SEPARATOR . $storageDir . DIRECTORY_SEPARATOR . 'logs';

    if (!is_dir($dir)) {
        return;
    }

    foreach ((array) glob($dir . DIRECTORY_SEPARATOR . 'ratelimit-contact-*.json') as $file) {
        @unlink((string) $file);
    }
}

/* ========================================================================= */
/* Configuration des tests                                                   */
/* ========================================================================= */

$baseUrl  = getenv('TT_BASE_URL') ?: 'http://127.0.0.1:8080';
$skipServer = getenv('TT_SKIP_SERVER') === '1';

$client = new HttpClient($baseUrl);
$clientFallback = null;

/* Verification de la disponibilite du serveur ------------------------------ */
$probe = @$client->request('GET', 'index.php', ['timeout' => 5]);
$serverUp = $probe->status === 200;

if (!$serverUp) {
    echo "\033[31mLe serveur " . $baseUrl . " ne repond pas.\033[0m" . PHP_EOL;
    echo "Démarrez-le avec : php -S 127.0.0.1:8080 -t \"" . dirname(__DIR__) . "\"" . PHP_EOL;
    exit(2);
}

/* ========================================================================= */
/* 1. Pages publiques                                                       */
/* ========================================================================= */

TestRunner::group('Pages publiques');

TestRunner::test('La page d\'accueil répond 200 et contient le titre du site', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'index.php');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('TT Smart Choice', $response->body, 'Le nom du site est absent.');
    assert_contains('<html', $response->body, 'La balise <html> est absente.');
    assert_contains('</html>', $response->body, 'Le document HTML est incomplet.');
    assert_no_php_error($response, 'index.php');
});

TestRunner::test('La page d\'accueil affiche le bandeau de données de démonstration', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'index.php');

    assert_contains('Site de démonstration', $response->body, 'Le bandeau de démonstration est absent.');
    assert_contains('données d’exemple fictives', $response->body, 'La mention des données fictives est absente.');
});

TestRunner::test('Le catalogue des offres répond 200 et liste les offres', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'offres.php');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Catalogue des offres', $response->body, 'Le titre du catalogue est absent.');
    assert_contains('Données de démonstration', $response->body, 'La mention des données de démonstration est absente.');
    assert_true(
        count_matches($response->body, 'data-offer-card') >= 9,
        'Le catalogue devrait contenir au moins 9 offres.'
    );
    assert_no_php_error($response, 'offres.php');
});

TestRunner::test('La FAQ répond 200 et contient des questions', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'faq.php');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Questions fréquentes', $response->body, 'Le titre de la FAQ est absent.');
    assert_true(
        count_matches($response->body, 'accordion__item') >= 5,
        'La FAQ devrait contenir au moins 5 questions.'
    );
    assert_no_php_error($response, 'faq.php');
});

TestRunner::test('La page de contact répond 200 et contient le formulaire', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'contact.php');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Nous contacter', $response->body, 'Le titre de la page est absent.');
    assert_contains('name="email"', $response->body, 'Le champ e-mail est absent.');
    assert_contains('name="csrf_token"', $response->body, 'Le champ CSRF est absent.');
    assert_no_php_error($response, 'contact.php');
});

TestRunner::test('Le questionnaire expose 6 étapes', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'questionnaire.php');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_same(6, count_matches($response->body, 'data-step="'), 'Le questionnaire doit contenir 6 étapes.');
    assert_contains('Budget mensuel', $response->body, 'L\'étape budget est absente.');
    assert_contains('data-step="6"', $response->body, 'L\'étape priorité est absente.');
    assert_contains('Qu&rsquo;est-ce qui compte le plus', $response->body, 'L\'intitulé de la dernière étape est absent.');
    assert_no_php_error($response, 'questionnaire.php');
});

TestRunner::test('La page de résultats affiche un état vide sans recommandation', function () use ($client, $baseUrl) {
    $fresh = new HttpClient($baseUrl);
    $response = $fresh->request('GET', 'resultats.php');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('questionnaire.php', $response->body, 'Le lien vers le questionnaire est absent.');
    assert_no_php_error($response, 'resultats.php');
});

/* ========================================================================= */
/* 2. Filtres du catalogue                                                   */
/* ========================================================================= */

TestRunner::group('Filtres du catalogue');

TestRunner::test('Le filtre technologie ne conserve que les offres correspondantes', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'offres.php?technology=FIBRE');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_same(4, count_matches($response->body, 'data-offer-card'), 'La fibre compte 4 offres de démonstration.');
    assert_contains('Fibre 100', $response->body, 'Une offre fibre manque.');
});

TestRunner::test('Le filtre budget maximum elimine les offres trop chères', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'offres.php?max_price=30');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    $count = count_matches($response->body, 'data-offer-card');
    assert_true($count > 0, 'Le filtre budget ne doit pas supprimer toutes les offres.');
    assert_true($count < 9, 'Le filtre budget doit eliminer au moins une offre.');
});

TestRunner::test('Un paramètre de tri invalide est ignore (pas d\'erreur PHP)', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'offres.php?sort=%3Cscript%3Ealert(1)%3C%2Fscript%3E');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_true(
        stripos($response->body, '<script>alert(1)</script>') === false,
        'Le parametre de tri ne doit pas etre reflechi tel quel.'
    );
    assert_true(
        stripos($response->body, 'alert(1)') === false,
        'Le parametre de tri ne doit pas etre reflechi dans la page.'
    );
    assert_no_php_error($response, 'offres.php?sort=');
});

/* ========================================================================= */
/* 3. Comparateur                                                           */
/* ========================================================================= */

TestRunner::group('Comparateur');

TestRunner::test('Le comparateur affiche un état vide sans sélection', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'comparaison.php');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Aucune offre sélectionnée', $response->body, 'L\'état vide est absent.');
});

TestRunner::test('Le comparateur juxtapose deux offres et signale le prix le plus bas', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'comparaison.php?offres=DEMO-ADSL-10,DEMO-VDSL-50');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Prix le plus bas', $response->body, 'Le marquage du prix le plus bas est absent.');
    assert_contains('Débit download', $response->body, 'Le tableau comparatif est incomplet.');
    assert_same(2, count_matches($response->body, 'compare-head__name'), 'Le tableau devrait contenir 2 colonnes.');
});

TestRunner::test('Le comparateur limite la sélection à 3 offres', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'comparaison.php?offres=DEMO-ADSL-10,DEMO-ADSL-20,DEMO-VDSL-50,DEMO-FIBRE-100');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Trois offres maximum', $response->body, 'L\'avertissement de limite est absent.');
    assert_same(3, count_matches($response->body, 'compare-head__name'), 'Le tableau devrait contenir 3 colonnes.');
});

TestRunner::test('Les doublons ne dupliquent pas les colonnes', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'comparaison.php?offres=DEMO-ADSL-10,DEMO-ADSL-10');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_same(1, count_matches($response->body, 'compare-head__name'), 'Un doublon ne doit pas créer une seconde colonne.');
});

/* ========================================================================= */
/* 4. API de recommandation                                                 */
/* ========================================================================= */

TestRunner::group('API de recommandation');

TestRunner::test('GET sur recommend.php renvoie 405', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'recommend.php');

    assert_same(405, $response->status, 'Code HTTP inattendu.');
    assert_same('method_not_allowed', $response->json()['error']['code'] ?? '', 'Code d\'erreur inattendu.');
});

TestRunner::test('Un corps JSON invalide renvoie 400 invalid_json', function () use ($client, $baseUrl) {
    $response = $client->request('POST', 'recommend.php', ['json' => '{pas du json']);

    assert_same(400, $response->status, 'Code HTTP inattendu.');
    assert_same('invalid_json', $response->json()['error']['code'] ?? '', 'Code d\'erreur inattendu.');
});

TestRunner::test('Une requête sans jeton CSRF renvoie 403', function () use ($client, $baseUrl) {
    $response = $client->request('POST', 'recommend.php', [
        'json' => [
            'budget'         => 50,
            'technology'     => '',
            'household_size' => 3,
            'uses'           => ['browsing'],
            'devices'        => 5,
            'priority'       => 'price',
        ],
    ]);

    assert_same(403, $response->status, 'Code HTTP inattendu.');
    assert_same('csrf_invalid', $response->json()['error']['code'] ?? '', 'Code d\'erreur inattendu.');
});

TestRunner::test('Des réponses invalides renvoient 422 avec le détail des champs', function () use ($client, $baseUrl) {
    $token = $client->csrf('questionnaire.php');

    $response = $client->request('POST', 'recommend.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'budget'         => 'abc',
            'technology'     => 'PLASMA',
            'household_size' => 0,
            'uses'           => ['pirate'],
            'devices'        => 900,
            'priority'       => 'inconnu',
        ],
    ]);

    assert_same(422, $response->status, 'Code HTTP inattendu.');
    $error = $response->json()['error'] ?? [];
    assert_same('validation_error', $error['code'] ?? '', 'Code d\'erreur inattendu.');

    $fields = $error['fields'] ?? [];
    foreach (['budget', 'technology', 'household_size', 'uses', 'devices', 'priority'] as $field) {
        assert_true(isset($fields[$field]), 'Le champ « ' . $field . ' » devrait être signalé.');
    }
});

TestRunner::test('Une recommandation valide renvoie 200 avec le contrat attendu', function () use ($client, $baseUrl) {
    $token = $client->csrf('questionnaire.php');

    $response = $client->request('POST', 'recommend.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'budget'         => 60,
            'technology'     => '',
            'household_size' => 3,
            'uses'           => ['browsing', 'streaming'],
            'devices'        => 6,
            'priority'       => 'price',
        ],
    ]);

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    $json = $response->json();

    assert_true(($json['success'] ?? false) === true, 'La réponse doit indiquer success = true.');
    $data = $json['data'] ?? [];
    assert_true(isset($data['recommendation']), 'La recommandation est absente.');
    assert_true(isset($data['alternatives']), 'Les alternatives sont absentes.');
    assert_true(isset($data['analysis']), 'L\'analyse est absente.');
    assert_true(isset($data['warnings']), 'Les avertissements sont absents.');
    assert_true(isset($data['meta']), 'Les métadonnées sont absentes.');

    assert_not_empty($data['recommendation']['offer']['ref'] ?? '', 'La référence de l\'offre recommandée est vide.');
    assert_true(($data['recommendation']['rank'] ?? 0) === 1, 'La recommandation principale doit porter le rang 1.');
    assert_true(count($data['alternatives']) <= 2, 'Il ne doit pas y avoir plus de 2 alternatives.');
    assert_true(($data['analysis']['required_bandwidth_mbps'] ?? 0) > 0, 'La bande passante estimée doit être positive.');
    assert_true(($data['analysis']['estimated_monthly_consumption_gb'] ?? 0) > 0, 'La consommation estimée doit être positive.');
    assert_true(($data['meta']['is_demo'] ?? false) === true, 'Les données doivent être signalées comme démonstration.');
});

TestRunner::test('Le moteur est déterministe : deux requêtes identiques donnent le même résultat', function () use ($client, $baseUrl) {
    $token = $client->csrf('questionnaire.php');
    $payload = [
        'budget'         => 80,
        'technology'     => '',
        'household_size' => 4,
        'uses'           => ['streaming', 'remote_work'],
        'devices'        => 9,
        'priority'       => 'speed',
    ];

    $first  = $client->request('POST', 'recommend.php', ['headers' => ['X-CSRF-Token' => $token], 'json' => $payload]);
    $second = $client->request('POST', 'recommend.php', ['headers' => ['X-CSRF-Token' => $token], 'json' => $payload]);

    $refA = $first->json()['data']['recommendation']['offer']['ref'] ?? '';
    $refB = $second->json()['data']['recommendation']['offer']['ref'] ?? '';

    assert_same($refA, $refB, 'Deux requêtes identiques doivent produire la même offre.');
    assert_not_empty($refA, 'Aucune offre recommandée.');
});

TestRunner::test('La priorité « prix » ne recommande pas une offre hors budget', function () use ($client, $baseUrl) {
    $token = $client->csrf('questionnaire.php');

    $response = $client->request('POST', 'recommend.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'budget'         => 25,
            'technology'     => '',
            'household_size' => 1,
            'uses'           => ['browsing'],
            'devices'        => 2,
            'priority'       => 'price',
        ],
    ]);

    $data      = $response->json()['data'] ?? [];
    $recommended = $data['recommendation']['offer'] ?? [];

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_true(
        (float) ($recommended['price_tnd'] ?? 0) <= 25.0,
        'L\'offre recommandée (' . ($recommended['price_tnd'] ?? '?') . ' TND) dépasse le budget de 25 TND.'
    );
});

TestRunner::test('La priorité « débit » privilégie une offre rapide pour un grand foyer', function () use ($client, $baseUrl) {
    $token = $client->csrf('questionnaire.php');

    $response = $client->request('POST', 'recommend.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'budget'         => 300,
            'technology'     => '',
            'household_size' => 6,
            'uses'           => ['streaming', 'gaming', 'remote_work'],
            'devices'        => 20,
            'priority'       => 'speed',
        ],
    ]);

    $data        = $response->json()['data'] ?? [];
    $recommended = $data['recommendation']['offer'] ?? [];
    $required    = (int) ($data['analysis']['required_bandwidth_mbps'] ?? 0);

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_true($required >= 50, 'L\'estimation de bande passante semble trop faible (' . $required . ' Mbps).');
    assert_true(
        (int) ($recommended['speed_mbps'] ?? 0) >= 50,
        'L\'offre recommandée (' . ($recommended['speed_mbps'] ?? '?') . ' Mbps) est trop lente pour ce foyer.'
    );
});

TestRunner::test('La préférence technologique est respectée', function () use ($client, $baseUrl) {
    $token = $client->csrf('questionnaire.php');

    $response = $client->request('POST', 'recommend.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'budget'         => 200,
            'technology'     => 'FIBRE',
            'household_size' => 4,
            'uses'           => ['streaming'],
            'devices'        => 8,
            'priority'       => 'stability',
        ],
    ]);

    $recommended = $response->json()['data']['recommendation']['offer'] ?? [];

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_same('FIBRE', $recommended['technology'] ?? '', 'La technologie préférée doit être respectée.');
});

/* ========================================================================= */
/* 5. Questionnaire sans JavaScript                                        */
/* ========================================================================= */

TestRunner::group('Questionnaire sans JavaScript');

TestRunner::test('Un formulaire valide est redirigé vers resultats.php (303)', function () use ($client, $baseUrl) {
    $fresh = new HttpClient($baseUrl);
    $token = $fresh->csrf('questionnaire.php');

    $response = $fresh->request('POST', 'questionnaire.php', [
        'form' => [
            'csrf_token'     => $token,
            'budget'         => 70,
            'technology'     => '',
            'household_size' => 3,
            'uses'           => ['browsing', 'streaming'],
            'devices'        => 7,
            'priority'       => 'price',
        ],
    ]);

    assert_same(303, $response->status, 'Code HTTP inattendu.');
    assert_contains('resultats.php', (string) $response->header('location'), 'La redirection est absente.');
});

TestRunner::test('Un formulaire sans jeton CSRF est refusé', function () use ($client, $baseUrl) {
    $fresh = new HttpClient($baseUrl);

    $response = $fresh->request('POST', 'questionnaire.php', [
        'form' => [
            'budget'         => 70,
            'technology'     => '',
            'household_size' => 3,
            'uses'           => ['browsing'],
            'devices'        => 7,
            'priority'       => 'price',
        ],
    ]);

    assert_same(200, $response->status, 'Un jeton absent ne doit pas provoquer de redirection.');
    assert_contains('a pas pu être vérifiée', $response->body, 'Le message de sécurité est absent.');
});

TestRunner::test('Des réponses invalides sont ré-affichées avec les erreurs', function () use ($client, $baseUrl) {
    $fresh = new HttpClient($baseUrl);
    $token = $fresh->csrf('questionnaire.php');

    $response = $fresh->request('POST', 'questionnaire.php', [
        'form' => [
            'csrf_token'     => $token,
            'budget'         => 'abc',
            'technology'     => 'PLASMA',
            'household_size' => 0,
            'uses'           => [],
            'devices'        => 900,
            'priority'       => 'inconnu',
        ],
    ]);

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Le formulaire n&rsquo;a pas pu être envoyé', $response->body, 'Le bloc d\'erreur est absent.');
});

TestRunner::test('La page de résultats affiche la recommandation calculée côté serveur', function () use ($client, $baseUrl) {
    $fresh = new HttpClient($baseUrl);
    $token = $fresh->csrf('questionnaire.php');

    $fresh->request('POST', 'questionnaire.php', [
        'form' => [
            'csrf_token'     => $token,
            'budget'         => 70,
            'technology'     => '',
            'household_size' => 3,
            'uses'           => ['browsing', 'streaming'],
            'devices'        => 7,
            'priority'       => 'price',
        ],
    ]);

    $response = $fresh->request('GET', 'resultats.php');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Votre recommandation', $response->body, 'Le titre de la page est absent.');
    assert_contains('Mbps', $response->body, 'L\'estimation de débit est absente.');
    assert_contains('Go/mois', $response->body, 'L\'estimation de consommation est absente.');
    assert_no_php_error($response, 'resultats.php');
});

/* ========================================================================= */
/* 6. Formulaire de contact                                                 */
/* ========================================================================= */

TestRunner::group('Formulaire de contact');

TestRunner::test('Un contact invalide renvoie 422 avec les champs en erreur', function () use ($client, $baseUrl) {
    reset_contact_rate_limit();

    $token = $client->csrf('contact.php');
    $response = $client->request('POST', 'contact.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'name'    => 'A',
            'email'   => 'pas-un-email',
            'phone'   => 'abc',
            'subject' => 'Question',
            'message' => 'court',
        ],
    ]);

    assert_same(422, $response->status, 'Code HTTP inattendu.');
    $fields = $response->json()['error']['fields'] ?? [];
    assert_true(isset($fields['name']), 'Le champ nom devrait être signalé.');
    assert_true(isset($fields['email']), 'Le champ e-mail devrait être signalé.');
    assert_true(isset($fields['message']), 'Le champ message devrait être signalé.');
});

TestRunner::test('Un contact valide est enregistré et renvoie une confirmation', function () use ($client, $baseUrl) {
    reset_contact_rate_limit();

    $token = $client->csrf('contact.php');
    $email = 'test.' . bin2hex(random_bytes(4)) . '@example.tn';

    $response = $client->request('POST', 'contact.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'name'        => 'Test Unitaire',
            'email'       => $email,
            'phone'       => '+216 20 123 456',
            'subject'     => 'Question de test',
            'message'     => 'Message de test suffisamment long pour etre accepte par la validation.',
            'website'     => '',
            'rendered_at' => time() - 30,
        ],
    ]);

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    $json = $response->json();
    assert_true(($json['success'] ?? false) === true, 'La réponse doit indiquer success = true.');
    assert_true(isset($json['data']['storage']), 'Le support de stockage doit être indiqué.');
    assert_not_empty($json['data']['message'] ?? '', 'Le message de confirmation est vide.');
});

TestRunner::test('Le contact enregistré est bien présent dans la base de données', function () use ($client, $baseUrl) {
    reset_contact_rate_limit();

    $token = $client->csrf('contact.php');
    $email = 'verif.' . bin2hex(random_bytes(4)) . '@example.tn';

    $response = $client->request('POST', 'contact.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'name'        => 'Verification Base',
            'email'       => $email,
            'subject'     => 'Test base',
            'message'     => 'Verification de l\'ecriture du contact dans la table contacts.',
            'rendered_at' => time() - 30,
        ],
    ]);

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_same('mysql', $response->json()['data']['storage'] ?? '', 'Le contact aurait du etre stocke dans MySQL.');

    $pdo = Database::pdo();
    assert_true($pdo !== null, 'La connexion MySQL est indisponible.');

    $statement = $pdo->prepare('SELECT COUNT(*) FROM contacts WHERE email = :email');
    $statement->execute([':email' => $email]);
    $count = (int) $statement->fetchColumn();

    assert_same(1, $count, 'Le contact devrait etre present une seule fois dans la table contacts.');
});

TestRunner::test('Le piège anti-spam (honeypot) rejette une requête automatisée', function () use ($client, $baseUrl) {
    reset_contact_rate_limit();

    $token = $client->csrf('contact.php');
    $response = $client->request('POST', 'contact.php', [
        'headers' => ['X-CSRF-Token' => $token],
        'json'    => [
            'name'        => 'Robot',
            'email'       => 'robot@example.tn',
            'message'     => 'Message automatique suffisamment long pour passer la validation.',
            'website'     => 'http://spam.example.tn',
            'rendered_at' => time() - 30,
        ],
    ]);

    assert_same(422, $response->status, 'Code HTTP inattendu.');
    assert_same('spam_detected', $response->json()['error']['code'] ?? '', 'Code d\'erreur inattendu.');
});

/* ========================================================================= */
/* 7. Sécurité et robustesse                                                */
/* ========================================================================= */

TestRunner::group('Sécurité et robustesse');

TestRunner::test('Aucune fuite de trace d\'exécution dans les réponses d\'erreur', function () use ($client, $baseUrl) {
    $token = $client->csrf('questionnaire.php');

    $responses = [
        $client->request('GET', 'recommend.php'),
        $client->request('POST', 'recommend.php', ['json' => 'pas-du-json']),
        $client->request('POST', 'recommend.php', ['json' => ['budget' => 'x']]),
        $client->request('GET', 'comparaison.php?offres=%3Cscript%3Ealert(1)%3C%2Fscript%3E'),
        $client->request('GET', 'page-inexistante-404.php'),
    ];

    foreach ($responses as $index => $response) {
        $body = $response->body;
        foreach (['Fatal error', 'Stack trace', 'Parse error', '/lib/', 'vendor/autoload'] as $needle) {
            assert_true(
                stripos($body, $needle) === false,
                'Réponse #' . $index . ' : fuite détectée (« ' . $needle . ' »).'
            );
        }
    }
});

TestRunner::test('Une référence inconnue ne provoque pas d\'erreur', function () use ($client, $baseUrl) {
    $response = $client->request('GET', 'comparaison.php?offres=INCONNUE-999');

    assert_same(200, $response->status, 'Code HTTP inattendu.');
    assert_contains('Aucune offre sélectionnée', $response->body, 'L\'état vide est attendu.');
});

TestRunner::test('Les réponses JSON déclarent un type MIME application/json', function () use ($client, $baseUrl) {
    $response = $client->request('POST', 'recommend.php', ['json' => '{invalide']);

    assert_contains('application/json', (string) $response->header('content-type'), 'Le type MIME est incorrect.');
    assert_same('nosniff', $response->header('x-content-type-options'), 'L\'en-tête nosniff est absent.');
});

/* ========================================================================= */
/* 8. Mode de repli (base injoignable)                                      */
/* ========================================================================= */

TestRunner::group('Mode de repli (base de données injoignable)');

if ($skipServer) {
    echo "  \033[33m•\033[0m Tests ignorés (TT_SKIP_SERVER=1)" . PHP_EOL;
} else {
    $fallbackPort = 8099;
    $docRoot      = dirname(__DIR__);
    $storageDir   = 'storage-test';

    $env = getenv();
    if (!is_array($env)) {
        $env = [];
    }
    $env['DB_PORT']               = '3399'; // port MySQL inexistant
    $env['DB_HOST']               = '127.0.0.1';
    $env['STORAGE_DIR']           = $storageDir;
    $env['FORM_MIN_FILL_SECONDS'] = '0';

    $command = [PHP_BINARY, '-S', '127.0.0.1:' . $fallbackPort, '-t', $docRoot];

    $logFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tt-smart-choice-fallback-server.log';

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['file', $logFile, 'a'],
        2 => ['file', $logFile, 'a'],
    ];

    $process = @proc_open($command, $descriptors, $pipes, $docRoot, $env);

    if (!is_resource($process)) {
        echo "  \033[33m•\033[0m Impossible de démarrer le serveur de repli : tests ignorés." . PHP_EOL;
    } else {
        // Attente du démarrage du serveur.
        $fallbackUrl = 'http://127.0.0.1:' . $fallbackPort;
        $clientFallback = new HttpClient($fallbackUrl);
        $ready = false;

        for ($i = 0; $i < 50; $i++) {
            usleep(200000);
            $probe = @$clientFallback->request('GET', 'index.php', ['timeout' => 15]);
            if ($probe->status === 200) {
                $ready = true;
                break;
            }
        }

        if (!$ready) {
            echo "  \033[33m•\033[0m Le serveur de repli n'a pas démarré : tests ignorés." . PHP_EOL;
        }

        if ($ready) {
            TestRunner::test('Le catalogue reste disponible sans base de données', function () use ($clientFallback) {
                $response = $clientFallback->request('GET', 'offres.php');

                assert_same(200, $response->status, 'Code HTTP inattendu.');
                assert_true(
                    count_matches($response->body, 'data-offer-card') >= 9,
                    'Le catalogue de secours doit contenir les offres de démonstration.'
                );
                assert_contains('Données de démonstration', $response->body, 'Le mode démonstration doit etre signale.');
                assert_no_php_error($response, 'offres.php (mode repli)');
            });

            TestRunner::test('La recommandation fonctionne en mode repli', function () use ($clientFallback) {
                $token = $clientFallback->csrf('questionnaire.php');

                $response = $clientFallback->request('POST', 'recommend.php', [
                    'headers' => ['X-CSRF-Token' => $token],
                    'json'    => [
                        'budget'         => 60,
                        'technology'     => '',
                        'household_size' => 3,
                        'uses'           => ['browsing', 'streaming'],
                        'devices'        => 6,
                        'priority'       => 'price',
                    ],
                ]);

                assert_same(200, $response->status, 'Code HTTP inattendu.');
                assert_not_empty($response->json()['data']['recommendation']['offer']['ref'] ?? '', 'Aucune offre recommandée.');
                assert_same('fallback', $response->json()['data']['meta']['source'] ?? '', 'La source devrait être le repli local.');
            });

            TestRunner::test('Un contact est stocké en JSONL quand MySQL est indisponible', function () use ($clientFallback, $storageDir) {
                reset_contact_rate_limit($storageDir);

                $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . $storageDir . DIRECTORY_SEPARATOR . 'contacts.jsonl';
                $before = is_readable($file) ? count((array) file($file, FILE_IGNORE_NEW_LINES)) : 0;

                $token = $clientFallback->csrf('contact.php');
                $email = 'repli.' . bin2hex(random_bytes(4)) . '@example.tn';

                $response = $clientFallback->request('POST', 'contact.php', [
                    'headers' => ['X-CSRF-Token' => $token],
                    'json'    => [
                        'name'        => 'Mode Repli',
                        'email'       => $email,
                        'subject'     => 'Test repli',
                        'message'     => 'Envoi sans base de donnees pour valider le stockage JSONL de secours.',
                        'rendered_at' => time() - 30,
                    ],
                ]);

                assert_same(200, $response->status, 'Code HTTP inattendu.');
                assert_same('jsonl', $response->json()['data']['storage'] ?? '', 'Le stockage de secours devrait etre JSONL.');

                assert_true(is_readable($file), 'Le fichier contacts.jsonl devrait exister.');
                $lines = (array) file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                assert_same($before + 1, count($lines), 'Une ligne devrait avoir ete ajoutee au fichier JSONL.');

                $last = json_decode((string) end($lines), true);
                assert_same($email, $last['email'] ?? '', 'Le contact ecrit ne correspond pas.');
            });
        }

        // Arret du serveur de repli.
        if (is_resource($process)) {
            proc_terminate($process);
            proc_close($process);
        }

        @unlink($logFile);
    }
}

/* ========================================================================= */

exit(TestRunner::summary());
