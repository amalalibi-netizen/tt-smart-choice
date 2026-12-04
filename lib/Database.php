<?php
/**
 * Connexion PDO a MySQL / MariaDB avec detection d'echec et repli.
 *
 * L'application ne doit jamais planter lorsque la base n'est pas disponible :
 * elle bascule dans un "mode demonstration" documente (voir OfferRepository
 * et ContactStore).
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;
    private static bool $attempted = false;
    private static ?string $error = null;
    private static bool $schemaReady = false;

    /**
     * Retourne la connexion PDO ou null si la base est indisponible.
     */
    public static function pdo(): ?PDO
    {
        if (self::$attempted) {
            return self::$pdo;
        }

        self::$attempted = true;

        $host    = (string) app_config('database.host', '127.0.0.1');
        $port    = (int) app_config('database.port', 3306);
        $name    = (string) app_config('database.name', 'ttsmartchoice');
        $user    = (string) app_config('database.user', '');
        $pass    = (string) app_config('database.pass', '');
        $charset = (string) app_config('database.charset', 'utf8mb4');
        $timeout = (int) app_config('database.timeout', 3);

        if ($user === '') {
            self::$error = 'Identifiants MySQL absents (DB_USER non renseigne).';

            return null;
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => $timeout,
            ]);
        } catch (PDOException $e) {
            self::$error = 'Connexion MySQL impossible : ' . $e->getMessage();

            // Second essai : la base existe peut-etre mais pas encore la table.
            if (self::isUnknownDatabase($e) && self::tryAutoInit($host, $port, $name, $user, $pass, $charset, $timeout)) {
                try {
                    self::$pdo = new PDO($dsn, $user, $pass, [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                        PDO::ATTR_TIMEOUT            => $timeout,
                    ]);
                    self::$error = null;
                } catch (PDOException $inner) {
                    self::$error = 'Connexion MySQL impossible : ' . $inner->getMessage();
                    self::$pdo   = null;
                }
            }
        }

        if (self::$pdo !== null && app_config('database.auto_init', false)) {
            self::ensureSchema();
        }

        return self::$pdo;
    }

    /**
     * Indique si l'erreur correspond a une base inexistante (erreur MySQL 1049).
     *
     * Dans ce seul cas, une creation automatique de la base a du sens. Si le
     * serveur est injoignable ou refuse les identifiants, inutile de
     * multiplier les tentatives (et les delais) avant le mode demonstration.
     */
    private static function isUnknownDatabase(PDOException $exception): bool
    {
        $message = $exception->getMessage();

        if ($exception->getCode() === '1049') {
            return true;
        }

        return stripos($message, 'Unknown database') !== false
            || stripos($message, 'base de donnees inconnue') !== false
            || stripos($message, '1049') !== false;
    }

    /**
     * Tente de creer la base si l'utilisateur autorise l'auto-initialisation.
     */
    private static function tryAutoInit(
        string $host,
        int $port,
        string $name,
        string $user,
        string $pass,
        string $charset,
        int $timeout
    ): bool {
        if (!app_config('database.auto_init', false)) {
            return false;
        }

        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            return false;
        }

        try {
            $rootDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);
            $pdo     = new PDO($rootDsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => $timeout,
            ]);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` DEFAULT CHARACTER SET ' . $charset);
            unset($pdo);

            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Verifie/cree les tables manquantes sans jamais supprimer de donnees.
     */
    public static function ensureSchema(): bool
    {
        if (self::$schemaReady || self::$pdo === null) {
            return self::$schemaReady;
        }

        try {
            $statement = self::$pdo->query("SHOW TABLES LIKE 'offres'");
            $hasOffers = $statement !== false && $statement->fetch() !== false;

            $statement = self::$pdo->query("SHOW TABLES LIKE 'contacts'");
            $hasContacts = $statement !== false && $statement->fetch() !== false;

            if ($hasOffers && $hasContacts) {
                self::$schemaReady = true;

                return true;
            }

            $schemaFile = dirname(__DIR__) . '/database/schema.sql';
            if (!is_readable($schemaFile)) {
                return false;
            }

            $sql = (string) file_get_contents($schemaFile);
            self::$pdo->exec($sql);

            self::$schemaReady = true;
        } catch (PDOException $e) {
            self::$error = 'Initialisation du schema impossible : ' . $e->getMessage();

            return false;
        }

        return self::$schemaReady;
    }

    /**
     * Indique si la base de donnees est utilisable.
     */
    public static function isAvailable(): bool
    {
        return self::pdo() !== null;
    }

    /**
     * Dernier message d'erreur de connexion (pour l'affichage admin/debug).
     */
    public static function lastError(): ?string
    {
        return self::$error;
    }

    /**
     * Force un nouvel essai de connexion (utile pour les tests).
     */
    public static function reset(): void
    {
        self::$pdo        = null;
        self::$attempted  = false;
        self::$error      = null;
        self::$schemaReady = false;
    }
}
