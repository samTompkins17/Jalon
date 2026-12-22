<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Jalon — console d’administration de la plateforme.">
    <title>@yield('titre', 'Administration plateforme') · Jalon</title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('jalon-theme') === 'sombre') {
                    document.documentElement.dataset.theme = 'dark';
                }
            } catch (e) {}
            try {
                if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    document.documentElement.classList.add('reveal-anim');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/global.css', 'resources/css/plateforme.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/ui-animations.css') }}">
</head>
<body class="console-page min-h-screen bg-page text-ink">
    @php
        $utilisateurConsole = auth()->user();
        $demandesEnAttenteConsole = \App\Models\DemandeAgence::where('statut', 'en_attente')->count();
        $liensConsole = [
            ['nom' => 'Tableau de bord', 'route' => 'plateforme.tableau-de-bord', 'motif' => 'plateforme.tableau-de-bord', 'icone' => 'tableau'],
            ['nom' => 'Agences & demandes', 'route' => 'plateforme.index', 'motif' => 'plateforme.index', 'icone' => 'equipe', 'compteur' => $demandesEnAttenteConsole],
            ['nom' => 'Comptes', 'route' => 'plateforme.comptes', 'motif' => 'plateforme.comptes', 'icone' => 'utilisateur'],
        ];
        $liensConsoleSuivi = [
            ['nom' => 'Demandes de démo', 'route' => 'plateforme.demos', 'motif' => 'plateforme.demos', 'icone' => 'calendrier'],
            ['nom' => 'Journal des actions', 'route' => 'plateforme.journal', 'motif' => 'plateforme.journal', 'icone' => 'horloge'],
        ];
    @endphp

    <div class="console-shell">
        <aside class="console-sidebar" aria-label="Navigation de la plateforme">
            <a href="{{ route('plateforme.tableau-de-bord') }}" class="console-marque">
                <x-logo :hauteur="24" />
                <span class="console-marque-nom"></span>
            </a>

            <div class="segmented" role="group" aria-label="Thème de l’interface">
                <button type="button" data-theme-option="clair" aria-pressed="true">Clair</button>
                <button type="button" data-theme-option="sombre" aria-pressed="false">Sombre</button>
            </div>

            <nav class="console-nav" aria-label="Sections de la console">
                <p class="console-nav-section">Pilotage</p>

                @foreach ($liensConsole as $lien)
                    <a
                        href="{{ route($lien['route']) }}"
                        @class(['console-nav-lien', 'actif' => request()->routeIs($lien['motif'])])
                        @if (request()->routeIs($lien['motif'])) aria-current="page" @endif
                    >
                        <x-icone :nom="$lien['icone']" :taille="16" />
                        <span>{{ $lien['nom'] }}</span>
                        @if (! empty($lien['compteur']))
                            <span class="console-nav-compteur">{{ $lien['compteur'] }}</span>
                        @endif
                    </a>
                @endforeach

                <p class="console-nav-section">Suivi</p>

                @foreach ($liensConsoleSuivi as $lien)
                    <a
                        href="{{ route($lien['route']) }}"
                        @class(['console-nav-lien', 'actif' => request()->routeIs($lien['motif'])])
                        @if (request()->routeIs($lien['motif'])) aria-current="page" @endif
                    >
                        <x-icone :nom="$lien['icone']" :taille="16" />
                        <span>{{ $lien['nom'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="console-sidebar-pied">
                <div class="console-utilisateur">
                    @if ($utilisateurConsole?->photo_path)
                        <img src="{{ $utilisateurConsole->urlPhoto() }}" alt="" class="console-avatar console-avatar--photo">
                    @else
                        <span class="console-avatar">{{ $utilisateurConsole?->initiales }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="nom truncate">{{ $utilisateurConsole?->nom }}</p>
                        <p class="role truncate">Super administrateur</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('deconnexion') }}">
                    @csrf
                    <button class="console-quitter" type="submit">
                        <x-icone nom="deconnexion" :taille="16" />
                        <span>Déconnexion</span>
                    </button>
                </form>
            </div>
        </aside>

        <main class="console-main">
            <div class="console-contenu">
                <div class="mb-4">
                    <p class="etiquette">Administration</p>
                    <h1 class="titre-page">@yield('titre', 'Administration plateforme')</h1>
                    <p class="sous-titre-page">@yield('sous-titre', 'Demandes d’accès, agences et supervision du réseau Jalon.')</p>
                </div>

                @yield('contenu')
            </div>
        </main>
    </div>

    <x-toasts />
    <script src="{{ asset('js/ui-animations.js') }}" defer></script>
    <script>
        // Scroll reveal avec IntersectionObserver
        (function() {
            const elements = document.querySelectorAll('.console-tuile, .console-demande, .console-section-titre');

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('revealed');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });

            elements.forEach(el => observer.observe(el));
        })();
    </script>
    @stack('scripts')
</body>
</html>
