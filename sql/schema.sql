-- =====================================================================
-- PLATEFORME DE CONSOLIDATION DES COMPTES DE GROUPE - SYSCOHADA REVISE
-- Schéma de base de données MySQL
-- =====================================================================

CREATE DATABASE IF NOT EXISTS consolidation_groupe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE consolidation_groupe;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. UTILISATEURS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS utilisateurs;
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('administrateur','controleur_gestion','consultant') NOT NULL DEFAULT 'consultant',
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    derniere_connexion DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. EXERCICES COMPTABLES
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS exercices;
CREATE TABLE exercices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL,
    annee INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    devise_consolidation VARCHAR(10) NOT NULL DEFAULT 'XOF',
    statut ENUM('ouvert','cloture','consolide') NOT NULL DEFAULT 'ouvert',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_annee (annee)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. FILIALES (périmètre de consolidation)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS filiales;
CREATE TABLE filiales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(150) NOT NULL,
    pays VARCHAR(100) NOT NULL,
    secteur_activite VARCHAR(150),
    devise_fonctionnelle VARCHAR(10) NOT NULL DEFAULT 'XOF',
    capital_social DECIMAL(18,2) DEFAULT 0,
    date_entree_perimetre DATE NOT NULL,
    date_sortie_perimetre DATE NULL,
    statut ENUM('active','sortie') NOT NULL DEFAULT 'active',
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. PARTICIPATIONS (taux d'intérêt / de contrôle par filiale et exercice)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS participations;
CREATE TABLE participations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filiale_id INT NOT NULL,
    exercice_id INT NOT NULL,
    taux_interet DECIMAL(5,2) NOT NULL COMMENT 'Quote-part financière du groupe (%)',
    taux_controle DECIMAL(5,2) NOT NULL COMMENT 'Pourcentage de droits de vote (%)',
    methode_consolidation ENUM('integration_globale','integration_proportionnelle','mise_en_equivalence') NOT NULL,
    cours_cloture DECIMAL(12,6) NOT NULL DEFAULT 1 COMMENT 'Taux de change à la clôture',
    cours_moyen DECIMAL(12,6) NOT NULL DEFAULT 1 COMMENT 'Taux de change moyen de la période',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_filiale_exercice (filiale_id, exercice_id),
    CONSTRAINT fk_part_filiale FOREIGN KEY (filiale_id) REFERENCES filiales(id) ON DELETE CASCADE,
    CONSTRAINT fk_part_exercice FOREIGN KEY (exercice_id) REFERENCES exercices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. PLAN COMPTABLE (référentiel SYSCOHADA simplifié)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS plan_comptable;
CREATE TABLE plan_comptable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    libelle VARCHAR(200) NOT NULL,
    categorie ENUM('actif','passif','charge','produit','capitaux_propres') NOT NULL,
    poste_etat ENUM('bilan','resultat','cp') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. ETATS FINANCIERS DES FILIALES (saisie des comptes individuels)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS etats_financiers_filiale;
CREATE TABLE etats_financiers_filiale (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filiale_id INT NOT NULL,
    exercice_id INT NOT NULL,
    compte_id INT NOT NULL,
    montant_devise DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Montant en devise fonctionnelle de la filiale',
    montant_converti DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Montant converti en devise de consolidation',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_etat (filiale_id, exercice_id, compte_id),
    CONSTRAINT fk_etat_filiale FOREIGN KEY (filiale_id) REFERENCES filiales(id) ON DELETE CASCADE,
    CONSTRAINT fk_etat_exercice FOREIGN KEY (exercice_id) REFERENCES exercices(id) ON DELETE CASCADE,
    CONSTRAINT fk_etat_compte FOREIGN KEY (compte_id) REFERENCES plan_comptable(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. OPERATIONS RECIPROQUES (créances/dettes, ventes/achats, dividendes)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS operations_reciproques;
CREATE TABLE operations_reciproques (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exercice_id INT NOT NULL,
    filiale_source_id INT NOT NULL COMMENT 'Filiale émettrice / venderesse / distributrice',
    filiale_cible_id INT NOT NULL COMMENT 'Filiale bénéficiaire / acheteuse',
    type_operation ENUM('creance_dette','vente_achat','dividende') NOT NULL,
    montant DECIMAL(18,2) NOT NULL,
    description VARCHAR(255),
    statut ENUM('a_eliminer','eliminee') NOT NULL DEFAULT 'a_eliminer',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_or_exercice FOREIGN KEY (exercice_id) REFERENCES exercices(id) ON DELETE CASCADE,
    CONSTRAINT fk_or_source FOREIGN KEY (filiale_source_id) REFERENCES filiales(id) ON DELETE CASCADE,
    CONSTRAINT fk_or_cible FOREIGN KEY (filiale_cible_id) REFERENCES filiales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. MARGES INTERNES SUR STOCKS
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS marges_internes;
CREATE TABLE marges_internes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exercice_id INT NOT NULL,
    filiale_vendeuse_id INT NOT NULL,
    filiale_acheteuse_id INT NOT NULL,
    stock_final_devise DECIMAL(18,2) NOT NULL COMMENT 'Stock final chez la filiale acheteuse contenant la marge',
    taux_marge DECIMAL(5,2) NOT NULL COMMENT 'Taux de marge appliqué (%)',
    marge_a_eliminer DECIMAL(18,2) NOT NULL DEFAULT 0,
    taux_imposition DECIMAL(5,2) NOT NULL DEFAULT 0 COMMENT 'Pour effet d''impôt différé',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mi_exercice FOREIGN KEY (exercice_id) REFERENCES exercices(id) ON DELETE CASCADE,
    CONSTRAINT fk_mi_vendeuse FOREIGN KEY (filiale_vendeuse_id) REFERENCES filiales(id) ON DELETE CASCADE,
    CONSTRAINT fk_mi_acheteuse FOREIGN KEY (filiale_acheteuse_id) REFERENCES filiales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. GOODWILL (écarts d'acquisition)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS goodwill;
CREATE TABLE goodwill (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filiale_id INT NOT NULL UNIQUE,
    date_acquisition DATE NOT NULL,
    cout_acquisition DECIMAL(18,2) NOT NULL COMMENT 'Coût d''achat des titres',
    quote_part_actif_net_acquis DECIMAL(18,2) NOT NULL COMMENT 'Quote-part groupe dans l''actif net réévalué à la date d''acquisition',
    goodwill_calcule DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Peut être négatif (badwill)',
    duree_amortissement_annees INT NOT NULL DEFAULT 5,
    amortissement_cumule DECIMAL(18,2) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gw_filiale FOREIGN KEY (filiale_id) REFERENCES filiales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. INTERETS MINORITAIRES
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS interets_minoritaires;
CREATE TABLE interets_minoritaires (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filiale_id INT NOT NULL,
    exercice_id INT NOT NULL,
    capitaux_propres_filiale DECIMAL(18,2) NOT NULL DEFAULT 0,
    resultat_filiale DECIMAL(18,2) NOT NULL DEFAULT 0,
    quote_part_minoritaire_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
    interets_minoritaires_bilan DECIMAL(18,2) NOT NULL DEFAULT 0,
    interets_minoritaires_resultat DECIMAL(18,2) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_im (filiale_id, exercice_id),
    CONSTRAINT fk_im_filiale FOREIGN KEY (filiale_id) REFERENCES filiales(id) ON DELETE CASCADE,
    CONSTRAINT fk_im_exercice FOREIGN KEY (exercice_id) REFERENCES exercices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. ECARTS DE CONVERSION
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS ecarts_conversion;
CREATE TABLE ecarts_conversion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filiale_id INT NOT NULL,
    exercice_id INT NOT NULL,
    ecart_bilan DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Ecart de conversion actif/passif (cours clôture vs cours ouverture)',
    ecart_resultat DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Ecart lié au cours moyen vs cours clôture sur le résultat',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_ec (filiale_id, exercice_id),
    CONSTRAINT fk_ec_filiale FOREIGN KEY (filiale_id) REFERENCES filiales(id) ON DELETE CASCADE,
    CONSTRAINT fk_ec_exercice FOREIGN KEY (exercice_id) REFERENCES exercices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. ECRITURES DE CONSOLIDATION (journal des retraitements, traçabilité)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS ecritures_consolidation;
CREATE TABLE ecritures_consolidation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exercice_id INT NOT NULL,
    filiale_id INT NULL COMMENT 'NULL si écriture globale au niveau groupe',
    type_ecriture ENUM(
        'homogeneisation','elimination_creance_dette','elimination_ca_intragroupe',
        'elimination_marge_stock','elimination_dividende','constatation_goodwill',
        'amortissement_goodwill','interets_minoritaires','ecart_conversion'
    ) NOT NULL,
    compte_debit VARCHAR(200),
    compte_credit VARCHAR(200),
    montant DECIMAL(18,2) NOT NULL,
    justification TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ecr_exercice FOREIGN KEY (exercice_id) REFERENCES exercices(id) ON DELETE CASCADE,
    CONSTRAINT fk_ecr_filiale FOREIGN KEY (filiale_id) REFERENCES filiales(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. RESULTATS CONSOLIDES (snapshot calculé par le moteur, par compte)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS resultats_consolides;
CREATE TABLE resultats_consolides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exercice_id INT NOT NULL,
    compte_id INT NOT NULL,
    montant_consolide DECIMAL(18,2) NOT NULL DEFAULT 0,
    calcule_le DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_rc (exercice_id, compte_id),
    CONSTRAINT fk_rc_exercice FOREIGN KEY (exercice_id) REFERENCES exercices(id) ON DELETE CASCADE,
    CONSTRAINT fk_rc_compte FOREIGN KEY (compte_id) REFERENCES plan_comptable(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- DONNEES DE DEMONSTRATION
-- =====================================================================

-- Comptes utilisateurs (mot de passe pour les 3 comptes de démo : "Passer123!")
-- Hash généré avec password_hash('Passer123!', PASSWORD_DEFAULT)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, statut) VALUES
('Diop', 'Awa', 'admin@groupe-cca.sn', '$2b$12$08Q0JEq/bBKxc9molDCLYOjbY67nKc6Vw/tRcSEVFggzqvbt.ekIu', 'administrateur', 'actif'),
('Ndiaye', 'Moussa', 'controle@groupe-cca.sn', '$2b$12$08Q0JEq/bBKxc9molDCLYOjbY67nKc6Vw/tRcSEVFggzqvbt.ekIu', 'controleur_gestion', 'actif'),
('Fall', 'Ndeye', 'consultant@groupe-cca.sn', '$2b$12$08Q0JEq/bBKxc9molDCLYOjbY67nKc6Vw/tRcSEVFggzqvbt.ekIu', 'consultant', 'actif');

-- Exercices
INSERT INTO exercices (libelle, annee, date_debut, date_fin, devise_consolidation, statut) VALUES
('Exercice 2024', 2024, '2024-01-01', '2024-12-31', 'XOF', 'consolide'),
('Exercice 2025', 2025, '2025-01-01', '2025-12-31', 'XOF', 'ouvert');

-- Filiales
INSERT INTO filiales (code, nom, pays, secteur_activite, devise_fonctionnelle, capital_social, date_entree_perimetre, statut) VALUES
('MERE', 'Groupe Holding CCA SA', 'Sénégal', 'Holding', 'XOF', 500000000, '2018-01-01', 'active'),
('FIL-A', 'CCA Distribution SA', 'Sénégal', 'Distribution', 'XOF', 150000000, '2019-01-01', 'active'),
('FIL-B', 'CCA Industrie SARL', 'Côte d''Ivoire', 'Industrie agroalimentaire', 'XOF', 200000000, '2020-06-01', 'active'),
('FIL-C', 'CCA Logistics Ltd', 'Ghana', 'Transport et logistique', 'GHS', 40000000, '2021-03-01', 'active'),
('FIL-D', 'CCA Participations SA', 'Sénégal', 'Participation financière', 'XOF', 60000000, '2022-01-01', 'active');

-- Participations (méthode selon taux de contrôle)
INSERT INTO participations (filiale_id, exercice_id, taux_interet, taux_controle, methode_consolidation, cours_cloture, cours_moyen) VALUES
(2, 1, 90.00, 90.00, 'integration_globale', 1.000000, 1.000000),
(3, 1, 60.00, 60.00, 'integration_globale', 1.000000, 1.000000),
(4, 1, 50.00, 50.00, 'integration_proportionnelle', 4.400000, 4.350000),
(5, 1, 30.00, 30.00, 'mise_en_equivalence', 1.000000, 1.000000),
(2, 2, 90.00, 90.00, 'integration_globale', 1.000000, 1.000000),
(3, 2, 65.00, 65.00, 'integration_globale', 1.000000, 1.000000),
(4, 2, 50.00, 50.00, 'integration_proportionnelle', 4.550000, 4.480000),
(5, 2, 30.00, 30.00, 'mise_en_equivalence', 1.000000, 1.000000);

-- Plan comptable simplifié (bilan + résultat)
INSERT INTO plan_comptable (code, libelle, categorie, poste_etat) VALUES
('21', 'Immobilisations corporelles', 'actif', 'bilan'),
('26', 'Titres de participation', 'actif', 'bilan'),
('31', 'Stocks de marchandises', 'actif', 'bilan'),
('41', 'Clients', 'actif', 'bilan'),
('52', 'Banques', 'actif', 'bilan'),
('10', 'Capital social', 'capitaux_propres', 'bilan'),
('11', 'Réserves', 'capitaux_propres', 'bilan'),
('12', 'Résultat net de l''exercice', 'capitaux_propres', 'bilan'),
('16', 'Emprunts et dettes financières', 'passif', 'bilan'),
('40', 'Fournisseurs', 'passif', 'bilan'),
('70', 'Ventes', 'produit', 'resultat'),
('60', 'Achats consommés', 'charge', 'resultat'),
('61', 'Services extérieurs', 'charge', 'resultat'),
('66', 'Charges de personnel', 'charge', 'resultat'),
('68', 'Dotations aux amortissements', 'charge', 'resultat'),
('77', 'Produits financiers', 'produit', 'resultat'),
('87', 'Participation des travailleurs / IS', 'charge', 'resultat');

-- Etats financiers des filiales (exercice 2024, id=1) - données réalistes en devise locale
INSERT INTO etats_financiers_filiale (filiale_id, exercice_id, compte_id, montant_devise, montant_converti) VALUES
-- Mère (id 1)
(1, 1, 1, 320000000, 320000000), (1, 1, 2, 210000000, 210000000), (1, 1, 3, 40000000, 40000000),
(1, 1, 4, 95000000, 95000000), (1, 1, 5, 60000000, 60000000),
(1, 1, 6, 500000000, 500000000), (1, 1, 7, 120000000, 120000000), (1, 1, 8, 45000000, 45000000),
(1, 1, 9, 150000000, 150000000), (1, 1, 10, 60000000, 60000000),
(1, 1, 11, 380000000, 380000000), (1, 1, 12, 210000000, 210000000), (1, 1, 13, 40000000, 40000000),
(1, 1, 14, 55000000, 55000000), (1, 1, 15, 18000000, 18000000), (1, 1, 16, 12000000, 12000000), (1, 1, 17, 15000000, 15000000),
-- Filiale A (id 2)
(2, 1, 1, 180000000, 180000000), (2, 1, 3, 55000000, 55000000), (2, 1, 4, 70000000, 70000000), (2, 1, 5, 25000000, 25000000),
(2, 1, 6, 150000000, 150000000), (2, 1, 7, 40000000, 40000000), (2, 1, 8, 22000000, 22000000),
(2, 1, 9, 80000000, 80000000), (2, 1, 10, 78000000, 78000000),
(2, 1, 11, 280000000, 280000000), (2, 1, 12, 160000000, 160000000),
(2, 1, 14, 35000000, 35000000), (2, 1, 15, 10000000, 10000000), (2, 1, 16, 8000000, 8000000), (2, 1, 17, 9000000, 9000000),
-- Filiale B (id 3)
(3, 1, 1, 220000000, 220000000), (3, 1, 3, 60000000, 60000000), (3, 1, 4, 50000000, 50000000), (3, 1, 5, 30000000, 30000000),
(3, 1, 6, 200000000, 200000000), (3, 1, 7, 60000000, 60000000), (3, 1, 8, 30000000, 30000000),
(3, 1, 9, 55000000, 55000000), (3, 1, 10, 65000000, 65000000),
(3, 1, 11, 210000000, 210000000), (3, 1, 12, 140000000, 140000000),
(3, 1, 14, 28000000, 28000000), (3, 1, 15, 8000000, 8000000), (3, 1, 16, 6000000, 6000000), (3, 1, 17, 7000000, 7000000),
-- Filiale C (id 4, devise GHS -> convertie au cours cloture/moyen 4.4/4.35)
(4, 1, 1, 15000000, 66000000), (4, 1, 3, 3000000, 13200000), (4, 1, 4, 4000000, 17600000), (4, 1, 5, 2000000, 8800000),
(4, 1, 6, 40000000, 176000000), (4, 1, 7, 3000000, 13050000), (4, 1, 8, 2000000, 8700000),
(4, 1, 9, 5000000, 22000000), (4, 1, 10, 3000000, 13200000),
(4, 1, 11, 12000000, 52200000), (4, 1, 12, 5000000, 21750000),
(4, 1, 14, 2500000, 10875000), (4, 1, 15, 700000, 3045000), (4, 1, 16, 400000, 1740000), (4, 1, 17, 600000, 2610000),
-- Filiale D (id 5, MEE - seule le résultat/CP servent au calcul de la quote-part)
(5, 1, 1, 90000000, 90000000), (5, 1, 3, 10000000, 10000000), (5, 1, 4, 15000000, 15000000), (5, 1, 5, 12000000, 12000000),
(5, 1, 6, 60000000, 60000000), (5, 1, 7, 22000000, 22000000), (5, 1, 8, 10000000, 10000000),
(5, 1, 9, 15000000, 15000000), (5, 1, 10, 20000000, 20000000),
(5, 1, 11, 90000000, 90000000), (5, 1, 12, 30000000, 30000000),
(5, 1, 14, 12000000, 12000000), (5, 1, 15, 3000000, 3000000), (5, 1, 16, 2000000, 2000000), (5, 1, 17, 3000000, 3000000);

-- Opérations réciproques à éliminer (exercice 2024)
INSERT INTO operations_reciproques (exercice_id, filiale_source_id, filiale_cible_id, type_operation, montant, description, statut) VALUES
(1, 1, 2, 'creance_dette', 18000000, 'Compte courant Mère -> Filiale A', 'a_eliminer'),
(1, 2, 3, 'vente_achat', 45000000, 'Ventes de marchandises Filiale A vers Filiale B', 'a_eliminer'),
(1, 3, 1, 'dividende', 12000000, 'Dividendes versés par Filiale B à la Mère', 'a_eliminer'),
(1, 1, 4, 'creance_dette', 9500000, 'Avance de trésorerie Mère -> Filiale C', 'a_eliminer');

-- Marges internes sur stocks
INSERT INTO marges_internes (exercice_id, filiale_vendeuse_id, filiale_acheteuse_id, stock_final_devise, taux_marge, marge_a_eliminer, taux_imposition) VALUES
(1, 2, 3, 20000000, 25.00, 5000000, 25.00);

-- Goodwill
INSERT INTO goodwill (filiale_id, date_acquisition, cout_acquisition, quote_part_actif_net_acquis, goodwill_calcule, duree_amortissement_annees, amortissement_cumule) VALUES
(2, '2019-01-01', 145000000, 126000000, 19000000, 10, 9500000),
(3, '2020-06-01', 130000000, 120000000, 10000000, 10, 3000000);

-- Interets minoritaires (exercice 2024)
INSERT INTO interets_minoritaires (filiale_id, exercice_id, capitaux_propres_filiale, resultat_filiale, quote_part_minoritaire_pct, interets_minoritaires_bilan, interets_minoritaires_resultat) VALUES
(2, 1, 358000000, 78000000, 10.00, 35800000, 7800000),
(3, 1, 350000000, 90000000, 40.00, 140000000, 36000000);

-- Ecarts de conversion (Filiale C en GHS)
INSERT INTO ecarts_conversion (filiale_id, exercice_id, ecart_bilan, ecart_resultat) VALUES
(4, 1, 850000, 300000);
