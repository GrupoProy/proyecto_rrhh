<?php
// modulos/reportes/pdf_contratos_senador.php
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
           ud.nombre AS unidad_destino_nombre
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
    ORDER BY s.nombre_completo ASC, p.nombre_completo ASC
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
        .header { text-align: center; border-bottom: 3px solid #17a2b8; padding-bottom: 10px; margin-bottom: 15px; }
        .header h1 { color: #17a2b8; margin: 0; font-size: 18px; }
        .senador-title { background: #f0f8ff; padding: 8px 12px; font-weight: bold; color: #17a2b8; margin-top: 20px; border-left: 4px solid #17a2b8; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #17a2b8; color: white; padding: 6px; text-align: left; font-size: 8px; }
        td { padding: 5px 6px; border-bottom: 1px solid #ddd; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>REPORTE DE CONTRATOS POR SENADOR</h1>
        <p>Generado el ' . date('d/m/Y H:i') . ' - Total: ' . count($postulantes) . ' registros</p>
    </div>';

$senador_actual = '';
foreach ($postulantes as $p) {
    $senador_nombre = $p['senador_nombre'] ?? 'SIN SENADOR ASIGNADO';
    
    // Si cambia de senador, cerramos la tabla anterior y abrimos una nueva
    if ($senador_actual != $senador_nombre) {
        if ($senador_actual != '') {
            $html .= '</tbody></table>';
        }
        $html .= '<div class="senador-title"><i class="fas fa-user-tie"></i> Senador: ' . sanitize($senador_nombre) . '</div>';
        $html .= '<table><thead><tr><th>N° OFMA</th><th>Nombre</th><th>C.I.</th><th>Cargo</th><th>Unidad Destino</th><th>Estado</th></tr></thead><tbody>';
        $senador_actual = $senador_nombre;
    }
    
    $html .= '
    <tr>
        <td>' . sanitize($p['numero_ofma'] ?? '-') . '</td>
        <td>' . sanitize($p['nombre_completo']) . '</td>
        <td>' . sanitize($p['ci'] ?? '-') . '</td>
        <td>' . sanitize($p['cargo']) . '</td>
        <td>' . sanitize($p['unidad_destino_nombre'] ?? '-') . '</td>
        <td>' . sanitize($p['estado']) . '</td>
    </tr>';
}

if ($senador_actual != '') {
    $html .= '</tbody></table>';
}

$html .= '</body></html>';

$options = new Options();
$options->set('defaultFont', 'Arial');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('Reporte_Contratos_Senador_' . date('Ymd') . '.pdf', ['Attachment' => false]);
exit;
?>