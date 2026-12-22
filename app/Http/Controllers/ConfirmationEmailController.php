<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConfirmationEmailController extends Controller
{
    /** Confirme l'adresse d'un compte via le lien signé reçu par e-mail. */
    public function confirmer(Request $request, User $utilisateur): RedirectResponse
    {
        if ($utilisateur->email_verified_at === null) {
            $utilisateur->forceFill(['email_verified_at' => now()])->save();
        }

        $connecte = Auth::user();

        if ($connecte instanceof User && $connecte->id === $utilisateur->id) {
            return redirect()
                ->route('tableau-de-bord')
                ->with('succes', 'Votre adresse e-mail est confirmée.');
        }

        return redirect()
            ->route('connexion')
            ->with('succes', 'Votre adresse e-mail est confirmée. Vous pouvez vous connecter.');
    }
}
