@php
    $itens = $semAcesso || $erro ? [] : $recortar($dados['origens'] ?? []);
    $vazio = ! $semAcesso && ! $erro && isset($dados['origens']) && $itens === [];
@endphp
<x-visitas::cartao :titulo="__('visitas::painel.origens.titulo')" {{ $attributes }}>
    @if ($semAcesso || $erro || $vazio)
        @include('visitas::partials.estado')
    @else
        @include('visitas::partials.ranking', ['itens' => $itens, 'coluna' => __('visitas::painel.origens.coluna')])
    @endif
</x-visitas::cartao>
