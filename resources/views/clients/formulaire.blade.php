@extends('layouts.app')

@php
    $creation = $mode === 'creation';
@endphp

@section('titre-onglet', $creation ? 'Nouveau client' : 'Modifier '.$client->nom)

@section('titre', $creation ? 'Nouveau client' : 'Modifier le client')

@section('sous-titre', $creation ? 'Créez sa fiche pour rattacher ses dossiers.' : $client->code.' · '.$client->nom)

@section('fil')
    <a href="{{ route('clients.index') }}">Clients</a>
    <span class="separateur-fil">/</span>
    <span style="color: var(--c-brand)">{{ $creation ? 'Nouveau client' : $client->nom }}</span>
@endsection

@section('contenu')
    <form method="POST" action="{{ $creation ? route('clients.store') : route('clients.update', $client) }}">
        @csrf
        @if (! $creation)
            @method('PUT')
        @endif

        <div class="grid gap-5" style="max-width:980px">
            <x-carte titre="Fiche client">
                <div class="groupe-champs">
                    <x-champ-select nom="type" label="Type de client" requis>
                        @foreach (['entreprise' => 'Entreprise', 'particulier' => 'Particulier'] as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(old('type', $client->type) === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </x-champ-select>

                    <x-champ nom="nom" label="Nom ou raison sociale" placeholder="Ex. Société Adjo Import SARL" requis :valeur="$client->nom" />
                    <x-champ nom="ville" label="Ville" placeholder="Lomé" :valeur="$client->ville" />
                    <x-champ nom="adresse" label="Adresse" placeholder="Zone Industrielle Portuaire, Boulevard du Mono" :valeur="$client->adresse" style="grid-column:1/-1" />
                </div>
            </x-carte>

            <x-carte titre="Contact principal" sous-titre="Facultatif : ajoutez les coordonnées utiles à votre équipe.">
                <div class="groupe-champs">
                    <x-champ nom="contact_nom" label="Nom du contact" placeholder="Ex. Adjo Mensah" :valeur="$client->contact_nom" />
                    <x-champ nom="fonction" label="Fonction" placeholder="Ex. Responsable achats" :valeur="$client->fonction" />
                    <x-champ nom="telephone" label="Téléphone" placeholder="+228 90 00 00 00" :valeur="$client->telephone" />
                    <x-champ nom="whatsapp" label="WhatsApp (avec indicatif pays)" placeholder="+228 90 00 00 00" :valeur="$client->whatsapp" />
                    <x-champ nom="email" label="E-mail de contact" type="email" placeholder="contact@entreprise.tg" :valeur="$client->email" />
                </div>
            </x-carte>

            <x-carte titre="Notes internes" sous-titre="Facultatif · visibles par votre équipe uniquement.">
                <x-champ-zone nom="notes" label="Notes" placeholder="Consignes ou particularités utiles pour les prochains dossiers…" :valeur="$client->notes" />
            </x-carte>

            @if ($creation)
                <x-carte titre="Suivi du dossier" sous-titre="Le client n’a pas besoin de compte Jalon.">
                    <p class="text-[13px] leading-relaxed text-muted">
                        Après avoir créé un dossier, ouvrez sa fiche et partagez le lien de suivi directement par WhatsApp.
                        Ajoutez le numéro WhatsApp du contact ci-dessus pour préparer le message.
                    </p>
                </x-carte>
            @endif

            <div class="flex flex-wrap items-center gap-2">
                <x-bouton type="submit">{{ $creation ? 'Créer le client' : 'Enregistrer les modifications' }}</x-bouton>
                <x-bouton href="{{ $creation ? route('clients.index') : route('clients.show', $client) }}" variante="contour">Annuler</x-bouton>
            </div>
        </div>
    </form>
@endsection
