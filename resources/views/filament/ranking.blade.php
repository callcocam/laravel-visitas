{{--
    Estilos inline de propósito: o Filament só compila no CSS as classes dele, não as de views
    de pacotes. Assim a tabela fica correta sem exigir um tema customizado, no claro e no escuro.
--}}
@php($maior = max(1, ...array_merge([1], array_column($itens, 'visualizacoes'))))
@php($celula = 'padding: .5rem .5rem; border-top: 1px solid rgba(128,128,128,.25);')
<x-filament-widgets::widget>
    <x-filament::section :heading="$titulo">
        @if ($semAcesso)
            <p style="font-size: .875rem; opacity: .7;">{{ __('visitas::painel.sem_acesso') }}</p>
        @elseif ($itens === [])
            <p style="font-size: .875rem; font-weight: 500;">{{ __('visitas::painel.vazio') }}</p>
            <p style="margin-top: .25rem; font-size: .75rem; opacity: .7;">{{ __('visitas::painel.vazio_dica') }}</p>
        @else
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: .875rem;">
                    <thead>
                        <tr style="font-size: .75rem; opacity: .7;">
                            <th scope="col" style="padding: 0 .5rem .5rem 0; text-align: start; font-weight: 500;">{{ $coluna }}</th>
                            <th scope="col" style="padding: 0 .5rem .5rem; text-align: end; font-weight: 500; white-space: nowrap;">{{ __('visitas::painel.visualizacoes') }}</th>
                            <th scope="col" style="padding: 0 0 .5rem .5rem; text-align: end; font-weight: 500; white-space: nowrap;">{{ __('visitas::painel.visitantes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($itens as $item)
                            <tr>
                                <td style="{{ $celula }} position: relative; max-width: 0; width: 55%;">
                                    <span style="position: absolute; top: 4px; bottom: 4px; inset-inline-start: 0; border-radius: 4px; background: color-mix(in srgb, var(--primary-500) 18%, transparent); width: {{ round($item['visualizacoes'] / $maior * 100) }}%;" aria-hidden="true"></span>
                                    <span style="position: relative; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; padding: 0 .25rem;" title="{{ $item['nome'] }}">{{ $item['nome'] }}</span>
                                </td>
                                <td style="{{ $celula }} text-align: end; font-variant-numeric: tabular-nums;">{{ \Callcocam\Visitas\Support\Formato::numero($item['visualizacoes']) }}</td>
                                <td style="{{ $celula }} text-align: end; font-variant-numeric: tabular-nums;">{{ \Callcocam\Visitas\Support\Formato::numero($item['visitantes']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
