<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · E-Rechnung Demo</title>
    <meta name="description" content="Demo: XRechnung und ZUGFeRD mit Laravel erstellen, einlesen und mit dem KoSIT-Validator prüfen.">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <a class="skip-link" href="#main">Zum Inhalt springen</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark" aria-hidden="true">e</span>
                <span>E-Rechnung <strong>Demo</strong></span>
            </a>
            <nav aria-label="Hauptnavigation">
                <a href="{{ route('create') }}" @class(['active' => request()->routeIs('create*')])>Erstellen</a>
                <a href="{{ route('check') }}" @class(['active' => request()->routeIs('check*')])>Prüfen</a>
            </nav>
        </div>
    </header>

    <div class="demo-banner" role="note">
        Demo mit erfundenen Daten – keine Steuerberatung.
    </div>

    <main id="main" class="container">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <span>Ordavo Digital</span>
            <span aria-hidden="true">·</span>
            <a href="https://ordavodigital.de" rel="noopener">ordavodigital.de</a>
            <span aria-hidden="true">·</span>
            <a href="https://github.com/ordavodigital/erechnung-demo-laravel" rel="noopener">Quellcode auf GitHub</a>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
