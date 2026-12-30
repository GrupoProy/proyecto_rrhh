<?php
// modulos/reportes/pdf_contratos_fechas.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) die('Acceso denegado');

$db = db();

$postulantes = fetchAll("
    SELECT p.*, 
           s.nombre_completo AS senador_nombre,
           ud.nombre AS unidad_destino_nombre,
           (SELECT MAX(m.fecha) FROM movimientos_contratos m WHERE m.postulante_id = p.id AND m.tipo = 'DERIVACION') AS fecha_derivacion
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
    WHERE EXISTS (SELECT 1 FROM movimientos_contratos m WHERE m.postulante_id = p.id AND m.tipo = 'DERIVACION')
    ORDER BY fecha_derivacion DESC, p.nombre_completo ASC
");

require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 9px; }
        .header { text-align: center; border-bottom: 3px solid #c9a84c; padding-bottom: 10px; margin-bottom: 15px; }
        .header h1 { color: #c9a84c; margin: 0; font-size: 18px; }
        .fecha-title { background: #fff8e1; padding: 8px 12px; font-weight: bold; color: #8B6914; margin-top: 20px; border-left: 4px solid #c9a84c; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #c9a84c; color: #333; padding: 6px; text-align: left; font-size: 8px; }
        td { padding: 5px 6px; border-bottom: 1px solid #ddd; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>REPORTE DE CONTRATOS POR FECHAS Y LISTAS</h1>
        <p>Generado el ' . date('d/m/Y H:i') . '</p>
    </div>';

$fecha_actual = '';
foreach ($postulantes as $p) {
    $fecha = $p['fecha_derivacion'] ? formatDate($p['fecha_derivacion']) : 'SIN FECHA';
    
    if ($fecha_actual != $fecha) {
        if ($fecha_actual != '') {
            $html .= '</tbody></table>';
        }
        $html .= '<div class="fecha-title"><i class="fas fa-calendar-alt"></i> Fecha de Derivación: ' . $fecha . '</div>';
        $html .= '<table><thead><tr><th>N° OFMA</th><th>Nombre</th><th>C.I.</th><th>Cargo</th><th>Senador</th><th>Unidad Destino</th><th>Estado</th></tr></thead><tbody>';
        $fecha_actual = $fecha;
    }
    
    $html .= '
    <tr>
        <td>' . sanitize($p['numero_ofma'] ?? '-') . '</td>
        <td>' . sanitize($p['nombre_completo']) . '</td>
        <td>' . sanitize($p['ci'] ?? '-') . '</td>
        <td>' . sanitize($p['cargo']) . '</td>
        <td>' . sanitize($p['senador_nombre'] ?? '-') . '</td>
        <td>' . sanitize($p['unidad_destino_nombre'] ?? '-') . '</td>
        <td>' . sanitize($p['estado']) . '</td>
    </tr>';
}

if ($fecha_actual != '') {
    $html .= '</tbody></table>';
}

$html .= '</body></html>';

$options = new Options();
$options->set('defaultFont', 'Arial');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('Reporte_Contratos_Fechas_' . date('Ymd') . '.pdf', ['Attachment' => false]);
exit;
?>