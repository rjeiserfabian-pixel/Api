<?php
/** Funciones que se comportan igual en PHP 7.2 y 8.x. */
if (!function_exists('a_latin1')) {
    /** Reemplazo de utf8_decode() (obsoleta desde PHP 8.2). */
    function a_latin1($texto)
    {
        return mb_convert_encoding((string) $texto, 'ISO-8859-1', 'UTF-8');
    }

    /** Reemplazo de utf8_encode() (obsoleta desde PHP 8.2). */
    function de_latin1($texto)
    {
        return mb_convert_encoding((string) $texto, 'UTF-8', 'ISO-8859-1');
    }
}
