<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name') : config('app.name') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
{{-- Light is the default look; a person's own choice (stored by Flux) wins. --}}
<script>try { if (! localStorage.getItem('flux.appearance')) { localStorage.setItem('flux.appearance', 'light'); } } catch (e) {}</script>
<meta name="theme-color" content="#0f172a">
@fluxAppearance
