-- Schéma de base de données Jalon — tables uniquement (sans colonnes)
-- Basé sur le MCD MERISE fourni
-- Convention : PK = id auto-incrément (sauf pour les tables avec clé métier unique)

CREATE TABLE utilisateurs (
    id_utilisateur INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE clients (
    id_client INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE dossier_transit (
    id_dossier INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE documents (
    id_document INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE conteneurs (
    id_conteneur INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE etape_suivi (
    id_etape INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE alerte_surestarie (
    id_alerte INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE type_debours (
    id_type_debours INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE debours (
    id_debours INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE factures (
    id_facture INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE regimes (
    id_regime INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE paiements (
    id_paiement INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE agences (
    id_agence INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE invitations (
    id_invitation INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE parametres_agence (
    id_parametre INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE journal_activite (
    id_journal INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE journal_plateforme (
    id_journal_plateforme INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE demandes_agence (
    id_demande INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE regimes_franchise (
    id_franchise INT PRIMARY KEY AUTO_INCREMENT
);

CREATE TABLE documents_requis_par_regime (
    id_document_requis INT PRIMARY KEY AUTO_INCREMENT
);
