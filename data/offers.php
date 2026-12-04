<?php
/**
 * Jeu de donnees de secours (mode demonstration).
 *
 * ===========================================================================
 *  ATTENTION - DONNEES DE DEMONSTRATION
 * ===========================================================================
 *  Les offres decrites ci-dessous sont des EXEMPLES FICTIFS crees pour les
 *  besoins de la demonstration technique de TT Smart Choice. Elles ne
 *  correspondent a aucun catalogue commercial, tarif ou campagne en cours de
 *  Tunisie Telecom et ne doivent en aucun cas etre presentees comme telles.
 *
 *  Tarifs, debits, quotas, engagements et conditions sont purement
 *  indicatifs et serves uniquement a tester le moteur de recommandation.
 *
 *  Pour utiliser de veritables offres :
 *   1. renseignez la table `offres` de la base MySQL (voir database/schema.sql) ;
 *   2. positionnez `is_demo = 0` sur les lignes concernees.
 *
 *  La structure de ce tableau est identique a celle renvoyee par
 *  OfferRepository::fromDatabase() afin que les deux modes restent
 *  strictement compatibles.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

return [
    'meta' => [
        'source'     => 'fallback',
        'is_demo'    => true,
        'updated_at' => '2026-10-21',
        'notice'     => 'Offres fictives de démonstration — non contractuelles.',
    ],

    'offers' => [
        [
            'id'                  => 1,
            'ref'                 => 'DEMO-ADSL-10',
            'name'                => 'Démo ADSL 10',
            'technology'          => 'ADSL',
            'speed_mbps'          => 10,
            'upload_mbps'         => 1,
            'price_tnd'           => 19.00,
            'commitment_months'   => 12,
            'installation_fee_tnd'=> 40.00,
            'installation_note'   => 'Installation à domicile sous 5 à 7 jours ouvrés (frais de mise en service inclus dans le montant ci-contre).',
            'description'         => 'Offre d\'entrée de gamme de démonstration pour un usage très modéré : navigation, e-mail et quelques appareils.',
            'benefits'            => [
                'Économique, adapté à une connexion occasionnelle',
                'Compatible avec la plupart des équipements-routeurs du marché',
                'Installation sans rendez-vous long',
            ],
            'ideal_profile'       => 'Une personne seule ou un couple, 1 à 2 appareils, usage web occasionnel.',
            'quota_gb'            => 60,
            'is_demo'             => true,
            'active'              => true,
        ],
        [
            'id'                  => 2,
            'ref'                 => 'DEMO-ADSL-20',
            'name'                => 'Démo ADSL 20',
            'technology'          => 'ADSL',
            'speed_mbps'          => 20,
            'upload_mbps'         => 2,
            'price_tnd'           => 29.00,
            'commitment_months'   => 12,
            'installation_fee_tnd'=> 40.00,
            'installation_note'   => 'Installation à domicile sous 5 à 7 jours ouvrés. Matériel compatible ADSL 2+ requis.',
            'description'         => 'Offre de démonstration intermédiaire sur cuivre, adaptée à un foyer de 2 à 3 personnes.',
            'benefits'            => [
                'Bon compromis pour le web et la visioconférence',
                'Quota confortable pour un usage quotidien',
                'Engagement de 12 mois',
            ],
            'ideal_profile'       => 'Un couple ou une petite famille, 3 à 5 appareils, navigation et streaming occasionnel.',
            'quota_gb'            => 100,
            'is_demo'             => true,
            'active'              => true,
        ],
        [
            'id'                  => 3,
            'ref'                 => 'DEMO-ADSL-40',
            'name'                => 'Démo ADSL 40',
            'technology'          => 'ADSL',
            'speed_mbps'          => 40,
            'upload_mbps'         => 4,
            'price_tnd'           => 39.00,
            'commitment_months'   => 12,
            'installation_fee_tnd'=> 40.00,
            'installation_note'   => 'Installation à domicile sous 5 à 7 jours ouvrés. Nécessite une ligne ADSL 2+ qualify.',
            'description'         => 'Offre de démonstration ADSL haute capacité, pensée pour un usage mixte avec streaming.',
            'benefits'            => [
                'Compatible streaming HD et visioconférence',
                'Meilleur débit download de la gamme cuivre',
                'Engagement de 12 mois',
            ],
            'ideal_profile'       => 'Un foyer de 3 à 4 personnes, 5 à 8 appareils, streaming et télétravail partiel.',
            'quota_gb'            => 150,
            'is_demo'             => true,
            'active'              => true,
        ],
        [
            'id'                  => 4,
            'ref'                 => 'DEMO-VDSL-50',
            'name'                => 'Démo VDSL 50',
            'technology'          => 'VDSL',
            'speed_mbps'          => 50,
            'upload_mbps'         => 10,
            'price_tnd'           => 45.00,
            'commitment_months'   => 12,
            'installation_fee_tnd'=> 45.00,
            'installation_note'   => 'Installation à domicile sous 3 à 5 jours ouvrés après test de ligne VDSL.',
            'description'         => 'Offre de démonstration sur paire torsadée, avec un débit supérieur au cuivre classique.',
            'benefits'            => [
                'Débit nettement supérieur à l\'ADSL sur la même paire',
                'Upload confortable pour la visioconférence',
                'Sans quota mensuel',
            ],
            'ideal_profile'       => 'Un foyer de 3 à 4 personnes, 6 à 10 appareils, streaming et jeux en ligne.',
            'quota_gb'            => null,
            'is_demo'             => true,
            'active'              => true,
        ],
        [
            'id'                  => 5,
            'ref'                 => 'DEMO-VDSL-100',
            'name'                => 'Démo VDSL 100',
            'technology'          => 'VDSL',
            'speed_mbps'          => 100,
            'upload_mbps'         => 20,
            'price_tnd'           => 59.00,
            'commitment_months'   => 24,
            'installation_fee_tnd'=> 49.00,
            'installation_note'   => 'Installation à domicile sous 3 à 5 jours ouvrés après test de ligne VDSL.',
            'description'         => 'Offre de démonstration VDSL haut débit, adaptée au télétravail intensif et au gaming.',
            'benefits'            => [
                'Très bon débit pour le gaming et le téléchargement',
                'Sans quota mensuel',
                'Upload élevé pour le télétravail',
            ],
            'ideal_profile'       => 'Un foyer de 4 à 5 personnes, 8 à 14 appareils, gaming et télétravail.',
            'quota_gb'            => null,
            'is_demo'             => true,
            'active'              => true,
        ],
        [
            'id'                  => 6,
            'ref'                 => 'DEMO-FIBRE-100',
            'name'                => 'Démo Fibre 100',
            'technology'          => 'FIBRE',
            'speed_mbps'          => 100,
            'upload_mbps'         => 100,
            'price_tnd'           => 65.00,
            'commitment_months'   => 24,
            'installation_fee_tnd'=> 0.00,
            'installation_note'   => 'Raccordement fibre à l\'immeuble puis installation à domicile, sous 7 à 15 jours ouvrés.',
            'description'         => 'Offre de démonstration fibre optique : débit symétrique et stabilité maximale.',
            'benefits'            => [
                'Débit symétrique (download = upload)',
                'Stabilité et latence réduites',
                'Sans quota mensuel',
            ],
            'ideal_profile'       => 'Un foyer de 4 à 5 personnes, 10 à 18 appareils, streaming intensif, gaming et télétravail.',
            'quota_gb'            => null,
            'is_demo'             => true,
            'active'              => true,
        ],
        [
            'id'                  => 7,
            'ref'                 => 'DEMO-FIBRE-200',
            'name'                => 'Démo Fibre 200',
            'technology'          => 'FIBRE',
            'speed_mbps'          => 200,
            'upload_mbps'         => 200,
            'price_tnd'           => 85.00,
            'commitment_months'   => 24,
            'installation_fee_tnd'=> 0.00,
            'installation_note'   => 'Raccordement fibre à l\'immeuble puis installation à domicile, sous 7 à 15 jours ouvrés.',
            'description'         => 'Offre de démonstration fibre pour foyers très connectés et usages simultanés intensifs.',
            'benefits'            => [
                'Très comfortable pour 4K sur plusieurs écrans',
                'Idéal pour le home office et le cloud',
                'Sans quota mensuel',
            ],
            'ideal_profile'       => 'Une famille de 5 personnes ou plus, 12 à 20 appareils, streaming 4K et télétravail simultané.',
            'quota_gb'            => null,
            'is_demo'             => true,
            'active'              => true,
        ],
        [
            'id'                  => 8,
            'ref'                 => 'DEMO-FIBRE-300',
            'name'                => 'Démo Fibre 300',
            'technology'          => 'FIBRE',
            'speed_mbps'          => 300,
            'upload_mbps'         => 300,
            'price_tnd'           => 99.00,
            'commitment_months'   => 24,
            'installation_fee_tnd'=> 0.00,
            'installation_note'   => 'Raccordement fibre à l\'immeuble puis installation à domicile, sous 7 à 15 jours ouvrés.',
            'description'         => 'Offre de démonstration fibre haut débit, pour un partage de connexion entre plusieurs foyers ou un usage ultra-connecté.',
            'benefits'            => [
                'Confort maximal même avec 20+ appareils',
                'Aucune saturation lors des pics d\'activité',
                'Sans quota mensuel',
            ],
            'ideal_profile'       => 'Un foyer très connecté, 15 à 25 appareils, streaming simultané et home office permanent.',
            'quota_gb'            => null,
            'is_demo'             => true,
            'active'              => true,
        ],
        [
            'id'                  => 9,
            'ref'                 => 'DEMO-FIBRE-500',
            'name'                => 'Démo Fibre 500',
            'technology'          => 'FIBRE',
            'speed_mbps'          => 500,
            'upload_mbps'         => 500,
            'price_tnd'           => 120.00,
            'commitment_months'   => 24,
            'installation_fee_tnd'=> 0.00,
            'installation_note'   => 'Raccordement fibre à l\'immeuble puis installation à domicile, sous 7 à 15 jours ouvrés.',
            'description'         => 'Offre de démonstration fibre premium, dimensionnée pour les usages les plus exigeants.',
            'benefits'            => [
                'Préparation des usages futurs (8K, VR, cloud)',
                'Latence minimale',
                'Sans quota mensuel',
            ],
            'ideal_profile'       => 'Foyer très connecté, 20 appareils et plus, ou petit bureau à domicile.',
            'quota_gb'            => null,
            'is_demo'             => true,
            'active'              => true,
        ],
    ],
];
