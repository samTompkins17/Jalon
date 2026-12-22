# Diagrammes de conception — Jalon

Sources [Mermaid](https://mermaid.js.org). Pour les visualiser :

- GitHub / GitLab : prévisualisation native des blocs `mermaid` (ce dépôt affiche les `.mmd` en texte ; copiez le contenu dans un bloc ```` ```mermaid ```` ou utilisez [Mermaid Live Editor](https://mermaid.live)).
- VS Code : extension *Markdown Preview Mermaid Support* ou *Mermaid Editor*.

## Vue d'ensemble

| Fichier | Type | Contenu |
| --- | --- | --- |
| [architecture.mmd](architecture.mmd) | Flux | Architecture applicative : navigateur, routes, modèles, MySQL, stockage |
| [deploiement.mmd](deploiement.mmd) | Flux | Deux modes : SaaS mutualisé (transitaires solo) et instance dédiée par agence |
| [parcours-metier.mmd](parcours-metier.mmd) | Flux | Le parcours métier complet : accès (solo/agence), rôles, cycle du dossier, facturation, portail client, supervision — avec les règles |
| [cas-utilisation.mmd](cas-utilisation.mmd) | Flux | Acteurs et cas d'utilisation avec relations `<<include>>` / `<<extend>>` |
| [modele-classes.mmd](modele-classes.mmd) | Classes | Modèle orienté objet : attributs typés, méthodes métier, PK/FK/UK |
| [modele-mcd.mmd](modele-mcd.mmd) | MCD | Modèle conceptuel simplifié (Merise) : notions métier, verbes et cardinalités `(0,1)`/`(1,N)` |
| [modele-donnees.mmd](modele-donnees.mmd) | Entités | Schéma relationnel complet : 24 tables, cardinalités et clés |

## Séquences

| Fichier | Scénario |
| --- | --- |
| [sequences/inscription-solo.mmd](sequences/inscription-solo.mmd) | Inscription transitaire solo : compte créé directement, confirmation e-mail |
| [sequences/demande-agence.mmd](sequences/demande-agence.mmd) | Demande d'accès agence : inscription → validation super admin → activation |
| [sequences/alertes.mmd](sequences/alertes.mmd) | Génération planifiée des alertes de franchise (J-2 / J-1 / J0) à 07:00 |

## États

| Fichier | Machine à états |
| --- | --- |
| [etats/dossier.mmd](etats/dossier.mmd) | Cycle de vie d'un dossier (9 jalons, de la création à la livraison) |
| [etats/conteneur.mmd](etats/conteneur.mmd) | Cycle de vie d'un conteneur (au port → sorti → restitué) |
| [etats/facture.mmd](etats/facture.mmd) | Cycle de vie d'une facture (impayée → partielle → payée) |
| [etats/demande-agence.mmd](etats/demande-agence.mmd) | Cycle de vie d'une demande d'accès agence |
