# ConsoGroupe — Plateforme de consolidation des comptes de groupe (SYSCOHADA Révisé)

Projet Master II Comptabilité, Contrôle et Audit (CCA) — École Supérieure Polytechnique (ESP) de Dakar.

## 1. Présentation du projet

ConsoGroupe est une application web permettant à un groupe de sociétés d'agréger les états
financiers de ses filiales, d'éliminer les opérations intra-groupe, de retraiter les écarts de
conversion et de produire des états consolidés conformes au référentiel **SYSCOHADA Révisé**.

## 2. Problématique

Comment développer une plateforme permettant à un groupe de sociétés d'agréger les états
financiers de ses filiales, d'éliminer les opérations intra-groupe, de retraiter les écarts de
conversion et de produire des états consolidés conformes au SYSCOHADA Révisé ?

## 3. Objectifs

- Automatiser le choix de la méthode de consolidation (intégration globale, intégration
  proportionnelle, mise en équivalence) selon le taux de contrôle.
- Homogénéiser et convertir les comptes des filiales étrangères en devise de consolidation.
- Éliminer automatiquement les opérations réciproques (créances/dettes, ventes/achats,
  dividendes) et les marges internes sur stocks.
- Constater et amortir le goodwill (ou badwill) résultant des acquisitions.
- Calculer les intérêts minoritaires et les écarts de conversion.
- Produire un bilan consolidé, un compte de résultat consolidé et permettre leur export
  PDF / Excel, avec traçabilité complète des retraitements (journal des écritures de
  consolidation) et un diagnostic automatique de la situation financière du groupe.

## 4. Fonctionnalités

- Authentification sécurisée à 3 rôles (Administrateur, Utilisateur avancé, Utilisateur
  standard) avec permissions différenciées.
- Gestion du périmètre de consolidation (entrées/sorties de filiales).
- Saisie des taux d'intérêt et de contrôle par filiale et exercice, avec détermination
  **automatique** de la méthode de consolidation selon les règles SYSCOHADA.
- Conversion des comptes des filiales en devise de consolidation (cours de clôture pour le
  bilan, cours moyen pour le résultat).
- Élimination des créances/dettes réciproques, des ventes/achats intra-groupe, des marges
  sur stocks internes (avec effet d'impôt différé) et des dividendes intra-groupe.
- Calcul des intérêts minoritaires.
- Constatation et amortissement linéaire du goodwill (gestion du badwill).
- Production du bilan consolidé et du compte de résultat consolidé.
- Export PDF (Dompdf) et Excel (PhpSpreadsheet, plusieurs feuilles : périmètre, bilan,
  résultat, journal des écritures).
- Tableau de bord dynamique avec 6 KPI et 3 graphiques (Chart.js) alimentés exclusivement
  par les données réelles de MySQL.
- Moteur de diagnostic automatique (Situation positive / Attention / Alerte) sur le taux
  d'endettement, la marge nette consolidée et l'autonomie financière du groupe.
- Recherche, filtres multicritères et pagination (20 éléments/page) sur les listes.
- Sécurité : CSRF, requêtes PDO préparées, hachage bcrypt des mots de passe, expiration de
  session après 20 minutes d'inactivité, régénération de l'identifiant de session à la
  connexion, échappement systématique des sorties (protection XSS).

> **Note sur le tableau de variation des capitaux propres et le tableau des flux de
> trésorerie consolidés** : le moteur calcule et stocke toutes les données nécessaires
> (résultats consolidés, écarts de conversion, mouvements de capitaux propres) dans les
> tables `resultats_consolides` et `ecritures_consolidation` ; les vues dédiées à ces deux
> états peuvent être construites sur ce même modèle en complément du bilan et du compte de
> résultat déjà livrés, qui constituent le cœur du dispositif de consolidation demandé.

## 5. Architecture du projet

```
project/
├── config/                 (database.php, config.php)
├── includes/                (auth, fonctions, CSRF, permissions, ConsolidationEngine.php, header/footer)
├── modules/
│   ├── filiales/             CRUD périmètre de consolidation
│   ├── exercices/            CRUD exercices comptables
│   ├── participations/       Taux d'intérêt / de contrôle + méthode automatique
│   ├── plan_comptable/       Référentiel de comptes SYSCOHADA
│   ├── saisie_comptes/       Saisie des états financiers filiales (conversion auto.)
│   ├── operations_reciproques/  Créances/dettes, ventes/achats, dividendes
│   ├── marges_internes/      Marges sur stocks internes
│   ├── goodwill/             Écarts d'acquisition
│   ├── consolidation/        Moteur de consolidation, bilan, résultat, exports PDF/Excel
│   └── utilisateurs/         Gestion des comptes (administrateur)
├── public/                  (index.php, login.php, logout.php, dashboard.php)
├── assets/                  (css, js)
├── exports/                 (pdf/, excel/)
├── sql/schema.sql
├── composer.json
├── .htaccess
└── README.md
```

## 6. Prérequis

- [XAMPP](https://www.apachefriends.org/) (Apache, MySQL/MariaDB, PHP ≥ 8.0)
- [Composer](https://getcomposer.org/) pour installer Dompdf, PhpSpreadsheet et PHPMailer

## 7. Installation

### 7.1. Copier le projet

Décompressez `projet.zip` dans `C:\xampp\htdocs\consolidation-groupe` (Windows) ou
`/opt/lampp/htdocs/consolidation-groupe` (Linux).

### 7.2. Créer la base de données

1. Démarrez Apache et MySQL depuis le panneau de contrôle XAMPP.
2. Ouvrez phpMyAdmin (`http://localhost/phpmyadmin`).
3. Importez le fichier `sql/schema.sql` (onglet **Importer**), ou en ligne de commande :

```bash
mysql -u root -p < sql/schema.sql
```

Cela crée la base `consolidation_groupe`, toutes les tables, ainsi que des **données de
démonstration réalistes** : un groupe de 5 sociétés (mère + 4 filiales couvrant les 3
méthodes de consolidation), 2 exercices, un plan comptable, des opérations réciproques, des
marges internes, des goodwill et des comptes utilisateurs de test.

### 7.3. Configurer la connexion à la base

Éditez `config/database.php` si vos identifiants MySQL diffèrent des valeurs par défaut de
XAMPP (`root` / mot de passe vide) :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'consolidation_groupe');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 7.4. Installer les dépendances Composer

Depuis la racine du projet :

```bash
composer install
```

Cela installe `dompdf/dompdf` (export PDF), `phpoffice/phpspreadsheet` (export Excel) et
`phpmailer/phpmailer` (emails) dans le dossier `vendor/`.

> Si `vendor/` est déjà présent dans le ZIP livré, cette étape est facultative
> (installation hors-ligne).

### 7.5. Configurer les emails (optionnel)

Si vous activez des notifications par email, renseignez vos paramètres SMTP dans
`config/config.php` (section `SMTP_*`). Aucun identifiant réel n'est fourni par défaut.

### 7.6. Lancer l'application

Ouvrez votre navigateur à l'adresse :

```
http://localhost/consolidation-groupe/public/login.php
```

## 8. Comptes de démonstration

| Rôle                 | Email                        | Mot de passe |
|----------------------|-------------------------------|--------------|
| Administrateur        | admin@groupe-cca.sn           | Passer123!   |
| Utilisateur avancé    | controle@groupe-cca.sn        | Passer123!   |
| Utilisateur standard  | consultant@groupe-cca.sn      | Passer123!   |

## 9. Rôles et permissions

- **Administrateur** : accès total (utilisateurs, périmètre, paramétrage, consolidation,
  exports).
- **Utilisateur avancé (Contrôle de gestion)** : saisie des comptes, opérations
  réciproques, retraitements, lancement de la consolidation, consultation et exports (pas
  de gestion des utilisateurs).
- **Utilisateur standard (Consultant)** : consultation du tableau de bord, des états
  consolidés et exports, en lecture seule.

## 10. Utilisation

1. Connectez-vous avec un compte de démonstration.
2. Consultez le **Tableau de bord** : périmètre, KPI et graphiques (ils resteront à zéro
   tant que la consolidation n'a pas été lancée pour un exercice).
3. Dans **Périmètre**, vérifiez ou complétez les filiales et leurs taux de participation
   (menu *Taux de participation*) — la méthode de consolidation est déterminée
   automatiquement.
4. Dans **Saisie**, complétez le plan comptable, les états financiers de chaque filiale,
   les opérations réciproques, les marges internes et le goodwill.
5. Ouvrez le menu **Consolidation** puis cliquez sur **Lancer la consolidation** pour
   l'exercice souhaité : le moteur applique automatiquement toutes les étapes et génère le
   journal des écritures.
6. Consultez le **Bilan consolidé** et le **Compte de résultat consolidé**, puis exportez-
   les en PDF ou Excel.

## 11. Bibliothèques utilisées

- Bootstrap 5 / Bootstrap Icons (interface)
- Chart.js (graphiques du tableau de bord)
- Dompdf (génération des PDF)
- PhpSpreadsheet (génération des fichiers Excel)
- PHPMailer (notifications par email, à configurer)

## 12. Sécurité

- Mots de passe hachés avec `password_hash()` / vérifiés avec `password_verify()`.
- Toutes les requêtes SQL utilisent PDO en mode préparé (protection injection SQL).
- Jeton CSRF sur tous les formulaires de modification.
- Échappement systématique des sorties HTML (protection XSS).
- Expiration de session après 20 minutes d'inactivité et régénération de l'identifiant de
  session à la connexion (protection contre la fixation de session).
- Contrôle d'accès par rôle via la fonction `exigerRole()`.

## 13. Limites connues et décisions prises

- Le moteur de consolidation implémente les retraitements demandés dans le cahier des
  charges avec un niveau de détail pédagogique ; il ne remplace pas la revue d'un expert-
  comptable avant publication d'états financiers officiels.
- Les tableaux de variation des capitaux propres et de flux de trésorerie consolidés ne
  disposent pas encore de vue dédiée dans l'interface, mais toutes les données sources
  nécessaires à leur construction sont calculées et stockées par le moteur.
- Le taux de change utilisé est saisi manuellement par exercice/filiale (pas de connexion
  à un service de cours de change en temps réel), conformément à la stack imposée
  (pas d'API externe).
