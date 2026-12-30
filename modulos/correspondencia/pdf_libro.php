<?php
// modulos/correspondencia/pdf_libro.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) die('Acceso denegado');

$desde = (int)$_GET['desde'];
$hasta = (int)$_GET['hasta'];
$modo = $_GET['modo'] ?? 'normal';

$correspondencias = fetchAll("
    SELECT c.*, u.nombre_completo as creador 
    FROM correspondencia c
    LEFT JOIN usuarios u ON c.creado_por = u.id
    WHERE c.nro_correlativo >= ? AND c.nro_correlativo <= ?
    ORDER BY c.nro_correlativo ASC
", [$desde, $hasta]);

require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        /* Tamaño Oficio (8.5 x 13 pulgadas) HORIZONTAL */
        @page { size: 13in 8.5in; margin: 8mm; }
        body { font-family: Arial, sans-serif; color: #000; font-size: 11px; }
        
        /* Encabezado compacto de una sola línea */
        .header-container {
            text-align: center;
            border-top: 3px solid #8B0000;
            border-bottom: 3px solid #8B0000;
            padding: 5px 0;
            margin-bottom: 10px;
            background: #fdfdfd;
        }
        .header-container h1 {
            color: #1A2A6C;
            font-size: 14px;
            margin: 0;
            letter-spacing: 1px;
            white-space: nowrap;
        }

        table { width: 100%; border-collapse: collapse; }
        th { 
            background: #8B0000; 
            color: white; 
            font-size: 10px; 
            padding: 6px 2px; 
            border: 1px solid #000;
            text-align: center;
            text-transform: uppercase;
        }
        td { 
            border: 1px solid #000; 
            padding: 4px; 
            vertical-align: top; 
            height: 120px; /* Altura fija en píxeles */
            max-height: 120px; /* Forza a que no crezca */
            overflow: hidden; /* Oculta el texto que se salga */
        }
        
        .nro-correlativo-grande { font-size: 26px; font-weight: bold; color: #000; margin: 0; text-align: center; }
        .remitente-nro { font-weight: bold; font-size: 11px; margin-bottom: 2px; }
        .remitente-nombre { font-size: 10px; text-transform: uppercase; }
        
        .page-break { page-break-after: always; }
    </style>
</head>
<body>';

// Si es modo normal, imprimimos el encabezado principal
if ($modo === 'normal') {
    $html .= '
    <div class="header-container">
        <h1>REGISTRO DE CORRESPONDENCIA - DIRECCION DE RECURSOS HUMANOS - GESTION 2026-2027</h1>
    </div>';
}

$html .= '
    <table>
        <thead>
            <tr>
                <th style="width: 5%;">FECHA Y HORA</th>
                <th style="width: 6%;">NRO.<br>CORRELATIVO</th>
                <th style="width: 10%;">REMITENTE</th>
                <th style="width: 15%;">REFERENCIA</th>
                <th style="width: 15%;">1ER DESTINO</th>
                <th style="width: 15%;">2DO DESTINO</th>
                <th style="width: 15%;">3ER DESTINO</th>
            </tr>
        </thead>
        <tbody>';

$contador = 0;

// 1. IMPRIMIR LAS CORRESPONDENCIAS REALES
if (!empty($correspondencias)) {
    foreach ($correspondencias as $c) {
        // Salto de página cada 5 filas (solo en modo normal)
        if ($modo === 'normal' && $contador > 0 && $contador % 5 == 0) {
            $html .= '</tbody></table><div class="page-break"></div>
                      <div class="header-container">
                          <h1>REGISTRO DE CORRESPONDENCIA - DIRECCION DE RECURSOS HUMANOS - GESTION 2026-2027</h1>
                      </div>
                      <table><thead><tr>
                        <th style="width: 5%;">FECHA Y HORA</th>
                        <th style="width: 6%;">NRO.<br>CORRELATIVO</th>
                        <th style="width: 10%;">REMITENTE</th>
                        <th style="width: 15%;">REFERENCIA</th>
                        <th style="width: 15%;">1ER DESTINO</th>
                        <th style="width: 15%;">2DO DESTINO</th>
                        <th style="width: 15%;">3ER DESTINO</th>
                      </tr></thead><tbody>';
        }

        $html .= '
        <tr>
            <td style="width: 5%; text-align: center; vertical-align: middle;">
                <div style="font-weight:bold;">' . formatDate($c['fecha']) . '</div>
                <div>' . date('H:i', strtotime($c['hora'])) . '</div>
            </td>
            <td style="width: 6%; text-align: center; vertical-align: middle;">
                <div class="nro-correlativo-grande">' . $c['nro_correlativo'] . '</div>
            </td>
            <td style="width: 10%; vertical-align: middle;">
                <div class="remitente-nro">' . sanitize($c['nro_remitente']) . '</div>
                <br>
                <br>
                <div class="remitente-nombre">' . sanitize($c['remitente']) . '</div>
            </td>
            <td style="width: 15%; vertical-align: middle;">
                ' . sanitize($c['referencia']) . '
            </td>
            <td style="width: 15%;"></td>
            <td style="width: 15%;"></td>
            <td style="width: 15%;"></td>
        </tr>';
        $contador++;
    }
}

// 2. LÓGICA PARA COMPLETAR LA HOJA (SI ES NECESARIO)
if ($modo === 'normal' && $contador > 0) {
    $resto = $contador % 5;
    if ($resto != 0) {
        $faltantes = 5 - $resto;
        for ($i = 0; $i < $faltantes; $i++) {
            $html .= '
            <tr>
                <td style="width: 5%;"></td>
                <td style="width: 6%;"></td>
                <td style="width: 10%;"></td>
                <td style="width: 15%;"></td>
                <td style="width: 15%;"></td>
                <td style="width: 15%;"></td>
                <td style="width: 15%;"></td>
            </tr>';
        }
    }
}

// 3. MODO COMPLETAR (Solo genera filas vacías si se seleccionó esa opción)
if ($modo === 'completar') {
    // Si el usuario pide "Completar", generamos las filas vacías necesarias para la hoja.
    // Si pones "Desde 4" y "Hasta 5", el contador será 0 (porque no hay datos en ese rango),
    // así que simplemente dibujamos la tabla en blanco para que la rellene.
    // Por defecto, dibujamos 5 filas vacías.
    for ($i = 0; $i < 5; $i++) {
        $html .= '
        <tr>
            <td style="width: 5%;"></td>
            <td style="width: 6%;"></td>
            <td style="width: 10%;"></td>
            <td style="width: 15%;"></td>
            <td style="width: 15%;"></td>
            <td style="width: 15%;"></td>
            <td style="width: 15%;"></td>
        </tr>';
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
$dompdf->stream('Libro_Correspondencia_' . $desde . '_' . $hasta . '.pdf', ['Attachment' => false]);
exit;
?>