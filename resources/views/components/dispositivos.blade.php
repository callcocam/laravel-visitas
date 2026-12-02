@php
    $itens = $semAcesso || $erro ? [] : $recortar($dados['dispositivos'] ?? []);
    $vazio = ! $semAcesso && ! $erro && isset($dados['dispositivos']) && $itens === [];
@endphp
<x-visitas::cartao :titulo="__('visitas::painel.dispositivos.titulo')" {{ $attributes }}>
    @if ($semAcesso || $erro || $vazio)
        @include('visitas::partials.estado')
    @else
        @include('visitas::partials.ranking', ['itens' => $itens, 'coluna' => __('visitas::painel.dispositivos.coluna')])
    @endif
</x-visitas::cartao>
