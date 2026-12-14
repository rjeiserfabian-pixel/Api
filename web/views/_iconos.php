<?php
/** Iconos SVG del sitio (dibujados aqui: no hay librerias de terceros). */
function ico($n, $clase = 'ico')
{
    static $iconos = array(
        'inicio' => '<path d="m3 11 9-8 9 8M5 9.5V20h5v-6h4v6h5V9.5"/>',
        'usuario' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
        'cohete' => '<path d="M5 15c-1.5 1.5-2 6-2 6s4.500-.5 6-2M9 12a22 22 0 0 1 12-9c0 5-3 9-9 12zM9 12H4l3-4h5M12 15v5l4-3v-5"/><circle cx="15.5" cy="8.500" r="1.5"/>',
        'play' => '<path d="m9 7 8 5-8 5z" fill="currentColor"/>',
        'bolt' => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'medalla' => '<circle cx="12" cy="9" r="6"/><path d="m8.500 14-1.5 7 5-3 5 3-1.5-7"/><circle cx="12" cy="9" r="2"/>',
        'soporte' => '<path d="M4 14v-3a8 8 0 0 1 16 0v3M20 15v2a3 3 0 0 1-3 3h-4"/><rect x="3" y="12" width="4" height="6" rx="1.500"/><rect x="17" y="12" width="4" height="6" rx="1.500"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9m-3 3 3 3m-6 0 2 2"/>',
        'refresh' => '<path d="M4 4v6h6M20 20v-6h-6"/><path d="M5 15a8 8 0 0 0 14 3M19 9A8 8 0 0 0 5 6"/>',
        'bell' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'layout' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 20V9"/>',
        'gauge' => '<path d="m12 14 4-4"/><path d="M3.3 17a10 10 0 1 1 17.4 0"/>',
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.500z"/><path d="M4 19.500V21h16"/>',
        'check' => '<path d="m5 13 4 4L19 7"/>',
        'file' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'code' => '<path d="m8 18-6-6 6-6M16 6l6 6-6 6"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'volver' => '<path d="M19 12H5m6-6-6 6 6 6"/>',
        'barras' => '<path d="M4 20h16M7 20v-6M12 20V9M17 20V5"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    );
    return '<svg class="' . h($clase) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $iconos[$n] . '</svg>';
}
