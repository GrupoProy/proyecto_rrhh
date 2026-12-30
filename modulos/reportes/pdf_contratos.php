<?php
// modulos/reportes/pdf_contratos.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) die('Acceso denegado');

$db = db();

// Filtros
$fecha_desde = $_GET['fecha_desde'] ?? '';
$fecha_hasta = $_GET['fecha_hasta'] ?? '';
$senador_id = $_GET['senador_id'] ?? '';
$unidad_destino_id = $_GET['unidad_destino_id'] ?? '';
$estado = $_GET['estado'] ?? '';
$formato = $_GET['formato'] ?? 'pdf';

$sql = "SELECT p.*, s.nombre_completo AS senador_nombre, ud.nombre AS unidad_destino_nombre, lcp.numero_contrato, lcp.nro_dic
        FROM postulantes p
        LEFT JOIN senadores s ON p.senador_id = s.id
        LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
        LEFT JOIN lista_contratos_postulantes lcp ON p.id = lcp.postulante_id
        WHERE 1=1";
$params = [];

if ($fecha_desde) { $sql .= " AND DATE(p.fecha_ingreso) >= ?"; $params[] = $fecha_desde; }
if ($fecha_hasta) { $sql .= " AND DATE(p.fecha_ingreso) <= ?"; $params[] = $fecha_hasta; }
if ($senador_id) { $sql .= " AND p.senador_id = ?"; $params[] = $senador_id; }
if ($unidad_destino_id) { $sql .= " AND p.unidad_destino_id = ?"; $params[] = $unidad_destino_id; }
if ($estado) { $sql .= " AND p.estado = ?"; $params[] = $estado; }

$sql .= " ORDER BY p.fecha_ingreso DESC";
$postulantes = fetchAll($sql, $params);

// MODO EXCEL
if ($formato === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="Reporte_Contratos_' . date('Ymd') . '.xls"');
    echo '<table border="1">';
    echo '<tr><th>N° OFMA</th><th>Nombre</th><th>C.I.</th><th>Cargo</th><th>Senador</th><th>Unidad Destino</th><th>Estado</th><th>N° Contrato</th><th>N° DIC</th></tr>';
    foreach ($postulantes as $p) {
        echo '<tr>';
        echo '<td>' . sanitize($p['numero_ofma'] ?? '-') . '</td>';
        echo '<td>' . sanitize($p['nombre_completo']) . '</td>';
        echo '<td>' . sanitize($p['ci'] ?? '-') . '</td>';
        echo '<td>' . sanitize($p['cargo']) . '</td>';
        echo '<td>' . sanitize($p['senador_nombre'] ?? '-') . '</td>';
        echo '<td>' . sanitize($p['unidad_destino_nombre'] ?? '-') . '</td>';
        echo '<td>' . sanitize($p['estado']) . '</td>';
        echo '<td>' . sanitize($p['numero_contrato'] ?? '-') . '</td>';
        echo '<td>' . sanitize($p['nro_dic'] ?? '-') . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    exit;
}

// MODO PDF
require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
    body { font-family: Arial, sans-serif; font-size: 9px; }
    .header { text-align: center; border-bottom: 3px solid #1A2A6C; padding-bottom: 10px; margin-bottom: 15px; }
    .header h1 { color: #1A2A6C; margin: 0; font-size: 18px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #1A2A6C; color: white; padding: 6px; text-align: left; font-size: 8px; }
    td { padding: 5px 6px; border-bottom: 1px solid #ddd; font-size: 8px; }
</style></head><body>
    <div class="header"><h1>REPORTE DE CONTRATOS</h1><p>Generado el ' . date('d/m/Y H:i') . ' - Total: ' . count($postulantes) . ' registros</p></div>
    <table><thead><tr><th>N° OFMA</th><th>Nombre</th><th>C.I.</th><th>Cargo</th><th>Senador</th><th>Unidad Destino</th><th>Estado</th><th>N° Contrato</th><th>N° DIC</th></tr></thead><tbody>';
foreach ($postulantes as $p) {
    $html .= '<tr><td>' . sanitize($p['numero_ofma'] ?? '-') . '</td><td>' . sanitize($p['nombre_completo']) . '</td><td>' . sanitize($p['ci'] ?? '-') . '</td><td>' . sanitize($p['cargo']) . '</td><td>' . sanitize($p['senador_nombre'] ?? '-') . '</td><td>' . sanitize($p['unidad_destino_nombre'] ?? '-') . '</td><td>' . sanitize($p['estado']) . '</td><td>' . sanitize($p['numero_contrato'] ?? '-') . '</td><td>' . sanitize($p['nro_dic'] ?? '-') . '</td></tr>';
}
$html .= '</tbody></table></body></html>';

$options = new Options(); $options->set('defaultFont', 'Arial');
$dompdf = new Dompdf($options); $dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape'); $dompdf->render();
$dompdf->stream('Reporte_Contratos_' . date('Ymd') . '.pdf', ['Attachment' => false]);
exit;
?>