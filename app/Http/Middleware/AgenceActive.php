<?php

namespace App\Http\Middleware;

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

        abort_unless($utilisateur && ! $utilisateur->estSuperAdmin() && $utilisateur->agence_id, 403);
        abort_unless($utilisateur->agence?->active, 403, 'L’accès à cette agence est suspendu.');

        return $next($request);
    }
}
