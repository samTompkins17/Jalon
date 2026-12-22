# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Agences de transit et transitaires solo à Lomé** : ils ouvrent des dossiers de transit/douane, gèrent clients, conteneurs, documents, coûts et factures au quotidien.
- **Clients des agences** : suivent leurs dossiers via le portail public (code de suivi, sans compte).
- **Super administrateurs Jalon** : gèrent la plateforme (demandes d'accès agences, suspension, comptes, journal).
- Contexte confirmé : **projet académique / démo commerciale** — l'ERP sert aussi de vitrine de soutenance.

## Product Purpose

ERP de suivi des dossiers de transit et de douane pour une agence portuaire de Lomé (Togo). Centralise les neuf jalons datés d'un dossier, les conteneurs et franchises, les documents requis par régime, la facturation pro forma/définitive et le portail client. Succès = un dossier traçable de bout en bout et une vitrine crédible pour la soutenance.

## Positioning

Spécialisation transit/douane ouest-africaine : jalons métier (arrivée port, franchise, ECTN, B/L), régime et franchise par ligne, suivi public par code sans compte — pas un ERP générique.

## Operating Context

- Laravel 12, Blade, Tailwind CSS 4 via Vite, MySQL, interface 100 % française.
- Rôles : administrateur d'agence, transitaire, comptable, client, transitaire solo, super admin plateforme.
- Données de démonstration fictives assumées (noms, montants).
- Usage : desktop en agence, mobile pour le suivi client.

## Capabilities and Constraints

- Dossiers à jalons, clients, conteneurs, alertes de surestarie, factures, équipe, paramètres, exports.
- Espace `/plateforme` réservé aux super admins (demandes d'accès, suspension avec motif, journal d'audit, comptes).
- Portail client public `/suivi/{code}` sans authentification.
- Contrainte produit : interface française, montants FCFA, vocabulaire métier transit/douane.

## Brand Commitments

- **Identité Jalon complète à préserver** (confirmé) : nom « Jalon », logo (`public/img/logo-jalon-*.png`), palette chaude (accent `#C9460E` / brand), ton français premium.
- La refonte peut tout réorganiser visuellement tant que nom, logo, palette et voix restent.

## Evidence on Hand

- Logo clair/sombre, captures `public/img/captures/*.webp`, `og-jalon.png`, maquettes dans `Maquette/`.
- Jeu de données de démo seedé (agences, dossiers, factures).
- Ne pas fabriquer de témoignages clients ni de chiffres d'exploitation réels.

## Product Principles

1. L'identité Jalon (nom, logo, palette chaude, français) est intangible — la refonte la sublime, ne la remplace pas.
2. L'outil est d'abord une vitrine de soutenance : chaque écran doit être présentable et cohérent en démo.
3. La précision métier transit/douane (jalons, franchises, régimes) prime sur la décoration.
4. Le portail client sans compte est un argument fort : le rendre visuellement mémorable.
