<?php
// modulos/correspondencia/pdf_completar.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) die('Acceso denegado');

$desde = (int)$_GET['desde'];
$hasta = (int)$_GET['hasta'];

// Obtener los datos reales de este rango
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
        
        /* Encabezado transparente (pero ocupa su espacio) */
        .header-container {
            text-align: center;
            border-top: 3px solid transparent;
            border-bottom: 3px solid transparent;
            padding: 5px 0;
            margin-bottom: 10px;
            background: transparent;
        }

        table { width: 100%; border-collapse: collapse; }
        th { 
            background: transparent; 
            color: transparent; 
            font-size: 10px; 
            padding: 6px 2px; 
            border: 1px solid #ffffff; /* Los bordes sí se ven */
            text-align: center;
            text-transform: uppercase;
        }
        td { 
            border: 1px solid #ffffff; 
            padding: 4px; 
            vertical-align: top; 
            height: 120px; 
            max-height: 120px; 
            overflow: hidden; 
        }
        
        .nro-correlativo-grande { font-size: 26px; font-weight: bold; color: #000; margin: 0; text-align: center; }
        .remitente-nro { font-weight: bold; font-size: 11px; margin-bottom: 2px; }
        .remitente-nombre { font-size: 10px; text-transform: uppercase; }
    </style>
</head>
<body>
    <!-- Encabezado invisible que mantiene el margen -->
    <div class="header-container">
        <h1 style="margin:0;">&nbsp;</h1>
    </div>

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

// 1. Calcular en qué fila debe empezar según el correlativo
// Regla: 1 y 6 -> fila 1; 2 y 7 -> fila 2; 3 y 8 -> fila 3; 4 y 9 -> fila 4; 5 y 0 -> fila 5
$primer_correlativo = $desde;
$ultimo_digito = $primer_correlativo % 10;

if ($ultimo_digito == 1 || $ultimo_digito == 6) {
    $fila_inicio = 0; // Fila 1
} elseif ($ultimo_digito == 2 || $ultimo_digito == 7) {
    $fila_inicio = 1; // Fila 2
} elseif ($ultimo_digito == 3 || $ultimo_digito == 8) {
    $fila_inicio = 2; // Fila 3
} elseif ($ultimo_digito == 4 || $ultimo_digito == 9) {
    $fila_inicio = 3; // Fila 4
} else {
    $fila_inicio = 4; // Fila 5 (0 y 5)
}

// 2. Dibujar filas vacías hasta llegar a la posición del primer correlativo
for ($i = 0; $i < $fila_inicio; $i++) {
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

// 3. Dibujar las correspondencias reales
foreach ($correspondencias as $c) {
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
        </td>
        <td style="width: 15%;"></td>
        <td style="width: 15%;"></td>
        <td style="width: 15%;"></td>
    </tr>';
}

// 4. Rellenar las filas restantes hasta completar las 5
// Calculamos cuántas filas llevamos en total
$filas_totales = $fila_inicio + count($correspondencias);
$faltantes = 5 - $filas_totales;

if ($faltantes > 0) {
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
$dompdf->stream('Completar_' . $desde . '_' . $hasta . '.pdf', ['Attachment' => false]);
exit;
?>