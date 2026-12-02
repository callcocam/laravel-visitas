<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('visitas::painel.titulo') }}</title>
    @if (file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
    @if ($conteudo === 'livewire')
        @livewireStyles
    @endif
</head>
<body class="bg-background text-foreground antialiased">
    @if ($conteudo === 'livewire')
        <livewire:visitas-painel class="mx-auto max-w-6xl p-4" />
    @else
        <x-visitas::painel class="mx-auto max-w-6xl p-4" />
    @endif
    @if ($conteudo === 'livewire')
        @livewireScripts
    @endif
</body>
</html>
