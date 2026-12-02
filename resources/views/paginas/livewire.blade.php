@if ($layout)
    <x-dynamic-component :component="$layout">
        <livewire:visitas-painel class="mx-auto max-w-6xl p-4" />
    </x-dynamic-component>
@else
    @include('visitas::paginas.simples', ['conteudo' => 'livewire'])
@endif
