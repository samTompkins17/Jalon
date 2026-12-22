@extends('layouts.plateforme')

@section('titre', 'Tableau de bord')
@section('sous-titre', 'Inscriptions, chiffre d’affaires et activité du réseau Jalon.')

@section('contenu')
    @php
        $fcfa = fn (float $valeur): string => \App\Support\Format::fcfa($valeur);
    @endphp

    {{-- Indicateurs ------------------------------------------------------ --}}
    <section class="console-tuiles" aria-label="Indicateurs de la plateforme">
        <article class="console-tuile" data-anim="arrive" data-index="0">
            <div class="console-tuile-inner">
                <span class="picto"><x-icone nom="equipe" :taille="18" /></span>
                <div class="min-w-0">
                    <p class="valeur"><x-anim.counter :value="number_format($totalAgences, 0, ',', ' ')" /></p>
                    <p class="libelle">Agences</p>
                    <p class="detail">{{ $agencesActives }} active{{ $agencesActives > 1 ? 's' : '' }} · {{ $agencesSuspendues }} suspendue{{ $agencesSuspendues > 1 ? 's' : '' }}</p>
                </div>
            </div>
        </article>

        <article class="console-tuile" data-anim="arrive" data-index="1">
            <div class="console-tuile-inner">
                <span class="picto"><x-icone nom="utilisateur" :taille="18" /></span>
                <div class="min-w-0">
                    <p class="valeur"><x-anim.counter :value="number_format($totalComptes, 0, ',', ' ')" /></p>
                    <p class="libelle">Comptes inscrits</p>
                    <p class="detail">+{{ $comptesCeMois }} ce mois</p>
                </div>
            </div>
        </article>

        <article class="console-tuile" data-anim="arrive" data-index="2">
            <div class="console-tuile-inner">
                <span class="picto"><x-icone nom="facturation" :taille="18" /></span>
                <div class="min-w-0">
                    <p class="valeur">{{ $fcfa($caTotal) }}</p>
                    <p class="libelle">Chiffre d’affaires facturé</p>
                    <p class="detail">{{ $facturesOuvertes }} facture{{ $facturesOuvertes > 1 ? 's' : '' }} ouverte{{ $facturesOuvertes > 1 ? 's' : '' }}</p>
                </div>
            </div>
        </article>

        <article class="console-tuile" data-anim="arrive" data-index="3">
            <div class="console-tuile-inner">
                <span class="picto picto--vert"><x-icone nom="paiement" :taille="18" /></span>
                <div class="min-w-0">
                    <p class="valeur">{{ $fcfa($encaisseTotal) }}</p>
                    <p class="libelle">Encaissé</p>
                    <p class="detail">Sur l’ensemble du réseau</p>
                </div>
            </div>
        </article>

        <article class="console-tuile" data-anim="arrive" data-index="4">
            <div class="console-tuile-inner">
                <span class="picto picto--rose"><x-icone nom="horloge" :taille="18" /></span>
                <div class="min-w-0">
                    <p class="valeur">{{ $fcfa($encours) }}</p>
                    <p class="libelle">Reste à encaisser</p>
                    <p class="detail">Factures non soldées</p>
                </div>
            </div>
        </article>

        <article class="console-tuile" data-anim="arrive" data-index="5">
            <div class="console-tuile-inner">
                <span class="picto"><x-icone nom="clients" :taille="18" /></span>
                <div class="min-w-0">
                    <p class="valeur"><x-anim.counter :value="$demandesEnAttente" /></p>
                    <p class="libelle">Demandes d’accès</p>
                    <p class="detail">{{ $demandesCeMois }} ce mois · {{ $demosTotal }} démo{{ $demosTotal > 1 ? 's' : '' }}</p>
                </div>
            </div>
        </article>
    </section>

    {{-- Graphiques ------------------------------------------------------- --}}
    <div class="console-graphiques">
        <x-carte
            etiquette="Acquisition"
            titre="Inscriptions par mois"
            sous-titre="Nouvelles agences et nouveaux comptes sur les 12 derniers mois"
            data-anim="arrive"
        >
            <x-slot:actions>
                <div class="console-legende">
                    <span><i style="background: var(--c-brand)"></i>Agences</span>
                    <span><i style="background: var(--c-teal)"></i>Comptes</span>
                </div>
            </x-slot:actions>

            <div class="console-graphique">
                <canvas id="graphique-inscriptions" data-graphique role="img" aria-label="Nombre d’agences et de comptes créés par mois"></canvas>
            </div>
        </x-carte>

        <x-carte
            etiquette="Chiffre d’affaires"
            titre="Facturé et encaissé"
            sous-titre="En milliers de FCFA, sur les 12 derniers mois"
            data-anim="arrive"
        >
            <x-slot:actions>
                <div class="console-legende">
                    <span><i style="background: var(--c-brand)"></i>Facturé</span>
                    <span><i style="background: var(--c-vert)"></i>Encaissé</span>
                </div>
            </x-slot:actions>

            <div class="console-graphique">
                <canvas id="graphique-ca" data-graphique role="img" aria-label="Montants facturés et encaissés par mois"></canvas>
            </div>
        </x-carte>
    </div>

    {{-- Dernières inscriptions ------------------------------------------- --}}
    <section class="grid gap-4" aria-labelledby="inscriptions-titre">
        <div class="console-section-titre" data-anim="arrive">
            <div>
                <p class="etiquette">Réseau</p>
                <h2 id="inscriptions-titre" class="carte-titre">Dernières agences inscrites</h2>
                <p class="carte-sous-titre">
                    {{ $agencesCeMois }} inscription{{ $agencesCeMois > 1 ? 's' : '' }} ce mois-ci.
                </p>
            </div>
            <a href="{{ route('plateforme.index') }}" class="console-pastille">
                <x-icone nom="chevron-droit" :taille="13" />
                Toutes les agences
            </a>
        </div>

        <div class="carte overflow-hidden" data-anim="arrive">
            <div class="tableau-scroll">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th scope="col">Agence</th>
                            <th scope="col">Type</th>
                            <th scope="col">Comptes</th>
                            <th scope="col">Inscription</th>
                            <th scope="col" class="cellule-droite">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dernieresAgences as $agence)
                            <tr>
                                <td>
                                    <p class="font-medium">{{ $agence->nom }}</p>
                                    <p class="text-[12px] text-muted">{{ $agence->slug }}</p>
                                </td>
                                <td>{{ $agence->type === 'solo' ? 'Solo' : 'Agence' }}</td>
                                <td>{{ $agence->users_count }}</td>
                                <td>{{ $agence->created_at?->translatedFormat('j M Y') }}</td>
                                <td class="cellule-droite">
                                    <x-badge :variante="$agence->active ? 'vert' : 'rose'">
                                        {{ $agence->active ? 'En activité' : 'Suspendue' }}
                                    </x-badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-etat-vide icone="equipe" titre="Aucune agence" texte="Les inscriptions apparaîtront ici." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Alertes de plateforme et dossiers récents ------------------------- --}}
    <div class="grid gap-5 lg:grid-cols-2">
        <x-carte etiquette="Surveillance réseau" titre="Alertes critiques/hautes" data-anim="arrive">
            <x-slot:actions>
                <a href="{{ route('alertes.index') }}" class="lien-action">Voir toutes les alertes</a>
            </x-slot:actions>

            @forelse ($alertesPlateforme as $alerte)
                <div class="ligne-info">
                    <div class="min-w-0">
                        <p class="titre">{{ $alerte->titre }}</p>
                        <p class="detail">{{ $alerte->dossier?->agence?->nom }} · {{ $alerte->dossier?->reference }}</p>
                    </div>

                    <div class="droite">
                        <x-badge :variante="match ($alerte->gravite->value) {
                            'critique' => 'rose',
                            'haute' => 'ambre',
                            default => null,
                        }">{{ ucfirst($alerte->gravite->value) }}</x-badge>
                    </div>
                </div>
            @empty
                <x-etat-vide icone="alertes" titre="Aucune alerte critique" texte="Le réseau est stable." />
            @endforelse
        </x-carte>

        <x-carte etiquette="Activité réseau" titre="Dossiers récents" data-anim="arrive">
            <div class="tableau-scroll">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th scope="col">Agence</th>
                            <th scope="col">Référence</th>
                            <th scope="col">Client</th>
                            <th scope="col" class="cellule-droite">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dossiersRecents as $dossier)
                            <tr>
                                <td class="cellule-compacte">{{ $dossier->agence?->nom }}</td>
                                <td class="reference cellule-compacte">{{ $dossier->reference }}</td>
                                <td class="cellule-client">{{ $dossier->client?->nom }}</td>
                                <td class="cellule-droite">
                                    <x-badge :variante="match ($dossier->etat) {
                                        'livre' => 'vert',
                                        'en_retard' => 'rose',
                                        'brouillon' => null,
                                        default => 'bleu',
                                    }">{{ $dossier->etat_label }}</x-badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <x-etat-vide icone="dossiers" titre="Aucun dossier" texte="Les dossiers du réseau apparaîtront ici." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-carte>
    </div>
@endsection

@push('scripts')
    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            if (! window.Jalon) {
                return;
            }

            const labels = @json($labelsMois);
            const agences = @json($agencesParMois);
            const comptes = @json($comptesParMois);

            window.Jalon.graphiqueDepuis(document.getElementById('graphique-inscriptions'), {
                labels,
                series: [
                    { label: 'Agences', data: agences, couleur: '--c-brand' },
                    { label: 'Comptes', data: comptes, couleur: '--c-teal' },
                ],
                groupe: true,
                maximum: Math.max(...agences, ...comptes, 1) * 1.35,
                epaisseur: 22,
                arrondi: 6,
            });

            const facture = @json($factureParMois);
            const encaisse = @json($encaisseParMois);

            window.Jalon.graphiqueDepuis(document.getElementById('graphique-ca'), {
                labels,
                series: [
                    { label: 'Facturé', data: facture, couleur: '--c-brand' },
                    { label: 'Encaissé', data: encaisse, couleur: '--c-vert' },
                ],
                groupe: true,
                maximum: Math.max(...facture, ...encaisse, 1) * 1.35,
                epaisseur: 22,
                arrondi: 6,
                suffixe: ' k FCFA',
            });
        });
    </script>
@endpush
