<?php
/**
 * Depot des offres : MySQL en priorite, jeu de donnees local en secours.
 *
 * Les deux sources exposent exactement la meme structure d'offre afin que le
 * reste de l'application (catalogue, moteur de recommandation, comparaison)
 * ne soit impacte par le mode d execution.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

final class OfferRepository
{
    /** @var array<int,array<string,mixed>>|null Cache memoire du run courant. */
    private static ?array $cache = null;

    /** @var string 'database' | 'fallback' */
    private static string $source = 'fallback';

    /** @var bool */
    private static bool $isDemo = true;

    /**
     * Retourne toutes les offres actives, normalisees.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $pdo = Database::pdo();

        if ($pdo !== null) {
            try {
                $offers = self::fromDatabase($pdo);
                if ($offers !== []) {
                    self::$cache = $offers;
                    self::$source = 'database';
                    self::$isDemo = self::detectDemo($offers);

                    return self::$cache;
                }
            } catch (PDOException $e) {
                // On bascule silencieusement sur le mode de demonstration.
                self::$cache = null;
            }
        }

        self::$cache = self::fromFallback();
        self::$source = 'fallback';
        self::$isDemo = true;

        return self::$cache;
    }

    /**
     * Recupere une offre par sa reference stable (ex: DEMO-FIBRE-100).
     *
     * @return array<string,mixed>|null
     */
    public static function findByRef(string $ref): ?array
    {
        foreach (self::all() as $offer) {
            if ((string) $offer['ref'] === $ref) {
                return $offer;
            }
        }

        return null;
    }

    /**
     * Recupere plusieurs offres par reference, en conservant l'ordre demande.
     *
     * @param array<int,string> $refs
     *
     * @return array<int,array<string,mixed>>
     */
    public static function findManyByRefs(array $refs): array
    {
        $index = [];
        foreach (self::all() as $offer) {
            $index[(string) $offer['ref']] = $offer;
        }

        $result = [];
        foreach ($refs as $ref) {
            if (isset($index[$ref])) {
                $result[] = $index[$ref];
            }
        }

        return $result;
    }

    /**
     * Source courante des donnees : 'database' ou 'fallback'.
     */
    public static function source(): string
    {
        self::all();

        return self::$source;
    }

    /**
     * Indique si les donnees affichees sont des donnees de demonstration.
     */
    public static function isDemo(): bool
    {
        self::all();

        return self::$isDemo;
    }

    /**
     * Normalise une ligne SQL en offre.
     *
     * @param array<string,mixed> $row
     *
     * @return array<string,mixed>
     */
    private static function normalize(array $row): array
    {
        $benefits = $row['benefits'] ?? [];
        if (is_string($benefits)) {
            $decoded  = json_decode($benefits, true);
            $benefits = is_array($decoded) ? $decoded : array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $benefits) ?: []));
        }
        if (!is_array($benefits)) {
            $benefits = [];
        }

        $quota = $row['quota_gb'];
        $quota = ($quota === null || $quota === '' || (int) $quota <= 0) ? null : (int) $quota;

        return [
            'id'                   => (int) ($row['id'] ?? 0),
            'ref'                  => (string) ($row['ref'] ?? ''),
            'name'                 => (string) ($row['name'] ?? ''),
            'technology'           => strtoupper((string) ($row['technology'] ?? 'ADSL')),
            'speed_mbps'           => (int) ($row['speed_mbps'] ?? 0),
            'upload_mbps'          => (int) ($row['upload_mbps'] ?? 0),
            'price_tnd'            => (float) ($row['price_tnd'] ?? 0),
            'commitment_months'    => (int) ($row['commitment_months'] ?? 0),
            'installation_fee_tnd' => (float) ($row['installation_fee_tnd'] ?? 0),
            'installation_note'    => (string) ($row['installation_note'] ?? ''),
            'description'          => (string) ($row['description'] ?? ''),
            'benefits'             => array_values(array_map('strval', $benefits)),
            'ideal_profile'        => (string) ($row['ideal_profile'] ?? ''),
            'quota_gb'             => $quota,
            'is_demo'              => (bool) ($row['is_demo'] ?? false),
            'active'               => (bool) ($row['active'] ?? true),
        ];
    }

    /**
     * Charge les offres depuis MySQL.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function fromDatabase(PDO $pdo): array
    {
        $sql = 'SELECT id, ref, name, technology, speed_mbps, upload_mbps, price_tnd, commitment_months,
                       installation_fee_tnd, installation_note, description, benefits, ideal_profile,
                       quota_gb, is_demo, active
                FROM offres
                WHERE active = 1
                ORDER BY price_tnd ASC, speed_mbps ASC';

        $statement = $pdo->prepare($sql);
        $statement->execute();

        $offers = [];
        foreach ($statement->fetchAll() as $row) {
            $offers[] = self::normalize($row);
        }

        return $offers;
    }

    /**
     * Charge les offres depuis data/offers.php.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function fromFallback(): array
    {
        $file = dirname(__DIR__) . '/data/offers.php';
        if (!is_readable($file)) {
            return [];
        }

        /** @var array{offers?:array<int,array<string,mixed>>}|null $dataset */
        $dataset = require $file;

        if (!is_array($dataset) || !isset($dataset['offers']) || !is_array($dataset['offers'])) {
            return [];
        }

        $offers = [];
        foreach ($dataset['offers'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $offers[] = self::normalize($row);
        }

        return $offers;
    }

    /**
     * Detecte si l'ensemble des offres provient de donnees de demonstration.
     *
     * @param array<int,array<string,mixed>> $offers
     */
    private static function detectDemo(array $offers): bool
    {
        if ($offers === []) {
            return true;
        }

        foreach ($offers as $offer) {
            if (empty($offer['is_demo'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Vide le cache memoire (tests).
     */
    public static function reset(): void
    {
        self::$cache  = null;
        self::$source = 'fallback';
        self::$isDemo = true;
    }
}
