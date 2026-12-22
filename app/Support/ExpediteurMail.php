<?php

namespace App\Support;

use App\Models\Agence;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Adresse d'expédition propre à une agence (section « Intégrations » des
 * paramètres), avec repli sur la configuration « mail.from » de la plateforme.
 *
 * Les serveurs SMTP (Gmail notamment) refusent un expéditeur qui ne leur
 * appartient pas : un envoi est donc rejoué avec l'adresse de la plateforme,
 * pour qu'un réglage d'agence refusé ne bloque ni les alertes ni les
 * invitations.
 */
class ExpediteurMail
{
    /** @return array{0: string, 1: string}|null */
    public static function pour(?Agence $agence): ?array
    {
        if (! $agence) {
            return null;
        }

        $adresse = $agence->parametre('mail_expediteur_adresse');

        if (! is_string($adresse) || ! filter_var($adresse, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $nom = trim((string) $agence->parametre('mail_expediteur_nom', ''));
        $nom = $nom !== '' ? $nom : (string) ($agence->nom ?? config('app.name'));

        return [$adresse, $nom];
    }

    /** Applique l'expéditeur de l'agence au message, s'il est configuré. */
    public static function appliquer(Mailable $message, ?Agence $agence): Mailable
    {
        $expediteur = self::pour($agence);

        return $expediteur ? $message->from($expediteur[0], $expediteur[1]) : $message;
    }

    /**
     * Envoie un message avec l'expéditeur de l'agence, puis une seule fois de
     * plus avec celui de la plateforme si le SMTP refuse la première adresse.
     *
     * @param  callable(): Mailable  $fabrique  message neuf à chaque tentative
     * @return bool  vrai si le message est parti
     */
    public static function envoyer(callable $fabrique, ?Agence $agence, ?string $destinataire, string $contexte = 'e-mail'): bool
    {
        if (! $destinataire) {
            return false;
        }

        $expediteur = self::pour($agence);

        if ($expediteur) {
            try {
                Mail::to($destinataire)->send(self::appliquer($fabrique(), $agence));

                return true;
            } catch (\Throwable $exception) {
                Log::warning("Envoi d'un {$contexte} refusé avec l'expéditeur de l'agence : nouvelle tentative avec l'adresse de la plateforme.", [
                    'agence_id' => $agence?->id,
                    'expediteur' => $expediteur[0],
                    'erreur' => $exception->getMessage(),
                ]);
            }
        }

        try {
            Mail::to($destinataire)->send(self::appliquer($fabrique(), null));

            return true;
        } catch (\Throwable $exception) {
            Log::warning("Échec de l'envoi d'un {$contexte}.", [
                'agence_id' => $agence?->id,
                'erreur' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
