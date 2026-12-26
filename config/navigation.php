<?php

/*
|--------------------------------------------------------------------------
| Menú de navegación de FestiFondo
|--------------------------------------------------------------------------
|
| ÚNICA definición del menú. La usan:
|   - el menú desplegable del header (escritorio),
|   - la barra lateral (escritorio: solo la sección activa),
|   - el menú lateral deslizable (celular/tablet: todas las secciones).
|
| Claves de cada sección:
|   label    → texto visible
|   auth     → true = solo usuarios con sesión (los invitados no la ven)
|   sidebar  → false = no aparece en la barra lateral de escritorio
|   items    → enlaces: url, label, icon
|
| Para agregar un módulo nuevo al menú, agregarlo aquí y en ningún otro lugar.
*/

return [

    'sections' => [
        [
            'key'     => 'financiero',
            'label'   => 'Financiero',
            'auth'    => true,
            'sidebar' => true,
            'items'   => [
                ['url' => '/v1/financial/fund-raising',   'label' => 'Recaudación',    'icon' => '🎯'],
                ['url' => '/v1/financial/campaigns',      'label' => 'Campañas',       'icon' => '📣'],
                ['url' => '/v1/financial/fund-transfers', 'label' => 'Transferencias', 'icon' => '💸'],
            ],
        ],
        [
            'key'     => 'administrativo',
            'label'   => 'Administrativo',
            'auth'    => true,
            'sidebar' => true,
            'items'   => [
                ['url' => '/v1/financial/members', 'label' => 'Miembros', 'icon' => '👥'],
            ],
        ],
        [
            'key'     => 'reportes',
            'label'   => 'Reportes',
            'auth'    => true,
            'sidebar' => false,
            'items'   => [
                ['url' => '/dashboard',               'label' => 'Dashboard',     'icon' => '📊'],
                ['url' => '/v1/reports/transactions', 'label' => 'Transacciones', 'icon' => '📋'],
            ],
        ],
        [
            'key'     => 'juegos',
            'label'   => 'Juegos',
            'auth'    => false,
            'sidebar' => true,
            'items'   => [
                ['url' => '/v1/games/secret-santa', 'label' => 'Amigo Secreto', 'icon' => '🎁'],
            ],
        ],
    ],

];
