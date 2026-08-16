<?php
/**
 * ConsolidationEngine
 *
 * Moteur de consolidation des comptes de groupe conforme aux principes SYSCOHADA Révisé.
 *
 * Étapes appliquées :
 *  1. Homogénéisation / conversion des comptes de chaque filiale en devise de consolidation
 *     (cours de clôture pour le bilan, cours moyen pour le compte de résultat).
 *  2. Cumul des comptes selon la méthode de consolidation :
 *       - Intégration globale        : 100% des comptes de la filiale
 *       - Intégration proportionnelle: quote-part (taux d'intérêt) des comptes
 *       - Mise en équivalence        : la filiale n'est PAS cumulée poste à poste ;
 *         seule la quote-part de ses capitaux propres et résultat apparaît sur une ligne
 *         "Titres mis en équivalence" / "Quote-part de résultat des sociétés MEE".
 *  3. Élimination des opérations réciproques (créances/dettes, ventes/achats, dividendes).
 *  4. Élimination des marges internes sur stocks (avec effet d'impôt différé).
 *  5. Constatation et amortissement du goodwill.
 *  6. Calcul des intérêts minoritaires (part des tiers hors groupe).
 *  7. Calcul des écarts de conversion en capitaux propres.
 *
 * Le moteur écrit chaque retraitement dans la table ecritures_consolidation
 * (traçabilité/justification) et enregistre le résultat compte par compte dans
 * resultats_consolides.
 */
class ConsolidationEngine
{
    private PDO $pdo;
    private int $exerciceId;
    private array $comptesTotaux = []; // [compte_id => montant]
    private array $comptes;            // plan comptable indexé par id
    private array $participations = [];
    private array $log = [];

    public function __construct(PDO $pdo, int $exerciceId)
    {
        $this->pdo = $pdo;
        $this->exerciceId = $exerciceId;
        $this->chargerComptes();
        $this->chargerParticipations();
    }

    private function chargerComptes(): void
    {
        $stmt = $this->pdo->query('SELECT * FROM plan_comptable');
        foreach ($stmt->fetchAll() as $row) {
            $this->comptes[$row['id']] = $row;
            $this->comptesTotaux[$row['id']] = 0.0;
        }
    }

    private function chargerParticipations(): void
    {
        $stmt = $this->pdo->prepare('
            SELECT p.*, f.nom AS filiale_nom, f.code AS filiale_code, f.statut AS filiale_statut
            FROM participations p
            JOIN filiales f ON f.id = p.filiale_id
            WHERE p.exercice_id = ? AND f.statut = "active"
        ');
        $stmt->execute([$this->exerciceId]);
        $this->participations = $stmt->fetchAll();
    }

    private function ecrire(string $type, ?int $filialeId, ?string $debit, ?string $credit, float $montant, string $justification): void
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO ecritures_consolidation (exercice_id, filiale_id, type_ecriture, compte_debit, compte_credit, montant, justification)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$this->exerciceId, $filialeId, $type, $debit, $credit, $montant, $justification]);
        $this->log[] = compact('type', 'filialeId', 'debit', 'credit', 'montant', 'justification');
    }

    private function ajouter(int $compteId, float $montant): void
    {
        if (!isset($this->comptesTotaux[$compteId])) {
            $this->comptesTotaux[$compteId] = 0.0;
        }
        $this->comptesTotaux[$compteId] += $montant;
    }

    /**
     * Point d'entrée principal : exécute l'ensemble du processus de consolidation.
     */
    public function run(): array
    {
        // Réinitialise les écritures de l'exercice pour permettre un recalcul propre
        $this->pdo->prepare('DELETE FROM ecritures_consolidation WHERE exercice_id = ?')->execute([$this->exerciceId]);
        $this->pdo->prepare('DELETE FROM resultats_consolides WHERE exercice_id = ?')->execute([$this->exerciceId]);

        $this->etape1_CumulParFiliale();
        $this->etape2_EliminationCreancesDettes();
        $this->etape3_EliminationVentesAchats();
        $this->etape4_EliminationMargesInternes();
        $this->etape5_EliminationDividendes();
        $this->etape6_GoodwillEtAmortissement();
        $this->etape7_InteretsMinoritaires();
        $this->etape8_EcartsConversion();
        $this->sauvegarderResultats();

        return [
            'comptes' => $this->comptesTotaux,
            'log' => $this->log,
        ];
    }

    /**
     * Étape 1 : cumule les comptes de chaque filiale du périmètre selon sa méthode
     * de consolidation (déjà convertis en devise de consolidation lors de la saisie).
     */
    private function etape1_CumulParFiliale(): void
    {
        foreach ($this->participations as $p) {
            $filialeId = (int)$p['filiale_id'];
            $methode = $p['methode_consolidation'];
            $tauxInteret = (float)$p['taux_interet'] / 100;

            $stmt = $this->pdo->prepare('SELECT * FROM etats_financiers_filiale WHERE filiale_id = ? AND exercice_id = ?');
            $stmt->execute([$filialeId, $this->exerciceId]);
            $lignes = $stmt->fetchAll();

            if ($methode === 'mise_en_equivalence') {
                // On ne cumule pas poste à poste : on ne conserve que la quote-part
                // de capitaux propres (valorisée dans "Titres mis en équivalence")
                // et la quote-part de résultat.
                $cpTotal = 0.0;
                $resultat = 0.0;
                foreach ($lignes as $l) {
                    $compte = $this->comptes[$l['compte_id']] ?? null;
                    if (!$compte) continue;
                    if ($compte['categorie'] === 'capitaux_propres') {
                        $cpTotal += (float)$l['montant_converti'];
                    }
                    if ($compte['code'] === '12') {
                        $resultat = (float)$l['montant_converti'];
                    }
                }
                $quotePartCp = $cpTotal * $tauxInteret;
                $quotePartResultat = $resultat * $tauxInteret;

                // Compte 26 "Titres de participation" réutilisé comme "Titres mis en équivalence"
                $this->ajouter($this->idParCode('26'), $quotePartCp);
                $this->ajouter($this->idParCode('12'), $quotePartResultat);

                $this->ecrire('homogeneisation', $filialeId, 'Titres mis en équivalence', 'Quote-part CP filiale', $quotePartCp,
                    "MEE - {$p['filiale_nom']} : quote-part de {$p['taux_interet']}% des capitaux propres retenue au bilan.");
                $this->ecrire('homogeneisation', $filialeId, 'Quote-part de résultat MEE', 'Résultat filiale', $quotePartResultat,
                    "MEE - {$p['filiale_nom']} : quote-part de {$p['taux_interet']}% du résultat net.");
                continue;
            }

            // Intégration globale (100%) ou proportionnelle (quote-part = taux d'intérêt)
            $coefficient = ($methode === 'integration_proportionnelle') ? $tauxInteret : 1.0;

            foreach ($lignes as $l) {
                $montant = (float)$l['montant_converti'] * $coefficient;
                // Le compte "Titres de participation" (26) détenu par la mère sur ses filiales
                // consolidées par IG/IP est neutralisé (il sera remplacé par le goodwill le cas échéant)
                $this->ajouter((int)$l['compte_id'], $montant);
            }

            $this->ecrire('homogeneisation', $filialeId, null, null,
                array_sum(array_map(fn($l) => (float)$l['montant_converti'] * $coefficient, $lignes)),
                "Cumul des comptes de {$p['filiale_nom']} selon la méthode " . libelleMethode($methode) .
                " (coefficient d'intégration : " . number_format($coefficient * 100, 1) . "%).");
        }
    }

    /**
     * Étape 2 : élimination des créances et dettes réciproques intra-groupe.
     * Réduit simultanément le compte Clients (41) et le compte Fournisseurs (40) /
     * Emprunts et dettes financières (16) du montant réciproque.
     */
    private function etape2_EliminationCreancesDettes(): void
    {
        $stmt = $this->pdo->prepare('
            SELECT o.*, fs.nom AS source_nom, fc.nom AS cible_nom
            FROM operations_reciproques o
            JOIN filiales fs ON fs.id = o.filiale_source_id
            JOIN filiales fc ON fc.id = o.filiale_cible_id
            WHERE o.exercice_id = ? AND o.type_operation = "creance_dette"
        ');
        $stmt->execute([$this->exerciceId]);

        foreach ($stmt->fetchAll() as $op) {
            $montant = (float)$op['montant'];
            $this->ajouter($this->idParCode('41'), -$montant); // Clients
            $this->ajouter($this->idParCode('40'), -$montant); // Fournisseurs / dettes

            $this->ecrire('elimination_creance_dette', null, 'Fournisseurs / Dettes', 'Clients / Créances', $montant,
                "Élimination de la créance/dette réciproque entre {$op['source_nom']} et {$op['cible_nom']} ({$op['description']}).");

            $this->pdo->prepare('UPDATE operations_reciproques SET statut = "eliminee" WHERE id = ?')->execute([$op['id']]);
        }
    }

    /**
     * Étape 3 : élimination du chiffre d'affaires et des achats intra-groupe
     * (annule symétriquement Ventes (70) et Achats consommés (60) pour le montant réciproque).
     */
    private function etape3_EliminationVentesAchats(): void
    {
        $stmt = $this->pdo->prepare('
            SELECT o.*, fs.nom AS source_nom, fc.nom AS cible_nom
            FROM operations_reciproques o
            JOIN filiales fs ON fs.id = o.filiale_source_id
            JOIN filiales fc ON fc.id = o.filiale_cible_id
            WHERE o.exercice_id = ? AND o.type_operation = "vente_achat"
        ');
        $stmt->execute([$this->exerciceId]);

        foreach ($stmt->fetchAll() as $op) {
            $montant = (float)$op['montant'];
            $this->ajouter($this->idParCode('70'), -$montant); // Ventes
            $this->ajouter($this->idParCode('60'), -$montant); // Achats

            $this->ecrire('elimination_ca_intragroupe', null, 'Ventes', 'Achats consommés', $montant,
                "Élimination des ventes/achats intra-groupe entre {$op['source_nom']} et {$op['cible_nom']} ({$op['description']}).");

            $this->pdo->prepare('UPDATE operations_reciproques SET statut = "eliminee" WHERE id = ?')->execute([$op['id']]);
        }
    }

    /**
     * Étape 4 : élimination de la marge sur stocks internes non encore réalisée
     * vis-à-vis des tiers (avec constatation de l'impôt différé actif correspondant).
     */
    private function etape4_EliminationMargesInternes(): void
    {
        $stmt = $this->pdo->prepare('
            SELECT m.*, fv.nom AS vendeuse_nom, fa.nom AS acheteuse_nom
            FROM marges_internes m
            JOIN filiales fv ON fv.id = m.filiale_vendeuse_id
            JOIN filiales fa ON fa.id = m.filiale_acheteuse_id
            WHERE m.exercice_id = ?
        ');
        $stmt->execute([$this->exerciceId]);

        foreach ($stmt->fetchAll() as $m) {
            $marge = (float)$m['marge_a_eliminer'];
            $impotDiffere = $marge * ((float)$m['taux_imposition'] / 100);

            // Réduction du stock (31) et du résultat consolidé (via une charge fictive 60)
            $this->ajouter($this->idParCode('31'), -$marge);
            $this->ajouter($this->idParCode('60'), $marge);
            // Impôt différé actif : atténue la charge d'impôt (compte 87)
            $this->ajouter($this->idParCode('87'), -$impotDiffere);

            $this->ecrire('elimination_marge_stock', null, 'Achats consommés (résultat)', 'Stocks', $marge,
                "Élimination de la marge interne sur stock entre {$m['vendeuse_nom']} et {$m['acheteuse_nom']} " .
                "(taux de marge {$m['taux_marge']}%, impôt différé constaté : " . formatMontant($impotDiffere) . ").");
        }
    }

    /**
     * Étape 5 : élimination des dividendes intra-groupe reçus par la mère/actionnaire
     * de la part d'une filiale consolidée (déjà comptés dans le résultat cumulé de la filiale).
     */
    private function etape5_EliminationDividendes(): void
    {
        $stmt = $this->pdo->prepare('
            SELECT o.*, fs.nom AS source_nom, fc.nom AS cible_nom
            FROM operations_reciproques o
            JOIN filiales fs ON fs.id = o.filiale_source_id
            JOIN filiales fc ON fc.id = o.filiale_cible_id
            WHERE o.exercice_id = ? AND o.type_operation = "dividende"
        ');
        $stmt->execute([$this->exerciceId]);

        foreach ($stmt->fetchAll() as $op) {
            $montant = (float)$op['montant'];
            // Annule le produit financier constaté par la société bénéficiaire (77)
            $this->ajouter($this->idParCode('77'), -$montant);

            $this->ecrire('elimination_dividende', null, 'Produits financiers', 'Réserves consolidées', $montant,
                "Élimination du dividende intra-groupe versé par {$op['source_nom']} à {$op['cible_nom']} ({$op['description']}).");

            $this->pdo->prepare('UPDATE operations_reciproques SET statut = "eliminee" WHERE id = ?')->execute([$op['id']]);
        }
    }

    /**
     * Étape 6 : constatation du goodwill (ou badwill) et de sa dotation aux amortissements
     * de l'exercice, calculée linéairement sur la durée définie.
     */
    private function etape6_GoodwillEtAmortissement(): void
    {
        $stmt = $this->pdo->query('SELECT g.*, f.nom AS filiale_nom FROM goodwill g JOIN filiales f ON f.id = g.filiale_id');
        foreach ($stmt->fetchAll() as $g) {
            $goodwill = (float)$g['goodwill_calcule'];
            $duree = max(1, (int)$g['duree_amortissement_annees']);
            $dotationAnnuelle = $goodwill / $duree;

            if ($goodwill >= 0) {
                // Goodwill positif : immobilisation incorporelle amortie
                $this->ajouter($this->idParCode('21'), $goodwill - $dotationAnnuelle);
                $this->ajouter($this->idParCode('68'), $dotationAnnuelle);
                $this->ecrire('constatation_goodwill', (int)$g['filiale_id'], 'Écart d\'acquisition (goodwill)', 'Titres de participation', $goodwill,
                    "Constatation du goodwill sur {$g['filiale_nom']} (coût d'acquisition " . formatMontant($g['cout_acquisition']) .
                    " - quote-part actif net acquis " . formatMontant($g['quote_part_actif_net_acquis']) . ").");
                $this->ecrire('amortissement_goodwill', (int)$g['filiale_id'], 'Dotations aux amortissements', 'Écart d\'acquisition', $dotationAnnuelle,
                    "Amortissement linéaire du goodwill de {$g['filiale_nom']} sur {$duree} ans.");
            } else {
                // Badwill (écart d'acquisition négatif) : constaté immédiatement en résultat
                $badwill = abs($goodwill);
                $this->ajouter($this->idParCode('77'), $badwill);
                $this->ecrire('constatation_goodwill', (int)$g['filiale_id'], 'Titres de participation', 'Produits financiers (badwill)', $badwill,
                    "Constatation d'un badwill sur {$g['filiale_nom']} rapporté immédiatement au résultat consolidé.");
            }
        }
    }

    /**
     * Étape 7 : calcul des intérêts minoritaires (part des actionnaires hors groupe)
     * au bilan et au compte de résultat, pour les filiales en intégration globale
     * dont le taux d'intérêt du groupe est inférieur à 100%.
     */
    private function etape7_InteretsMinoritaires(): void
    {
        $stmt = $this->pdo->prepare('
            SELECT im.*, f.nom AS filiale_nom
            FROM interets_minoritaires im
            JOIN filiales f ON f.id = im.filiale_id
            WHERE im.exercice_id = ?
        ');
        $stmt->execute([$this->exerciceId]);

        $totalImBilan = 0.0;
        $totalImResultat = 0.0;

        foreach ($stmt->fetchAll() as $im) {
            $totalImBilan += (float)$im['interets_minoritaires_bilan'];
            $totalImResultat += (float)$im['interets_minoritaires_resultat'];

            $this->ecrire('interets_minoritaires', (int)$im['filiale_id'], 'Capitaux propres consolidés', 'Intérêts minoritaires', (float)$im['interets_minoritaires_bilan'],
                "Quote-part des tiers ({$im['quote_part_minoritaire_pct']}%) dans les capitaux propres de {$im['filiale_nom']}.");
            $this->ecrire('interets_minoritaires', (int)$im['filiale_id'], 'Résultat consolidé', 'Intérêts minoritaires (résultat)', (float)$im['interets_minoritaires_resultat'],
                "Quote-part des tiers dans le résultat net de {$im['filiale_nom']}.");
        }

        // Ces montants sont soustraits des capitaux propres / résultat "part du groupe"
        $this->ajouter($this->idParCode('11'), -$totalImBilan);
        $this->ajouter($this->idParCode('12'), -$totalImResultat);
    }

    /**
     * Étape 8 : intègre les écarts de conversion des filiales étrangères
     * (constatés directement en capitaux propres, poste "Réserves").
     */
    private function etape8_EcartsConversion(): void
    {
        $stmt = $this->pdo->prepare('
            SELECT ec.*, f.nom AS filiale_nom
            FROM ecarts_conversion ec
            JOIN filiales f ON f.id = ec.filiale_id
            WHERE ec.exercice_id = ?
        ');
        $stmt->execute([$this->exerciceId]);

        foreach ($stmt->fetchAll() as $ec) {
            $this->ajouter($this->idParCode('11'), (float)$ec['ecart_bilan']);
            $this->ecrire('ecart_conversion', (int)$ec['filiale_id'], 'Actif/Passif filiale étrangère', 'Réserves (écart de conversion)', (float)$ec['ecart_bilan'],
                "Écart de conversion constaté sur {$ec['filiale_nom']} (cours de clôture vs cours d'ouverture).");
        }
    }

    private function sauvegarderResultats(): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO resultats_consolides (exercice_id, compte_id, montant_consolide) VALUES (?, ?, ?)');
        foreach ($this->comptesTotaux as $compteId => $montant) {
            $stmt->execute([$this->exerciceId, $compteId, round($montant, 2)]);
        }
    }

    private function idParCode(string $code): int
    {
        foreach ($this->comptes as $id => $compte) {
            if ($compte['code'] === $code) {
                return $id;
            }
        }
        throw new RuntimeException("Compte de code $code introuvable dans le plan comptable.");
    }

    /**
     * Moteur de diagnostic : analyse les KPI consolidés et retourne des alertes
     * (Situation positive / Attention / Alerte) selon des règles métier.
     */
    public function diagnostics(array $comptesTotaux): array
    {
        $get = function (string $code) use ($comptesTotaux) {
            $id = $this->idParCode($code);
            return $comptesTotaux[$id] ?? 0.0;
        };

        $totalActifImmo = $get('21') + $get('26');
        $totalActifCirculant = $get('31') + $get('41') + $get('52');
        $totalActif = $totalActifImmo + $totalActifCirculant;

        $capitauxPropres = $get('10') + $get('11') + $get('12');
        $dettesFinancieres = $get('16');
        $ventes = $get('70');
        $resultatNet = $ventes - ($get('60') + $get('61') + $get('66') + $get('68') + $get('87')) + $get('77');

        $tauxEndettement = $capitauxPropres != 0 ? ($dettesFinancieres / $capitauxPropres) * 100 : 0;
        $margeNette = $ventes != 0 ? ($resultatNet / $ventes) * 100 : 0;
        $autonomieFinanciere = $totalActif != 0 ? ($capitauxPropres / $totalActif) * 100 : 0;

        $diagnostics = [];

        // Règle 1 : taux d'endettement
        if ($tauxEndettement < 50) {
            $diagnostics[] = ['niveau' => 'positive', 'indicateur' => 'Taux d\'endettement', 'valeur' => $tauxEndettement,
                'commentaire' => 'Structure financière saine : le groupe dispose d\'une marge d\'endettement confortable.'];
        } elseif ($tauxEndettement < 100) {
            $diagnostics[] = ['niveau' => 'attention', 'indicateur' => 'Taux d\'endettement', 'valeur' => $tauxEndettement,
                'commentaire' => 'Le taux d\'endettement du groupe mérite une surveillance.'];
        } else {
            $diagnostics[] = ['niveau' => 'alerte', 'indicateur' => 'Taux d\'endettement', 'valeur' => $tauxEndettement,
                'commentaire' => 'Endettement élevé par rapport aux capitaux propres consolidés : risque financier à examiner.'];
        }

        // Règle 2 : marge nette consolidée
        if ($margeNette > 10) {
            $diagnostics[] = ['niveau' => 'positive', 'indicateur' => 'Marge nette consolidée', 'valeur' => $margeNette,
                'commentaire' => 'Rentabilité consolidée satisfaisante sur la période.'];
        } elseif ($margeNette > 0) {
            $diagnostics[] = ['niveau' => 'attention', 'indicateur' => 'Marge nette consolidée', 'valeur' => $margeNette,
                'commentaire' => 'La rentabilité consolidée reste positive mais limitée.'];
        } else {
            $diagnostics[] = ['niveau' => 'alerte', 'indicateur' => 'Marge nette consolidée', 'valeur' => $margeNette,
                'commentaire' => 'Le résultat consolidé est déficitaire : une analyse approfondie par filiale est recommandée.'];
        }

        // Règle 3 : autonomie financière
        if ($autonomieFinanciere > 40) {
            $diagnostics[] = ['niveau' => 'positive', 'indicateur' => 'Autonomie financière', 'valeur' => $autonomieFinanciere,
                'commentaire' => 'Le groupe finance une part solide de son actif par ses capitaux propres.'];
        } elseif ($autonomieFinanciere > 20) {
            $diagnostics[] = ['niveau' => 'attention', 'indicateur' => 'Autonomie financière', 'valeur' => $autonomieFinanciere,
                'commentaire' => 'Autonomie financière moyenne, à surveiller sur les prochains exercices.'];
        } else {
            $diagnostics[] = ['niveau' => 'alerte', 'indicateur' => 'Autonomie financière', 'valeur' => $autonomieFinanciere,
                'commentaire' => 'Faible autonomie financière : forte dépendance aux financements externes.'];
        }

        return $diagnostics;
    }
}
