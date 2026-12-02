@php
    $itens = $semAcesso || $erro ? [] : $recortar($dados['paginas'] ?? []);
    $vazio = ! $semAcesso && ! $erro && isset($dados['paginas']) && $itens === [];
@endphp
<x-visitas::cartao :titulo="__('visitas::painel.paginas.titulo')" {{ $attributes }}>
    @if ($semAcesso || $erro || $vazio)
        @include('visitas::partials.estado')
    @else
        @include('visitas::partials.ranking', ['itens' => $itens, 'coluna' => __('visitas::painel.paginas.coluna')])
    @endif
</x-visitas::cartao>
