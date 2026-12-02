@props(['titulo', 'id' => null])
@php($id ??= 'visitas-'.\Illuminate\Support\Str::random(6))
<section aria-labelledby="{{ $id }}" {{ $attributes->class('rounded-xl border border-border bg-card p-4 text-card-foreground') }}>
    <h2 id="{{ $id }}" class="mb-3 text-sm font-semibold">{{ $titulo }}</h2>
    {{ $slot }}
</section>
