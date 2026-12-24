<?php

namespace App\Http\Middleware;

use App\Models\ParametreAgence;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AgenceActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        // Un compte désactivé en cours de session est déconnecté immédiatement.
        if ($utilisateur && ! $utilisateur->estActif()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('connexion')
                ->with('erreur', 'Votre compte a été désactivé. Contactez votre administrateur.');
        }

        // Déconnexion après la durée d'inactivité choisie par l'agence.
        if ($utilisateur?->agence_id) {
            $minutes = (int) ParametreAgence::valeur($utilisateur->agence_id, 'securite_inactivite_minutes');
            $derniere = $request->session()->get('derniere_activite');

            if ($derniere && now()->timestamp - $derniere > $minutes * 60) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('connexion')->with('erreur', 'Session fermée après une période d’inactivité.');
            }

            $request->session()->put('derniere_activite', now()->timestamp);
        }

        abort_unless($utilisateur && ! $utilisateur->estSuperAdmin() && $utilisateur->agence_id, 403);
        abort_unless($utilisateur->agence?->active, 403, 'L’accès à cette agence est suspendu.');

        return $next($request);
    }
}
