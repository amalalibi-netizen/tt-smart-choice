<?php
/**
 * Initialisation securisee de la base de donnees.
 *
 *   php database/init.php
 *
 * Le script :
 *   - cree la base si elle n'existe pas (CREATE DATABASE IF NOT EXISTS) ;
 *   - applique database/schema.sql (CREATE TABLE IF NOT EXISTS) ;
 *   - insere le jeu de demonstration (INSERT IGNORE).
 *
 * Il ne supprime JAMAIS de table ni de donnee existante.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script ne peut etre execute qu'en ligne de commande.\n");
}

require_once dirname(__DIR__) . '/bootstrap.php';

$host    = (string) app_config('database.host', '127.0.0.1');
$port    = (int) app_config('database.port', 3306);
$name    = (string) app_config('database.name', 'ttsmartchoice');
$user    = (string) app_config('database.user', '');
$pass    = (string) app_config('database.pass', '');
$charset = (string) app_config('database.charset', 'utf8mb4');

function out(string $message): void
{
    echo $message . PHP_EOL;
}

if ($user === '') {
    out('[ERREUR] Identifiants MySQL absents : renseignez DB_USER / DB_PASS dans le fichier .env.');

    exit(1);
}

if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    out('[ERREUR] Nom de base invalide : ' . $name);

    exit(1);
}

try {
    $rootDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);
    $pdo     = new PDO($rootDsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    out('[OK] Connexion au serveur MySQL : ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION));

    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` DEFAULT CHARACTER SET ' . $charset . ' COLLATE ' . $charset . '_unicode_ci');
    out('[OK] Base de donnees « ' . $name . ' » presente.');

    $pdo->exec('USE `' . $name . '`');

    $schemaFile = dirname(__DIR__) . '/database/schema.sql';
    if (!is_readable($schemaFile)) {
        out('[ERREUR] Fichier schema.sql introuvable.');

        exit(1);
    }

    $pdo->exec((string) file_get_contents($schemaFile));
    out('[OK] Schema applique (tables « offres » et « contacts »).');

    $count = (int) $pdo->query('SELECT COUNT(*) FROM offres')->fetchColumn();
    out('[OK] Offres disponibles en base : ' . $count . '.');

    $demo = (int) $pdo->query('SELECT COUNT(*) FROM offres WHERE is_demo = 1')->fetchColumn();
    out('     dont ' . $demo . ' offre(s) de demonstration (is_demo = 1).');

    $contacts = (int) $pdo->query('SELECT COUNT(*) FROM contacts')->fetchColumn();
    out('[OK] Demandes de contact deja enregistrees : ' . $contacts . '.');

    out('');
    out('Termine. Lancez le site avec : php -S 127.0.0.1:8080');

    exit(0);
} catch (PDOException $e) {
    out('[ERREUR] ' . $e->getMessage());
    out('');
    out('Verifiez que le serveur MySQL est demarre et que les identifiants du fichier .env sont corrects.');

    exit(1);
}
