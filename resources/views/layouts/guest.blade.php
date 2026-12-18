<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="bg-body-tertiary">
        <main class="container py-5">
            <div class="row justify-content-center">
                <div class="@yield('width', 'col-md-8 col-lg-5')">
                    <div class="text-center mb-4">
                        <a href="{{ url('/') }}" class="h3 text-body text-decoration-none">{{ config('app.name', 'Laravel') }}</a>
                    </div>

                    @yield('content')
                </div>
            </div>
        </main>
    </body>
</html>
