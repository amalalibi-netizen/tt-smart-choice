# TT Smart Choice

> **Site de démonstration** — un comparateur d'offres Internet inspiré de l'identité
> Tunisie Telecom (bleu / jaune / blanc), avec un questionnaire en 6 étapes et un
> moteur de recommandation **à base de règles**, explicable et déterministe.

⚠️ **Toutes les offres, prix, débits et quotas présentés dans ce projet sont fictifs.**
Ils servent uniquement à illustrer le fonctionnement de l'outil et ne constituent
ni une offre commerciale, ni un conseil contractuel. L'application n'est affiliée
à aucun opérateur.

---

## Sommaire

1. [Fonctionnalités](#1-fonctionnalités)
2. [Stack technique](#2-stack-technique)
3. [Prérequis](#3-prérequis)
4. [Installation](#4-installation)
5. [Configuration](#5-configuration)
6. [Base de données](#6-base-de-données)
7. [Mode démonstration (sans MySQL)](#7-mode-démonstration-sans-mysql)
8. [Lancement](#8-lancement)
9. [Structure du projet](#9-structure-du-projet)
10. [Pages et parcours](#10-pages-et-parcours)
11. [Contrat d'API](#11-contrat-dapi)
12. [Moteur de recommandation](#12-moteur-de-recommandation)
13. [Tests](#13-tests)
14. [Sécurité](#14-sécurité)
15. [Accessibilité et responsive](#15-accessibilité-et-responsive)
16. [Limites connues](#16-limites-connues)

---

## 1. Fonctionnalités

| Fonctionnalité | Détail |
| --- | --- |
| Page d'accueil | Présentation, accès rapide au questionnaire, aperçu du catalogue, FAQ, contact |
| Catalogue des offres | 9 offres de démonstration (ADSL / VDSL / Fibre), filtres serveur (technologie, budget) et tri |
| Questionnaire | 6 étapes : budget, technologie, foyer, usages, appareils, priorité |
| Moteur de recommandation | Scoring par règles pondérées, explicable (raisons affichées), déterministe |
| Résultats | Offre principale + 2 alternatives, estimation de débit **et** de consommation, avertissements |
| Comparateur | Jusqu'à 3 offres juxtaposées (limite appliquée côté client **et** côté serveur) |
| FAQ | 10 questions en accordéon accessible |
| Contact | Formulaire validé côté serveur, stockage MySQL ou JSONL, anti-spam, limitation de débit |
| Mode démonstration | Bascule automatique si MySQL est indisponible (catalogue local + stockage JSONL) |
| Tests | 3 suites : unitaires PHP, unitaires JS, intégration HTTP |

---

## 2. Stack technique

* **HTML5** sémantique, **CSS3** (variables CSS, grille flexible, `clamp()`, media queries), **JavaScript** vanilla (ES5 compatible, sans dépendance).
* **PHP 8.0+** (testé sur PHP 8.0.30 et 8.2.33) — aucune extension exotique, aucune librairie tierce.
* **MySQL / MariaDB** via **PDO** et requêtes préparées (`PDO::ATTR_EMULATE_PREPARES = false`).
* **API JSON** avec `fetch()` (JavaScript) et en-têtes HTTP (PHP).
* **Amélioration progressive** : toutes les pages fonctionnent sans JavaScript.

---

## 3. Prérequis

* PHP **8.0** ou supérieur (extensions `pdo_mysql`, `mbstring`, `json`).
* MySQL 5.7+ / MariaDB 10.4+ *(optionnel — l'application fonctionne sans base)*.
* Apache avec `mod_rewrite`/`mod_headers` *(optionnel — un serveur intégré suffit)*.
* Node.js *(optionnel — pour la suite de tests JavaScript)*.

---

## 4. Installation

### 4.1 Avec XAMPP / WAMP / MAMP

1. Copier le dossier du projet dans le répertoire `htdocs` d'Apache
   (`C:\xampp\htdocs\ttsmartchoice` par exemple).
2. Démarrer **Apache** et **MySQL** depuis le panneau de contrôle.
3. Copier `.env.example` en `.env` (voir §5) et renseigner les identifiants MySQL.
4. Initialiser la base :

   ```bash
   php database/init.php
   ```

   Ou, si la commande `php` n'est pas dans le `PATH`, utiliser
   `C:\xampp\php\php.exe database/init.php`.
5. Ouvrir <http://localhost/ttsmartchoice/>.

> Si le projet est à la racine de `htdocs`, l'URL devient <http://localhost/>.

### 4.2 Avec le serveur intégré de PHP

```bash
cd "C:\Users\user\Desktop\Nouveau dossier"
php database/init.php
php -S 127.0.0.1:8080 -t .
```

Puis <http://127.0.0.1:8080/>.

> Le chemin du document root **doit être entre guillemets** s'il contient des espaces.
> ⚠️ Le serveur intégré n'exécute qu'**un seul** requête à la fois : c'est parfait pour
> le développement, pas pour la production.

---

## 5. Configuration

Toute la configuration passe par le fichier `.env` (jamais versionné, protégé par
`.htaccess`). Copiez `.env.example` et adaptez les valeurs :

| Variable | Défaut | Rôle |
| --- | --- | --- |
| `APP_ENV` | `development` | Environnement applicatif (`production` pour un déploiement réel) |
| `APP_DEBUG` | `false` | Affichage des messages détaillés (garder `false` en production) |
| `APP_NAME` | `TT Smart Choice` | Nom affiché dans l'interface |
| `APP_TIMEZONE` | `Africa/Tunis` | Fuseau horaire PHP |
| `DB_HOST` | `127.0.0.1` | Hôte MySQL |
| `DB_PORT` | `3306` | Port MySQL |
| `DB_NAME` | `ttsmartchoice` | Nom de la base |
| `DB_USER` | `root` | Utilisateur MySQL |
| `DB_PASS` | *(vide)* | Mot de passe MySQL |
| `DB_CHARSET` | `utf8mb4` | Encodage de la connexion |
| `DB_AUTO_INIT` | `true` | Création automatique de la base/du schéma manquants |
| `DB_TIMEOUT` | `2` | Délai de connexion MySQL (secondes) avant bascule en mode démonstration |
| `STORAGE_DIR` | `storage` | Répertoire du stockage de secours (contacts JSONL, journaux) |
| `CSRF_TOKEN_TTL` | `7200` | Durée de vie d'un jeton CSRF (secondes) |
| `CONTACT_RATE_LIMIT` | `5` | Envois maximum du formulaire par IP et par fenêtre |
| `CONTACT_RATE_WINDOW` | `3600` | Fenêtre de limitation (secondes) |
| `FORM_MIN_FILL_SECONDS` | `2` | Durée minimale de remplissage du formulaire (anti-bot) — `0` pour désactiver |

**Ordre de résolution des valeurs** : variable d'environnement du système →
valeur du fichier `.env` → valeur par défaut de `config/config.php`.
Les variables d'environnement permettent notamment de lancer un serveur de test
en mode démonstration :

```bash
DB_PORT=3399 STORAGE_DIR=storage-test php -S 127.0.0.1:8099 -t .
```

---

## 6. Base de données

Le schéma est défini dans `database/schema.sql` (idempotent) :

* **`offres`** — catalogue : `ref` (clé stable, ex. `DEMO-FIBRE-100`), `name`, `technology`,
  `speed_mbps`, `upload_mbps`, `price_tnd`, `commitment_months`, `installation_fee_tnd`,
  `installation_note`, `description`, `benefits` (JSON), `ideal_profile`, `quota_gb`,
  `is_demo`, `active`.
* **`contacts`** — demandes de contact : `name`, `email`, `phone`, `subject`, `message`,
  `ip`, `user_agent`, `status`, `created_at`.

```bash
php database/init.php
```

Le script :

1. se connecte au serveur MySQL et affiche sa version ;
2. crée la base si elle n'existe pas (`CREATE DATABASE IF NOT EXISTS`) ;
3. applique le schéma (`CREATE TABLE IF NOT EXISTS`) ;
4. insère le jeu de démonstration (`INSERT IGNORE` — pas de doublon) ;
5. **ne supprime jamais** de table ni de donnée existante.

Le script est réservé à la ligne de commande : appelé en HTTP, il répond `403`.

---

## 7. Mode démonstration (sans MySQL)

Si MySQL est injoignable (mauvais identifiants, serveur arrêté, délai dépassé),
l'application **ne plante jamais** :

* le catalogue provient de `data/offers.php` (mêmes structures que la table `offres`) ;
* les demandes de contact sont écrites dans `storage/contacts.jsonl` (une ligne JSON par
  demande) ;
* un bandeau « Site de démonstration » et le label `Démo` signalent explicitement que
  les données sont fictives.

La source effective est exposée dans la réponse de l'API (`data.meta.source` =
`database` ou `fallback`).

---

## 8. Lancement

```bash
# Serveur de développement
php -S 127.0.0.1:8080 -t .

# Base de données
php database/init.php

# Suite de tests complète
php tests/run.php
```

Avec Composer (facultatif, aucune dépendance à installer) :

```bash
composer test      # suite complète
composer serve     # serveur de développement
composer db:init   # initialisation de la base
```

---

## 9. Structure du projet

```
.
├── .env                     Configuration locale (non versionnée)
├── .env.example             Modèle de configuration
├── .htaccess                Règles Apache (protection .env, en-têtes, compression)
├── .gitignore
├── app.js                   Logique front-end (utilitaires purs testables)
├── bootstrap.php            Point d'entrée commun (config, session, CSRF, autoload)
├── composer.json            Scripts pratiques (aucune dépendance)
├── style.css                Design system complet (variables, composants, responsive)
├── index.php                Accueil
├── offres.php               Catalogue + filtres
├── questionnaire.php        Assistant en 6 étapes (POST sans JS + API)
├── resultats.php            Page de résultats (rendue côté serveur)
├── comparaison.php          Comparateur (3 offres maximum)
├── faq.php                  FAQ (accordéon)
├── contact.php              Page + API du formulaire de contact
├── recommend.php            API de recommandation (JSON)
├── assets/                  favicon.svg, logo.svg (SVG inline, aucune image externe)
├── config/
│   ├── config.php           Configuration par défaut
│   └── recommendation.php    Règles du moteur (poids, seuils, hypothèses)
├── data/
│   └── offers.php           Jeu de données de démonstration (repli sans MySQL)
├── database/
│   ├── schema.sql           Schéma MySQL idempotent + données de démonstration
│   └── init.php             Initialisation en ligne de commande
├── lib/
│   ├── helpers.php          Échappement, JSON, CSRF, configuration, rate limit
│   ├── Database.php         Connexion PDO, détection d'échec, repli
│   ├── OfferRepository.php  Chargement des offres (MySQL ou repli)
│   ├── RecommendationEngine.php  Moteur de recommandation à base de règles
│   └── ContactStore.php     Validation + enregistrement des contacts
├── partials/
│   ├── layout.php           En-tête, navigation, pied de page
│   └── contact-form.php     Formulaire de contact
├── storage/                 Contacts JSONL + journaux (non versionné)
└── tests/
    ├── bootstrap.php         Micro-framework de test (aucune dépendance)
    ├── unit.php              Tests unitaires PHP
    ├── js.test.js            Tests unitaires JavaScript (Node)
    ├── http.php              Tests d'intégration HTTP
    └── run.php               Lanceur de la suite complète
```

---

## 10. Pages et parcours

| URL | Rôle |
| --- | --- |
| `/index.php` | Accueil |
| `/offres.php` | Catalogue (filtres `technology`, `max_price`, `sort`) |
| `/questionnaire.php` | Questionnaire 6 étapes (GET / POST) |
| `/resultats.php` | Recommandation (donnée stockée en session) |
| `/comparaison.php` | Comparaison (`?offres=REF1,REF2,REF3`) |
| `/faq.php` | FAQ |
| `/contact.php` | Contact (GET = page, POST = API) |

**Parcours sans JavaScript** : `questionnaire.php` (POST) → `303` → `resultats.php`.
**Parcours avec JavaScript** : `questionnaire.php` → `POST /recommend.php` (JSON) →
`resultats.php` (la page n'est jamais rechargée).

Les offres sont désignées par leur **clé stable** (`ref`, ex. `DEMO-FIBRE-100`),
et non par un identifiant auto-incrémenté : la sélection survit à un ré-import
de la base.

---

## 11. Contrat d'API

### 11.1 `POST /recommend.php`

En-têtes : `Content-Type: application/json`, `X-CSRF-Token: <jeton>`.
Le jeton est aussi accepté dans le corps (`"csrf_token"`). Il est publié dans la
balise `<meta name="csrf-token" content="…">` de chaque page.

```json
{
  "budget": 60,
  "technology": "FIBRE",
  "household_size": 5,
  "uses": ["streaming", "gaming"],
  "devices": 10,
  "priority": "speed"
}
```

* `budget` : 1 → 1000 (TND/mois)
* `technology` : `""` (aucune préférence), `ADSL`, `VDSL` ou `FIBRE`
* `household_size` : 1 → 20
* `uses` : tableau parmi `browsing`, `streaming`, `gaming`, `video_calls`, `remote_work`, `downloads`
* `devices` : 1 → 100
* `priority` : `price`, `speed`, `stability`, `unlimited`

**Réponse 200**

```json
{
  "success": true,
  "data": {
    "recommendation": { "offer": { … }, "score": 87.4, "rank": 1, "reasons": [ … ] },
    "alternatives":   [ { "offer": { … }, "score": 71.2, "rank": 2, "reasons": [ … ] } ],
    "analysis": {
      "required_bandwidth_mbps": 93,
      "bandwidth_basis": "…",
      "estimated_monthly_consumption_gb": 315,
      "consumption_label": "≈ 315 Go/mois",
      "uses": [ … ], "assumptions": [ … ]
    },
    "warnings": [ … ],
    "meta": { "source": "database", "is_demo": true, "generated_at": 1760000000 }
  }
}
```

**Erreurs** (format uniforme `{"success": false, "error": {"code", "message", "fields"?}}`)

| Code HTTP | `error.code` | Cas |
| --- | --- | --- |
| 405 | `method_not_allowed` | Méthode différente de `POST` |
| 400 | `invalid_json` | Corps non JSON |
| 403 | `csrf_invalid` | Jeton absent, incorrect ou expiré |
| 422 | `validation_error` | Réponses invalides (`error.fields` détaille chaque champ) |

### 11.2 `POST /contact.php`

```json
{
  "name": "Nom Prénom",
  "email": "nom@example.tn",
  "phone": "+216 20 123 456",
  "subject": "Question",
  "message": "Message de 10 caractères minimum…",
  "website": "",
  "rendered_at": 1760000000
}
```

* `website` : piège anti-spam, doit rester vide.
* `rendered_at` : horodatage de rendu du formulaire (anti-bot).
* Réponse 200 : `{"success": true, "data": {"id": 12, "storage": "mysql", "message": "…"}}`.
* Erreurs : `422 validation_error` (champs invalides), `422 spam_detected`,
  `429 rate_limited`, `500 storage_failure`.

---

## 12. Moteur de recommandation

Le moteur (`lib/RecommendationEngine.php`) est **entièrement déterministe et
règles par règles** — aucun modèle appris, aucune valeur aléatoire. Toutes les
pondérations et tous les seuils sont centralisés dans `config/recommendation.php`
et peuvent être ajustés sans toucher au code.

### 12.1 Estimation de la bande passante

```
débit requis = (8 Mbps de base + Σ usages déclarés)
             × coefficient appareils (1 + 6 % par appareil, plafond ×2,20)
             × coefficient foyer     (1 + 8 % par personne, plafond ×1,64)
             × marge de sécurité (×1,20)
```

Usages (bande simultanée / volume mensuel) : navigation 4 Mbps / 25 Go,
streaming 12 Mbps / 70 Go, jeux 8 Mbps / 15 Go, visio 6 Mbps / 10 Go,
télétravail 10 Mbps / 55 Go, téléchargements 8 Mbps / 45 Go.

### 12.2 Estimation de la consommation

```
Go/mois = 20 × personnes + 3 × appareils + Σ volumes des usages déclarés
```
arrondie au multiple de 5 Go supérieur.

### 12.3 Pondérations par priorité

| Priorité | Abordabilité | Rapport qualité/prix | Adéquation débit | Technologie | Stabilité | Illimité |
| --- | --- | --- | --- | --- | --- | --- |
| `price` | 40 % | 18 % | 16 % | 12 % | 9 % | 5 % |
| `speed` | 18 % | 18 % | 34 % | 12 % | 14 % | 4 % |
| `stability` | 20 % | 10 % | 18 % | 10 % | 38 % | 4 % |
| `unlimited` | 20 % | 10 % | 18 % | 10 % | 6 % | 36 % |

### 12.4 Principes/non-goals

* **Le sur-dimensionnement est pénalisé** (au-delà de ×2 du débit requis, le score
  est réduit) : une offre plus rapide n'est pas recommandée « pour le débit » si
  elle coûte plus cher sans nécessité.
* **Le budget est un filtre**, pas un simple critère : une offre hors budget
  n'est jamais recommandée ; si aucune offre ne convient, l'offre la moins chère
  est retenue **et un avertissement explicite** est renvoyé.
* **Les raisons sont affichées** : chaque recommandation explique en clair
  (débit estimé, marge de budget, correspondance technologique, etc.).
* Le catalogue de démonstration contient une **offre sans quota** pour que la
  priorité « illimité » soit réellement discriminante.

---

## 13. Tests

### 13.1 Suite complète

```bash
php tests/run.php
```

| Étape | Contenu |
| --- | --- |
| 1 | `php -l` sur **tous** les fichiers PHP du projet |
| 2 | `node --check app.js` |
| 3 | `tests/unit.php` — moteur, validation, dépôt des offres |
| 4 | `tests/js.test.js` — utilitaires purs du front-end |
| 5 | `tests/http.php` — intégration HTTP complète |

Options : `php tests/run.php --no-http`, `php tests/run.php --base=http://127.0.0.1:8080`.

### 13.2 Tests unitaires PHP

```bash
php tests/unit.php
```

Couvrent : intégrité et unicité des références, cohérence entre la base et le
repli local, validation du questionnaire (bornes, types, valeurs inconnues),
règles de scoring (budget, priorité débit, préférence technologique, priorité
stabilité, priorité illimité, déterminisme, avertissements), validation du
contact (longueurs, e-mail, anti-spam, piège temporel).

### 13.3 Tests unitaires JavaScript

```bash
node tests/js.test.js
```

Couvrent : `toNumber`, `validateStep` (6 étapes, bornes incluses),
`validateAll` (cumul d'erreurs), `toggleSelection` (ajout, retrait, **limite de 3**,
non-mutation), `buildCompareUrl` (encodage).

### 13.4 Tests d'intégration HTTP

```bash
# Terminal 1 — serveur
php -S 127.0.0.1:8080 -t .

# Terminal 2 — tests
php tests/http.php
```

Couvrent : rendu et code HTTP des 6 pages, absence de trace d'erreur PHP dans les
pages, filtres du catalogue, comparateur (2 / 3 / 4 offres, doublons), contrat de
l'API (405 / 400 / 403 / 422 / 200), déterminisme du moteur, respect du budget,
priorité débit, préférence technologique, parcours **sans JavaScript** (303 puis
page de résultats), formulaire de contact (validation, enregistrement MySQL
vérifié par requête SQL, anti-spam), absence de fuite de trace d'exécution, et
**mode de repli** : un second serveur est démarré sur le port 8099 avec un port
MySQL invalide pour vérifier le catalogue local et l'écriture JSONL.

> Le compteur de limitation du formulaire de contact est remis à zéro par le
> début de chaque groupe de tests ; en cas d'échec, supprimez
> `storage/logs/ratelimit-contact-*.json`.

### 13.5 Vérifications manuelles

| # | Action | Résultat attendu |
| --- | --- | --- |
| 1 | Ouvrir `/` | Bandeau « Site de démonstration » visible |
| 2 | Parcourir le questionnaire en désactivant le JavaScript | Redirection `303` vers `/resultats.php`, résultat affiché |
| 3 | Parcourir le questionnaire avec le JavaScript | Aucune rechargement de page, résultat affiché |
| 4 | Répondre budget 25 TND / priorité Prix | Une offre ≤ 25 TND est recommandée |
| 5 | Cocher 4 offres dans le catalogue | Refus avec message « 3 offres maximum » |
| 6 | Comparer 4 offres via l'URL | Avertissement « Trois offres maximum » + 3 colonnes |
| 7 | Envoyer le formulaire trop vite (< 2 s) | Message anti-spam |
| 8 | Envoyer le formulaire avec un e-mail invalide | Erreur sur le champ e-mail |
| 9 | Envoyer le formulaire depuis la console (`curl` sans jeton) | `403 csrf_invalid` |
| 10 | Renommer `DB_NAME` dans `.env` | L'application bascule en mode démonstration sans erreur |
| 11 | Redimensionner la fenêtre à 360 px | Menu hamburger, cartes empilées, tableau scrollable |
| 12 | Naviguer au clavier (Tab) | Focus visible sur tous les éléments interactifs |
| 13 | Désactiver la feuille de style | Le contenu reste lisible et ordonné (HTML sémantique) |
| 14 | Vérifier l'affichage des icônes / du logo | SVG intégrés, aucune dépendance réseau externe |
| 15 | Imprimer la page (Ctrl+P) | En-tête, pied de page et bandeaux masqués |

---

## 14. Sécurité

* **Requêtes préparées** pour tous les accès SQL (`PDO::prepare` / `execute`).
* **Échappement systématique** en sortie via `e()` (`htmlspecialchars`, `ENT_QUOTES`).
* **Validation côté serveur** de toutes les entrées (types, bornes, listes blanches :
  technologies, priorités, usages, tris, références d'offres).
* **Jetons CSRF** sur toutes les écritures (`recommend.php`, `contact.php` et le
  POST de `questionnaire.php`), avec `hash_equals` et une durée de vie configurable.
* **Anti-spam** : champ piège (`website`) + piège temporel (`rendered_at`).
* **Limitation de débit** : 5 envois du formulaire par IP et par heure (fenêtre
  glissante, stockage fichier).
* **Cookies de session** `HttpOnly` + `SameSite=Lax` + `Secure` si HTTPS.
* **En-têtes** : `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
  `Permissions-Policy` ; `nosniff` sur les réponses JSON.
* **Aucune fuite d'erreur** : les exceptions sont capturées, les messages techniques
  ne sont jamais renvoyés au navigateur, les traces partent dans `error_log()`.
* **Fichiers sensibles protégés** : `.env`, `config/`, `lib/`, `data/`, `database/`,
  `storage/`, `tests/` sont bloqués par `.htaccess` sous Apache.
* **Aucun secret dans le code** : les identifiants viennent exclusivement du
  `.env` ou de l'environnement.

---

## 15. Accessibilité et responsive

* HTML sémantique (`header`, `nav`, `main`, `section`, `footer`), titres hiérarchisés,
  points de repère ARIA, `aria-live` sur les messages du formulaire.
* Accordéon FAQ conforme au motif ARIA (`aria-expanded`, `aria-controls`).
* Formulaires : `<label>` associé, `aria-describedby`, messages d'erreur reliés
  (`role="alert"`), focus déplacé sur le premier champ en erreur.
* Navigation clavier complète, focus visible (`:focus-visible`), respect de
  `prefers-reduced-motion`.
* Points de rupture : 1024 px, 860 px, 640 px — menu hamburger, grilles empilées,
  tableau comparatif scrollable horizontalement. Feuille de style d'impression incluse.

---

## 16. Limites connues

* Les offres sont **fictives** : aucune donnée commerciale réelle n'est utilisée.
* Le moteur estime la bande passante et la consommation à partir de règles simples ;
  ce ne sont pas des mesures, et le débit maximal annoncé n'est pas garanti.
* La base n'est pas multi-requêtes ni multi-utilisateurs : un stockage JSONL est
  utilisé pour les contacts en repli (à usage de démonstration uniquement).
* Le serveur intégré de PHP est mono-threadé : ne pas l'utiliser en production.
* Le rate limiting repose sur l'adresse IP : inefficace derrière un proxy sans
  `X-Forwarded-For` fiable (la valeur est lue si elle est transmise).
* Aucun envoi d'e-mail : les demandes sont stockées, pas transmises.
