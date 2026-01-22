-- ============================================
-- GMAO - Système de Gestion de Maintenance
-- Base de données pour hôpital
-- Compatible phpMyAdmin
-- ============================================

-- Suppression de la base si elle existe
DROP DATABASE IF EXISTS gmao;

-- Création de la base de données
CREATE DATABASE gmao CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Utilisation de la base
USE gmao;

-- ============================================
-- TABLE: personne
-- Gestion des utilisateurs du système
-- ============================================
CREATE TABLE personne (
    id_personne INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    role ENUM('administrateur', 'technicien', 'utilisateur') NOT NULL DEFAULT 'utilisateur',
    service VARCHAR(100),
    actif TINYINT(1) DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion DATETIME NULL
) ENGINE=InnoDB;

-- ============================================
-- TABLE: inventaire
-- Gestion des équipements médicaux
-- ============================================
CREATE TABLE inventaire (
    id_equipement INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(200) NOT NULL,
    numero_serie VARCHAR(100) UNIQUE,
    numero_inventaire VARCHAR(50) UNIQUE,
    categorie ENUM('imagerie', 'laboratoire', 'chirurgie', 'reanimation', 'diagnostic', 'sterilisation', 'autre') NOT NULL,
    marque VARCHAR(100),
    modele VARCHAR(100),
    fournisseur VARCHAR(200),
    localisation VARCHAR(200) NOT NULL,
    service VARCHAR(100),
    date_acquisition DATE,
    date_mise_service DATE,
    date_fin_garantie DATE,
    prix_acquisition DECIMAL(12, 2),
    etat ENUM('en_service', 'en_panne', 'en_maintenance', 'reforme', 'stock') NOT NULL DEFAULT 'en_service',
    criticite ENUM('critique', 'majeur', 'mineur') DEFAULT 'mineur',
    observations TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLE: demande_intervention
-- Gestion des demandes d'intervention (DT)
-- ============================================
CREATE TABLE demande_intervention (
    id_demande INT AUTO_INCREMENT PRIMARY KEY,
    numero_demande VARCHAR(50) UNIQUE,
    id_demandeur INT NOT NULL,
    id_equipement INT NOT NULL,
    id_technicien INT NULL,
    description TEXT NOT NULL,
    type_maintenance ENUM('corrective', 'preventive') NOT NULL DEFAULT 'corrective',
    type_intervention ENUM('interne', 'externe') DEFAULT 'interne',
    priorite ENUM('basse', 'normale', 'haute', 'urgente') NOT NULL DEFAULT 'normale',
    statut ENUM('nouvelle', 'en_cours', 'en_attente_pieces', 'terminee', 'annulee') NOT NULL DEFAULT 'nouvelle',
    date_demande DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_prise_en_charge DATETIME NULL,
    date_resolution DATETIME NULL,
    rapport_intervention TEXT,
    pieces_utilisees TEXT,
    cout_intervention DECIMAL(10, 2),
    observations TEXT
) ENGINE=InnoDB;

-- ============================================
-- TABLE: historique
-- Historique de maintenance des équipements
-- ============================================
CREATE TABLE historique (
    id_historique INT AUTO_INCREMENT PRIMARY KEY,
    id_equipement INT NOT NULL,
    id_intervention INT NULL,
    type_maintenance ENUM('corrective', 'preventive', 'installation', 'controle') NOT NULL,
    description TEXT NOT NULL,
    date_intervention DATE NOT NULL,
    technicien_nom VARCHAR(200),
    prestataire_externe VARCHAR(200),
    pieces_changees TEXT,
    cout DECIMAL(10, 2),
    duree_intervention INT COMMENT 'Durée en minutes',
    resultat ENUM('succes', 'echec', 'partiel') DEFAULT 'succes',
    observations TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLE: pv_reception
-- Procès-verbal de réception des équipements
-- ============================================
CREATE TABLE pv_reception (
    id_pv INT AUTO_INCREMENT PRIMARY KEY,
    id_equipement INT NOT NULL,
    numero_pv VARCHAR(50) UNIQUE,
    date_reception DATE NOT NULL,
    fournisseur VARCHAR(200),
    numero_bon_livraison VARCHAR(100),
    numero_facture VARCHAR(100),
    conformite ENUM('conforme', 'non_conforme', 'reserve') NOT NULL,
    observations TEXT,
    receptionnaire_nom VARCHAR(200),
    id_receptionnaire INT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- FOREIGN KEYS
-- ============================================
ALTER TABLE demande_intervention
    ADD CONSTRAINT fk_demande_demandeur 
        FOREIGN KEY (id_demandeur) REFERENCES personne(id_personne) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_demande_equipement 
        FOREIGN KEY (id_equipement) REFERENCES inventaire(id_equipement) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_demande_technicien 
        FOREIGN KEY (id_technicien) REFERENCES personne(id_personne) ON DELETE SET NULL;

ALTER TABLE historique
    ADD CONSTRAINT fk_historique_equipement 
        FOREIGN KEY (id_equipement) REFERENCES inventaire(id_equipement) ON DELETE CASCADE,
    ADD CONSTRAINT fk_historique_intervention 
        FOREIGN KEY (id_intervention) REFERENCES demande_intervention(id_demande) ON DELETE SET NULL;

ALTER TABLE pv_reception
    ADD CONSTRAINT fk_pv_equipement 
        FOREIGN KEY (id_equipement) REFERENCES inventaire(id_equipement) ON DELETE CASCADE,
    ADD CONSTRAINT fk_pv_receptionnaire 
        FOREIGN KEY (id_receptionnaire) REFERENCES personne(id_personne) ON DELETE SET NULL;

-- ============================================
-- INDEX pour optimisation
-- ============================================
CREATE INDEX idx_inventaire_etat ON inventaire(etat);
CREATE INDEX idx_inventaire_categorie ON inventaire(categorie);
CREATE INDEX idx_inventaire_localisation ON inventaire(localisation);
CREATE INDEX idx_demande_statut ON demande_intervention(statut);
CREATE INDEX idx_demande_date ON demande_intervention(date_demande);
CREATE INDEX idx_historique_date ON historique(date_intervention);

-- ============================================
-- INSERTIONS: PERSONNES (Données marocaines)
-- Mot de passe par défaut: 123456 (hashé)
-- ============================================
INSERT INTO personne (nom, prenom, email, mot_de_passe, telephone, role, service) VALUES
-- Administrateurs
('Bennani', 'Youssef', 'y.bennani@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0661234567', 'administrateur', 'Service Biomédical'),
('El Amrani', 'Fatima', 'f.elamrani@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0662345678', 'administrateur', 'Direction Technique'),

-- Techniciens
('Chakir', 'Mohammed', 'm.chakir@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0663456789', 'technicien', 'Service Biomédical'),
('Ouazzani', 'Ahmed', 'a.ouazzani@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0664567890', 'technicien', 'Service Biomédical'),
('Berrada', 'Karim', 'k.berrada@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0665678901', 'technicien', 'Service Biomédical'),
('Tazi', 'Omar', 'o.tazi@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0666789012', 'technicien', 'Maintenance Générale'),

-- Utilisateurs (Personnel médical)
('Alaoui', 'Sanaa', 's.alaoui@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0667890123', 'utilisateur', 'Radiologie'),
('Fassi', 'Nadia', 'n.fassi@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0668901234', 'utilisateur', 'Laboratoire'),
('Idrissi', 'Rachid', 'r.idrissi@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0669012345', 'utilisateur', 'Bloc Opératoire'),
('Kettani', 'Leila', 'l.kettani@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0670123456', 'utilisateur', 'Réanimation'),
('Benkirane', 'Hassan', 'h.benkirane@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0671234567', 'utilisateur', 'Urgences'),
('Zniber', 'Amina', 'a.zniber@hopital-rabat.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0672345678', 'utilisateur', 'Cardiologie');

-- ============================================
-- INSERTIONS: INVENTAIRE (Équipements médicaux)
-- ============================================
INSERT INTO inventaire (nom, numero_serie, numero_inventaire, categorie, marque, modele, fournisseur, localisation, service, date_acquisition, date_mise_service, date_fin_garantie, prix_acquisition, etat, criticite, observations) VALUES
-- Imagerie
('Scanner CT 64 coupes', 'CT-2023-001542', 'INV-IMG-001', 'imagerie', 'Siemens', 'SOMATOM go.Top', 'Siemens Healthineers Maroc', 'Bâtiment A - RDC', 'Radiologie', '2023-01-15', '2023-02-01', '2026-01-15', 2500000.00, 'en_service', 'critique', 'Équipement principal du service radiologie'),
('IRM 1.5 Tesla', 'MR-2022-008976', 'INV-IMG-002', 'imagerie', 'GE Healthcare', 'SIGNA Explorer', 'GE Healthcare Maroc', 'Bâtiment A - Sous-sol', 'Radiologie', '2022-06-20', '2022-07-15', '2025-06-20', 3800000.00, 'en_service', 'critique', 'IRM haute résolution'),
('Échographe portable', 'US-2024-003214', 'INV-IMG-003', 'imagerie', 'Philips', 'Lumify', 'Philips Maroc', 'Bâtiment B - 2ème étage', 'Urgences', '2024-03-10', '2024-03-15', '2027-03-10', 85000.00, 'en_service', 'majeur', 'Échographe mobile pour urgences'),
('Radiographie numérique', 'XR-2023-005678', 'INV-IMG-004', 'imagerie', 'Carestream', 'DRX-Evolution', 'Carestream Maroc', 'Bâtiment A - RDC', 'Radiologie', '2023-05-22', '2023-06-01', '2026-05-22', 450000.00, 'en_service', 'majeur', 'Système DR fixe'),
('Mammographe numérique', 'MAM-2023-002341', 'INV-IMG-005', 'imagerie', 'Hologic', 'Selenia Dimensions', 'Hologic Maroc', 'Bâtiment A - 1er étage', 'Radiologie', '2023-08-15', '2023-09-01', '2026-08-15', 680000.00, 'en_service', 'critique', 'Dépistage cancer du sein'),

-- Laboratoire
('Automate hématologie', 'HEM-2024-001234', 'INV-LAB-001', 'laboratoire', 'Sysmex', 'XN-1000', 'Sysmex Maroc', 'Bâtiment C - RDC', 'Laboratoire', '2024-01-10', '2024-01-20', '2027-01-10', 320000.00, 'en_service', 'critique', 'Numération formule sanguine'),
('Analyseur biochimie', 'BIO-2023-007654', 'INV-LAB-002', 'laboratoire', 'Roche', 'Cobas c311', 'Roche Diagnostics Maroc', 'Bâtiment C - RDC', 'Laboratoire', '2023-04-05', '2023-04-15', '2026-04-05', 280000.00, 'en_service', 'critique', 'Analyses biochimiques'),
('Centrifugeuse', 'CEN-2022-003456', 'INV-LAB-003', 'laboratoire', 'Eppendorf', '5804R', 'Eppendorf Maroc', 'Bâtiment C - RDC', 'Laboratoire', '2022-11-20', '2022-11-25', '2024-11-20', 45000.00, 'en_service', 'mineur', 'Garantie expirée'),
('Microscope optique', 'MIC-2023-008765', 'INV-LAB-004', 'laboratoire', 'Olympus', 'CX43', 'Olympus Maroc', 'Bâtiment C - RDC', 'Laboratoire', '2023-02-28', '2023-03-05', '2026-02-28', 35000.00, 'en_service', 'mineur', 'Microscope standard'),

-- Chirurgie
('Table opératoire électrique', 'TOP-2023-004567', 'INV-CHI-001', 'chirurgie', 'Maquet', 'Magnus', 'Getinge Maroc', 'Bâtiment B - Bloc Op. Salle 1', 'Bloc Opératoire', '2023-03-15', '2023-04-01', '2028-03-15', 520000.00, 'en_service', 'critique', 'Table multifonction'),
('Bistouri électrique', 'BIS-2024-002345', 'INV-CHI-002', 'chirurgie', 'Erbe', 'VIO 300D', 'Erbe Maroc', 'Bâtiment B - Bloc Op. Salle 1', 'Bloc Opératoire', '2024-02-10', '2024-02-15', '2027-02-10', 95000.00, 'en_service', 'majeur', 'Électrochirurgie'),
('Colonne laparoscopie', 'LAP-2023-006789', 'INV-CHI-003', 'chirurgie', 'Karl Storz', 'IMAGE1 S', 'Karl Storz Maroc', 'Bâtiment B - Bloc Op. Salle 2', 'Bloc Opératoire', '2023-07-20', '2023-08-01', '2026-07-20', 850000.00, 'en_service', 'critique', 'Chirurgie mini-invasive'),
('Éclairage opératoire LED', 'ECL-2023-001122', 'INV-CHI-004', 'chirurgie', 'Trumpf', 'TruLight 5500', 'Trumpf Medical Maroc', 'Bâtiment B - Bloc Op. Salle 1', 'Bloc Opératoire', '2023-03-15', '2023-04-01', '2028-03-15', 180000.00, 'en_service', 'majeur', 'Plafonnier LED'),

-- Réanimation
('Ventilateur soins intensifs', 'VEN-2024-003456', 'INV-REA-001', 'reanimation', 'Dräger', 'Evita V500', 'Dräger Maroc', 'Bâtiment B - Réanimation', 'Réanimation', '2024-01-05', '2024-01-15', '2029-01-05', 420000.00, 'en_service', 'critique', 'Ventilation artificielle'),
('Moniteur multiparamétrique', 'MON-2023-007890', 'INV-REA-002', 'reanimation', 'Philips', 'IntelliVue MX800', 'Philips Maroc', 'Bâtiment B - Réanimation', 'Réanimation', '2023-09-10', '2023-09-20', '2026-09-10', 180000.00, 'en_service', 'critique', 'Surveillance continue'),
('Pousse-seringue électrique', 'PSE-2024-001234', 'INV-REA-003', 'reanimation', 'B.Braun', 'Perfusor Space', 'B.Braun Maroc', 'Bâtiment B - Réanimation', 'Réanimation', '2024-02-20', '2024-02-25', '2027-02-20', 12000.00, 'en_service', 'majeur', 'Perfusion continue'),
('Défibrillateur', 'DEF-2023-005678', 'INV-REA-004', 'reanimation', 'Zoll', 'R Series', 'Zoll Maroc', 'Bâtiment B - Réanimation', 'Réanimation', '2023-06-15', '2023-06-20', '2028-06-15', 85000.00, 'en_service', 'critique', 'Défibrillation cardiaque'),

-- Diagnostic
('ECG 12 dérivations', 'ECG-2024-002345', 'INV-DIA-001', 'diagnostic', 'GE Healthcare', 'MAC 2000', 'GE Healthcare Maroc', 'Bâtiment A - Cardiologie', 'Cardiologie', '2024-03-01', '2024-03-05', '2027-03-01', 45000.00, 'en_service', 'majeur', 'Électrocardiogramme'),
('Oxymètre de pouls', 'OXY-2024-003456', 'INV-DIA-002', 'diagnostic', 'Masimo', 'Rad-97', 'Masimo Maroc', 'Bâtiment B - Urgences', 'Urgences', '2024-04-10', '2024-04-12', '2027-04-10', 15000.00, 'en_service', 'mineur', 'SpO2'),
('Tensiomètre automatique', 'TEN-2023-001234', 'INV-DIA-003', 'diagnostic', 'Omron', 'HBP-1320', 'Omron Maroc', 'Bâtiment A - Consultations', 'Consultations', '2023-12-05', '2023-12-10', '2025-12-05', 8000.00, 'en_service', 'mineur', 'Pression artérielle'),

-- Stérilisation
('Autoclave vapeur', 'AUT-2022-004567', 'INV-STE-001', 'sterilisation', 'Getinge', 'GSS 6713', 'Getinge Maroc', 'Bâtiment D - Stérilisation', 'Stérilisation', '2022-08-10', '2022-09-01', '2025-08-10', 380000.00, 'en_service', 'critique', 'Stérilisation instruments'),
('Soudeuse sachets', 'SOU-2023-002345', 'INV-STE-002', 'sterilisation', 'Hawo', 'HD 680 DE', 'Hawo Maroc', 'Bâtiment D - Stérilisation', 'Stérilisation', '2023-05-15', '2023-05-20', '2025-05-15', 12000.00, 'en_service', 'mineur', 'Emballage stérile'),

-- Équipements en panne ou maintenance
('Échographe Doppler', 'DOP-2021-006789', 'INV-IMG-006', 'imagerie', 'Mindray', 'DC-70', 'Mindray Maroc', 'Bâtiment A - Cardiologie', 'Cardiologie', '2021-04-20', '2021-05-01', '2024-04-20', 195000.00, 'en_panne', 'majeur', 'Sonde défectueuse - attente pièce'),
('Aspirateur chirurgical', 'ASP-2020-001234', 'INV-CHI-005', 'chirurgie', 'Medela', 'Dominant 50', 'Medela Maroc', 'Bâtiment B - Bloc Op.', 'Bloc Opératoire', '2020-09-10', '2020-09-15', '2022-09-10', 25000.00, 'en_maintenance', 'mineur', 'Révision préventive en cours');

-- ============================================
-- INSERTIONS: DEMANDES D'INTERVENTION
-- ============================================
INSERT INTO demande_intervention (numero_demande, id_demandeur, id_equipement, id_technicien, description, type_maintenance, type_intervention, priorite, statut, date_demande, date_prise_en_charge, date_resolution, rapport_intervention, cout_intervention) VALUES
-- Demandes terminées
('DT-2024-001', 7, 3, 3, 'Image floue sur échographe portable, difficultés de diagnostic aux urgences', 'corrective', 'interne', 'haute', 'terminee', '2024-06-15 08:30:00', '2024-06-15 10:00:00', '2024-06-15 14:30:00', 'Nettoyage sonde + recalibration effectués. Équipement fonctionnel.', 500.00),
('DT-2024-002', 8, 8, 4, 'Centrifugeuse fait un bruit anormal pendant le fonctionnement', 'corrective', 'interne', 'normale', 'terminee', '2024-06-20 09:15:00', '2024-06-20 14:00:00', '2024-06-21 11:00:00', 'Roulement usé remplacé. Test OK.', 1200.00),
('DT-2024-003', 10, 15, 3, 'Moniteur multiparamétrique affiche erreur capteur SpO2', 'corrective', 'interne', 'haute', 'terminee', '2024-07-02 07:45:00', '2024-07-02 08:30:00', '2024-07-02 10:15:00', 'Câble capteur défectueux remplacé. Fonctionnement normal.', 850.00),
('DT-2024-004', 9, 10, 5, 'Maintenance préventive table opératoire - révision annuelle', 'preventive', 'externe', 'normale', 'terminee', '2024-07-10 09:00:00', '2024-07-12 08:00:00', '2024-07-12 17:00:00', 'Révision complète par technicien Getinge. Tous systèmes OK. Certification renouvelée.', 8500.00),

-- Demandes en cours
('DT-2024-005', 7, 23, 3, 'Échographe Doppler ne démarre plus depuis ce matin', 'corrective', 'interne', 'urgente', 'en_attente_pieces', '2024-07-18 07:00:00', '2024-07-18 08:00:00', NULL, 'Diagnostic: carte mère HS. Commande pièce en cours chez Mindray.', NULL),
('DT-2024-006', 11, 17, 4, 'Défibrillateur - test auto échoué, batterie faible', 'corrective', 'interne', 'haute', 'en_cours', '2024-07-20 14:30:00', '2024-07-20 15:00:00', NULL, NULL, NULL),
('DT-2024-007', 8, 6, NULL, 'Automate hématologie - calibration requise après 1000 analyses', 'preventive', 'externe', 'normale', 'nouvelle', '2024-07-22 10:00:00', NULL, NULL, NULL, NULL),

-- Nouvelles demandes
('DT-2024-008', 12, 18, NULL, 'ECG affiche tracé parasité, interférences électriques suspectées', 'corrective', 'interne', 'normale', 'nouvelle', '2024-07-23 11:30:00', NULL, NULL, NULL, NULL),
('DT-2024-009', 9, 24, 6, 'Aspirateur chirurgical - révision préventive programmée', 'preventive', 'interne', 'basse', 'en_cours', '2024-07-15 09:00:00', '2024-07-22 08:30:00', NULL, NULL, NULL);

-- ============================================
-- INSERTIONS: HISTORIQUE DE MAINTENANCE
-- ============================================
INSERT INTO historique (id_equipement, id_intervention, type_maintenance, description, date_intervention, technicien_nom, prestataire_externe, pieces_changees, cout, duree_intervention, resultat, observations) VALUES
-- Historique des interventions terminées
(3, 1, 'corrective', 'Nettoyage sonde ultrason et recalibration système imagerie', '2024-06-15', 'Mohammed Chakir', NULL, NULL, 500.00, 270, 'succes', 'Qualité image restaurée'),
(8, 2, 'corrective', 'Remplacement roulement axe principal centrifugeuse', '2024-06-21', 'Ahmed Ouazzani', NULL, 'Roulement SKF 6205-2RS', 1200.00, 180, 'succes', 'Bruit éliminé, fonctionnement silencieux'),
(15, 3, 'corrective', 'Remplacement câble capteur SpO2 moniteur multiparamétrique', '2024-07-02', 'Mohammed Chakir', NULL, 'Câble capteur Philips M1191B', 850.00, 105, 'succes', 'Mesures SpO2 fiables'),
(10, 4, 'preventive', 'Révision annuelle table opératoire - vérification complète', '2024-07-12', NULL, 'Getinge Service Maroc', 'Joint hydraulique, huile système', 8500.00, 480, 'succes', 'Certification validée jusqu\'en juillet 2025'),

-- Historique antérieur (sans lien intervention)
(1, NULL, 'preventive', 'Maintenance préventive scanner - calibration et nettoyage', '2024-03-15', NULL, 'Siemens Healthineers Maroc', NULL, 12000.00, 360, 'succes', 'Contrat maintenance'),
(2, NULL, 'preventive', 'Maintenance annuelle IRM - test cryogénie et calibration', '2024-01-20', NULL, 'GE Healthcare Maroc', 'Hélium liquide 50L', 35000.00, 480, 'succes', 'Niveau hélium correct'),
(6, NULL, 'preventive', 'Calibration trimestrielle automate hématologie', '2024-04-10', NULL, 'Sysmex Maroc', 'Réactifs calibration', 2500.00, 120, 'succes', 'Valeurs dans les normes'),
(21, NULL, 'preventive', 'Maintenance préventive autoclave - test étanchéité et sondes', '2024-02-28', 'Karim Berrada', NULL, 'Joint porte', 3500.00, 240, 'succes', 'Prochain contrôle: août 2024'),
(14, NULL, 'corrective', 'Réparation ventilateur - remplacement valve expiratoire', '2024-05-08', NULL, 'Dräger Maroc', 'Valve expiratoire Evita', 4200.00, 180, 'succes', 'Intervention sous garantie'),
(11, NULL, 'installation', 'Installation et mise en service bistouri électrique', '2024-02-15', 'Mohammed Chakir', NULL, NULL, 0.00, 120, 'succes', 'Formation utilisateurs effectuée'),
(16, NULL, 'corrective', 'Remplacement batterie pousse-seringue', '2024-06-05', 'Ahmed Ouazzani', NULL, 'Batterie Li-ion B.Braun', 450.00, 30, 'succes', 'Autonomie restaurée');

-- ============================================
-- INSERTIONS: PV DE RÉCEPTION
-- ============================================
INSERT INTO pv_reception (id_equipement, numero_pv, date_reception, fournisseur, numero_bon_livraison, numero_facture, conformite, observations, receptionnaire_nom, id_receptionnaire) VALUES
(1, 'PV-2023-001', '2023-01-15', 'Siemens Healthineers Maroc', 'BL-SIE-2023-0142', 'FAC-SIE-2023-0089', 'conforme', 'Équipement conforme au cahier des charges. Installation programmée.', 'Youssef Bennani', 1),
(2, 'PV-2022-008', '2022-06-20', 'GE Healthcare Maroc', 'BL-GE-2022-0567', 'FAC-GE-2022-0234', 'conforme', 'IRM livrée avec tous accessoires. Cage Faraday vérifiée.', 'Youssef Bennani', 1),
(6, 'PV-2024-002', '2024-01-10', 'Sysmex Maroc', 'BL-SYS-2024-0023', 'FAC-SYS-2024-0011', 'conforme', 'Automate et réactifs de démarrage livrés. Formation prévue.', 'Fatima El Amrani', 2),
(10, 'PV-2023-003', '2023-03-15', 'Getinge Maroc', 'BL-GET-2023-0089', 'FAC-GET-2023-0045', 'conforme', 'Table opératoire avec accessoires complets.', 'Youssef Bennani', 1),
(14, 'PV-2024-003', '2024-01-05', 'Dräger Maroc', 'BL-DRA-2024-0005', 'FAC-DRA-2024-0003', 'conforme', 'Ventilateur avec circuits patient et documentation.', 'Fatima El Amrani', 2),
(23, 'PV-2021-005', '2021-04-20', 'Mindray Maroc', 'BL-MIN-2021-0156', 'FAC-MIN-2021-0078', 'reserve', 'Livré avec sonde cardiaque manquante - réclamation fournisseur.', 'Youssef Bennani', 1);

-- ============================================
-- Création d'un utilisateur de test
-- Email: admin@gmao.ma / Mot de passe: admin123
-- ============================================
INSERT INTO personne (nom, prenom, email, mot_de_passe, telephone, role, service) VALUES
('Admin', 'Test', 'admin@gmao.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0600000000', 'administrateur', 'Administration');

-- ============================================
-- FIN DU SCRIPT
-- ============================================
SELECT 'Base de données GMAO créée avec succès!' AS Message;
SELECT CONCAT('Personnes: ', COUNT(*)) AS Stats FROM personne;
SELECT CONCAT('Équipements: ', COUNT(*)) AS Stats FROM inventaire;
SELECT CONCAT('Demandes: ', COUNT(*)) AS Stats FROM demande_intervention;
SELECT CONCAT('Historique: ', COUNT(*)) AS Stats FROM historique;
