@extends('layouts.plateforme')

@section('titre', 'Comptes')
@section('sous-titre', 'Tous les utilisateurs de la plateforme, leur rattachement et leur état d’accès.')

@section('contenu')
    @php
        $initiales = fn (?string $nom): string => \App\Support\Format::initiales((string) $nom);
        $variantesStatut = [
            'actif' => 'vert',
            'en_attente' => 'ambre',
            'expire' => 'rose',
        ];
        $variantesRole = [
            'administrateur' => 'encre',
            'transitaire' => 'bleu',
            'comptable' => 'orange',
            'client' => 'jaune',
        ];
        $filtresActifs = $recherche !== '' || $type !== 'agence' || $role !== 'tous' || $statut !== 'tous' || $agenceId > 0;
    @endphp

    <div class="grid gap-4">
        {{-- Indicateurs ---------------------------------------------------- --}}
        <section class="console-tuiles console-tuiles--cinq" aria-label="Indicateurs des comptes">
            <article class="console-tuile" data-anim="arrive" data-index="0">
                <div class="console-tuile-inner">
                    <span class="picto"><x-icone nom="utilisateur" :taille="18" /></span>
                    <div class="min-w-0">
                        <p class="valeur"><x-anim.counter :value="number_format($totalComptes, 0, ',', ' ')" /></p>
                        <p class="libelle">Comptes</p>
                        <p class="detail">Toutes agences confondues</p>
                    </div>
                </div>
            </article>

            <article class="console-tuile" data-anim="arrive" data-index="1">
                <div class="console-tuile-inner">
                    <span class="picto picto--vert"><x-icone nom="check" :taille="18" /></span>
                    <div class="min-w-0">
                        <p class="valeur"><x-anim.counter :value="$comptesActifs" /></p>
                        <p class="libelle">Comptes actifs</p>
                        <p class="detail">Connexion autorisée</p>
                    </div>
                </div>
            </article>

            <article class="console-tuile" data-anim="arrive" data-index="2">
                <div class="console-tuile-inner">
                    <span class="picto picto--rose"><x-icone nom="horloge" :taille="18" /></span>
                    <div class="min-w-0">
                        <p class="valeur"><x-anim.counter :value="$comptesEnAttente" /></p>
                        <p class="libelle">En attente d’activation</p>
                        <p class="detail">Invitation non utilisée</p>
                    </div>
                </div>
            </article>

            <article class="console-tuile" data-anim="arrive" data-index="3">
                <div class="console-tuile-inner">
                    <span class="picto"><x-icone nom="parametres" :taille="18" /></span>
                    <div class="min-w-0">
                        <p class="valeur"><x-anim.counter :value="$comptesSuperAdmin" /></p>
                        <p class="libelle">Super administrateurs</p>
                        <p class="detail">Accès à cette console</p>
                    </div>
                </div>
            </article>

            <article class="console-tuile" data-anim="arrive" data-index="4">
                <div class="console-tuile-inner">
                    <span class="picto"><x-icone nom="calendrier" :taille="18" /></span>
                    <div class="min-w-0">
                        <p class="valeur"><x-anim.counter :value="$comptesCeMois" /></p>
                        <p class="libelle">Créés ce mois</p>
                        <p class="detail">Nouvelles inscriptions</p>
                    </div>
                </div>
            </article>
        </section>

        {{-- Liste des comptes ---------------------------------------------- --}}
        <section class="grid gap-4" aria-labelledby="comptes-titre">
            <div class="console-section-titre" data-anim="arrive">
                <div>
                    <p class="etiquette">Utilisateurs</p>
                    <h2 id="comptes-titre" class="carte-titre">Tous les comptes</h2>
                    <p class="carte-sous-titre">
                        Chaque agence est représentée par son compte administrateur. Ouvrez « Détails » pour
                        retrouver son équipe, ses clients, ses droits et son contact.
                    </p>
                </div>
                <span class="console-pastille">
                    <x-icone nom="utilisateur" :taille="13" />
                    {{ $comptes->total() }} affiché{{ $comptes->total() > 1 ? 's' : '' }}
                </span>
            </div>

            <div class="carte overflow-hidden" data-anim="arrive">
                <div class="carte-corps border-b" style="border-color: var(--c-line-soft)">
                    <form method="GET" action="{{ route('plateforme.comptes') }}" class="barre-filtres">
                        <label class="filtre">
                            <span class="filtre-label">Recherche :</span>
                            <input type="search" name="recherche" value="{{ $recherche }}"
                                   placeholder="Nom, e-mail, poste" aria-label="Rechercher un compte">
                        </label>

                        <label class="filtre">
                            <span class="filtre-label">Type :</span>
                            <select name="type">
                                <option value="agence" @selected($type === 'agence')>Agences</option>
                                <option value="solo" @selected($type === 'solo')>Solos</option>
                                <option value="tous" @selected($type === 'tous')>Tous les comptes</option>
                            </select>
                        </label>

                        @if ($type === 'tous')
                            <label class="filtre">
                                <span class="filtre-label">Rôle :</span>
                                <select name="role">
                                    <option value="tous" @selected($role === 'tous')>Tous</option>
                                    <option value="administrateur" @selected($role === 'administrateur')>Administrateurs</option>
                                    <option value="transitaire" @selected($role === 'transitaire')>Transitaires</option>
                                    <option value="comptable" @selected($role === 'comptable')>Comptables</option>
                                    <option value="client" @selected($role === 'client')>Clients</option>
                                    <option value="super_admin" @selected($role === 'super_admin')>Super administrateurs</option>
                                </select>
                            </label>
                        @endif

                        <label class="filtre">
                            <span class="filtre-label">État :</span>
                            <select name="statut">
                                <option value="tous" @selected($statut === 'tous')>Tous</option>
                                <option value="actif" @selected($statut === 'actif')>Actifs</option>
                                <option value="en_attente" @selected($statut === 'en_attente')>En attente</option>
                                <option value="expire" @selected($statut === 'expire')>Invitation expirée</option>
                            </select>
                        </label>

                        <label class="filtre">
                            <span class="filtre-label">Agence :</span>
                            <select name="agence">
                                <option value="0" @selected($agenceId === 0)>Toutes</option>
                                @foreach ($agences as $agenceOption)
                                    <option value="{{ $agenceOption->id }}" @selected($agenceId === $agenceOption->id)>
                                        {{ $agenceOption->nom }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <x-bouton type="submit" variante="contour" taille="petit">Filtrer</x-bouton>

                        @if ($filtresActifs)
                            <a href="{{ route('plateforme.comptes') }}" class="lien-action">Réinitialiser</a>
                        @endif
                    </form>
                </div>

                <div class="tableau-scroll">
                    <table class="tableau">
                        <thead>
                            <tr>
                                <th scope="col">Compte</th>
                                <th scope="col">Rôle</th>
                                <th scope="col">Agence</th>
                                <th scope="col">État</th>
                                <th scope="col">Dernière connexion</th>
                                <th scope="col">Inscription</th>
                                <th scope="col" class="cellule-droite">Détails</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($comptes as $compte)
                                <tr>
                                    <td>
                                        <div class="console-agence">
                                            @if ($compte->photo_path)
                                                <img src="{{ $compte->urlPhoto() }}" alt="" class="console-avatar console-avatar--photo">
                                            @else
                                                <span class="console-avatar">{{ $initiales($compte->nom) }}</span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="nom truncate">{{ $compte->nom }}</p>
                                                <p class="slug truncate">{{ $compte->email }}</p>
                                                @if ($compte->poste)
                                                    <p class="text-[12px] text-muted truncate">{{ $compte->poste }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-badge :variante="$variantesRole[$compte->role->value] ?? 'neutre'" petit>
                                                {{ $compte->role->label() }}
                                            </x-badge>
                                            @if ($compte->estSuperAdmin())
                                                <x-badge variante="encre" petit>Super admin</x-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="cellule-compacte">
                                        @if ($compte->agence)
                                            <p class="font-medium">{{ $compte->agence->nom }}</p>
                                            <p class="text-[12px] text-muted">{{ ucfirst($compte->agence->type) }}</p>
                                        @elseif ($compte->client)
                                            <p class="font-medium">{{ $compte->client->nom }}</p>
                                            <p class="text-[12px] text-muted">Portail client</p>
                                        @else
                                            <span class="text-[12px] text-muted">Plateforme</span>
                                        @endif
                                    </td>
                                    <td>
                                        <x-badge :variante="$variantesStatut[$compte->statut_activation->value] ?? 'ambre'">
                                            {{ $compte->statut_activation->label() }}
                                        </x-badge>
                                    </td>
                                    <td class="cellule-compacte text-[12px] text-muted">
                                        {{ $compte->derniere_connexion_at?->translatedFormat('j M Y · H:i') ?? 'Jamais connecté' }}
                                    </td>
                                    <td class="cellule-compacte text-[12px] text-muted">
                                        {{ $compte->created_at->translatedFormat('j M Y') }}
                                    </td>
                                    <td class="cellule-droite">
                                        <button type="button" class="btn btn-petit btn-contour"
                                                data-modale-ouvrir="#modale-compte-{{ $compte->id }}">
                                            Détails
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <x-etat-vide icone="utilisateur" titre="Aucun compte"
                                                     texte="Aucun compte ne correspond aux filtres choisis." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($comptes->hasPages())
                    <div class="carte-corps border-t" style="border-color: var(--c-line-soft)">
                        <x-pagination :paginateur="$comptes" />
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- Fiche détaillée de chaque compte affiché -------------------------- --}}
    @foreach ($comptes as $compte)
        @php
            $droits = $compte->permissions ?? \App\Models\User::permissionsParRole($compte->role);
            $droitsActifs = collect(\App\Models\User::PERMISSIONS)
                ->filter(fn (string $libelle, string $cle) => (bool) ($droits[$cle] ?? false));
        @endphp

        <x-modale
            id="modale-compte-{{ $compte->id }}"
            titre="Détails du compte"
            :sous-titre="$compte->nom"
            large
        >
            <dl class="console-fiche">
                <div>
                    <dt>E-mail</dt>
                    <dd><a href="mailto:{{ $compte->email }}">{{ $compte->email }}</a></dd>
                </div>

                <div>
                    <dt>Téléphone</dt>
                    <dd>{{ $compte->telephone ?: '—' }}</dd>
                </div>

                <div>
                    <dt>Rôle</dt>
                    <dd>{{ $compte->role->label() }}{{ $compte->estSuperAdmin() ? ' · Super administrateur' : '' }}</dd>
                </div>

                <div>
                    <dt>Poste</dt>
                    <dd>{{ $compte->poste ?: '—' }}</dd>
                </div>

                <div>
                    <dt>Rattachement</dt>
                    <dd>
                        @if ($compte->agence)
                            {{ $compte->agence->nom }} ({{ ucfirst($compte->agence->type) }}, {{ $compte->agence->active ? 'active' : 'suspendue' }})
                        @elseif ($compte->client)
                            Portail client · {{ $compte->client->nom }}
                        @else
                            Plateforme
                        @endif
                    </dd>
                </div>

                <div>
                    <dt>État de l’accès</dt>
                    <dd>{{ $compte->statut_activation->label() }}</dd>
                </div>

                <div>
                    <dt>Dernière connexion</dt>
                    <dd>{{ $compte->derniere_connexion_at?->translatedFormat('j M Y à H:i') ?? 'Jamais connecté' }}</dd>
                </div>

                <div>
                    <dt>Compte créé le</dt>
                    <dd>{{ $compte->created_at->translatedFormat('j M Y à H:i') }}</dd>
                </div>

                <div>
                    <dt>Mot de passe modifié</dt>
                    <dd>{{ $compte->password_changed_at?->translatedFormat('j M Y') ?? '—' }}</dd>
                </div>

                <div>
                    <dt>Transitaire solo</dt>
                    <dd>{{ $compte->est_transitaire_solo ? 'Oui' : 'Non' }}</dd>
                </div>

                <div class="pleine">
                    <dt>Droits activés</dt>
                    <dd>
                        @if ($droitsActifs->isEmpty())
                            <span class="text-[13px] text-muted">Aucun droit opérationnel.</span>
                        @else
                            <div class="console-chips">
                                @foreach ($droitsActifs as $libelle)
                                    <span class="console-chip">{{ $libelle }}</span>
                                @endforeach
                            </div>
                        @endif
                    </dd>
                </div>
            </dl>

            @if ($compte->agence)
                @php
                    $equipe = $compte->agence->users->where('id', '!==', $compte->id);
                    $clientsRattaches = $compte->agence->clients;
                @endphp

                <div class="console-rattaches">
                    <p class="console-rattaches-titre">
                        Comptes rattachés à {{ $compte->agence->nom }}
                        <span class="console-pastille">
                            <x-icone nom="utilisateur" :taille="13" />
                            {{ $equipe->count() + $clientsRattaches->count() }}
                        </span>
                    </p>

                    <div class="console-rattaches-groupe">
                        <p class="console-rattaches-soustitre">Équipe · {{ $equipe->count() }}</p>

                        @forelse ($equipe as $membre)
                            <div class="console-rattache">
                                <span class="console-monogramme" aria-hidden="true">{{ $initiales($membre->nom) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="nom truncate">{{ $membre->nom }}</p>
                                    <p class="slug truncate">
                                        {{ $membre->email }}{{ $membre->poste ? ' · '.$membre->poste : '' }}
                                    </p>
                                </div>
                                <x-badge :variante="$variantesRole[$membre->role->value] ?? 'neutre'" petit>
                                    {{ $membre->role->label() }}
                                </x-badge>
                            </div>
                        @empty
                            <p class="console-rattaches-vide">Aucun autre membre dans cette agence.</p>
                        @endforelse
                    </div>

                    <div class="console-rattaches-groupe">
                        <p class="console-rattaches-soustitre">Clients · {{ $clientsRattaches->count() }}</p>

                        @forelse ($clientsRattaches as $clientRattache)
                            <div class="console-rattache">
                                <span class="console-monogramme" aria-hidden="true">{{ $initiales($clientRattache->nom) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="nom truncate">{{ $clientRattache->nom }}</p>
                                    <p class="slug truncate">
                                        {{ $clientRattache->code }}{{ $clientRattache->email ? ' · '.$clientRattache->email : '' }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <p class="console-rattaches-vide">Aucun client rattaché à cette agence.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            <div class="modale-pied">
                <x-bouton type="button" variante="contour" data-modale-fermer>Fermer</x-bouton>
            </div>
        </x-modale>
    @endforeach
@endsection
