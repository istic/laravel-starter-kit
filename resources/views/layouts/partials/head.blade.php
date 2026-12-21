<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@hasSection('title')@yield('title') · @endif{{ config('app.name', 'Laravel') }}</title>

<link rel="icon" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/icons/favicon.ico') }}" sizes="any">
<link rel="icon" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/icons/favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/icons/apple-touch-icon.png') }}">

{{-- Follow the OS light/dark setting. Inline so the theme is set before first paint. --}}
<script>
    (() => {
        const query = window.matchMedia('(prefers-color-scheme: dark)');
        const apply = () => {
            document.documentElement.dataset.bsTheme = query.matches ? 'dark' : 'light';
        };
        apply();
        query.addEventListener('change', apply);
    })();
</script>

@fonts

@include('partials.matomo')

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endif
