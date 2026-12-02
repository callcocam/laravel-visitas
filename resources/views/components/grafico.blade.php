@php
    $F = \Callcocam\Visitas\Support\Formato::class;
    $dias = $dados['por_dia'] ?? [];
    $vazio = $dias !== [] && array_sum(array_column($dias, 'visualizacoes')) === 0;
    $L = 640; $A = 220; $pe = 40; $pd = 12; $pt = 16; $pb = 28;
    $max = max(1, ...array_merge([1], array_column($dias, 'visualizacoes'), array_column($dias, 'visitantes')));
    $n = count($dias);
    $x = fn (int $i): float => $n <= 1 ? $L / 2 : $pe + $i * (($L - $pe - $pd) / ($n - 1));
    $y = fn (int $v): float => $pt + ($A - $pt - $pb) * (1 - $v / $max);
    $passo = max(1, (int) ceil($n / 6));
    $pontos = fn (string $campo): string => implode(' ', array_map(fn ($i) => round($x($i), 1).','.round($y($dias[$i][$campo]), 1), array_keys($dias)));
    $largura = $n > 0 ? max(2, (($L - $pe - $pd) / $n) * 0.7) : 0;
@endphp
<x-visitas::cartao :titulo="__('visitas::painel.grafico.titulo')" {{ $attributes }}>
    @if ($semAcesso || $erro || $vazio || $dias === [])
        @include('visitas::partials.estado', ['vazio' => $vazio || ($dias === [] && ! $semAcesso && ! $erro)])
    @else
        <svg viewBox="0 0 {{ $L }} {{ $A }}" class="h-auto w-full" role="group" aria-label="{{ __('visitas::painel.grafico.descricao') }}">
            @foreach ([0, 0.5, 1] as $f)
                <line x1="{{ $pe }}" x2="{{ $L - $pd }}" y1="{{ round($y((int) round($max * $f)), 1) }}" y2="{{ round($y((int) round($max * $f)), 1) }}" class="stroke-border" stroke-width="1" />
                <text x="{{ $pe - 6 }}" y="{{ round($y((int) round($max * $f)) + 4, 1) }}" text-anchor="end" class="fill-muted-foreground text-[11px]">{{ $F::numero((int) round($max * $f)) }}</text>
            @endforeach
            @foreach ($dias as $i => $d)
                @if ($i % $passo === 0)
                    <text x="{{ round($x($i), 1) }}" y="{{ $A - 8 }}" text-anchor="middle" class="fill-muted-foreground text-[11px]">{{ $F::dataCurta($d['dia']) }}</text>
                @endif
            @endforeach
            @if ($tipo === 'barras')
                @foreach ($dias as $i => $d)
                    <g class="group" tabindex="0" role="img" aria-label="{{ $F::dataLonga($d['dia']) }}: {{ $F::numero($d['visualizacoes']) }} {{ __('visitas::painel.visualizacoes') }}, {{ $F::numero($d['visitantes']) }} {{ __('visitas::painel.visitantes') }}">
                        <rect x="{{ round($x($i) - $largura / 2, 1) }}" y="{{ round($y($d['visualizacoes']), 1) }}" width="{{ round($largura, 1) }}" height="{{ round($A - $pb - $y($d['visualizacoes']), 1) }}" rx="2" class="fill-primary group-hover:opacity-80 group-focus:opacity-80" />
                        <text x="{{ round($x($i), 1) }}" y="{{ round($y($d['visualizacoes']) - 4, 1) }}" text-anchor="middle" class="fill-foreground text-[11px] opacity-0 group-hover:opacity-100 group-focus:opacity-100">{{ $F::numero($d['visualizacoes']) }}</text>
                    </g>
                @endforeach
            @else
                <polyline points="{{ $pontos('visitantes') }}" fill="none" class="stroke-muted-foreground" stroke-width="2" stroke-dasharray="4 3" />
                <polyline points="{{ $pontos('visualizacoes') }}" fill="none" class="stroke-primary" stroke-width="2.5" />
                @foreach ($dias as $i => $d)
                    <g class="group" tabindex="0" role="img" aria-label="{{ $F::dataLonga($d['dia']) }}: {{ $F::numero($d['visualizacoes']) }} {{ __('visitas::painel.visualizacoes') }}, {{ $F::numero($d['visitantes']) }} {{ __('visitas::painel.visitantes') }}">
                        <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($d['visualizacoes']), 1) }}" r="9" fill="transparent" />
                        <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($d['visualizacoes']), 1) }}" r="3.5" class="fill-primary group-hover:r-5 group-focus:r-5" />
                        <text x="{{ round($x($i), 1) }}" y="{{ round($y($d['visualizacoes']) - 10, 1) }}" text-anchor="middle" class="fill-foreground text-[11px] opacity-0 group-hover:opacity-100 group-focus:opacity-100">{{ $F::numero($d['visualizacoes']) }}</text>
                    </g>
                @endforeach
            @endif
        </svg>
        <details class="mt-3 text-sm">
            <summary class="cursor-pointer text-xs text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring">{{ __('visitas::painel.grafico.ver_tabela') }}</summary>
            <div class="mt-2 overflow-x-auto">
                <table class="w-full">
                    <caption class="sr-only">{{ __('visitas::painel.grafico.titulo') }}</caption>
                    <thead>
                        <tr class="text-left text-xs text-muted-foreground">
                            <th scope="col" class="pb-1 font-medium">{{ __('visitas::painel.grafico.dia') }}</th>
                            <th scope="col" class="pb-1 text-right font-medium">{{ __('visitas::painel.visualizacoes') }}</th>
                            <th scope="col" class="pb-1 text-right font-medium">{{ __('visitas::painel.visitantes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dias as $d)
                            <tr class="border-t border-border">
                                <th scope="row" class="py-1 text-left font-normal">{{ $F::dataLonga($d['dia']) }}</th>
                                <td class="py-1 text-right tabular-nums">{{ $F::numero($d['visualizacoes']) }}</td>
                                <td class="py-1 text-right tabular-nums">{{ $F::numero($d['visitantes']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</x-visitas::cartao>
