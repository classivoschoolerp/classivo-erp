<?php

return [

    /*
    | Filesystem disks for uploaded files. Driver / vehicle photos use `disk`;
    | licence documents are personal documents and use `private_disk`.
    */
    'disk' => env('CLASSIVO_TRANSPORT_DISK', 'public'),

    'private_disk' => env('CLASSIVO_TRANSPORT_PRIVATE_DISK', 'local'),

    /*
    | Vehicle documents (insurance / pollution / fitness) expiring within this
    | many days are flagged in the vehicle list and the transport report.
    */
    'expiry_alert_days' => 30,

    /*
    | Roles that TransportPermissionSeeder grants every transport permission to.
    | Access is deny-by-default: nobody can see or change transport data until a
    | permission (see Classivo\Transport\Support\TransportPermissions) is granted.
    */
    'grant_to_roles' => ['admin'],

    /*
    | Live tracking. provider: 'database' (positions pushed to the ingest endpoint),
    | 'simulated' (demo), or a class name implementing Contracts\GpsProvider.
    | The ingest route is POST {route_prefix}/gps with a per-vehicle device token.
    | Leaflet and the OpenStreetMap tile layer need no key; point leaflet_* at
    | self-hosted copies and tile_url at your own tile server if you prefer
    | (the public OSM tile server is for light use only).
    */
    'gps' => [
        'provider' => env('CLASSIVO_TRANSPORT_GPS', 'database'),
        'route_prefix' => 'api/transport',
        'throttle_per_minute' => (int) env('CLASSIVO_TRANSPORT_GPS_THROTTLE', 60), // per device token; twice that per IP
        'online_seconds' => 120,
        'offline_minutes' => 15,
        'retention_days' => 30,
        'refresh_seconds' => 15,
        'tile_url' => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        'tile_attribution' => '&copy; OpenStreetMap contributors',
        'leaflet_css' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
        'leaflet_js' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
    ],

];
