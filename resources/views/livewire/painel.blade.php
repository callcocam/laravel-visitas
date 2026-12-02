<div @if ($atualizarACada) wire:poll.{{ $atualizarACada }}s @endif class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">{{ __('visitas::painel.titulo') }}</h1>
        @if (! $semAcesso && $dados !== [])
            <p class="text-xs text-muted-foreground">{{ __('visitas::painel.atualizado_em') }} {{ \Callcocam\Visitas\Support\Formato::dataHora($dados['gerado_em']) }}</p>
        @endif
    </div>

    @if ($semAcesso || $erro)
        @include('visitas::partials.estado', ['vazio' => false])
    @endif

    @if ($dados !== [])
        <div class="flex flex-wrap items-end gap-3">
            <div role="group" aria-label="{{ __('visitas::painel.periodo') }}" class="flex flex-wrap gap-1">
                @foreach (\Callcocam\Visitas\Painel\Filtros::PERIODOS as $p)
                    <button type="button" wire:click="escolherPeriodo('{{ $p }}')" aria-pressed="{{ $filtros->periodo === $p ? 'true' : 'false' }}"
                        class="inline-flex min-h-10 items-center rounded-md border border-border px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring {{ $filtros->periodo === $p ? 'bg-primary text-primary-foreground' : '' }}">{{ __('visitas::painel.periodos.'.$p) }}</button>
                @endforeach
            </div>
            @if ($filtros->periodo === 'personalizado')
                <div>
                    <label for="vp-inicio" class="block text-xs text-muted-foreground">{{ __('visitas::painel.de') }}</label>
                    <input id="vp-inicio" type="date" wire:model.live="inicio" class="min-h-10 rounded-md border border-border bg-background px-2 text-sm" />
                </div>
                <div>
                    <label for="vp-fim" class="block text-xs text-muted-foreground">{{ __('visitas::painel.ate') }}</label>
                    <input id="vp-fim" type="date" wire:model.live="fim" class="min-h-10 rounded-md border border-border bg-background px-2 text-sm" />
                </div>
            @endif
            @if (count($dados['sites']) > 1)
                <div>
                    <label for="vp-site" class="block text-xs text-muted-foreground">{{ __('visitas::painel.site') }}</label>
                    <select id="vp-site" wire:model.live="site" class="min-h-10 rounded-md border border-border bg-background px-2 text-sm">
                        <option value="">{{ __('visitas::painel.todos_os_sites') }}</option>
                        @foreach ($dados['sites'] as $s)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <span wire:loading class="text-xs text-muted-foreground" role="status">{{ __('visitas::painel.carregando') }}…</span>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <x-visitas::resumo :dados="$dados" :limite="$limite" class="md:col-span-2" />
            <x-visitas::grafico :dados="$dados" :tipo="$tipo" class="md:col-span-2" />
            <x-visitas::paginas :dados="$dados" :limite="$limite" />
            <x-visitas::origens :dados="$dados" :limite="$limite" />
            <x-visitas::localizacao :dados="$dados" :limite="$limite" class="md:col-span-2" />
            <x-visitas::dispositivos :dados="$dados" :limite="$limite" />
        </div>
    @endif
</div>
