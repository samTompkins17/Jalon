<?php

namespace App\Http\Controllers;

use App\Models\Alerte;
use App\Models\Conteneur;
use App\Models\Cout;
use App\Models\Dossier;
use App\Models\Facture;
use App\Models\JournalActivite;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $agenceId = $request->user()->agence_id;

        $periodes = [
            'jour' => ['du jour', 'à hier', today()->startOfDay(), today()->endOfDay(), today()->subDay()->startOfDay(), today()->subDay()->endOfDay()],
            'semaine' => ['de la semaine', 'à la semaine dernière', now()->startOfWeek(), now()->endOfWeek(), now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()],
            'mois' => ['du mois', 'au mois dernier', now()->startOfMonth(), now()->endOfMonth(), now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
            'trimestre' => ['du trimestre', 'au trimestre dernier', now()->startOfQuarter(), now()->endOfQuarter(), now()->subQuarter()->startOfQuarter(), now()->subQuarter()->endOfQuarter()],
        ];

        $periode = array_key_exists((string) $request->query('periode'), $periodes)
            ? (string) $request->query('periode')
            : 'mois';

        [$libellePeriode, $comparaison, $debut, $fin, $debutPrecedent, $finPrecedent] = $periodes[$periode];

        $caPeriode = $this->chiffreAffaires($agenceId, $debut, $fin);
        $caPrecedent = $this->chiffreAffaires($agenceId, $debutPrecedent, $finPrecedent);

        $variation = $caPrecedent > 0
            ? (($caPeriode - $caPrecedent) / $caPrecedent) * 100
            : null;

        $mois = collect(range(5, 0))
            ->map(fn (int $retour) => now()->startOfMonth()->subMonths($retour));

        $labelsMois = $mois->map(fn (Carbon $date) => Str::ucfirst($date->translatedFormat('M')))->all();
        $premierMois = $mois->first()->copy()->startOfMonth();
        $dernierMois = $mois->last()->copy()->endOfMonth();
        $clesMois = $mois->map(fn (Carbon $date) => $date->format('Y-m'))->all();

        $dossiersParMoisRegroupes = Dossier::query()
            ->where('agence_id', $agenceId)
            ->whereBetween('created_at', [$premierMois, $dernierMois])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mois, COUNT(*) as total")
            ->groupBy('mois')
            ->pluck('total', 'mois');

        $dossiersParMois = collect($clesMois)
            ->map(fn (string $cle) => (int) ($dossiersParMoisRegroupes[$cle] ?? 0))
            ->all();

        $barresCa12 = $this->chiffreAffairesParMois($agenceId, 12);
        $caParMois = collect(array_slice($barresCa12, -6))
            ->map(fn (float $ca) => round($ca / 1_000_000, 2))
            ->all();

        $coutsParMoisRegroupes = Cout::query()
            ->join('dossiers', 'dossiers.id', '=', 'couts.dossier_id')
            ->where('dossiers.agence_id', $agenceId)
            ->where('couts.categorie', '!=', 'caution')
            ->whereBetween('couts.date', [$premierMois->toDateString(), $dernierMois->toDateString()])
            ->selectRaw("DATE_FORMAT(couts.date, '%Y-%m') as mois, SUM(couts.montant) as total")
            ->groupBy('mois')
            ->pluck('total', 'mois');

        $coutsParMois = collect($clesMois)
            ->map(fn (string $cle) => (float) ($coutsParMoisRegroupes[$cle] ?? 0))
            ->all();

        $margeParMois = collect($caParMois)
            ->map(fn (float $ca, int $index) => round($ca - ($coutsParMois[$index] / 1_000_000), 2))
            ->all();

        return view('tableau-de-bord', [
            'periode' => $periode,
            'libellePeriode' => $libellePeriode,
            'comparaison' => $comparaison,
            'caPeriode' => $caPeriode,
            'variation' => $variation,
            'statsKpi' => $this->statsKpi($agenceId),
            'barresCa12' => $barresCa12,
            'labelsMois' => $labelsMois,
            'dossiersParMois' => $dossiersParMois,
            'caParMois' => $caParMois,
            'margeParMois' => $margeParMois,
            'echeances' => $this->echeances($agenceId),
            'factureProche' => Facture::query()
                ->where('agence_id', $agenceId)
                ->whereIn('statut', ['impayee', 'partielle'])
                ->with('client')
                ->orderBy('date_echeance')
                ->first(),
            'alertesImportantes' => $this->alertesImportantes($agenceId),
            'derniersDossiers' => $this->derniersDossiers($agenceId),
            'journal' => $this->journal($agenceId),
        ]);
    }

    private function chiffreAffaires(int $agenceId, Carbon $debut, Carbon $fin): float
    {
        return (float) Facture::where('agence_id', $agenceId)
            ->whereBetween('date_facture', [$debut->toDateString(), $fin->toDateString()])
            ->sum('total');
    }

    /** CA mensuel des N derniers mois (mois courant en dernier), indexé par « Y-m ». */
    private function chiffreAffairesParMois(int $agenceId, int $nombreMois): array
    {
        $debut = now()->startOfMonth()->subMonths($nombreMois - 1);

        $parMois = Facture::where('agence_id', $agenceId)
            ->where('date_facture', '>=', $debut->toDateString())
            ->selectRaw("DATE_FORMAT(date_facture, '%Y-%m') as mois, SUM(total) as total")
            ->groupBy('mois')
            ->pluck('total', 'mois');

        return collect(range($nombreMois - 1, 0, -1))
            ->mapWithKeys(function (int $retour) use ($parMois) {
                $cle = now()->startOfMonth()->subMonths($retour)->format('Y-m');

                return [$cle => (float) ($parMois[$cle] ?? 0)];
            })
            ->values()
            ->all();
    }

    /** Compteurs de la rangée KPI, tous scopés à l'agence. */
    private function statsKpi(int $agenceId): array
    {
        $conteneursBase = fn () => Conteneur::query()
            ->where('statut', 'au_port')
            ->whereHas('dossier', fn ($requete) => $requete->where('agence_id', $agenceId));

        return [
            'dossiers' => Dossier::where('agence_id', $agenceId)
                ->where('brouillon', false)
                ->where(fn ($requete) => $requete->where('jalon_actuel', '<', 9)->orWhereNull('date_cloture'))
                ->count(),
            'conteneurs' => $conteneursBase()->count(),
            'franchises' => $conteneursBase()
                ->whereNotNull('fin_franchise')
                ->whereDate('fin_franchise', '<=', today())
                ->count(),
            'factures' => Facture::where('agence_id', $agenceId)
                ->whereIn('statut', ['impayee', 'partielle'])
                ->count(),
        ];
    }

    /** @return Collection<int, Conteneur> */
    private function echeances(int $agenceId): Collection
    {
        return Conteneur::query()
            ->where('statut', 'au_port')
            ->whereHas('dossier', fn ($requete) => $requete->where('agence_id', $agenceId))
            ->with(['dossier.client'])
            ->whereNotNull('fin_franchise')
            ->orderBy('fin_franchise')
            ->limit(3)
            ->get();
    }

    /** @return Collection<int, Alerte> */
    private function alertesImportantes(int $agenceId): Collection
    {
        return Alerte::query()
            ->where('agence_id', $agenceId)
            ->where('lue', false)
            ->with('dossier')
            ->orderByRaw("FIELD(gravite, 'critique', 'haute', 'moyenne', 'basse')")
            ->orderByDesc('date_alerte')
            ->limit(3)
            ->get();
    }

    /** @return Collection<int, Dossier> */
    private function derniersDossiers(int $agenceId): Collection
    {
        return Dossier::query()
            ->where('agence_id', $agenceId)
            ->where('brouillon', false)
            ->with('client')
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();
    }

    /** @return Collection<int, JournalActivite> */
    private function journal(int $agenceId): Collection
    {
        return JournalActivite::query()
            ->where('agence_id', $agenceId)
            ->with('user')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();
    }
}
