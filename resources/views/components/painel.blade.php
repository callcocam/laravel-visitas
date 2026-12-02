<div {{ $attributes->class('space-y-4') }} @if ($atualizarACada) data-visitas-atualizar="{{ $atualizarACada }}" @endif>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">{{ __('visitas::painel.titulo') }}</h1>
        @if (! $semAcesso && $dados !== [])
            <p class="text-xs text-muted-foreground">{{ __('visitas::painel.atualizado_em') }} {{ \Callcocam\Visitas\Support\Formato::dataHora($dados['gerado_em']) }}</p>
        @endif
    </div>
    @if ($semAcesso || $erro)
        @include('visitas::partials.estado', ['vazio' => false])
    @else
        <x-visitas::filtros :periodo="$filtros->periodo" :inicio="$filtros->inicio" :fim="$filtros->fim" :site="$filtros->site" :sites="$dados['sites']" />
        <div class="grid gap-4 md:grid-cols-2">
            <x-visitas::resumo :dados="$dados" :limite="$limite" class="md:col-span-2" />
            <x-visitas::grafico :dados="$dados" :tipo="$tipo" class="md:col-span-2" />
            <x-visitas::paginas :dados="$dados" :limite="$limite" />
            <x-visitas::origens :dados="$dados" :limite="$limite" />
            <x-visitas::localizacao :dados="$dados" :limite="$limite" class="md:col-span-2" />
            <x-visitas::dispositivos :dados="$dados" :limite="$limite" />
        </div>
    @endif
    @if ($atualizarACada)
        <script>
            (function (el) { var s = parseInt(el.dataset.visitasAtualizar, 10); if (s > 0) { setTimeout(function () { location.reload(); }, s * 1000); } })(document.currentScript.parentElement);
        </script>
    @endif
</div>
