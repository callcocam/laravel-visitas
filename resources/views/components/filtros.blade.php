@php($id = 'visitas-f-'.\Illuminate\Support\Str::random(5))
<form method="GET" action="{{ $action ?? url()->current() }}" class="flex flex-wrap items-end gap-3" aria-label="{{ __('visitas::painel.periodo') }}">
    <fieldset class="flex flex-wrap gap-1">
        <legend class="sr-only">{{ __('visitas::painel.periodo') }}</legend>
        @foreach ($periodos() as $p)
            <label class="cursor-pointer">
                <input type="radio" name="periodo" value="{{ $p }}" class="peer sr-only" @checked($periodo === $p) onchange="this.form.requestSubmit()" />
                <span class="inline-flex min-h-10 items-center rounded-md border border-border px-3 text-sm peer-checked:bg-primary peer-checked:text-primary-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-ring">{{ __('visitas::painel.periodos.'.$p) }}</span>
            </label>
        @endforeach
    </fieldset>
    @if ($periodo === 'personalizado')
        <div>
            <label for="{{ $id }}-i" class="block text-xs text-muted-foreground">{{ __('visitas::painel.de') }}</label>
            <input id="{{ $id }}-i" type="date" name="inicio" value="{{ $inicio }}" class="min-h-10 rounded-md border border-border bg-background px-2 text-sm" />
        </div>
        <div>
            <label for="{{ $id }}-f" class="block text-xs text-muted-foreground">{{ __('visitas::painel.ate') }}</label>
            <input id="{{ $id }}-f" type="date" name="fim" value="{{ $fim }}" class="min-h-10 rounded-md border border-border bg-background px-2 text-sm" />
        </div>
        <button type="submit" class="min-h-10 rounded-md bg-primary px-3 text-sm text-primary-foreground focus-visible:ring-2 focus-visible:ring-ring">{{ __('visitas::painel.aplicar') }}</button>
    @endif
    @if (count($sites) > 1)
        <div>
            <label for="{{ $id }}-s" class="block text-xs text-muted-foreground">{{ __('visitas::painel.site') }}</label>
            <select id="{{ $id }}-s" name="site" class="min-h-10 rounded-md border border-border bg-background px-2 text-sm" onchange="this.form.requestSubmit()">
                <option value="">{{ __('visitas::painel.todos_os_sites') }}</option>
                @foreach ($sites as $s)
                    <option value="{{ $s }}" @selected($site === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <noscript><button type="submit" class="min-h-10 rounded-md border border-border px-3 text-sm">{{ __('visitas::painel.aplicar') }}</button></noscript>
</form>
