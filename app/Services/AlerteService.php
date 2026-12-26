<?php

namespace App\Services;

use App\Enums\EcheanceAlerte;
use App\Enums\RoleUtilisateur;
use App\Enums\StatutConteneur;
use App\Mail\AlerteSurestarieMail;
use App\Models\Alerte;
use App\Models\Conteneur;
use App\Models\Notification;
use App\Models\ParametreAgence;
use App\Models\User;
use App\Support\ExpediteurMail;

/**
 * ALERTE SURESTARIE (priorité absolue).
 * Génère une alerte J-2 (Moyenne), J-1 (Haute) et J0 (Critique) par conteneur,
 * sans doublon, puis notifie dans l'application et par e-mail.
 */
class AlerteService
{
    public const TITRES = [
        'J-2' => 'Franchise à J-2',
        'J-1' => 'Franchise à J-1',
        'J0' => 'Franchise dépassée',
    ];

    /** Retourne le nombre d'alertes nouvellement créées. */
    public function generer(bool $envoyerEmail = true): int
    {
        $creees = 0;

        $conteneurs = Conteneur::query()
            ->with(['dossier.agence', 'dossier.client', 'dossier.transitaire'])
            ->where('statut', StatutConteneur::AuPort)
            ->where(fn ($query) => $query->whereNotNull('fin_franchise')->orWhereNotNull('fin_franchise_terminal'))
            ->get();

        foreach ($conteneurs as $conteneur) {
            $dossier = $conteneur->dossier;
            if (! $dossier) {
                continue;
            }

            $compteurs = [
                'armateur' => ['fin' => $conteneur->fin_franchise, 'libelle' => 'Surestarie armateur'],
                'terminal' => ['fin' => $conteneur->fin_franchise_terminal, 'libelle' => 'Stationnement terminal'],
            ];

            foreach ($compteurs as $typeCompteur => $configuration) {
                $fin = $configuration['fin'];
                if (! $fin) {
                    continue;
                }
                $jours = (int) today()->diffInDays($fin, false);
                $echeance = EcheanceAlerte::depuisJoursRestants($jours);
                if (! $echeance) {
                    continue;
                }

                $titre = $echeance->value === 'J0'
                    ? $configuration['libelle'].($typeCompteur === 'armateur' ? ' dépassée' : ' dépassé')
                    : $configuration['libelle'].' à '.$echeance->value;
                $alerte = Alerte::firstOrCreate(
                    [
                        'conteneur_id' => $conteneur->id,
                        'compteur' => $typeCompteur,
                        'echeance' => $echeance->value,
                    ],
                    [
                        'agence_id' => $dossier->agence_id,
                        'dossier_id' => $dossier->id,
                        'type' => 'franchise',
                        'titre' => $titre,
                        'description' => sprintf(
                            'Échéance du %s · Dossier %s · %s',
                            $fin->translatedFormat('j M Y'),
                            $dossier->reference,
                            $dossier->client?->nom ?? 'Client'
                        ),
                        'cible' => 'Conteneur '.$conteneur->numero_formate,
                        'gravite' => $echeance->gravite()->value,
                        'lue' => false,
                        'date_alerte' => today(),
                        'statut_envoi' => 'en_attente',
                    ]
                );

                if ($alerte->wasRecentlyCreated) {
                    $creees++;
                    $this->notifier($alerte, $envoyerEmail);
                }
            }
        }

        return $creees;
    }

    /** Crée les notifications internes et envoie les e-mails configurés. */
    public function notifier(Alerte $alerte, bool $envoyerEmail = true): void
    {
        $agence = $alerte->agence;
        $parametres = $agence?->relationLoaded('parametres')
            ? $agence->parametres->pluck('valeur', 'cle')->all()
            : ParametreAgence::where('agence_id', $alerte->agence_id)->get()->pluck('valeur', 'cle')->all();

        $destinataires = $parametres['alertes_destinataires'] ?? ['transitaire', 'administrateur'];
        $destinataires = is_array($destinataires) ? $destinataires : (array) $destinataires;

        $canalApp = (bool) ($parametres['alertes_canal_app'] ?? true);
        $canalEmail = $envoyerEmail && (bool) ($parametres['alertes_canal_email'] ?? true);

        $utilisateurs = User::query()
            ->where('agence_id', $alerte->agence_id)
            ->whereIn('role', array_map(fn ($r) => $r instanceof RoleUtilisateur ? $r->value : $r, $destinataires))
            ->where('statut_activation', 'actif')
            ->get();

        if ($utilisateurs->isEmpty()) {
            $utilisateurs = User::query()
                ->where('agence_id', $alerte->agence_id)
                ->whereIn('role', ['administrateur', 'transitaire'])
                ->get();
        }

        $lien = '/alertes';

        foreach ($utilisateurs as $utilisateur) {
            if ($canalApp) {
                Notification::firstOrCreate(
                    ['user_id' => $utilisateur->id, 'alerte_id' => $alerte->id, 'canal' => 'app'],
                    [
                        'titre' => $alerte->titre,
                        'message' => $alerte->description ?? $alerte->titre,
                        'lien' => $lien,
                    ]
                );
            }

            if ($canalEmail && $utilisateur->email) {
                // Un expéditeur refusé par le SMTP bascule sur celui de la plateforme.
                $envoye = ExpediteurMail::envoyer(
                    fn () => new AlerteSurestarieMail($alerte, $utilisateur),
                    $agence,
                    $utilisateur->email,
                    'alerte surestarie ('.$alerte->titre.')',
                );

                if ($envoye) {
                    Notification::firstOrCreate(
                        ['user_id' => $utilisateur->id, 'alerte_id' => $alerte->id, 'canal' => 'email'],
                        [
                            'titre' => $alerte->titre,
                            'message' => $alerte->description ?? $alerte->titre,
                            'lien' => $lien,
                        ]
                    );
                }
            }
        }

        $alerte->forceFill([
            'statut_envoi' => $utilisateurs->isNotEmpty() ? 'envoyee' : 'echec',
            'envoyee_at' => $utilisateurs->isNotEmpty() ? now() : null,
        ])->save();
    }
}
