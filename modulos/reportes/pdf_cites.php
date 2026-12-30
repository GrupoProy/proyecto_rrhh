<?php
// modulos/reportes/pdf_cites.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) die('Acceso denegado');

$db = db();
$fecha_desde = $_GET['fecha_desde'] ?? '';
$fecha_hasta = $_GET['fecha_hasta'] ?? '';
$tipo = $_GET['tipo'] ?? 'general';
$formato = $_GET['formato'] ?? 'pdf';

$sql = "SELECT n.*, u.nombre_completo AS elaborado_por_nombre FROM notas_internas n LEFT JOIN usuarios u ON n.elaborado_por = u.id WHERE 1=1";
$params = [];
if ($fecha_desde) { $sql .= " AND n.fecha >= ?"; $params[] = $fecha_desde; }
if ($fecha_hasta) { $sql .= " AND n.fecha <= ?"; $params[] = $fecha_hasta; }
$sql .= " ORDER BY n.fecha DESC";
$internas = fetchAll($sql, $params);

// Para el ranking
$ranking = [];
if ($tipo === 'por_usuario') {
    $ranking = fetchAll("
        SELECT u.nombre_completo, COUNT(n.id) as total
        FROM notas_internas n
        INNER JOIN usuarios u ON n.elaborado_por = u.id
        WHERE 1=1 " . ($fecha_desde ? " AND n.fecha >= '$fecha_desde'" : "") . ($fecha_hasta ? " AND n.fecha <= '$fecha_hasta'" : "") . "
        GROUP BY u.id ORDER BY total DESC
    ");
}

// MODO EXCEL
if ($formato === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="Reporte_CITES_' . date('Ymd') . '.xls"');
    echo '<table border="1">';
    if ($tipo === 'por_usuario') {
        echo '<tr><th>Usuario</th><th>Total CITES</th></tr>';
        foreach ($ranking as $r) echo '<tr><td>' . $r['nombre_completo'] . '</td><td>' . $r['total'] . '</td></tr>';
    } else {
        echo '<tr><th>N° CITE</th><th>Fecha</th><th>Destinatario</th><th>Referencia</th><th>Elaborado por</th></tr>';
        foreach ($internas as $n) echo '<tr><td>' . $n['numero_cite'] . '</td><td>' . formatDate($n['fecha']) . '</td><td>' . $n['destinatario'] . '</td><td>' . $n['referencia'] . '</td><td>' . $n['elaborado_por_nombre'] . '</td></tr>';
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
    .header { text-align: center; border-bottom: 3px solid #C9A84C; padding-bottom: 10px; margin-bottom: 15px; }
    .header h1 { color: #C9A84C; margin: 0; font-size: 18px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #C9A84C; color: #333; padding: 6px; text-align: left; font-size: 8px; }
    td { padding: 5px 6px; border-bottom: 1px solid #ddd; font-size: 8px; }
</style></head><body>
    <div class="header"><h1>REPORTE DE CITES</h1><p>Generado el ' . date('d/m/Y H:i') . '</p></div>
    <table><thead>';
if ($tipo === 'por_usuario') {
    $html .= '<tr><th>Usuario</th><th>Total CITES</th></tr></thead><tbody>';
    foreach ($ranking as $r) $html .= '<tr><td>' . $r['nombre_completo'] . '</td><td>' . $r['total'] . '</td></tr>';
} else {
    $html .= '<tr><th>N° CITE</th><th>Fecha</th><th>Destinatario</th><th>Referencia</th><th>Elaborado por</th></tr></thead><tbody>';
    foreach ($internas as $n) $html .= '<tr><td>' . $n['numero_cite'] . '</td><td>' . formatDate($n['fecha']) . '</td><td>' . $n['destinatario'] . '</td><td>' . $n['referencia'] . '</td><td>' . $n['elaborado_por_nombre'] . '</td></tr>';
}
$html .= '</tbody></table></body></html>';

$options = new Options(); $options->set('defaultFont', 'Arial');
$dompdf = new Dompdf($options); $dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape'); $dompdf->render();
$dompdf->stream('Reporte_CITES_' . date('Ymd') . '.pdf', ['Attachment' => false]);
exit;
?>