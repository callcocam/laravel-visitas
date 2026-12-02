@php
    $paises = $semAcesso || $erro ? [] : $recortar($dados['paises'] ?? []);
    $estados = $semAcesso || $erro ? [] : $recortar($dados['estados'] ?? []);
    $vazio = ! $semAcesso && ! $erro && isset($dados['paises']) && $paises === [];
@endphp
<x-visitas::cartao :titulo="__('visitas::painel.localizacao.titulo')" {{ $attributes }}>
    @if ($semAcesso || $erro || $vazio)
        @include('visitas::partials.estado')
    @else
        <div class="grid gap-6 {{ $estados !== [] ? 'lg:grid-cols-2' : '' }}">
            <div>
                <h3 class="mb-2 text-xs font-medium text-muted-foreground">{{ __('visitas::painel.localizacao.paises') }}</h3>
                @include('visitas::partials.ranking', ['itens' => $paises, 'coluna' => __('visitas::painel.localizacao.pais')])
            </div>
            @if ($estados !== [])
                <div>
                    <h3 class="mb-2 text-xs font-medium text-muted-foreground">{{ __('visitas::painel.localizacao.estados') }}</h3>
                    @include('visitas::partials.ranking', ['itens' => $estados, 'coluna' => __('visitas::painel.localizacao.estado')])
                </div>
            @endif
        </div>
    @endif
</x-visitas::cartao>
