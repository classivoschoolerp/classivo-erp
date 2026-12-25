@php
    $gps = (array) config('transport.gps');
    $mapConfig = [
        'stops' => $stops ?? [],
        'positions' => $positions ?? [],
        'tile' => $gps['tile_url'] ?? 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        'attribution' => $gps['tile_attribution'] ?? '&copy; OpenStreetMap contributors',
        'css' => $gps['leaflet_css'] ?? '',
        'js' => $gps['leaflet_js'] ?? '',
    ];
@endphp
<div wire:ignore x-data="transportMap(@js($mapConfig))" class="overflow-hidden rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
    <div x-ref="canvas" style="height: 24rem; width: 100%;"></div>
</div>
