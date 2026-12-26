@extends('layouts.app')

@php
    $creation = $mode === 'creation';
    $typeClient = old('type', $client->type ?? 'entreprise');
    $whatsappIdentique = old('whatsapp_identique', filled($client->telephone) && $client->telephone === $client->whatsapp);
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
    <form
        method="POST"
        action="{{ $creation ? route('clients.store') : route('clients.update', $client) }}"
        data-formulaire-client
        data-type-enregistre="{{ $creation ? 'nouveau' : $client->type }}"
        data-label-entreprise="Raison sociale"
        data-label-particulier="Nom et prénom"
        data-titre-entreprise="Contact principal"
        data-titre-particulier="Coordonnées"
    >
        @csrf
        @if (! $creation)
            @method('PUT')
        @endif

        <div class="grid gap-5" style="max-width:980px">
            <p class="text-[12px] text-muted">Les champs marqués <span class="champ-requis">*</span> sont obligatoires. Renseignez au moins un téléphone ou une adresse e-mail.</p>

            <x-carte titre="Fiche client">
                <div class="groupe-champs">
                    <x-champ-select nom="type" label="Type de client" requis data-type-client>
                        @foreach (['entreprise' => 'Entreprise', 'particulier' => 'Particulier'] as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected($typeClient === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </x-champ-select>

                    <x-champ
                        nom="nom"
                        :label="$typeClient === 'particulier' ? 'Nom et prénom' : 'Raison sociale'"
                        :placeholder="$typeClient === 'particulier' ? 'Ex. Afi Mensah' : 'Ex. Société de transit'"
                        requis
                        :valeur="$client->nom"
                    />
                    <x-champ nom="ville" label="Ville" placeholder="Lomé" :valeur="$client->ville" />
                    <x-champ nom="adresse" label="Adresse" placeholder="Zone portuaire, boulevard principal" :valeur="$client->adresse" style="grid-column:1/-1" />
                </div>
            </x-carte>

            <x-carte>
                <div class="carte-entete">
                    <div>
                        <h2 class="carte-titre" data-titre-coordonnees>
                            {{ $typeClient === 'particulier' ? 'Coordonnées' : 'Contact principal' }}
                        </h2>
                        <p class="carte-sous-titre" data-aide-coordonnees>
                            {{ $typeClient === 'particulier' ? 'Téléphone ou e-mail requis.' : 'Contact, téléphone ou e-mail de l’entreprise.' }}
                        </p>
                    </div>
                </div>

                <div class="mt-5 grid gap-4">
                    <div class="groupe-champs" data-champs-entreprise @if ($typeClient !== 'entreprise') hidden @endif>
                        <x-champ nom="contact_nom" label="Nom du contact" placeholder="Nom et prénom du contact" :valeur="$client->contact_nom" />
                        <x-champ nom="fonction" label="Fonction" placeholder="Ex. Responsable achats" :valeur="$client->fonction" />
                        <x-champ nom="nif" label="NIF" placeholder="Numéro d’identification fiscale" :valeur="$client->nif" />
                    </div>

                    <div class="groupe-champs">
                        <x-champ nom="telephone" label="Téléphone" type="tel" placeholder="+228 90 00 00 00" :valeur="$client->telephone" />
                        <x-champ nom="whatsapp" label="WhatsApp" type="tel" placeholder="+228 90 00 00 00" :valeur="$client->whatsapp" data-whatsapp />
                        <label class="case gap-2 self-center text-[12px] text-muted" style="padding: 0 0 18px">
                            <input type="checkbox" name="whatsapp_identique" value="1" @checked($whatsappIdentique) data-whatsapp-identique>
                            <span>WhatsApp identique au téléphone</span>
                        </label>
                        <x-champ nom="email" label="E-mail" type="email" placeholder="contact@entreprise.example" :valeur="$client->email" />
                    </div>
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

    <script>
        (() => {
            const formulaire = document.querySelector('[data-formulaire-client]');
            if (!formulaire) return;

            const type = formulaire.querySelector('[data-type-client]');
            const champsEntreprise = formulaire.querySelector('[data-champs-entreprise]');
            const titreCoordonnees = formulaire.querySelector('[data-titre-coordonnees]');
            const aideCoordonnees = formulaire.querySelector('[data-aide-coordonnees]');
            const libelleNom = formulaire.querySelector('[for="nom"] .champ-label');
            const telephone = formulaire.querySelector('[name="telephone"]');
            const whatsapp = formulaire.querySelector('[data-whatsapp]');
            const whatsappIdentique = formulaire.querySelector('[data-whatsapp-identique]');
            const champsAeffacer = ['contact_nom', 'fonction', 'nif'];
            let typePrecedent = type.value;

            const afficherType = () => {
                const entreprise = type.value === 'entreprise';
                champsEntreprise.hidden = !entreprise;
                titreCoordonnees.textContent = entreprise
                    ? formulaire.dataset.titreEntreprise
                    : formulaire.dataset.titreParticulier;
                aideCoordonnees.textContent = entreprise
                    ? 'Contact, téléphone ou e-mail de l’entreprise.'
                    : 'Téléphone ou e-mail requis.';

                const libelle = entreprise
                    ? formulaire.dataset.labelEntreprise
                    : formulaire.dataset.labelParticulier;
                const premierNoeud = libelleNom.firstChild;
                if (premierNoeud && premierNoeud.nodeType === Node.TEXT_NODE) {
                    premierNoeud.nodeValue = `${libelle} `;
                }
            };

            type.addEventListener('change', () => {
                const devientParticulier = type.value === 'particulier';
                const vientEntreprise = typePrecedent === 'entreprise';

                if (devientParticulier && vientEntreprise && formulaire.dataset.typeEnregistre === 'entreprise') {
                    const confirmer = window.confirm('Passer en particulier effacera le contact principal, la fonction et le NIF de cette fiche. Continuer ?');
                    if (!confirmer) {
                        type.value = typePrecedent;
                        return;
                    }

                    champsAeffacer.forEach((nom) => {
                        const champ = formulaire.querySelector(`[name="${nom}"]`);
                        if (champ) champ.value = '';
                    });
                }

                typePrecedent = type.value;
                afficherType();
            });

            const synchroniserWhatsApp = () => {
                whatsapp.readOnly = whatsappIdentique.checked;
                if (whatsappIdentique.checked) whatsapp.value = telephone.value;
            };

            whatsappIdentique.addEventListener('change', synchroniserWhatsApp);
            telephone.addEventListener('input', synchroniserWhatsApp);
            afficherType();
            synchroniserWhatsApp();
        })();
    </script>
@endsection
