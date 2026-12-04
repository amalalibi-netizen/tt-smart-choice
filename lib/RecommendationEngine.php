<?php
/**
 * Moteur de recommandation rule-based.
 *
 * Ce moteur n'est PAS un modele d'intelligence artificielle entraine : c'est
 * un systeme deterministe a base de regles explicites, entierement documente
 * et parametrable via config/recommendation.php.
 *
 * Etapes du calcul :
 *   1. Estimation de la bande passante requise (foyer, appareils, usages).
 *   2. Estimation de la consommation volumetrique mensuelle.
 *   3. Filtrage des offres eligibles (budget, debit, technologie preferee).
 *   4. Notation multi-criteres ponderee selon la priorite de l'utilisateur.
 *   5. Classement, recommandation principale + jusqu'a 2 alternatives.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

final class RecommendationEngine
{
    /** @var array<string,mixed> */
    private array $rules;

    /** @var array<int,array<string,mixed>> */
    private array $offers;

    /**
     * @param array<string,mixed>|null $rules
     */
    public function __construct(?array $rules = null, ?array $offers = null)
    {
        $this->rules  = $rules ?? (require dirname(__DIR__) . '/config/recommendation.php');
        $this->offers = $offers ?? OfferRepository::all();
    }

    /* --------------------------------------------------------------------- */
    /* Validation des reponses                                                */
    /* --------------------------------------------------------------------- */

    /**
     * Valide et normalise les reponses du questionnaire.
     *
     * @param array<string,mixed> $input
     *
     * @return array{errors:array<string,string>,answers:array<string,mixed>}
     */
    public function validate(array $input): array
    {
        $errors = [];

        // 1. Budget mensuel
        $budget = $input['budget'] ?? null;
        if ($budget === null || $budget === '' || !is_numeric($budget)) {
            $errors['budget'] = 'Indiquez votre budget mensuel en TND.';
        } else {
            $budget = (float) $budget;
            if ($budget <= 0) {
                $errors['budget'] = 'Le budget doit être supérieur à 0 TND.';
            } elseif ($budget > 1000) {
                $errors['budget'] = 'Le budget maximal accepté est de 1 000 TND.';
            }
        }

        // 2. Technologie preferee (laisser vide = aucune preference)
        $technology = strtoupper(trim((string) ($input['technology'] ?? '')));
        $allowedTech = ['', 'ADSL', 'VDSL', 'FIBRE'];
        if (!in_array($technology, $allowedTech, true)) {
            $errors['technology'] = 'Technologie non reconnue.';
            $technology          = '';
        }

        // 3. Taille du foyer
        $household = $input['household_size'] ?? null;
        if ($household === null || $household === '' || !is_numeric($household)) {
            $errors['household_size'] = 'Indiquez le nombre de personnes dans le foyer.';
        } else {
            $household = (int) $household;
            if ($household < 1 || $household > 20) {
                $errors['household_size'] = 'Le foyer doit compter entre 1 et 20 personnes.';
            }
        }

        // 4. Usages principaux (au moins un)
        $uses = $input['uses'] ?? [];
        if (is_string($uses)) {
            $uses = array_filter(array_map('trim', explode(',', $uses)));
        }
        if (!is_array($uses)) {
            $uses = [];
        }
        $uses      = array_values(array_unique(array_map('strval', $uses)));
        $validUses = array_keys($this->rules['usages']);
        $uses      = array_values(array_filter($uses, static fn ($u) => in_array($u, $validUses, true)));
        if ($uses === []) {
            $errors['uses'] = 'Sélectionnez au moins un usage principal.';
        }

        // 5. Appareils connectes
        $devices = $input['devices'] ?? null;
        if ($devices === null || $devices === '' || !is_numeric($devices)) {
            $errors['devices'] = 'Indiquez le nombre d\'appareils connectés simultanément.';
        } else {
            $devices = (int) $devices;
            if ($devices < 1 || $devices > 100) {
                $errors['devices'] = 'Le nombre d\'appareils doit être compris entre 1 et 100.';
            }
        }

        // 6. Priorite
        $priority = strtolower(trim((string) ($input['priority'] ?? '')));
        if (!isset($this->rules['priorities'][$priority])) {
            $errors['priority'] = 'Sélectionnez votre priorité principale.';
            $priority           = 'price';
        }

        $answers = [
            'budget'         => isset($budget) && is_float($budget) ? $budget : (float) ($budget ?? 0),
            'technology'     => $technology,
            'household_size' => (int) ($household ?? 0),
            'uses'           => $uses,
            'devices'        => (int) ($devices ?? 0),
            'priority'       => $priority,
        ];

        return ['errors' => $errors, 'answers' => $answers];
    }

    /* --------------------------------------------------------------------- */
    /* Recommandation                                                          */
    /* --------------------------------------------------------------------- */

    /**
     * Calcule la recommandation complete.
     *
     * @param array<string,mixed> $answers Reponses normalisees.
     *
     * @return array<string,mixed>
     */
    public function recommend(array $answers): array
    {
        $analysis    = $this->analyse($answers);
        $requirement = $analysis['required_bandwidth_mbps'];
        $budget      = (float) $answers['budget'];
        $preference  = (string) $answers['technology'];

        $warnings = [];
        $selected = $this->selectCandidates($answers, $requirement, $budget, $preference, $warnings);

        if ($selected === []) {
            // Cas degrade : aucune offre active dans le catalogue.
            return [
                'recommendation' => null,
                'alternatives'   => [],
                'analysis'       => $analysis,
                'warnings'       => array_merge($warnings, ['Aucune offre n\'est disponible dans le catalogue pour le moment.']),
                'meta'           => $this->meta(),
            ];
        }

        // Notation de chaque candidat.
        $scored = [];
        foreach ($selected as $offer) {
            $components = $this->scoreComponents($offer, $answers, $analysis);
            $score      = $this->weightedScore($components, (string) $answers['priority']);
            $scored[]   = [
                'offer'      => $offer,
                'score'      => round($score * 100, 1),
                'components' => $components,
            ];
        }

        usort($scored, static function (array $a, array $b): int {
            if ($a['score'] === $b['score']) {
                if ((int) $a['offer']['speed_mbps'] === (int) $b['offer']['speed_mbps']) {
                    return (float) $a['offer']['price_tnd'] <=> (float) $b['offer']['price_tnd'];
                }

                return (int) $b['offer']['speed_mbps'] <=> (int) $a['offer']['speed_mbps'];
            }

            return $b['score'] <=> $a['score'];
        });

        $maxAlternatives = (int) $this->rules['scoring']['max_alternatives'];

        $main = $scored[0];
        $main['rank']  = 1;
        $main['reasons'] = $this->buildReasons($main['offer'], $answers, $analysis, $main['components']);

        // Alerte explicite si l'offre retenue reste sous le debit estime.
        if ((int) $main['offer']['speed_mbps'] < (int) $analysis['required_bandwidth_mbps']) {
            $warnings[] = sprintf(
                'Attention : le débit recommandé (%d Mbps) est inférieur aux %d Mbps estimés pour votre usage. Une offre plus rapide est possible, mais elle dépasse votre budget actuel.',
                (int) $main['offer']['speed_mbps'],
                (int) $analysis['required_bandwidth_mbps']
            );
        }

        $alternatives = [];
        foreach (array_slice($scored, 1, $maxAlternatives) as $i => $candidate) {
            $candidate['rank']    = $i + 2;
            $candidate['reasons'] = $this->buildReasons($candidate['offer'], $answers, $analysis, $candidate['components']);
            $alternatives[]       = $candidate;
        }

        return [
            'recommendation' => $main,
            'alternatives'   => $alternatives,
            'analysis'       => $analysis,
            'warnings'       => $warnings,
            'meta'           => $this->meta(),
        ];
    }

    /* --------------------------------------------------------------------- */
    /* Analyse de l'Usage                                                     */
    /* --------------------------------------------------------------------- */

    /**
     * Estime la bande passante requise et la consommation mensuelle.
     *
     * @param array<string,mixed> $answers
     *
     * @return array<string,mixed>
     */
    public function analyse(array $answers): array
    {
        $bandwidthRules = $this->rules['bandwidth'];
        $consumption    = $this->rules['consumption'];

        $rawMbps = (float) $bandwidthRules['base_mbps'];
        $rawGb   = (float) $consumption['gb_per_person'] * (int) $answers['household_size']
            + (float) $consumption['gb_per_device'] * (int) $answers['devices'];

        $breakdown = ['base' => (float) $bandwidthRules['base_mbps']];

        foreach ((array) $answers['uses'] as $use) {
            $usage = $this->rules['usages'][$use] ?? null;
            if ($usage === null) {
                continue;
            }
            $rawMbps += (float) $usage['mbps'];
            $rawGb   += (float) $usage['gb'];
            $breakdown[$use] = (float) $usage['mbps'];
        }

        $deviceFactor = min(
            (float) $bandwidthRules['device_max_factor'],
            1 + (float) $bandwidthRules['device_step'] * max(0, ((int) $answers['devices']) - 1)
        );
        $householdFactor = min(
            (float) $bandwidthRules['household_max'],
            1 + (float) $bandwidthRules['household_step'] * max(0, ((int) $answers['household_size']) - 1)
        );

        $required = $rawMbps * $deviceFactor * $householdFactor * (float) $bandwidthRules['headroom'];
        $required = min($required, (float) $bandwidthRules['absolute_max']);

        $step = max(1, (int) $consumption['round_to']);
        $totalGb = (float) (ceil($rawGb / $step) * $step);

        $useLabels = [];
        foreach ((array) $answers['uses'] as $use) {
            if (isset($this->rules['usages'][$use])) {
                $useLabels[] = [
                    'key'   => $use,
                    'label' => (string) $this->rules['usages'][$use]['label'],
                ];
            }
        }

        $technology = (string) $answers['technology'];

        return [
            'required_bandwidth_mbps'          => (int) round($required),
            'required_bandwidth_exact'         => round($required, 1),
            'bandwidth_breakdown'               => $breakdown,
            'bandwidth_basis'                   => sprintf(
                '%.0f Mbps de base, +%s => %.0f Mbps bruts, x%.2f (%d appareils) x%.2f (%d personnes) x%.2f (marge de sécurité) = %d Mbps conseillés.',
                (float) $bandwidthRules['base_mbps'],
                $this->describeBreakdown($answers),
                $rawMbps,
                $deviceFactor,
                (int) $answers['devices'],
                $householdFactor,
                (int) $answers['household_size'],
                (float) $bandwidthRules['headroom'],
                (int) round($required)
            ),
            'estimated_monthly_consumption_gb'  => (int) round($totalGb),
            'consumption_label'                  => '≈ ' . (int) round($totalGb) . ' Go/mois',
            'uses'                               => $useLabels,
            'technology_preference'             => $technology,
            'technology_preference_label'       => $technology === ''
                ? 'Aucune préférence'
                : (string) ($this->rules['technologies'][$technology]['label'] ?? $technology),
            'priority'                           => (string) $answers['priority'],
            'priority_label'                     => (string) ($this->rules['priorities'][$answers['priority']]['label'] ?? ''),
            'budget'                             => (float) $answers['budget'],
            'household_size'                     => (int) $answers['household_size'],
            'devices'                            => (int) $answers['devices'],
            'assumptions'                        => $this->assumptions(),
        ];
    }

    /**
     * @param array<string,mixed> $answers
     */
    private function describeBreakdown(array $answers): string
    {
        $parts = [];
        foreach ((array) $answers['uses'] as $use) {
            if (isset($this->rules['usages'][$use])) {
                $parts[] = sprintf(
                    '%s (%.0f Mbps)',
                    (string) $this->rules['usages'][$use]['label'],
                    (float) $this->rules['usages'][$use]['mbps']
                );
            }
        }

        return $parts === [] ? 'aucun usage spécifique' : implode(', ', $parts);
    }

    /**
     * @return array<int,string>
     */
    private function assumptions(): array
    {
        $b = $this->rules['bandwidth'];
        $c = $this->rules['consumption'];

        return [
            sprintf(
                'Bande passante : %s Mbps de base, marge de sécurité de %s, +%s %% par appareil au-delà du premier (plafond %s x) et +%s %% par personne au-delà de la première (plafond %s x).',
                (string) $b['base_mbps'],
                (string) $b['headroom'],
                (string) round(((float) $b['device_step']) * 100),
                (string) $b['device_max_factor'],
                (string) round(((float) $b['household_step']) * 100),
                (string) $b['household_max']
            ),
            sprintf(
                'Consommation : %s Go/mois par personne + %s Go/mois par appareil + les volumes associés à chaque usage déclaré.',
                (string) $c['gb_per_person'],
                (string) $c['gb_per_device']
            ),
            'Les volumes sont des estimations moyennes : un usage réel plus intense peut augmenter la consommation.',
            'Le débit maximal advertised n\'est pas un débit garanti en permanence : la qualité dépend de la ligne, de l\'équipement et de l\'occupation du réseau.',
        ];
    }

    /* --------------------------------------------------------------------- */
    /* Selection des candidats                                                 */
    /* --------------------------------------------------------------------- */

    /**
     * Filtre les offres eligibles avec relaxation progressive des criteres.
     *
     * @param array<string,mixed> $answers
     * @param array<int,string>    $warnings
     *
     * @return array<int,array<string,mixed>>
     */
    private function selectCandidates(
        array $answers,
        int $requirement,
        float $budget,
        string $preference,
        array &$warnings
    ): array {
        $scoring = $this->rules['scoring'];

        if ($this->offers === []) {
            return [];
        }

        $priority = (string) ($answers['priority'] ?? 'price');
        $floor    = (float) ($this->rules['speed_floor_by_priority'][$priority] ?? 1.0);
        $targets  = [];
        foreach ([1.0, 0.75, 0.5, 0.3] as $tier) {
            $targets[] = max(1, (int) round($requirement * $floor * $tier));
        }

        foreach ($targets as $target) {
            foreach ([true, false] as $strictTech) {
                $candidates = array_values(array_filter($this->offers, function (array $offer) use ($target, $budget, $preference, $strictTech): bool {
                    if ((float) $offer['price_tnd'] > $budget) {
                        return false;
                    }
                    if ((int) $offer['speed_mbps'] < $target) {
                        return false;
                    }
                    if ($strictTech && $preference !== '' && (string) $offer['technology'] !== $preference) {
                        return false;
                    }

                    return true;
                }));

                if ($candidates !== []) {
                    if ($target < (int) round($requirement * $floor)) {
                        $warnings[] = sprintf(
                            'Aucune offre ne couvrait les %d Mbps estimés avec votre budget : la recommandation retient les offres atteignant au moins %d Mbps.',
                            $requirement,
                            $target
                        );
                    }
                    if (!($strictTech && $preference !== '')) {
                        $techMatches = array_filter($candidates, static fn ($o) => (string) $o['technology'] === $preference);
                        if ($preference !== '' && $techMatches === []) {
                            $warnings[] = sprintf(
                                'Aucune offre en %s n\'est disponible avec ce budget : les offres alternatives ont été retenues.',
                                (string) ($this->rules['technologies'][$preference]['label'] ?? $preference)
                            );
                        }
                    }

                    return $candidates;
                }
            }
        }

        // Repli : on respecte le budget et la technologie, sans contrainte de debit.
        $fallback = array_values(array_filter($this->offers, function (array $offer) use ($budget, $preference): bool {
            if ((float) $offer['price_tnd'] > $budget) {
                return false;
            }
            if ($preference !== '' && (string) $offer['technology'] !== $preference) {
                return false;
            }

            return true;
        }));

        if ($fallback !== []) {
            $warnings[] = sprintf(
                'Aucune offre ne respecte à la fois votre budget de %s TND et le débit estimé de %d Mbps : l\'offre la plus proche de vos critères a été retenue.',
                number_format($budget, 0, ',', ' '),
                $requirement
            );

            return $fallback;
        }

        // Dernier repli : le prix minimal de la preference technologique.
        $byPreference = array_values(array_filter($this->offers, static function (array $offer) use ($preference): bool {
            return $preference === '' || (string) $offer['technology'] === $preference;
        }));

        if ($byPreference !== []) {
            $warnings[] = 'Aucune offre ne respecte votre budget : l\'offre la moins chère de votre technologie a été retenue pour information.';

            return $byPreference;
        }

        $warnings[] = 'Aucune offre ne correspond à vos critères : voici l\'offre la moins chère du catalogue.';

        return $this->offers;
    }

    /* --------------------------------------------------------------------- */
    /* Notation                                                                */
    /* --------------------------------------------------------------------- */

    /**
     * Calcule les composantes de score (toutes comprises entre 0 et 1).
     *
     * @param array<string,mixed> $offer
     * @param array<string,mixed> $answers
     * @param array<string,mixed> $analysis
     *
     * @return array<string,float>
     */
    private function scoreComponents(array $offer, array $answers, array $analysis): array
    {
        $scoring = $this->rules['scoring'];
        $budget  = (float) $answers['budget'];
        $price   = (float) $offer['price_tnd'];
        $speed   = (int) $offer['speed_mbps'];
        $required = max(1, (int) $analysis['required_bandwidth_mbps']);

        // 1. Abordabilite : quel part du budget l'offre consomme-t-elle ?
        $ratio            = $budget > 0 ? $price / $budget : 1.0;
        $affordability    = $this->clamp01(($budget - $price) / max($budget, 1) * 1.4 + 0.15);

        // 2. Rapport debit / prix (normalise sur le meilleur candidat du lot).
        $speedPerDinar    = $speed / max($price, 1);
        $bestPerDinar     = $this->bestSpeedPerDinar();
        $value            = $bestPerDinar > 0 ? $this->clamp01($speedPerDinar / $bestPerDinar) : 0.0;

        // 3. Adequation du debit (penalite si sur-dimensionnement inutile).
        $fit              = $speed / $required;
        $speedFit         = $this->clamp01($fit);
        $threshold        = (float) $scoring['overprovision_threshold'];
        if ($fit > $threshold) {
            $speedFit *= pow($threshold / $fit, (float) $scoring['overprovision_penalty']);
        }

        // 4. Preference technologique.
        $preference       = (string) $answers['technology'];
        $techMatch        = $preference === ''
            ? 1.0
            : ((string) $offer['technology'] === $preference
                ? (float) $scoring['tech_match_score']
                : (float) $scoring['tech_mismatch_score']);

        // 5. Stabilite (indicative, basee sur la technologie).
        $stability        = (float) ($scoring['stability_score'][(string) $offer['technology']] ?? 0.5);

        // 6. Adequation du quota par rapport a la consommation estimee.
        $consumption      = max(1, (int) $analysis['estimated_monthly_consumption_gb']);
        $quota            = $offer['quota_gb'];
        if ($quota === null) {
            $unlimitedFit     = 1.0;
        } elseif ((int) $quota >= $consumption) {
            $unlimitedFit     = 0.85;
        } else {
            $unlimitedFit     = max(0.15, 0.6 * ((int) $quota / $consumption));
        }

        return [
            'affordability' => round($affordability, 4),
            'value'         => round($value, 4),
            'speed_fit'     => round($speedFit, 4),
            'tech_match'    => round($techMatch, 4),
            'stability'     => round($stability, 4),
            'unlimited_fit' => round($unlimitedFit, 4),
        ];
    }

    /**
     * Meilleur rapport debit/prix disponible dans le catalogue courant.
     */
    private function bestSpeedPerDinar(): float
    {
        $best = 0.0;
        foreach ($this->offers as $offer) {
            $price = (float) $offer['price_tnd'];
            if ($price <= 0) {
                continue;
            }
            $best = max($best, (int) $offer['speed_mbps'] / $price);
        }

        return $best;
    }

    /**
     * Combine les composantes selon la priorite de l'utilisateur.
     *
     * @param array<string,float> $components
     *
     * @return float Score entre 0 et 1.
     */
    private function weightedScore(array $components, string $priority): float
    {
        $weights = $this->rules['priority_weights'][$priority] ?? $this->rules['priority_weights']['price'];

        $score = 0.0;
        foreach ($weights as $key => $weight) {
            $score += (float) $weight * (float) ($components[$key] ?? 0.0);
        }

        return $this->clamp01($score);
    }

    /* --------------------------------------------------------------------- */
    /* Explications                                                            */
    /* --------------------------------------------------------------------- */

    /**
     * Construit les raisons expliquant le choix d'une offre.
     *
     * @param array<string,mixed> $offer
     * @param array<string,mixed> $answers
     * @param array<string,mixed> $analysis
     * @param array<string,float> $components
     *
     * @return array<int,string>
     */
    private function buildReasons(array $offer, array $answers, array $analysis, array $components): array
    {
        $reasons = [];

        $budget = (float) $answers['budget'];
        $price  = (float) $offer['price_tnd'];
        $speed  = (int) $offer['speed_mbps'];
        $required = (int) $analysis['required_bandwidth_mbps'];

        if ($price <= $budget) {
            $reasons[] = sprintf(
                'Prix de %s TND/mois, dans votre budget de %s TND.',
                number_format($price, 2, ',', ' '),
                number_format($budget, 2, ',', ' ')
            );
        } else {
            $reasons[] = sprintf(
                'Prix de %s TND/mois, au-dessus de votre budget de %s TND : aucune offre ne respecte le budget.',
                number_format($price, 2, ',', ' '),
                number_format($budget, 2, ',', ' ')
            );
        }

        if ($speed >= $required) {
            $reasons[] = sprintf(
                'Débit de %d Mbps supérieur aux %d Mbps estimés pour %d personne(s) et %d appareil(s).',
                $speed,
                $required,
                (int) $answers['household_size'],
                (int) $answers['devices']
            );
        } else {
            $reasons[] = sprintf(
                'Débit de %d Mbps inférieur aux %d Mbps estimés : c\'est l\'offre la plus proche de vos critères au regard de votre budget.',
                $speed,
                $required
            );
        }

        $preference = (string) $answers['technology'];
        $techLabel  = (string) ($this->rules['technologies'][(string) $offer['technology']]['label'] ?? $offer['technology']);
        if ($preference === '') {
            $reasons[] = sprintf(
                'Technologie %s retenue pour le meilleur compromis débit / prix / stabilité.',
                $techLabel
            );
        } elseif ((string) $offer['technology'] === $preference) {
            $reasons[] = sprintf('Technologie %s, conforme à votre préférence.', $techLabel);
        } else {
            $reasons[] = sprintf(
                'Technologie %s : aucune offre %s ne correspondait à votre budget.',
                $techLabel,
                (string) ($this->rules['technologies'][$preference]['label'] ?? $preference)
            );
        }

        $consumption = (int) $analysis['estimated_monthly_consumption_gb'];
        if ($offer['quota_gb'] === null) {
            $reasons[] = sprintf('Sans quota : votre consommation estimée (%d Go/mois) est sans limite.', $consumption);
        } elseif ((int) $offer['quota_gb'] >= $consumption) {
            $reasons[] = sprintf(
                'Quota de %d Go largement supérieur à votre consommation estimée (%d Go/mois).',
                (int) $offer['quota_gb'],
                $consumption
            );
        } else {
            $reasons[] = sprintf(
                'Quota de %d Go, inférieur à votre consommation estimée (%d Go/mois) : surveillez votre usage.',
                (int) $offer['quota_gb'],
                $consumption
            );
        }

        $priority = (string) $answers['priority'];
        $priorityLabel = (string) ($this->rules['priorities'][$priority]['label'] ?? '');
        switch ($priority) {
            case 'price':
                $reasons[] = sprintf(
                    'Votre priorité « %s » : meilleur rapport prix / satisfaction pour un budget de %s TND.',
                    $priorityLabel,
                    number_format($budget, 2, ',', ' ')
                );
                break;
            case 'speed':
                $reasons[] = sprintf(
                    'Votre priorité « %s » : %d Mbps pour couvrir %s Mbps estimés.',
                    $priorityLabel,
                    $speed,
                    number_format($required, 0, ',', ' ')
                );
                break;
            case 'stability':
                $reasons[] = sprintf(
                    'Votre priorité « %s » : la technologie %s offre la meilleure régularité.',
                    $priorityLabel,
                    $techLabel
                );
                break;
            case 'unlimited':
                $reasons[] = sprintf(
                    'Votre priorité « %s » : %s.',
                    $priorityLabel,
                    $offer['quota_gb'] === null ? 'offre sans quota mensuel' : sprintf('quota de %d Go', (int) $offer['quota_gb'])
                );
                break;
        }

        if ((float) $components['value'] >= 0.98) {
            $reasons[] = 'Meilleur rapport débit par dinar du catalogue.';
        }

        return $reasons;
    }

    /* --------------------------------------------------------------------- */
    /* Utilitaires                                                             */
    /* --------------------------------------------------------------------- */

    /**
     * @return array<string,mixed>
     */
    private function meta(): array
    {
        return [
            'engine'         => 'rule-based-v1',
            'source'         => OfferRepository::source(),
            'is_demo'        => OfferRepository::isDemo(),
            'offers_count'   => count($this->offers),
            'generated_at'   => date('c'),
        ];
    }

    private function clamp01(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }
}
