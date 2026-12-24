<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Alertes de surestarie générées chaque matin (aucun doublon grâce à la clé unique).
// Chaque agence choisit son heure d'envoi ; les doublons sont impossibles.
Schedule::command('jalon:alertes --planifie')->everyFifteenMinutes();

// Sauvegarde de la base et des documents privés, conservée 7 jours.
Schedule::command('jalon:sauvegarde')->dailyAt('02:30');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
