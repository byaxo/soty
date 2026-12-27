<x-layout :title="'Top 5 de '.$period->label()" :songs="$ranking?->songs">
    <div class="sheet">
        <x-steps :period="$period" :ranking="$ranking" :step="1" />
        <div class="page-head">
            <h1>Tu top 5 de {{ $period->label() }}</h1>
            <p class="lead">Busca cada canción por su título y elígela para traer su portada. Si no aparece o no es tu versión, escríbela a mano y ponle tú la portada.</p>
        </div>

        <x-songs-form :action="route('rankings.update', $period->key())" :$rows :$source :draft="! $period->isMonthly()" />
    </div>
</x-layout>
