<?php

namespace App\Models\Concerns;

/**
 * Les références (dossier, client, facture) sont uniques par agence seulement :
 * une adresse doit donc toujours charger la fiche de l'agence connectée.
 */
trait ResoutParAgence
{
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->when(
                auth()->user()?->agence_id,
                fn ($requete, $agenceId) => $requete->where($this->qualifyColumn('agence_id'), $agenceId),
            );
    }
}
