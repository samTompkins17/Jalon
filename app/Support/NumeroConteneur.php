<?php

namespace App\Support;

final class NumeroConteneur
{
    public static function normaliser(string $numero): string
    {
        return strtoupper((string) preg_replace('/[\s-]+/', '', trim($numero)));
    }

    public static function estValide(string $numero): bool
    {
        $numero = self::normaliser($numero);
        if (! preg_match('/^[A-Z]{3}[UJZ][0-9]{7}$/', $numero)) {
            return false;
        }

        $somme = 0;
        for ($i = 0; $i < 10; $i++) {
            $caractere = $numero[$i];
            if (ctype_digit($caractere)) {
                $valeur = (int) $caractere;
            } else {
                $ordinal = ord($caractere) - ord('A') + 10;
                $valeur = $ordinal + intdiv($ordinal - 1, 10);
            }
            $somme += $valeur * (2 ** $i);
        }

        return (int) $numero[10] === ($somme % 11) % 10;
    }
}
