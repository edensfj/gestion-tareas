<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Sistema de gestión de tareas para equipos de trabajo">
        <title>{{ config('app.name') }}</title>
        <script>
            (() => {
                const stored = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
    </head>
    <body class="h-full bg-canvas font-sans text-ink antialiased">
        <div id="app" class="min-h-screen"></div>
    </body>
</html>
