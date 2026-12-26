<?php

use App\Http\Controllers\ActivationController;
use App\Http\Controllers\AdministrationPlateformeController;
use App\Http\Controllers\AlerteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ConfirmationEmailController;
use App\Http\Controllers\ConteneurController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\DossierController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\InscriptionController;
use App\Http\Controllers\MotDePasseController;
use App\Http\Controllers\ParametresController;
use App\Http\Controllers\PortailController;
use App\Http\Controllers\ProfilController;
use App\Http\Middleware\AdministrationPlateforme;
use App\Http\Middleware\AgenceActive;
use App\Http\Middleware\EspaceInterne;
use App\Http\Middleware\PreventBackCache;
use App\Models\Client;
use App\Models\Dossier;
use App\Models\Facture;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Ces identifiants sont uniques par agence, pas sur toute la plateforme.
// Résoudre les URL dans le périmètre du compte connecté évite les collisions
// entre deux agences utilisant les mêmes préfixes métier.
Route::bind('dossier', function (string $reference) {
    $utilisateur = Auth::user();
    $requete = Dossier::where('reference', $reference);

    if ($utilisateur instanceof User) {
        $requete->when(
            $utilisateur->estClient(),
            fn ($query) => $query->where('client_id', $utilisateur->client_id),
            fn ($query) => $query->where('agence_id', $utilisateur->agence_id),
        );
    }

    return $requete->firstOrFail();
});

Route::bind('client', function (string $code) {
    $requete = Client::where('code', $code);

    if (($utilisateur = Auth::user()) instanceof User && $utilisateur->agence_id) {
        $requete->where('agence_id', $utilisateur->agence_id);
    }

    return $requete->firstOrFail();
});

Route::bind('facture', function (string $numero) {
    $requete = Facture::where('numero', $numero);

    if (($utilisateur = Auth::user()) instanceof User && $utilisateur->agence_id) {
        $requete->where('agence_id', $utilisateur->agence_id);
    }

    return $requete->firstOrFail();
});

Route::get('/', function () {
    $utilisateur = Auth::user();

    if (! $utilisateur instanceof User) {
        return config('app.vitrine')
            ? view('vitrine')
            : redirect()->route('connexion');
    }

    return $utilisateur->estSuperAdmin()
        ? redirect()->route('plateforme.tableau-de-bord')
        : redirect()->route('tableau-de-bord');
})->middleware(PreventBackCache::class);

Route::view('/conditions-utilisation', 'conditions')->name('conditions');
Route::view('/animations', 'animations-demo')->name('animations');

// Demande de démonstration ouverte à tous (formulaire et créneau).
Route::get('/demo', [DemoController::class, 'create'])->name('demo');
Route::post('/demo', [DemoController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('demo.store');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'create'])->name('connexion');
    Route::post('/connexion', [AuthController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('connexion.store');

    Route::get('/inscription', [InscriptionController::class, 'create'])->name('inscription');
    Route::post('/inscription', [InscriptionController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('inscription.store');
    Route::post('/inscription/agence', [InscriptionController::class, 'demanderAgence'])
        ->middleware('throttle:6,1')
        ->name('inscription.agence');

    Route::get('/mot-de-passe-oublie', [MotDePasseController::class, 'demande'])->name('mot-de-passe.demande');
    Route::post('/mot-de-passe-oublie', [MotDePasseController::class, 'envoyer'])
        ->middleware('throttle:6,1')
        ->name('mot-de-passe.envoyer');
    Route::get('/reinitialiser-mot-de-passe/{token}', [MotDePasseController::class, 'formulaire'])->name('mot-de-passe.formulaire');
    Route::post('/reinitialiser-mot-de-passe', [MotDePasseController::class, 'reinitialiser'])
        ->middleware('throttle:6,1')
        ->name('mot-de-passe.reinitialiser');

    Route::get('/invitation/{token}', [ActivationController::class, 'show'])->name('activation.show');
    Route::post('/invitation/{token}', [ActivationController::class, 'store'])->name('activation.store');
});

// Confirmation d'adresse e-mail (lien signé envoyé à l'inscription).
Route::get('/confirmer-email/{utilisateur}', [ConfirmationEmailController::class, 'confirmer'])
    ->middleware('signed')
    ->name('email.confirmer');

// Suivi public par code (sans compte).
Route::get('/suivi/{code?}', [PortailController::class, 'suivi'])
    ->middleware('throttle:30,1')
    ->name('suivi');

Route::post('/deconnexion', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('deconnexion');

Route::middleware(['auth', AdministrationPlateforme::class, PreventBackCache::class])
    ->prefix('plateforme')
    ->name('plateforme.')
    ->group(function () {
        Route::get('/', [AdministrationPlateformeController::class, 'index'])->name('index');
        Route::get('/tableau-de-bord', [AdministrationPlateformeController::class, 'tableauDeBord'])->name('tableau-de-bord');
        Route::get('/comptes', [AdministrationPlateformeController::class, 'comptes'])->name('comptes');
        Route::post('/demandes/lot', [AdministrationPlateformeController::class, 'traiterEnLot'])->name('demandes.lot');
        Route::post('/demandes/{demande}/approuver', [AdministrationPlateformeController::class, 'approuver'])->name('demandes.approuver');
        Route::post('/demandes/{demande}/refuser', [AdministrationPlateformeController::class, 'refuser'])->name('demandes.refuser');
        Route::post('/demandes/{demande}/notes', [AdministrationPlateformeController::class, 'enregistrerNotes'])->name('demandes.notes');
        Route::post('/agences/{agence}/statut', [AdministrationPlateformeController::class, 'changerStatutAgence'])->name('agences.statut');
        Route::get('/demos', [AdministrationPlateformeController::class, 'demos'])->name('demos');
        Route::get('/journal', [AdministrationPlateformeController::class, 'journal'])->name('journal');
    });

Route::middleware(['auth', AgenceActive::class, PreventBackCache::class])->group(function () {
    // Profil et préférences.
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/photo', [ProfilController::class, 'updatePhoto'])->name('profil.photo');
    Route::put('/profil/mot-de-passe', [ProfilController::class, 'updatePassword'])->name('profil.mot-de-passe');
    Route::put('/profil/preferences', [ProfilController::class, 'updatePreferences'])->name('profil.preferences');

    // Espace interne : les comptes clients sont renvoyés vers le portail.
    Route::middleware(EspaceInterne::class)->group(function () {
        Route::get('/tableau-de-bord', [DashboardController::class, 'index'])->name('tableau-de-bord');

        // Dossiers.
        Route::get('/dossiers', [DossierController::class, 'index'])->name('dossiers.index');
        Route::get('/dossiers/creer', [DossierController::class, 'create'])->name('dossiers.creation');
        Route::post('/dossiers', [DossierController::class, 'store'])->name('dossiers.store');
        Route::get('/dossiers/{dossier}', [DossierController::class, 'show'])->name('dossiers.show');
        Route::get('/dossiers/{dossier}/modifier', [DossierController::class, 'edit'])->name('dossiers.edit');
        Route::put('/dossiers/{dossier}', [DossierController::class, 'update'])->name('dossiers.update');
        Route::delete('/dossiers/{dossier}', [DossierController::class, 'destroy'])->name('dossiers.archiver');
        Route::post('/dossiers/{dossier}/jalon', [DossierController::class, 'avancerJalon'])->name('dossiers.jalon');
        Route::post('/dossiers/{dossier}/jalon/recul', [DossierController::class, 'reculerJalon'])->name('dossiers.jalon.recul');
        Route::post('/dossiers/{dossier}/documents', [DossierController::class, 'ajouterDocument'])->name('dossiers.documents.store');
        Route::post('/dossiers/{dossier}/documents/{document}/valider', [DossierController::class, 'validerDocument'])->name('dossiers.documents.valider');
        Route::delete('/dossiers/{dossier}/documents/{document}', [DossierController::class, 'supprimerDocument'])->name('dossiers.documents.destroy');
        Route::get('/dossiers/{dossier}/documents/{document}/telecharger', [DossierController::class, 'telechargerDocument'])->name('dossiers.documents.telecharger');
        Route::post('/dossiers/{dossier}/conteneurs', [DossierController::class, 'ajouterConteneur'])->name('dossiers.conteneurs.store');
        Route::post('/dossiers/{dossier}/couts', [DossierController::class, 'ajouterCout'])->name('dossiers.couts.store');
        Route::delete('/dossiers/{dossier}/couts/{cout}', [DossierController::class, 'supprimerCout'])->name('dossiers.couts.destroy');

        // Exports et rapports.
        Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
        Route::get('/exports/{type}/csv', [ExportController::class, 'csv'])->name('exports.csv');

        // Paramètres de l'agence.
        Route::get('/parametres', [ParametresController::class, 'index'])->name('parametres.index');
        Route::put('/parametres', [ParametresController::class, 'update'])->name('parametres.update');
        Route::post('/parametres/email-test', [ParametresController::class, 'envoyerMailTest'])->name('parametres.email-test');

        // Facturation.
        Route::get('/facturation', [FactureController::class, 'index'])->name('facturation.index');
        Route::get('/facturation/creer', [FactureController::class, 'create'])->name('facturation.creation');
        Route::post('/facturation', [FactureController::class, 'store'])->name('facturation.store');
        Route::get('/facturation/{facture}', [FactureController::class, 'show'])->name('facturation.show');
        Route::get('/facturation/{facture}/imprimable', [FactureController::class, 'imprimable'])->name('facturation.imprimable');
        Route::post('/facturation/{facture}/paiement', [FactureController::class, 'paiement'])->name('facturation.paiement');

        // Clients.
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/creer', [ClientController::class, 'create'])->name('clients.creation');
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
        Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::get('/clients/{client}/modifier', [ClientController::class, 'edit'])->name('clients.edit');
        Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
        Route::delete('/clients/{client}', [ClientController::class, 'archiver'])->name('clients.archiver');
        Route::post('/clients/{client}/invitation', [ClientController::class, 'renvoyerInvitation'])->name('clients.invitation');

        // Alertes.
        Route::get('/alertes', [AlerteController::class, 'index'])->name('alertes.index');
        Route::post('/alertes/tout-lu', [AlerteController::class, 'toutMarquerLu'])->name('alertes.tout-lu');
        Route::post('/alertes/{alerte}/lue', [AlerteController::class, 'marquerLue'])->name('alertes.lue');
        Route::post('/alertes/{alerte}/non-lue', [AlerteController::class, 'marquerNonLue'])->name('alertes.non-lue');

        // Conteneurs.
        Route::get('/conteneurs', [ConteneurController::class, 'index'])->name('conteneurs.index');
        Route::get('/conteneurs/{conteneur}', [ConteneurController::class, 'show'])->name('conteneurs.show');
        Route::post('/conteneurs/{conteneur}/statut', [ConteneurController::class, 'updateStatut'])->name('conteneurs.statut');

        // Équipe et invitations.
        Route::get('/equipe', [EquipeController::class, 'index'])->name('equipe.index');
        Route::get('/equipe/inviter', [EquipeController::class, 'create'])->name('equipe.inviter');
        Route::post('/equipe/inviter', [EquipeController::class, 'store'])->name('equipe.invitation.store');
        Route::post('/equipe/invitations/{invitation}/renvoyer', [EquipeController::class, 'renvoyer'])->name('equipe.invitation.renvoyer');
        Route::delete('/equipe/invitations/{invitation}', [EquipeController::class, 'annuler'])->name('equipe.invitation.annuler');
        Route::post('/equipe/membres/{membre}/statut', [EquipeController::class, 'changerStatut'])->name('equipe.membre.statut');
        Route::post('/equipe/membres/{membre}/role', [EquipeController::class, 'changerRole'])->name('equipe.membre.role');
    });

    // Portail client (lecture seule).
    Route::get('/portail', [PortailController::class, 'index'])->name('portail.tableau-de-bord');
    Route::get('/portail/dossiers/{dossier}', [PortailController::class, 'dossier'])->name('portail.dossier');
    Route::get('/portail/dossiers/{dossier}/documents/{document}', [PortailController::class, 'document'])->name('portail.document');
});

