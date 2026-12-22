<p align="center">
  <img src="public/img/logo-jalon-clair.png" alt="Jalon" width="200">
</p>

<h1 align="center">Jalon</h1>

<p align="center">
  ERP de suivi des dossiers de transit et de douane pour une agence portuaire de Lomé.
</p>

Jalon centralise les neuf jalons datés d'un dossier, les conteneurs et franchises,
les documents requis par régime douanier, la facturation pro forma/définitive et le
portail client public. Conçu comme projet académique / démo de soutenance, il sert
aussi de vitrine commerciale.

## Fonctionnalités

- **Dossiers à jalons** — 9 étapes métier datées (arrivée port, franchise, ECTN, B/L…),
  historique des statuts, passage de jalon avec condition et commentaire, code de suivi
  public (`JL-2027-xxxx`, `K7M2-9QX4`).
- **Conteneurs et franchises** — suivi au port / sorti / restitué, fin de franchise
  calculée par régime, alertes J-2 / J-1 / J0 avec notifications.
- **Documents** — pièces exigées par régime, téléversement, validation, visibilité
  portail client.
- **Clients** — répertoire, invitations d'accès au portail, archivage.
- **Facturation** — pro forma et définitive, lignes dynamiques, TVA, remises,
  paiements partiels, version imprimable/PDF.
- **Équipe et permissions** — invitations par e-mail, rôles (administrateur,
  transitaire, comptable), permissions détaillées par utilisateur.
- **Portail client** — suivi sans compte via code, documents et factures en lecture
  seule.
- **Suivi public** — `/suivi/{code}` sans authentification.
- **Espace super admin** (`/plateforme`) — demandes d'accès agences, suspension avec
  motif, comptes, journal d'audit, traitement en lot, démos.
- **Inscription** — transitaire solo en libre-service ; inscription agence via
  demande de contact ; confirmation d'adresse e-mail par lien signé.
- **Exports CSV** — dossiers, factures, clients, conteneurs, journal d'activité.
- **Paramètres agence** — identité, transit, facturation, alertes, sécurité.
- **Interface 100 % française**, thème clair/sombre, mobile-ready.

## Stack technique

- **Backend** : PHP 8.2+, Laravel 12, Livewire 4, Blade
- **Frontend** : Tailwind CSS 4 via Vite, Chart.js, police Instrument Sans embarquée
- **Base de données** : MySQL
- **PDF** : Dompdf (documents factures)
- **Tests** : PHPUnit 11

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
# configurer la base MySQL dans .env
php artisan migrate:fresh --seed
php artisan storage:link
npm install && npm run build
php artisan serve
```

Pour la production, voir `.env.production.example`.

## Comptes de démonstration

Mot de passe : `password` pour tous les comptes.

| Compte | Rôle |
| --- | --- |
| `admin@jalon.tg` | Administrateur |
| `agent@jalon.tg` | Transitaire |
| `comptable@jalon.tg` | Comptable |
| `client@jalon.tg` | Client (portail) |

## Commandes utiles

```bash
php artisan migrate:fresh --seed   # base de démonstration
php artisan jalon:alertes          # génération des alertes de franchise (planifiée à 07:00)
php artisan test                   # tests
npm run build                      # assets de production
```

## Structure

- `app/Http/Controllers` — contrôleurs (auth, dossiers, clients, facturation, portail, plateforme…)
- `app/Services` — `ReferenceService`, `FranchiseService`, `AlerteService`, `FactureService`, `JournalService`
- `app/Enums` — rôles, statuts, échéances, gravités d'alerte…
- `resources/views` — vues Blade (espace agence, portail, vitrine publique, `/plateforme`)
- `database/seeders` — jeu de données de démonstration
- `PROGRESS.md` — journal d'avancement détaillé par lot
- `PRODUCT.md` — cadre produit et engagements de marque
- `docs/` — cahier des charges, fiche de projet et [diagrammes de conception](docs/diagrammes/README.md) (Mermaid)

## Licence

Projet académique — tous droits réservés.
