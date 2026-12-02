{{-- Variáveis: $semAcesso, $erro, $vazio (bool). Só aparece quando há o que dizer. --}}
@if ($semAcesso)
    <p role="alert" class="text-sm text-muted-foreground">{{ __('visitas::painel.sem_acesso') }}</p>
@elseif ($erro)
    <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $erro }}</p>
@elseif ($vazio)
    <div class="py-6 text-center">
        <p class="text-sm font-medium">{{ __('visitas::painel.vazio') }}</p>
        <p class="mt-1 text-xs text-muted-foreground">{{ __('visitas::painel.vazio_dica') }}</p>
    </div>
@endif
