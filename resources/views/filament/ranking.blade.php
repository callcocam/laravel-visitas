@php($maior = max(1, ...array_merge([1], array_column($itens, 'visualizacoes'))))
<x-filament-widgets::widget>
    <x-filament::section :heading="$titulo">
        @if ($semAcesso)
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('visitas::painel.sem_acesso') }}</p>
        @elseif ($itens === [])
            <p class="text-sm font-medium">{{ __('visitas::painel.vazio') }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('visitas::painel.vazio_dica') }}</p>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-start text-xs text-gray-500 dark:text-gray-400">
                        <th scope="col" class="pb-2 pe-2 text-start font-medium">{{ $coluna }}</th>
                        <th scope="col" class="pb-2 ps-2 text-end font-medium">{{ __('visitas::painel.visualizacoes') }}</th>
                        <th scope="col" class="pb-2 ps-2 text-end font-medium">{{ __('visitas::painel.visitantes') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($itens as $item)
                        <tr class="border-t border-gray-200 dark:border-white/10">
                            <td class="relative max-w-0 py-2 pe-2">
                                <span class="absolute inset-y-1 start-0 rounded bg-primary-500/15" style="width: {{ round($item['visualizacoes'] / $maior * 100) }}%" aria-hidden="true"></span>
                                <span class="relative block truncate px-1" title="{{ $item['nome'] }}">{{ $item['nome'] }}</span>
                            </td>
                            <td class="py-2 ps-2 text-end tabular-nums">{{ \Callcocam\Visitas\Support\Formato::numero($item['visualizacoes']) }}</td>
                            <td class="py-2 ps-2 text-end tabular-nums">{{ \Callcocam\Visitas\Support\Formato::numero($item['visitantes']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
