@php
    $resumo = $dados['resumo'] ?? null;
    $vazio = $resumo !== null && $resumo['visualizacoes'] === 0;
    $F = \Callcocam\Visitas\Support\Formato::class;
    $cartoes = $resumo === null ? [] : [
        ['rotulo' => __('visitas::painel.resumo.visitas'), 'valor' => $resumo['visualizacoes'], 'variacao' => $F::variacao($resumo['variacao']['visualizacoes'])],
        ['rotulo' => __('visitas::painel.resumo.visitantes'), 'valor' => $resumo['visitantes'], 'variacao' => $F::variacao($resumo['variacao']['visitantes'])],
    ];
@endphp
<x-visitas::cartao :titulo="__('visitas::painel.resumo.titulo')" {{ $attributes }}>
    @if ($semAcesso || $erro || $vazio)
        @include('visitas::partials.estado')
    @else
        <dl class="grid grid-cols-2 gap-4">
            @foreach ($cartoes as $c)
                <div>
                    <dt class="text-xs text-muted-foreground">{{ $c['rotulo'] }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $F::numero($c['valor']) }}</dd>
                    <dd class="mt-1 text-xs {{ ['subiu' => 'text-emerald-700 dark:text-emerald-400', 'caiu' => 'text-red-700 dark:text-red-400'][$c['variacao']['sentido']] ?? 'text-muted-foreground' }}">
                        @if ($c['variacao']['sentido'] === 'indefinido')
                            {{ __('visitas::painel.resumo.sem_comparacao') }}
                        @else
                            <span aria-hidden="true">{{ $c['variacao']['seta'] }}</span>
                            {{ $c['variacao']['texto'] }} {{ __('visitas::painel.resumo.comparacao') }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-3 text-xs text-muted-foreground">{{ __('visitas::painel.resumo.nota') }}</p>
    @endif
</x-visitas::cartao>
