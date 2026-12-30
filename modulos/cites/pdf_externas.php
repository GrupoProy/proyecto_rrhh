<?php
// modulos/cites/pdf_externas.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) die('Acceso denegado');

if (($_SESSION['user_unidad_codigo'] ?? '') !== 'DIRECCION' && !isDirector() && !isAdmin()) {
    die('Acceso no autorizado');
}

$desde = (int)$_GET['desde'];
$hasta = (int)$_GET['hasta'];
$modo = $_GET['modo'] ?? 'normal';

$notas = fetchAll("
    SELECT n.*, u.nombre_completo AS elaborado_por_nombre
    FROM notas_externas n
    LEFT JOIN usuarios u ON n.elaborado_por = u.id
    WHERE CAST(n.numero_cite AS UNSIGNED) >= ? AND CAST(n.numero_cite AS UNSIGNED) <= ?
    ORDER BY CAST(n.numero_cite AS UNSIGNED) ASC
", [$desde, $hasta]);

require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// Variables para los estilos condicionales
$estilo_encabezado = "text-align: center; border-top: 3px solid #8B0000; border-bottom: 3px solid #8B0000; padding: 5px 0; margin-bottom: 10px; background: #fdfdfd; height: 35px;";
$estilo_h1 = "color: #1A2A6C; font-size: 14px; margin: 0; letter-spacing: 1px; white-space: nowrap;";
$estilo_th = "background: #8B6914; color: white; font-size: 9px; padding: 6px 2px; border: 1px solid #000; text-align: center; text-transform: uppercase;";
$estilo_td = "border: 1px solid #000; padding: 4px; vertical-align: middle; height: 60px; max-height: 60px; overflow: hidden;";

// Si es modo completar, TODO se vuelve transparente
if ($modo === 'completar') {
    $estilo_encabezado = "text-align: center; border-top: 3px solid transparent; border-bottom: 3px solid transparent; padding: 5px 0; margin-bottom: 10px; background: transparent; height: 35px;";
    $estilo_h1 = "color: transparent; font-size: 14px; margin: 0; letter-spacing: 1px; white-space: nowrap;";
    $estilo_th = "background: transparent; color: transparent; font-size: 9px; padding: 6px 2px; border: 1px solid transparent; text-align: center; text-transform: uppercase;";
    $estilo_td = "border: 1px solid transparent; padding: 4px; vertical-align: middle; height: 60px; max-height: 60px; overflow: hidden;";
}

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @page { size: 13in 8.5in; margin: 8mm; }
        body { font-family: Arial, sans-serif; color: #000; font-size: 10px; }
        
        .header-container { ' . $estilo_encabezado . ' }
        .header-container h1 { ' . $estilo_h1 . ' }

        table { width: 100%; border-collapse: collapse; }
        th { ' . $estilo_th . ' }
        td { ' . $estilo_td . ' }
        
        .referencia-celda {
            white-space: normal !important;
            word-wrap: break-word;
        }
        
        .page-break { page-break-after: always; }
    </style>
</head>
<body>';

// El encabezado se imprime siempre para que ocupe su espacio
$html .= '
    <div class="header-container">
        <h1>REGISTRO DE NOTAS EXTERNAS - DIRECCION DE RECURSOS HUMANOS - GESTION 2026-2027</h1>
    </div>';

$html .= '
    <table>
        <thead>
            <tr>
                <th style="width: 1%;">N°</th>
                <th style="width: 5%;">FECHA</th>
                <th style="width: 10%;">DESTINATARIO</th>
                <th style="width: 18%;">CARGO</th>
                <th style="width: 10%;">INSTITUCION</th>
                <th style="width: 30%;">REFERENCIA</th>
                <th style="width: 10%;">ELABORADO POR</th>
                <th style="width: 15%;">FIRMADO</th>
            </tr>
        </thead>
        <tbody>';

$contador = 0;

// MODO COMPLETAR: Calcular en qué fila debe empezar y dibujar las filas vacías anteriores
if ($modo === 'completar') {
    $ultimo_digito = $desde % 10;
    $fila_inicio = 0;
    
    if ($ultimo_digito == 1) $fila_inicio = 0;
    elseif ($ultimo_digito == 2) $fila_inicio = 1;
    elseif ($ultimo_digito == 3) $fila_inicio = 2;
    elseif ($ultimo_digito == 4) $fila_inicio = 3;
    elseif ($ultimo_digito == 5) $fila_inicio = 4;
    elseif ($ultimo_digito == 6) $fila_inicio = 5;
    elseif ($ultimo_digito == 7) $fila_inicio = 6;
    elseif ($ultimo_digito == 8) $fila_inicio = 7;
    elseif ($ultimo_digito == 9) $fila_inicio = 8;
    else $fila_inicio = 9; // 0

    for ($i = 0; $i < $fila_inicio; $i++) {
        $html .= '<tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
    }
}

if (!empty($notas)) {
    foreach ($notas as $n) {
        // Salto de página cada 10 filas (solo modo normal)
        if ($modo === 'normal' && $contador > 0 && $contador % 10 == 0) {
            $html .= '</tbody></table><div class="page-break"></div>
                      <div class="header-container">
                          <h1>REGISTRO DE NOTAS EXTERNAS - DIRECCION DE RECURSOS HUMANOS - GESTION 2026-2027</h1>
                      </div>
                      <table><thead><tr>
                        <th style="width: 1%;">N°</th>
                        <th style="width: 5%;">FECHA</th>
                        <th style="width: 10%;">DESTINATARIO</th>
                        <th style="width: 18%;">CARGO</th>
                        <th style="width: 10%;">INSTITUCION</th>
                        <th style="width: 30%;">REFERENCIA</th>
                        <th style="width: 10%;">ELABORADO POR</th>
                        <th style="width: 15%;">FIRMADO</th>
                      </tr></thead><tbody>';
        }

        $html .= '
        <tr>
            <td style="text-align: center; font-weight: bold;">' . $n['numero_cite'] . '</td>
            <td style="text-align: center;">' . formatDate($n['fecha']) . '</td>
            <td>' . sanitize($n['destinatario']) . '</td>
            <td>' . sanitize($n['cargo']) . '</td>
            <td>' . sanitize($n['institucion_destinataria']) . '</td>
            <td class="referencia-celda">' . sanitize($n['referencia']) . '</td>
            <td>' . sanitize($n['elaborado_por_nombre'] ?? '-') . '</td>
            <td></td>
        </tr>';
        $contador++;
    }
}

// Rellenar hasta 10 en modo normal
if ($modo === 'normal' && $contador > 0) {
    $resto = $contador % 10;
    if ($resto != 0) {
        $faltantes = 10 - $resto;
        for ($i = 0; $i < $faltantes; $i++) {
            $html .= '<tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
        }
    }
}

// Completar filas restantes hasta llegar a 10 (solo modo completar)
if ($modo === 'completar' && $contador > 0) {
    $total_filas = $fila_inicio + $contador;
    $faltantes = 10 - $total_filas;
    if ($faltantes > 0) {
        for ($i = 0; $i < $faltantes; $i++) {
            $html .= '<tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
        }
    }
}

$html .= '
        </tbody>
    </table>
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'Arial');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('Legal', 'landscape'); 
$dompdf->render();
$dompdf->stream('Notas_Externas_' . $desde . '_' . $hasta . '.pdf', ['Attachment' => false]);
exit;
?>