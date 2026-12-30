<?php
// modulos/correspondencia/pdf_libro_con_sellos.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) die('Acceso denegado');

// Obtenemos TODAS las correspondencias (del 1 al último)
$correspondencias = fetchAll("
    SELECT c.*, u.nombre_completo as creador 
    FROM correspondencia c
    LEFT JOIN usuarios u ON c.creado_por = u.id
    ORDER BY c.nro_correlativo ASC
");

$movimientos_raw = fetchAll("
    SELECT m.*, u.nombre_completo as registrado_por_nombre
    FROM correspondencia_movimientos m
    LEFT JOIN usuarios u ON m.registrado_por = u.id
    ORDER BY m.fecha_recepcion ASC, m.hora_recepcion ASC
");

$movimientos = [];
foreach ($movimientos_raw as $m) {
    $movimientos[$m['correspondencia_id']][] = $m;
}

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
            height: 120px; /* Altura fija */
            max-height: 120px; 
            overflow: hidden; 
        }
        
        .nro-correlativo-grande { font-size: 26px; font-weight: bold; color: #000; margin: 0; text-align: center; }
        .remitente-nro { font-weight: bold; font-size: 11px; margin-bottom: 2px; }
        .remitente-nombre { font-size: 10px; text-transform: uppercase; }
        
        /* ESTILOS PARA LOS SELLOS */
        .sello-stamp {
            border: 1.5px solid #333;
            border-radius: 4px;
            padding: 4px;
            font-size: 12px;
            text-align: center;
            background: #f8f9fa;
            margin: 2px auto;
            width: 95%;
        }
        .sello-stamp .unidad { font-weight: bold; font-size: 13px; border-bottom: 1px solid #ccc; margin-bottom: 2px; text-transform: uppercase; }
        
        .page-break { page-break-after: always; }
    </style>
</head>
<body>';

// Encabezado principal
$html .= '
    <div class="header-container">
        <h1>REGISTRO DE CORRESPONDENCIA - CON SELLOS - GESTION 2026-2027</h1>
    </div>';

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

// 1. IMPRIMIR LAS CORRESPONDENCIAS CON SUS SELLOS
if (!empty($correspondencias)) {
    foreach ($correspondencias as $c) {
        // Salto de página cada 5 filas
        if ($contador > 0 && $contador % 5 == 0) {
            $html .= '</tbody></table><div class="page-break"></div>
                      <div class="header-container">
                          <h1>REGISTRO DE CORRESPONDENCIA - CON SELLOS - GESTION 2026-2027</h1>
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
                <br><br>
                <div class="remitente-nombre">' . sanitize($c['remitente']) . '</div>
            </td>
            <td style="width: 15%; vertical-align: middle;">
                ' . sanitize($c['referencia']) . '
            </td>';

        // DIBUJAR HASTA 3 SELLOS
        for ($i = 0; $i < 3; $i++) {
            $html .= '<td style="width: 15%; text-align: center; vertical-align: middle;">';
            if (isset($movimientos[$c['id']][$i])) {
                $mov = $movimientos[$c['id']][$i];
                $unidad = strtoupper($mov['unidad_destino']);
                
                // ASIGNACIÓN DE COLORES POR UNIDAD
                $bg_color = '#f8f9fa'; $border_color = '#333'; $text_color = '#000';
                
                if (strpos($unidad, 'UAPYR') !== false) { $bg_color = '#e6f0ff'; $border_color = '#8B0000'; $text_color = '#1A2A6C'; }
                elseif (strpos($unidad, 'KARDEX') !== false) { $bg_color = '#e6ffe6'; $border_color = '#28a745'; $text_color = '#155724'; }
                elseif (strpos($unidad, 'BIENESTAR') !== false) { $bg_color = '#fff9e6'; $border_color = '#ffc107'; $text_color = '#856404'; }
                elseif (strpos($unidad, 'UDECP') !== false) { $bg_color = '#f3e5f5'; $border_color = '#6f42c1'; $text_color = '#4a148c'; }
                elseif (strpos($unidad, 'DIRECCION GENERAL DE ASUNTOS ADMINISTRATIVOS') !== false) { $bg_color = '#e0f7fa'; $border_color = '#17a2b8'; $text_color = '#0c5460'; }
                elseif (strpos($unidad, 'OFICIALIA MAYOR') !== false) { $bg_color = '#ffe6e6'; $border_color = '#dc3545'; $text_color = '#8B0000'; }
                elseif (strpos($unidad, 'DIRECCION GENERAL DE ASUNTOS LEGALES') !== false) { $bg_color = '#fff0e6'; $border_color = '#fd7e14'; $text_color = '#8a4b08'; }

                $html .= '
                <div class="sello-stamp" style="background:' . $bg_color . '; border-color:' . $border_color . '; color:' . $text_color . ';">
                    <div class="unidad" style="border-bottom-color:' . $border_color . ';">' . sanitize($mov['unidad_destino']) . '</div>
                    <div style="font-weight:bold;">RECIBIDO</div>
                    <div style="font-weight:bold;">' . formatDate($mov['fecha_recepcion']) . ' ' . date('H:i', strtotime($mov['hora_recepcion'])) . '</div>
                    <div>Corr: <strong>' . sanitize($mov['nro_correlativo_unidad']) . '</strong></div>
                </div>';
            }
            $html .= '</td>';
        }

        $html .= '</tr>';
        $contador++;
    }
}

// 2. RELLENAR HASTA 5 FILAS (Si la última hoja queda incompleta)
if ($contador > 0) {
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
$dompdf->stream('Libro_Correspondencia_Con_Sellos_' . date('Ymd') . '.pdf', ['Attachment' => false]);
exit;
?>