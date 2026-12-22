@extends('layouts.plateforme')

@section('titre', 'Demandes de démonstration')

@section('sous-titre', 'Créneaux demandés depuis la page « Demander une démo », du plus proche au plus lointain.')

@section('contenu')
    @php
        $numeroWhatsapp = function (?string $telephone): string {
            $numero = preg_replace('/\D/', '', (string) $telephone);

            return strlen($numero) === 8 ? '228'.$numero : $numero;
        };
    @endphp

    <section class="grid gap-4" aria-labelledby="demos-titre">
        <div class="console-section-titre" data-anim="arrive">
            <div>
                <p class="etiquette">Vitrine</p>
                <h2 id="demos-titre" class="carte-titre">Demandes de démonstration</h2>
                <p class="carte-sous-titre">Leads entrants depuis le site public, à recontacter pour planifier la démo.</p>
            </div>
            <span class="console-pastille">
                <x-icone nom="calendrier" :taille="13" />
                {{ $demandesDemo }} au total
            </span>
        </div>

        <div class="carte overflow-hidden" data-anim="arrive">
            <div class="tableau-scroll">
                <table class="tableau">
                    <thead>
                        <tr>
                            <th scope="col">Créneau demandé</th>
                            <th scope="col">Demandeur</th>
                            <th scope="col">Contact</th>
                            <th scope="col">Format</th>
                            <th scope="col">Reçue le</th>
                            <th scope="col" class="cellule-droite"><span class="sr-only">Détails</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($demos as $demo)
                            <tr class="ligne-demo"
                                data-demo-ligne="#modale-demo-{{ $demo->id }}"
                                tabindex="0"
                                aria-label="Voir la demande de {{ $demo->nom }}">
                                <td class="cellule-compacte">
                                    <p class="font-semibold">{{ $demo->creneau_at->translatedFormat('l j F Y') }}</p>
                                    <p class="text-[12px] text-muted">{{ $demo->creneau_at->format('H:i') }} · heure de Lomé</p>
                                </td>
                                <td>
                                    <p class="font-medium">{{ $demo->nom }}</p>
                                    <p class="text-[12px] text-muted">{{ $demo->agence ?: 'Sans agence' }}</p>
                                    @if ($demo->message)
                                        <p class="mt-1 text-[12px] text-muted">{{ \Illuminate\Support\Str::limit($demo->message, 90) }}</p>
                                    @endif
                                </td>
                                <td class="cellule-compacte">
                                    <p><a href="mailto:{{ $demo->email }}">{{ $demo->email }}</a></p>
                                    <p class="text-[12px] text-muted">{{ $demo->telephone }}</p>
                                </td>
                                <td>
                                    <x-badge :variante="$demo->format === 'presentiel' ? 'vert' : 'ambre'">
                                        {{ $demo->libelleFormat() }}
                                    </x-badge>
                                </td>
                                <td class="cellule-compacte text-[12px] text-muted">
                                    {{ $demo->created_at->translatedFormat('j M Y à H:i') }}
                                </td>
                                <td class="cellule-droite">
                                    <button type="button"
                                            class="btn btn-icone"
                                            data-modale-ouvrir="#modale-demo-{{ $demo->id }}"
                                            aria-label="Voir la demande de {{ $demo->nom }}">
                                        <x-icone nom="oeil" :taille="16" />
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-etat-vide icone="calendrier" titre="Aucune demande de démonstration"
                                                 texte="Les demandes envoyées depuis la vitrine apparaîtront ici avec le créneau choisi." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($demos->hasPages())
                <div class="carte-corps border-t" style="border-color: var(--c-line-soft)">
                    <x-pagination :paginateur="$demos" />
                </div>
            @endif
        </div>
    </section>

    {{-- Détail complet de chaque demande ------------------------------- --}}
    @foreach ($demos as $demo)
        @php
            $numero = $numeroWhatsapp($demo->telephone);
        @endphp

        <x-modale
            id="modale-demo-{{ $demo->id }}"
            titre="Demande de démonstration"
            :sous-titre="$demo->nom.($demo->agence ? ' · '.$demo->agence : '')"
            large
        >
            <dl class="console-fiche mb-4">
                <div>
                    <dt>Créneau demandé</dt>
                    <dd>
                        {{ $demo->creneau_at->translatedFormat('l j F Y') }} à {{ $demo->creneau_at->format('H:i') }}
                        <span class="text-muted">(heure de Lomé)</span>
                    </dd>
                </div>

                <div>
                    <dt>Format</dt>
                    <dd>{{ $demo->libelleFormat() }}</dd>
                </div>

                <div>
                    <dt>Demandeur</dt>
                    <dd>{{ $demo->nom }}</dd>
                </div>

                <div>
                    <dt>Agence</dt>
                    <dd>{{ $demo->agence ?: '—' }}</dd>
                </div>

                <div>
                    <dt>E-mail</dt>
                    <dd><a href="mailto:{{ $demo->email }}">{{ $demo->email }}</a></dd>
                </div>

                <div>
                    <dt>Téléphone</dt>
                    <dd>{{ $demo->telephone ?: '—' }}</dd>
                </div>

                <div class="pleine">
                    <dt>Demande reçue le</dt>
                    <dd>{{ $demo->created_at->translatedFormat('j F Y à H:i') }}</dd>
                </div>

                <div class="pleine">
                    <dt>Description de la demande</dt>
                    <dd>
                        @if ($demo->message)
                            <div class="console-demo-message">{{ $demo->message }}</div>
                        @else
                            <span class="text-muted">Le demandeur n’a pas laissé de message.</span>
                        @endif
                    </dd>
                </div>
            </dl>

            <div class="console-demo-actions">
                @if ($numero !== '')
                    <x-bouton :href="'https://wa.me/'.$numero" target="_blank" rel="noopener" icone="telephone">
                        Écrire sur WhatsApp
                    </x-bouton>
                @endif

                <x-bouton :href="'mailto:'.$demo->email" variante="contour" icone="document">
                    Envoyer un e-mail
                </x-bouton>
            </div>

            <div class="modale-pied">
                <x-bouton variante="contour" type="button" data-modale-fermer>Fermer</x-bouton>
            </div>
        </x-modale>
    @endforeach
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var lignes = Array.prototype.slice.call(document.querySelectorAll('[data-demo-ligne]'));

            lignes.forEach(function (ligne) {
                var ouvrir = function () {
                    var bouton = ligne.querySelector('[data-modale-ouvrir]');
                    if (bouton) bouton.click();
                };

                ligne.addEventListener('click', function (evenement) {
                    // Les liens et boutons placés dans la ligne gardent leur propre action.
                    if (evenement.target.closest('a, button, input, select, textarea, label')) return;
                    ouvrir();
                });

                ligne.addEventListener('keydown', function (evenement) {
                    if (evenement.key === 'Enter' || evenement.key === ' ') {
                        evenement.preventDefault();
                        ouvrir();
                    }
                });
            });
        });
    </script>
@endpush
