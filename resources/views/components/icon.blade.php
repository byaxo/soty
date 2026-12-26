@props(['name'])
@php
    $paths = [
        'home' => 'M3.5 10.5 12 3.5l8.5 7v9a1 1 0 0 1-1 1h-5v-6h-5v6h-5a1 1 0 0 1-1-1z',
        'list' => 'M10 6h10.5M10 12h10.5M10 18h10.5M3.5 6h2M3.5 12h2M3.5 18h2',
        'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20.5c.8-3.6 4-5.5 8-5.5s7.2 1.9 8 5.5',
        'shield' => 'M12 3l7.5 3v5.5c0 4.5-3 8-7.5 9.5-4.5-1.5-7.5-5-7.5-9.5V6zM8.8 12l2.3 2.3 4.2-4.6',
        'page' => 'M6 3.5h8l4.5 4.5v12.5H6zM14 3.5V8h4.5M9 13h6.5M9 16.5h6.5',
        'exit' => 'M14 4H5.5v16H14M10 12h10.5M17 8.5l3.5 3.5-3.5 3.5',
        'search' => 'M10.5 17.5a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM15.5 15.5l5 5',
        'up' => 'M12 20V4.5M5 11.5l7-7 7 7',
        'down' => 'M12 4v15.5M5 12.5l7 7 7-7',
        'image' => 'M4 5.5h16v13H4zM4 16l4.5-4.5 3.5 3.5 3-3 5 5M15.5 9.5h.01',
        'phone' => 'M7.5 3.5h9a1 1 0 0 1 1 1v15a1 1 0 0 1-1 1h-9a1 1 0 0 1-1-1v-15a1 1 0 0 1 1-1zM10.5 17.5h3',
        'calendar' => 'M4 6h16v14H4zM4 10.5h16M8.5 3.5V8M15.5 3.5V8',
        'plus' => 'M12 5v14M5 12h14',
        'code' => 'M8.5 7.5 4 12l4.5 4.5M15.5 7.5 20 12l-4.5 4.5M13.5 4.5l-3 15',
        'close' => 'M5.5 5.5l13 13M18.5 5.5l-13 13',
    ];
@endphp
<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}"/></svg>
