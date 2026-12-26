<?php

namespace App\Enums;

enum CategorieCout: string
{
    case Transit = 'transit';
    case Douane = 'douane';
    case Manutention = 'manutention';
    case Transport = 'transport';
    case Divers = 'divers';
    case Caution = 'caution';
    case Debours = 'debours';

    public function libelle(): string
    {
        return match ($this) {
            self::Transit => 'Transit',
            self::Douane => 'Douane',
            self::Manutention => 'Manutention',
            self::Transport => 'Transport',
            self::Divers => 'Divers',
            self::Caution => 'Caution',
            self::Debours => 'Débours',
        };
    }
}
