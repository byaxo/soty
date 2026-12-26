@props(['title' => 'Éxitos para empezar', 'level' => 2])
{{-- Rejilla de portadas: la rellena tiles.js. Sin JavaScript o sin catálogo no aparece. --}}
<section {{ $attributes->class('tiles') }} data-tiles data-source="{{ app(App\Support\Catalog\Catalog::class)->name() }}" data-popular="{{ route('songs.popular', absolute: false) }}" data-search="{{ route('songs.search', absolute: false) }}" hidden>
    <h{{ $level }} data-tiles-title>{{ $title }}</h{{ $level }}>
    <p class="sr-only" role="status" data-tiles-status></p>
    <ul data-tiles-list></ul>
    <p class="hint" data-tiles-note></p>
</section>
