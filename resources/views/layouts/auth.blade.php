<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('titre', 'Connexion') · Jalon</title>

    <script>
        (function () {
            try {
                var theme = localStorage.getItem('jalon-theme');
                if (theme === 'sombre') {
                    document.documentElement.dataset.theme = 'dark';
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/global.css', 'resources/js/app.js'])
</head>
<body class="page-auth">
    <div class="auth-ecran">
        <aside class="auth-visuel">
            <div class="auth-visuel-haut">
                <span class="auth-visuel-logo"><x-logo :hauteur="28" /></span>
            </div>

            <div class="auth-visuel-bas">
                <p class="auth-visuel-eyebrow"><i aria-hidden="true"></i>Transit et douane</p>
                <p class="auth-visuel-titre">Toute l’activité de votre agence, du dossier à l’encaissement.</p>

                <ul class="auth-visuel-liste">
                    <li>Les neuf jalons datés, partagés avec le client</li>
                    <li>Conteneurs, franchises et documents suivis</li>
                    <li>Facturation conforme, prête à imprimer</li>
                </ul>
            </div>
        </aside>

        <div class="auth-col">
            <div class="auth-entete">
                <div class="segmented" role="group" aria-label="Thème de l'interface">
                    <button type="button" data-theme-option="clair" aria-pressed="true">Clair</button>
                    <button type="button" data-theme-option="sombre" aria-pressed="false">Sombre</button>
                </div>
            </div>

            <main class="auth-carte @yield('classe-carte')">
                <div class="auth-marque">
                    <x-logo :hauteur="30" />
                </div>

                @yield('contenu')
            </main>
        </div>
    </div>

    <x-toasts />
</body>
</html>
