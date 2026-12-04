-- ===========================================================================
-- TT Smart Choice - Schéma de la base de données
-- ===========================================================================
-- Ce script est idempotent : il peut être rejoué sans risque. Il ne
-- contient AUCUNE instruction DROP / TRUNCATE : aucune donnée existante
-- n'est jamais effacée.
--
-- Utilisation :
--   php database/init.php
--
-- ===========================================================================

-- ---------------------------------------------------------------------------
-- Table des offres
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `offres` (
    `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ref`                  VARCHAR(64)  NOT NULL COMMENT 'Identifiant stable utilise par le front (ex: DEMO-FIBRE-100)',
    `name`                 VARCHAR(120) NOT NULL,
    `technology`           VARCHAR(16)  NOT NULL COMMENT 'ADSL | VDSL | FIBRE',
    `speed_mbps`           INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Debit maximum download annonce (Mbps)',
    `upload_mbps`          INT UNSIGNED NOT NULL DEFAULT 0,
    `price_tnd`            DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `commitment_months`    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `installation_fee_tnd` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `installation_note`    VARCHAR(255) NOT NULL DEFAULT '',
    `description`          TEXT         NULL,
    `benefits`             TEXT         NULL COMMENT 'Liste JSON de points forts',
    `ideal_profile`        VARCHAR(255) NOT NULL DEFAULT '',
    `quota_gb`             INT UNSIGNED NULL DEFAULT NULL COMMENT 'NULL = illimite',
    `is_demo`              TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = donnee de demonstration fictive',
    `active`               TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_offres_ref` (`ref`),
    KEY `idx_offres_active` (`active`),
    KEY `idx_offres_technology` (`technology`),
    KEY `idx_offres_price` (`price_tnd`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Table des demandes de contact
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contacts` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(120) NOT NULL,
    `email`      VARCHAR(190) NOT NULL,
    `phone`      VARCHAR(30)  NULL DEFAULT NULL,
    `subject`    VARCHAR(120) NULL DEFAULT NULL,
    `message`    TEXT         NOT NULL,
    `ip`         VARCHAR(45)  NULL DEFAULT NULL,
    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
    `status`     VARCHAR(20)  NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contacts_created` (`created_at`),
    KEY `idx_contacts_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Jeu de données de démonstration (identique à data/offers.php)
-- Les offres de démonstration portent toutes le drapeau is_demo = 1.
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `offres`
    (`ref`, `name`, `technology`, `speed_mbps`, `upload_mbps`, `price_tnd`, `commitment_months`,
     `installation_fee_tnd`, `installation_note`, `description`, `benefits`, `ideal_profile`,
     `quota_gb`, `is_demo`, `active`)
VALUES
    ('DEMO-ADSL-10', 'Démo ADSL 10', 'ADSL', 10, 1, 19.00, 12, 40.00,
     'Installation à domicile sous 5 à 7 jours ouvrés (frais de mise en service inclus dans le montant ci-contre).',
     'Offre d''entrée de gamme de démonstration pour un usage très modéré : navigation, e-mail et quelques appareils.',
     '["Économique, adapté à une connexion occasionnelle","Compatible avec la plupart des équipements-routeurs du marché","Installation sans rendez-vous long"]',
     'Une personne seule ou un couple, 1 à 2 appareils, usage web occasionnel.', 60, 1, 1),

    ('DEMO-ADSL-20', 'Démo ADSL 20', 'ADSL', 20, 2, 29.00, 12, 40.00,
     'Installation à domicile sous 5 à 7 jours ouvrés. Matériel compatible ADSL 2+ requis.',
     'Offre de démonstration intermédiaire sur cuivre, adaptée à un foyer de 2 à 3 personnes.',
     '["Bon compromis pour le web et la visioconférence","Quota confortable pour un usage quotidien","Engagement de 12 mois"]',
     'Un couple ou une petite famille, 3 à 5 appareils, navigation et streaming occasionnel.', 100, 1, 1),

    ('DEMO-ADSL-40', 'Démo ADSL 40', 'ADSL', 40, 4, 39.00, 12, 40.00,
     'Installation à domicile sous 5 à 7 jours ouvrés. Nécessite une ligne ADSL 2+ qualifiée.',
     'Offre de démonstration ADSL haute capacité, pensée pour un usage mixte avec streaming.',
     '["Compatible streaming HD et visioconférence","Meilleur débit download de la gamme cuivre","Engagement de 12 mois"]',
     'Un foyer de 3 à 4 personnes, 5 à 8 appareils, streaming et télétravail partiel.', 150, 1, 1),

    ('DEMO-VDSL-50', 'Démo VDSL 50', 'VDSL', 50, 10, 45.00, 12, 45.00,
     'Installation à domicile sous 3 à 5 jours ouvrés après test de ligne VDSL.',
     'Offre de démonstration sur paire torsadée, avec un débit supérieur au cuivre classique.',
     '["Débit nettement supérieur à l''ADSL sur la même paire","Upload confortable pour la visioconférence","Sans quota mensuel"]',
     'Un foyer de 3 à 4 personnes, 6 à 10 appareils, streaming et jeux en ligne.', NULL, 1, 1),

    ('DEMO-VDSL-100', 'Démo VDSL 100', 'VDSL', 100, 20, 59.00, 24, 49.00,
     'Installation à domicile sous 3 à 5 jours ouvrés après test de ligne VDSL.',
     'Offre de démonstration VDSL haut débit, adaptée au télétravail intensif et au gaming.',
     '["Très bon débit pour le gaming et le téléchargement","Sans quota mensuel","Upload élevé pour le télétravail"]',
     'Un foyer de 4 à 5 personnes, 8 à 14 appareils, gaming et télétravail.', NULL, 1, 1),

    ('DEMO-FIBRE-100', 'Démo Fibre 100', 'FIBRE', 100, 100, 65.00, 24, 0.00,
     'Raccordement fibre à l''immeuble puis installation à domicile, sous 7 à 15 jours ouvrés.',
     'Offre de démonstration fibre optique : débit symétrique et stabilité maximale.',
     '["Débit symétrique (download = upload)","Stabilité et latence réduites","Sans quota mensuel"]',
     'Un foyer de 4 à 5 personnes, 10 à 18 appareils, streaming intensif, gaming et télétravail.', NULL, 1, 1),

    ('DEMO-FIBRE-200', 'Démo Fibre 200', 'FIBRE', 200, 200, 85.00, 24, 0.00,
     'Raccordement fibre à l''immeuble puis installation à domicile, sous 7 à 15 jours ouvrés.',
     'Offre de démonstration fibre pour foyers très connectés et usages simultanés intensifs.',
     '["Très confortable pour 4K sur plusieurs écrans","Idéal pour le home office et le cloud","Sans quota mensuel"]',
     'Une famille de 5 personnes ou plus, 12 à 20 appareils, streaming 4K et télétravail simultané.', NULL, 1, 1),

    ('DEMO-FIBRE-300', 'Démo Fibre 300', 'FIBRE', 300, 300, 99.00, 24, 0.00,
     'Raccordement fibre à l''immeuble puis installation à domicile, sous 7 à 15 jours ouvrés.',
     'Offre de démonstration fibre haut débit, pour un partage de connexion entre plusieurs foyers ou un usage ultra-connecté.',
     '["Confort maximal même avec 20+ appareils","Aucune saturation lors des pics d''activité","Sans quota mensuel"]',
     'Un foyer très connecté, 15 à 25 appareils, streaming simultané et home office permanent.', NULL, 1, 1),

    ('DEMO-FIBRE-500', 'Démo Fibre 500', 'FIBRE', 500, 500, 120.00, 24, 0.00,
     'Raccordement fibre à l''immeuble puis installation à domicile, sous 7 à 15 jours ouvrés.',
     'Offre de démonstration fibre premium, dimensionnée pour les usages les plus exigeants.',
     '["Préparation des usages futurs (8K, VR, cloud)","Latence minimale","Sans quota mensuel"]',
     'Foyer très connecté, 20 appareils et plus, ou petit bureau à domicile.', NULL, 1, 1);
