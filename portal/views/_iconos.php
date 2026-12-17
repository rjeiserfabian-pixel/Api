<?php
/** Iconos de linea del panel (SVG en la propia pagina: la politica de seguridad no permite fuentes ni recursos externos). */
if (!function_exists('icono')) {
    function icono($nombre)
    {
        $d = array(
            'inicio' => 'M3 11.5 12 4l9 7.5M5.5 10v10h5v-6h3v6h5V10',
            'empresa' => 'M4 21V4h10v17M14 9h6v12M2 21h20M7 8h4M7 12h4M7 16h4M17 13h0M17 17h0',
            'solicitud' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5',
            'cobro' => 'M12 2v20M17 6.5C16 5 14.3 4.5 12 4.5c-3 0-5 1.5-5 3.700 0 5 10 2.500 10 7.600 0 2.200-2 3.700-5 3.700-2.600 0-4.400-.8-5.400-2.500',
            'contacto' => 'M4 5h16v11H9l-5 4zM8 9h8M8 12h5',
            'plan' => 'M12 3l2.700 5.600 6 .8-4.400 4.200 1.100 6L12 16.700 6.600 19.600l1.100-6L3.300 9.400l6-.8z',
            'ajustes' => 'M12 15.500a3.500 3.500 0 1 0 0-7 3.500 3.500 0 0 0 0 7zM19 12a7 7 0 0 0-.1-1.200l2-1.600-2-3.400-2.400 1a7 7 0 0 0-2-1.200L14 3h-4l-.4 2.600a7 7 0 0 0-2 1.200l-2.400-1-2 3.400 2 1.600a7 7 0 0 0 0 2.400l-2 1.600 2 3.400 2.400-1a7 7 0 0 0 2 1.200L10 21h4l.4-2.600a7 7 0 0 0 2-1.200l2.400 1 2-3.400-2-1.600c.1-.4.2-.8.2-1.200z',
            'usuarios' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c0-4 3-6 7-6s7 2 7 6M16 3.500a4 4 0 0 1 0 7.500M18 15c2.500.5 4 2.500 4 6',
            'actividad' => 'M3 12h4l3-8 4 16 3-8h4',
            'cuenta' => 'M12 12a4.500 4.500 0 1 0 0-9 4.500 4.500 0 0 0 0 9zM4 21c0-4.500 3.500-7 8-7s8 2.500 8 7',
            'documento' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 12h7M9 16h7',
            'llave' => 'M15 9a4.500 4.500 0 1 0-4.300 4.500L9 15H7v2H5v2H3v-3l6.300-6.300M16 8h0',
            'webhook' => 'M8 7a4 4 0 1 1 6 3.500l3 5.500M9 17a4 4 0 1 1-3-6.900M7 17h9a4 4 0 1 0-2-3',
            'certificado' => 'M12 3 4 6v6c0 5 3.500 8 8 9 4.500-1 8-4 8-9V6zM9 12l2 2 4-4',
            'credencial' => 'M6 11V8a6 6 0 0 1 12 0v3M5 11h14v10H5zM12 15v3',
            'pdf' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 17v-5h1.500a1.500 1.500 0 0 1 0 3H9M14 17v-5h3M14 14.500h2',
            'campana' => 'M6 16v-6a6 6 0 0 1 12 0v6l2 2H4zM10 21h4',
            'lupa' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4',
            'menu' => 'M4 6h16M4 12h16M4 18h16',
            'ampliar' => 'M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5',
            'salir' => 'M10 4H5v16h5M14 8l4 4-4 4M8 12h10',
            'nube' => 'M7 19a5 5 0 0 1-.6-10 6 6 0 0 1 11.600 1.500A4.300 4.300 0 0 1 17.500 19z',
            'flecha' => 'M5 12h14M13 6l6 6-6 6',
            'flecha-izq' => 'M19 12H5M11 6l-6 6 6 6',
            'grafico' => 'M4 20V11M10 20V4M16 20v-7M22 20H2',
            'alerta' => 'M12 3 2 20h20zM12 10v4M12 17h0',
            'check' => 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM8 12l3 3 5-6',
        );
        $ruta = isset($d[$nombre]) ? $d[$nombre] : $d['documento'];
        return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="' . $ruta . '"/></svg>';
    }
}
