<?php
/**
 * Regles de scoring du moteur de recommandation.
 *
 * Ce moteur est un systeme a base de REGLES (rule-based), ce n'est pas un
 * modele d'intelligence artificielle entraine. Toutes les ponderations et tous
 * les seuils utilises par RecommendationEngine sont centralises ici afin
 * d'etre auditables et ajustables sans toucher au code metier.
 *
 * ---------------------------------------------------------------------------
 * MODELISATION DE LA BANDE DE PASSANTE (hypotheses documentees)
 * ---------------------------------------------------------------------------
 *  - Chaque usage declare par l'utilisateur consomme une part de bande
 *    passante *simultanee* (en Mbps) et une consommation *volumetrique*
 *    mensuelle (en Go).
 *  - Un plancher de 10 Mbps est toujours retenu : navigation web, mises a jour
 *    du systeme, streaming video basse definition.
 *  - Un coefficient de simultanite est applique selon le nombre d'appareils
 *    connectes : 1 + 6 % par appareil supplementaire (plafonne a +120 %).
 *  - Un coefficient de foyer est applique selon le nombre de personnes :
 *    1 + 8 % par personne supplementaire (plafonne a +64 %).
 *  - Une marge de securite de 25 % est ajoutee pour absorber les pics.
 *
 * ---------------------------------------------------------------------------
 * MODELISATION DE LA CONSOMMATION MENSUELLE (hypotheses documentees)
 * ---------------------------------------------------------------------------
 *  - 20 Go / mois / personne (usage general non declare).
 *  - 3 Go / mois / appareil connecte.
 *  - Plus la consommation specifique de chaque usage declare.
 *  - Arrondi au multiple de 5 Go superieur.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

return [
    /* --------------------------------------------------------------------- */
    /* Consommations par type d'usage                                        */
    /* --------------------------------------------------------------------- */
    'usages' => [
        'browsing' => [
            'label'   => 'Navigation web',
            'icon'    => 'globe',
            'mbps'    => 4.0,
            'gb'      => 25.0,
            'hint'    => 'Pages web, e-mail, réseaux sociaux',
        ],
        'streaming' => [
            'label'   => 'Streaming vidéo',
            'icon'    => 'play',
            'mbps'    => 12.0,
            'gb'      => 70.0,
            'hint'    => 'TV, films et séries en haute définition',
        ],
        'gaming' => [
            'label'   => 'Jeux en ligne',
            'icon'    => 'gamepad',
            'mbps'    => 8.0,
            'gb'      => 15.0,
            'hint'    => 'Jeux multijoueurs et compétitifs',
        ],
        'video_calls' => [
            'label'   => 'Appels vidéo',
            'icon'    => 'video',
            'mbps'    => 6.0,
            'gb'      => 10.0,
            'hint'    => 'Visio-conférence et streaming optimisé',
        ],
        'remote_work' => [
            'label'   => 'Télétravail',
            'icon'    => 'briefcase',
            'mbps'    => 10.0,
            'gb'      => 55.0,
            'hint'    => 'Visioconférence, cloud, VPN',
        ],
        'downloads' => [
            'label'   => 'Téléchargements',
            'icon'    => 'download',
            'mbps'    => 8.0,
            'gb'      => 45.0,
            'hint'    => 'Mises à jour, fichiers volumineux',
        ],
    ],

    /* --------------------------------------------------------------------- */
    /* Estimation de la bande passante requise                               */
    /* --------------------------------------------------------------------- */
    'bandwidth' => [
        'base_mbps'          => 8.0,    // plancher systeme
        'device_step'       => 0.06,   // +6 % par appareil au-dela du 1er
        'device_max_factor' => 2.20,   // multiplicateur maximal des appareils
        'household_step'    => 0.08,   // +8 % par personne au-dela de la 1re
        'household_max'     => 1.64,   // multiplicateur maximal du foyer
        'headroom'          => 1.20,   // marge de securite
        'absolute_max'      => 1000.0, // plafond de securite
    ],

    /* --------------------------------------------------------------------- */
    /* Estimation de la consommation mensuelle                                */
    /* --------------------------------------------------------------------- */
    'consumption' => [
        'gb_per_person'   => 20.0,
        'gb_per_device'   => 3.0,
        'round_to'        => 5,
    ],

    /* --------------------------------------------------------------------- */
    /* Ponderations par priorite utilisateur                                  */
    /* (la somme de chaque ligne vaut 1.0)                                    */
    /* --------------------------------------------------------------------- */
    'priority_weights' => [
        // Priorite prix : l'abordabilite et le rapport qualite/prix dominent.
        'price' => [
            'affordability' => 0.40,
            'value'         => 0.18,
            'speed_fit'     => 0.16,
            'tech_match'    => 0.12,
            'stability'     => 0.09,
            'unlimited_fit' => 0.05,
        ],
        // Priorite debit : la bande passante requise est le critere n1.
        'speed' => [
            'affordability' => 0.18,
            'value'         => 0.18,
            'speed_fit'     => 0.34,
            'tech_match'    => 0.12,
            'stability'     => 0.14,
            'unlimited_fit' => 0.04,
        ],
        // Priorite stabilite : la technologie prime.
        'stability' => [
            'affordability' => 0.20,
            'value'         => 0.10,
            'speed_fit'     => 0.18,
            'tech_match'    => 0.10,
            'stability'     => 0.38,
            'unlimited_fit' => 0.04,
        ],
        // Priorite illimite : l'absence de quota prime.
        'unlimited' => [
            'affordability' => 0.20,
            'value'         => 0.10,
            'speed_fit'     => 0.18,
            'tech_match'    => 0.10,
            'stability'     => 0.06,
            'unlimited_fit' => 0.36,
        ],
    ],

    /* --------------------------------------------------------------------- */
    /* Plancher de debit minimal acceptable, en fonction de la priorite       */
    /* (une priorite "prix" accepte un debit inferieur a l'estimation)       */
    /* --------------------------------------------------------------------- */
    'speed_floor_by_priority' => [
        'price'     => 0.50,
        'speed'     => 1.00,
        'stability' => 1.00,
        'unlimited' => 0.85,
    ],

    /* --------------------------------------------------------------------- */
    /* Constantes de scoring                                                 */
    /* --------------------------------------------------------------------- */
    'scoring' => [
        // Un appareil "offre" est considere comme utilisable si son debit
        // couvre la bande passante requise (facteur de tolerance).
        'speed_tolerance'          => 1.0,
        // Si aucune offre ne respecte le budget, on retient la moins chère
        // et on signale le depassement.
        'budget_tolerance'         => 1.0,
        // Relaxation appliquee au debit quand aucune offre ne convient.
        'speed_relaxed_factor'     => 0.60,
        // Au-dela de ce facteur (debit requis x), le sur-dimensionnement est
        // penalise : inutile de payer 10x plus vite que necessaire.
        'overprovision_threshold'  => 2.0,
        'overprovision_penalty'    => 0.35,
        // Score de stabilite indicatif par technologie (heuristique).
        'stability_score' => [
            'FIBRE' => 1.00,
            'VDSL'  => 0.72,
            'ADSL'  => 0.45,
        ],
        // Correspondance technologique en cas de preference exprimee.
        'tech_match_score'         => 1.00,
        'tech_mismatch_score'      => 0.45,
        // Bonus "meilleur rapport debit / prix" attribue au candidat le plus
        // efficace de la liste (evite de recommander une offre chère pour son
        // seul debit).
        'value_normalisation'      => 1.0,
        // Nombre maximum d'alternatives renvoyees avec la recommandation.
        'max_alternatives'         => 2,
    ],

    /* --------------------------------------------------------------------- */
    /* Libelles et libelles de technologies                                  */
    /* --------------------------------------------------------------------- */
    'technologies' => [
        'ADSL'  => [
            'label'       => 'ADSL',
            'full'        => 'ADSL (cuivre)',
            'description' => 'Internet par ligne téléphonique, jusqu\'à quelques dizaines de Mbit/s.',
        ],
        'VDSL'  => [
            'label'       => 'VDSL',
            'full'        => 'VDSL (Very-high-speed DSL)',
            'description' => 'ADSL amélioré sur paire torsadée, jusqu\'à plusieurs centaines de Mbit/s.',
        ],
        'FIBRE' => [
            'label'       => 'Fibre',
            'full'        => 'Fibre optique (FTTH)',
            'description' => 'Fibre optique jusqu\'à l\'immeuble, débit et stabilité maximale.',
        ],
    ],

    'priorities' => [
        'price'     => ['label' => 'Prix',        'icon' => 'tag',    'hint' => 'Le prix mensuel passe en premier'],
        'speed'     => ['label' => 'Débit',       'icon' => 'gauge',  'hint' => 'Le débit maximal passe en premier'],
        'stability' => ['label' => 'Stabilité',   'icon' => 'shield', 'hint' => 'La régularité du service passe en premier'],
        'unlimited' => ['label' => 'Illimité',    'icon' => 'infinity', 'hint' => 'L\'absence de quota passe en premier'],
    ],
];
