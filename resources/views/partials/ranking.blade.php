{{-- Variáveis: $itens (list), $coluna (string). --}}
@php($maior = max(1, ...array_merge([1], array_column($itens, 'visualizacoes'))))
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs text-muted-foreground">
                <th scope="col" class="pb-2 pr-2 font-medium">{{ $coluna }}</th>
                <th scope="col" class="pb-2 pl-2 text-right font-medium">{{ __('visitas::painel.visualizacoes') }}</th>
                <th scope="col" class="pb-2 pl-2 text-right font-medium">{{ __('visitas::painel.visitantes') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($itens as $item)
                <tr class="border-t border-border">
                    <td class="relative max-w-0 py-2 pr-2">
                        <span class="absolute inset-y-1 left-0 rounded bg-primary/10" style="width: {{ round($item['visualizacoes'] / $maior * 100) }}%" aria-hidden="true"></span>
                        <span class="relative block truncate px-1" title="{{ $item['nome'] }}">{{ $item['nome'] }}</span>
                    </td>
                    <td class="py-2 pl-2 text-right tabular-nums">{{ \Callcocam\Visitas\Support\Formato::numero($item['visualizacoes']) }}</td>
                    <td class="py-2 pl-2 text-right tabular-nums">{{ \Callcocam\Visitas\Support\Formato::numero($item['visitantes']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
