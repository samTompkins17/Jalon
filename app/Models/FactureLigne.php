<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactureLigne extends Model
{
    protected $table = 'facture_lignes';

    protected $fillable = ['facture_id', 'designation', 'quantite', 'prix_unitaire', 'montant', 'tva_taux', 'ordre'];

    protected function casts(): array
    {
        return [
            'quantite' => 'float',
            'prix_unitaire' => 'float',
            'montant' => 'float',
            'tva_taux' => 'float',
            'ordre' => 'integer',
        ];
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }
}
