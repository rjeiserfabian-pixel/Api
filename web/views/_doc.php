<?php
/** Ayudas para dibujar la documentacion a partir de docs/openapi.json. Todo texto se escapa antes de dar formato. */

/** Sigue un $ref ("#/components/...") y une allOf. */
function doc_ref(array $spec, $nodo)
{
    for ($i = 0; $i < 6 && is_array($nodo); $i++) {
        if (isset($nodo['$ref'])) {
            $x = $spec;
            foreach (explode('/', substr($nodo['$ref'], 2)) as $parte) {
                $x = isset($x[$parte]) ? $x[$parte] : array();
            }
            $nodo = $x;
        } elseif (isset($nodo['allOf'][0])) {
            $extra = $nodo;
            unset($extra['allOf']);
            $nodo = $extra + $nodo['allOf'][0];
        } else {
            break;
        }
    }
    return is_array($nodo) ? $nodo : array();
}

/** Formato dentro de una linea: `codigo` y **negrita** (sobre texto ya escapado). */
function doc_linea($t)
{
    $s = h($t);
    $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
    return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
}

/** Markdown basico de las descripciones: titulos, listas, tablas, bloques de codigo y parrafos. */
function doc_texto($md)
{
    $html = '';
    $abierto = '';   // ul | ol | table
    $codigo = null;
    $cerrar = function () use (&$html, &$abierto) {
        if ($abierto !== '') {
            $html .= $abierto === 'table' ? '</tbody></table></div>' : '</' . $abierto . '>';
            $abierto = '';
        }
    };
    foreach (explode("\n", str_replace("\r", '', (string) $md)) as $l) {
        if (strpos(ltrim($l), '```') === 0) {
            $cerrar();
            if ($codigo === null) {
                $codigo = '';
            } else {
                $html .= '<div class="ventana"><pre class="codigo"><code>' . h(rtrim($codigo)) . '</code></pre></div>';
                $codigo = null;
            }
            continue;
        }
        if ($codigo !== null) {
            $codigo .= $l . "\n";
            continue;
        }
        $t = trim($l);
        if ($t === '') {
            $cerrar();
        } elseif (preg_match('/^(#{1,4})\s+(.*)$/', $t, $m)) {
            $cerrar();
            $html .= '<h3>' . doc_linea($m[2]) . '</h3>';
        } elseif ($t[0] === '|') {
            if (preg_match('/^\|[\s:\-|]+\|$/', $t)) {
                continue;
            }
            $celdas = array_map('trim', explode('|', trim(str_replace('\\|', '&#124;', $t), '|')));
            if ($abierto !== 'table') {
                $cerrar();
                $abierto = 'table';
                $html .= '<div class="tabla-doc"><table><thead><tr>';
                foreach ($celdas as $c) {
                    $html .= '<th>' . doc_linea($c) . '</th>';
                }
                $html .= '</tr></thead><tbody>';
            } else {
                $html .= '<tr>';
                foreach ($celdas as $c) {
                    $html .= '<td>' . str_replace('&amp;#124;', '|', doc_linea($c)) . '</td>';
                }
                $html .= '</tr>';
            }
        } elseif (preg_match('/^(-|\d+\.)\s+(.*)$/', $t, $m)) {
            $tipo = $m[1] === '-' ? 'ul' : 'ol';
            if ($abierto !== $tipo) {
                $cerrar();
                $abierto = $tipo;
                $html .= '<' . $tipo . '>';
            }
            $html .= '<li>' . doc_linea($m[2]) . '</li>';
        } else {
            $cerrar();
            $html .= '<p>' . doc_linea($t) . '</p>';
        }
    }
    $cerrar();
    return $html;
}

/** Lista plana de campos de un esquema: array(nombre, tipo, obligatorio, descripcion). */
function doc_campos(array $spec, $esquema, $prefijo = '', $nivel = 0)
{
    $e = doc_ref($spec, $esquema);
    $lista = array();
    $obligatorios = isset($e['required']) ? $e['required'] : array();
    foreach (isset($e['properties']) ? $e['properties'] : array() as $nombre => $prop) {
        $p = doc_ref($spec, $prop);
        $tipo = isset($p['type']) ? $p['type'] : (isset($p['oneOf']) ? 'object' : 'varios');
        $desc = isset($prop['description']) ? $prop['description'] : (isset($p['description']) ? $p['description'] : '');
        if (isset($p['enum']) && strpos($desc, '`') === false) {
            $desc = trim($desc . ' Valores: `' . implode('`, `', $p['enum']) . '`.');
        }
        $sub = null;
        if ($tipo === 'object' && isset($p['properties'])) {
            $sub = array($p, $prefijo . $nombre . '.');
        } elseif ($tipo === 'array') {
            $hijo = doc_ref($spec, isset($p['items']) ? $p['items'] : array());
            if (isset($hijo['properties'])) {
                $sub = array($hijo, $prefijo . $nombre . '[].');
            }
        }
        $lista[] = array($prefijo . $nombre, $tipo, in_array($nombre, $obligatorios, true), $desc);
        if ($sub !== null && $nivel < 2) {
            $lista = array_merge($lista, doc_campos($spec, $sub[0], $sub[1], $nivel + 1));
        }
    }
    return $lista;
}

/** Tabla de campos. $envio: muestra la columna "Obligatorio". */
function doc_tabla(array $campos, $envio = true)
{
    if (!$campos) {
        return '';
    }
    $s = '<div class="tabla-doc"><table><thead><tr><th>Campo</th><th>Tipo</th>' . ($envio ? '<th>Obligatorio</th>' : '') . '<th>Descripción</th></tr></thead><tbody>';
    foreach ($campos as $c) {
        $s .= '<tr><td><code>' . h($c[0]) . '</code></td><td class="tipo">' . h($c[1]) . '</td>'
            . ($envio ? '<td>' . ($c[2] ? '<span class="obligatorio">Sí</span>' : '<span class="opcional">No</span>') . '</td>' : '')
            . '<td>' . doc_linea(str_replace("\n", ' ', $c[3])) . '</td></tr>';
    }
    return $s . '</tbody></table></div>';
}

/** JSON legible de un ejemplo. */
function doc_json($valor)
{
    $j = json_encode($valor, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return str_replace('"archivos": []', '"archivos": {}', (string) $j);
}

/** Bloque de codigo con boton Copiar. */
function doc_codigo($id, $titulo, $texto)
{
    return '<div class="ventana"><div class="ventana-barra"><span class="ventana-titulo">' . h($titulo) . '</span><button type="button" class="copiar" data-copiar="#' . h($id) . '">Copiar</button></div>'
        . '<pre class="codigo" id="' . h($id) . '" tabindex="0"><code>' . h($texto) . '</code></pre></div>';
}

/** Varios bloques de codigo en pestanas: array(array(etiqueta, texto), ...). */
function doc_casos($id, array $casos)
{
    if (count($casos) === 1) {
        return doc_codigo($id . '-0', $casos[0][0], $casos[0][1]);
    }
    $s = '<div data-pestanas="local"><div class="pestanas lenguajes" role="tablist" aria-label="Casos">';
    foreach ($casos as $i => $c) {
        $s .= '<a href="#' . h($id . '-p' . $i) . '" role="tab">' . h($c[0]) . '</a>';
    }
    $s .= '</div>';
    foreach ($casos as $i => $c) {
        $s .= '<div class="panel" id="' . h($id . '-p' . $i) . '">' . doc_codigo($id . '-' . $i, $c[0], $c[1]) . '</div>';
    }
    return $s . '</div>';
}
