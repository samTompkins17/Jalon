<?php

namespace App\Http\Controllers;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutActivation;
use App\Mail\InvitationEmployeMail;
use App\Models\Agence;
use App\Models\Alerte;
use App\Models\DemandeAgence;
use App\Models\DemandeDemo;
use App\Models\Dossier;
use App\Models\Facture;
use App\Models\Invitation;
use App\Models\JournalPlateforme;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdministrationPlateformeController extends Controller
{
    public function index(Request $request): View
    {
        $filtres = $request->validate([
            'onglet' => ['nullable', 'in:attente,traitees'],
            'recherche' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:toutes,solo,agence'],
            'statut' => ['nullable', 'in:toutes,actives,suspendues'],
        ]);

        $onglet = $filtres['onglet'] ?? 'attente';
        $recherche = trim((string) ($filtres['recherche'] ?? ''));
        $type = $filtres['type'] ?? 'toutes';
        $statut = $filtres['statut'] ?? 'toutes';

        if ($onglet === 'traitees') {
            $demandes = DemandeAgence::where('statut', '!=', 'en_attente')
                ->with('administrateur')
                ->orderBy('traitee_at', 'desc')
                ->paginate(10, ['*'], 'traitees_page')
                ->withQueryString();
        } else {
            $demandes = DemandeAgence::where('statut', 'en_attente')
                ->latest()
                ->paginate(8, ['*'], 'demandes_page')
                ->withQueryString();
        }

        $agencesQuery = Agence::withCount('users')
            ->when($recherche !== '', function ($query) use ($recherche) {
                $query->where(function ($sous) use ($recherche) {
                    $sous->where('nom', 'like', '%'.$recherche.'%')
                        ->orWhere('email', 'like', '%'.$recherche.'%');
                });
            })
            ->when($type !== 'toutes', fn ($query) => $query->where('type', $type))
            ->when($statut !== 'toutes', fn ($query) => $query->where('active', $statut === 'actives'))
            ->orderBy('nom');

        return view('plateforme.index', [
            'agencesActives' => Agence::where('active', true)->count(),
            'agencesSuspendues' => Agence::where('active', false)->count(),
            'demandesEnAttente' => DemandeAgence::where('statut', 'en_attente')->count(),
            'demandes' => $demandes,
            'onglet' => $onglet,
            'recherche' => $recherche,
            'type' => $type,
            'statut' => $statut,
            'solos' => Agence::where('type', 'solo')->count(),
            'agencesType' => Agence::where('type', 'agence')->count(),
            'demandesCeMois' => DemandeAgence::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'agences' => $agencesQuery->paginate(10, ['*'], 'agences_page')
                ->withQueryString(),
        ]);
    }

    /** Demandes de démonstration envoyées depuis la vitrine. */
    public function demos(): View
    {
        return view('plateforme.demos', [
            'demandesDemo' => DemandeDemo::count(),
            'demos' => DemandeDemo::orderBy('creneau_at')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    /** Tableau de bord de la plateforme : inscriptions et chiffre d'affaires. */
    public function tableauDeBord(): View
    {
        $mois = collect(range(11, 0))
            ->map(fn (int $retour) => now()->startOfMonth()->subMonths($retour));

        $labelsMois = $mois->map(fn (Carbon $date) => Str::ucfirst($date->translatedFormat('M')))->all();
        $clésMois = $mois->map(fn (Carbon $date) => $date->format('Y-m'))->all();
        $debutPeriode = $mois->first();

        // Une requête groupée par mois pour chaque série (12 mois glissants).
        $agencesParMoisBrut = Agence::where('created_at', '>=', $debutPeriode)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mois, COUNT(*) as total")
            ->groupBy('mois')->pluck('total', 'mois');
        $comptesParMoisBrut = User::where('created_at', '>=', $debutPeriode)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mois, COUNT(*) as total")
            ->groupBy('mois')->pluck('total', 'mois');

        // Chiffres en milliers de FCFA pour rester lisible sur les graphiques.
        $factureParMoisBrut = Facture::where('date_facture', '>=', $debutPeriode->toDateString())
            ->selectRaw("DATE_FORMAT(date_facture, '%Y-%m') as mois, SUM(total) as total")
            ->groupBy('mois')->pluck('total', 'mois');
        $encaisseParMoisBrut = Paiement::where('date_paiement', '>=', $debutPeriode->toDateString())
            ->selectRaw("DATE_FORMAT(date_paiement, '%Y-%m') as mois, SUM(montant) as total")
            ->groupBy('mois')->pluck('total', 'mois');

        $serie = fn ($brut, int $diviseur = 1) => collect($clésMois)
            ->map(fn (string $clé) => isset($brut[$clé]) ? (int) round($brut[$clé] / $diviseur) : 0)
            ->all();

        $agencesParMois = $serie($agencesParMoisBrut);
        $comptesParMois = $serie($comptesParMoisBrut);
        $factureParMois = $serie($factureParMoisBrut, 1000);
        $encaisseParMois = $serie($encaisseParMoisBrut, 1000);

        $caTotal = (float) Facture::sum('total');
        $encaisseTotal = (float) Paiement::sum('montant');

        return view('plateforme.tableau-de-bord', [
            'labelsMois' => $labelsMois,
            'agencesParMois' => $agencesParMois,
            'comptesParMois' => $comptesParMois,
            'factureParMois' => $factureParMois,
            'encaisseParMois' => $encaisseParMois,
            'totalAgences' => Agence::count(),
            'agencesActives' => Agence::where('active', true)->count(),
            'agencesSuspendues' => Agence::where('active', false)->count(),
            'agencesCeMois' => Agence::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'totalComptes' => User::count(),
            'comptesCeMois' => User::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'caTotal' => $caTotal,
            'encaisseTotal' => $encaisseTotal,
            'encours' => max(0, $caTotal - $encaisseTotal),
            'facturesOuvertes' => Facture::whereIn('statut', ['impayee', 'partielle'])->count(),
            'demandesEnAttente' => DemandeAgence::where('statut', 'en_attente')->count(),
            'demandesCeMois' => DemandeAgence::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'demosTotal' => DemandeDemo::count(),
            'dernieresAgences' => Agence::withCount('users')->latest()->limit(6)->get(),
            'alertesPlateforme' => Alerte::with('dossier.agence')
                ->where('lue', false)
                ->whereIn('gravite', ['critique', 'haute'])
                ->orderByRaw("FIELD(gravite, 'critique', 'haute', 'moyenne', 'basse')")
                ->orderByDesc('date_alerte')
                ->limit(5)
                ->get(),
            'dossiersRecents' => Dossier::with('agence', 'client')
                ->where('brouillon', false)
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get(),
        ]);
    }

    /** Comptes de la plateforme : tous les utilisateurs et leurs détails. */
    public function comptes(Request $request): View
    {
        $filtres = $request->validate([
            'recherche' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:agence,solo,tous'],
            'role' => ['nullable', 'in:tous,administrateur,transitaire,comptable,client,super_admin'],
            'statut' => ['nullable', 'in:tous,actif,en_attente,expire'],
            'agence' => ['nullable', 'integer'],
        ]);

        $recherche = trim((string) ($filtres['recherche'] ?? ''));
        $type = $filtres['type'] ?? 'agence';
        $role = $filtres['role'] ?? 'tous';
        $statut = $filtres['statut'] ?? 'tous';
        $agenceId = (int) ($filtres['agence'] ?? 0);
        $roles = array_map(fn (RoleUtilisateur $r) => $r->value, RoleUtilisateur::cases());

        $comptes = User::with([
            'agence',
            'client',
            'agence.users:id,agence_id,nom,email,telephone,photo_path,role,statut_activation,poste',
            'agence.clients:id,agence_id,code,nom,email,statut',
        ])
            ->when($recherche !== '', function ($query) use ($recherche) {
                $query->where(function ($sous) use ($recherche) {
                    $sous->where('nom', 'like', '%'.$recherche.'%')
                        ->orWhere('email', 'like', '%'.$recherche.'%')
                        ->orWhere('telephone', 'like', '%'.$recherche.'%')
                        ->orWhere('poste', 'like', '%'.$recherche.'%');
                });
            })
            // Une agence est représentée par son seul compte administrateur ;
            // ses employés et ses clients apparaissent dans la fiche détaillée.
            ->when($type === 'agence', function ($query) {
                $query->where('role', RoleUtilisateur::Administrateur->value)
                    ->whereHas('agence', fn ($sous) => $sous->where('type', 'agence'));
            })
            ->when($type === 'solo', function ($query) {
                $query->where('role', RoleUtilisateur::Administrateur->value)
                    ->whereHas('agence', fn ($sous) => $sous->where('type', 'solo'));
            })
            ->when($type === 'tous' && $role === 'super_admin', fn ($query) => $query->where('est_super_admin', true))
            ->when($type === 'tous' && in_array($role, $roles, true), fn ($query) => $query->where('role', $role))
            ->when($statut !== 'tous', fn ($query) => $query->where('statut_activation', $statut))
            ->when($agenceId > 0, fn ($query) => $query->where('agence_id', $agenceId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('plateforme.comptes', [
            'comptes' => $comptes,
            'recherche' => $recherche,
            'type' => $type,
            'role' => $role,
            'statut' => $statut,
            'agenceId' => $agenceId,
            'agences' => Agence::orderBy('nom')->get(['id', 'nom']),
            'totalComptes' => User::count(),
            'comptesActifs' => User::where('statut_activation', 'actif')->count(),
            'comptesEnAttente' => User::where('statut_activation', 'en_attente')->count(),
            'comptesSuperAdmin' => User::where('est_super_admin', true)->count(),
            'comptesCeMois' => User::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
        ]);
    }

    public function approuver(Request $request, DemandeAgence $demande): RedirectResponse
    {
        abort_unless($demande->statut === 'en_attente', 409);

        [$agence, $invitation] = $this->creerAgenceDepuisDemande($demande, $request->user()->id);

        try {
            Mail::to($invitation->email)->send(new InvitationEmployeMail($invitation));
        } catch (\Throwable $exception) {
            Log::error('Échec de l’envoi de l’invitation d’agence', [
                'agence_id' => $agence->id,
                'demande_id' => $demande->id,
                'erreur' => $exception->getMessage(),
            ]);

            return back()->with('avertissement', 'Agence créée, mais l’e-mail n’a pas pu être envoyé. Le lien d’activation est affiché ci-dessous.')
                ->with('lien_activation', $invitation->lien);
        }

        return back()->with('succes', 'Agence « '.$agence->nom.' » créée et invitation envoyée à '.$invitation->email.'.');
    }

    public function refuser(Request $request, DemandeAgence $demande): RedirectResponse
    {
        abort_unless($demande->statut === 'en_attente', 409);

        $donnees = $request->validate([
            'motif_refus' => ['nullable', 'string', 'max:500'],
        ]);

        $demande->update([
            'statut' => 'refusee',
            'motif_refus' => $donnees['motif_refus'] ?: null,
            'traitee_par' => $request->user()->id,
            'traitee_at' => now(),
        ]);

        JournalPlateforme::enregistrer('demande_refusee', $demande, $donnees['motif_refus'] ?? null);

        return back()->with('succes', 'La demande de '.$demande->nom_agence.' a été refusée.');
    }

    /** Actions groupées sur les demandes en attente (approuver / refuser). */
    public function traiterEnLot(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['integer', 'exists:demandes_agence,id'],
            'action' => ['required', 'in:approuver,refuser'],
            'motif_refus' => ['nullable', 'string', 'max:500'],
        ]);

        $demandes = DemandeAgence::whereIn('id', $donnees['ids'])
            ->where('statut', 'en_attente')
            ->get();

        if ($demandes->isEmpty()) {
            return back()->withErrors(['lot' => 'Aucune demande en attente dans la sélection.']);
        }

        if ($donnees['action'] === 'refuser') {
            foreach ($demandes as $demande) {
                $demande->update([
                    'statut' => 'refusee',
                    'motif_refus' => $donnees['motif_refus'] ?: null,
                    'traitee_par' => $request->user()->id,
                    'traitee_at' => now(),
                ]);

                JournalPlateforme::enregistrer('demande_refusee', $demande, $donnees['motif_refus'] ?? null);
            }

            return back()->with('succes', $demandes->count().' demande(s) refusée(s).');
        }

        $approuvees = 0;
        $echecs = [];

        foreach ($demandes as $demande) {
            try {
                [$agence, $invitation] = $this->creerAgenceDepuisDemande($demande, $request->user()->id);

                try {
                    Mail::to($invitation->email)->send(new InvitationEmployeMail($invitation));
                } catch (\Throwable $exception) {
                    Log::error('Échec de l’envoi de l’invitation d’agence', [
                        'agence_id' => $agence->id,
                        'demande_id' => $demande->id,
                        'erreur' => $exception->getMessage(),
                    ]);
                }

                $approuvees++;
            } catch (\Throwable $exception) {
                $echecs[] = $demande->nom_agence;
            }
        }

        $message = $approuvees.' demande(s) approuvée(s)';
        if ($echecs !== []) {
            $message .= ' ; échec pour : '.implode(', ', $echecs);
        }

        return back()->with($echecs !== [] ? 'avertissement' : 'succes', $message.'.');
    }

    /** @return array{0: Agence, 1: Invitation} */
    private function creerAgenceDepuisDemande(DemandeAgence $demande, int $auteurId): array
    {
        return DB::transaction(function () use ($demande, $auteurId) {
            $demande->newQuery()->whereKey($demande->getKey())->lockForUpdate()->firstOrFail();
            $demande->refresh();
            abort_unless($demande->statut === 'en_attente', 409);

            if (User::where('email', $demande->email)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'demande' => 'Cette adresse e-mail est déjà rattachée à un compte. Refusez la demande ou contactez le demandeur.',
                ]);
            }

            $slugBase = Str::slug($demande->nom_agence) ?: 'agence';
            $slug = $slugBase;
            $suffixe = 2;

            while (Agence::where('slug', $slug)->exists()) {
                $slug = $slugBase.'-'.$suffixe;
                $suffixe++;
            }

            $agence = Agence::create([
                'nom' => $demande->nom_agence,
                'slug' => $slug,
                'email' => $demande->email,
                'telephone' => $demande->telephone,
                'numero_agrement' => $demande->numero_agrement,
                'type' => 'agence',
                'devise' => 'FCFA',
                'active' => true,
            ]);

            $administrateur = User::create([
                'agence_id' => $agence->id,
                'nom' => $demande->nom_contact,
                'email' => $demande->email,
                'telephone' => $demande->telephone,
                'poste' => 'Administrateur d’agence',
                'password' => Str::random(64),
                'role' => RoleUtilisateur::Administrateur,
                'statut_activation' => StatutActivation::EnAttente,
            ]);

            $invitation = Invitation::create([
                'agence_id' => $agence->id,
                'user_id' => $administrateur->id,
                'email' => $administrateur->email,
                'nom' => $administrateur->nom,
                'role' => RoleUtilisateur::Administrateur,
                'token' => Invitation::genererToken(),
                'expires_at' => now()->addDays(7),
                'invited_by' => $auteurId,
            ]);

            $demande->update([
                'statut' => 'approuvee',
                'traitee_par' => $auteurId,
                'agence_id' => $agence->id,
                'traitee_at' => now(),
            ]);

            JournalPlateforme::enregistrer('demande_approuvee', $demande);

            return [$agence, $invitation];
        });
    }

    public function changerStatutAgence(Request $request, Agence $agence): RedirectResponse
    {
        $suspension = $agence->active;

        if ($suspension && $request->user()->agence_id === $agence->id) {
            return back()->withErrors([
                'agence' => 'Vous ne pouvez pas suspendre votre propre agence.',
            ]);
        }

        $donnees = $request->validate([
            'motif' => $suspension
                ? ['required', 'string', 'min:3', 'max:300']
                : ['nullable', 'string', 'max:300'],
        ], [
            'motif.required' => 'Le motif de suspension est obligatoire.',
            'motif.min' => 'Le motif doit contenir au moins 3 caractères.',
            'motif.max' => 'Le motif ne peut pas dépasser 300 caractères.',
        ]);

        DB::transaction(function () use ($agence, $donnees, $suspension, $request) {
            $agence->update($suspension
                ? [
                    'active' => false,
                    'motif_suspension' => $donnees['motif'],
                    'suspendue_at' => now(),
                ]
                : [
                    'active' => true,
                    'motif_suspension' => null,
                    'suspendue_at' => null,
                ]);

            JournalPlateforme::enregistrer(
                $suspension ? 'agence_suspendue' : 'agence_reactivee',
                $agence,
                $donnees['motif'] ?? null
            );
        });

        return back()->with('succes', $suspension
            ? 'L’agence « '.$agence->nom.' » est suspendue.'
            : 'L’agence « '.$agence->nom.' » est réactivée.');
    }

    public function enregistrerNotes(Request $request, DemandeAgence $demande): RedirectResponse
    {
        $donnees = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
            'dernier_contact_at' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'notes.max' => 'Les notes ne peuvent pas dépasser 2000 caractères.',
            'dernier_contact_at.date' => 'La date de dernier contact n’est pas valide.',
            'dernier_contact_at.before_or_equal' => 'La date de dernier contact ne peut pas être dans le futur.',
        ]);

        $demande->update([
            'notes' => $donnees['notes'] ?? null,
            'dernier_contact_at' => $donnees['dernier_contact_at'] ?? null,
        ]);

        JournalPlateforme::enregistrer('notes_modifiees', $demande);

        return back()->with('succes', 'Notes et contact mis à jour pour '.$demande->nom_agence.'.');
    }

    public function journal(): View
    {
        return view('plateforme.journal', [
            'entrees' => JournalPlateforme::with('user')
                ->latest()
                ->paginate(20),
        ]);
    }
}
