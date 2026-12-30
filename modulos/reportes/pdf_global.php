<?php
// modulos/reportes/pdf_global.php - Reporte Global PDF (V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) {
    die('Acceso denegado');
}

$db = db();

// Estadísticas Contratos V3
$contratos_estado = fetchAll("SELECT estado, COUNT(*) as total FROM postulantes GROUP BY estado");
$total_contratos = 0;
$stats_contratos = [];
foreach ($contratos_estado as $c) {
    $stats_contratos[$c['estado']] = $c['total'];
    $total_contratos += $c['total'];
}

$total_int = fetchOne("SELECT COUNT(*) as total FROM notas_internas")['total'] ?? 0;
$total_ext = fetchOne("SELECT COUNT(*) as total FROM notas_externas")['total'] ?? 0;
$total_memos = fetchOne("SELECT COUNT(*) as total FROM memorandums")['total'] ?? 0;
$total_usuarios = fetchOne("SELECT COUNT(*) as total FROM usuarios WHERE activo = 1")['total'] ?? 0;

require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; border-bottom: 3px solid #8B0000; padding-bottom: 15px; margin-bottom: 20px; }
        .header h1 { color: #8B0000; margin: 0; font-size: 22px; }
        .header p { margin: 5px 0 0 0; color: #666; }
        .section-title { background: #f5f0eb; padding: 8px 12px; font-weight: bold; color: #1A2A6C; margin-top: 25px; border-left: 4px solid #8B0000; }
        .stats-grid { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 15px; }
        .stat-box { border: 1px solid #ddd; border-radius: 8px; padding: 15px; width: 30%; text-align: center; }
        .stat-box h2 { margin: 0; font-size: 24px; color: #1A2A6C; }
        .stat-box p { margin: 5px 0 0 0; font-size: 10px; color: #666; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #8B0000; color: white; padding: 8px; text-align: left; font-size: 10px; }
        td { padding: 8px; border-bottom: 1px solid #ddd; font-size: 10px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; color: #999; font-size: 9px; border-top: 1px solid #ddd; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>REPORTE GLOBAL DEL SISTEMA (V3)</h1>
        <p>Sistema de Seguimiento RRHH - Generado el ' . date('d/m/Y H:i') . '</p>
    </div>

    <div class="section-title">1. Resumen de Contratos (Flujo V3)</div>
    <div class="stats-grid">
        <div class="stat-box">
            <h2>' . $total_contratos . '</h2>
            <p>Total Contratos</p>
        </div>
        <div class="stat-box">
            <h2>' . ($stats_contratos['FINALIZADO'] ?? 0) . '</h2>
            <p>Finalizados</p>
        </div>
        <div class="stat-box">
            <h2>' . (($stats_contratos['EN_DOTACION'] ?? 0) + ($stats_contratos['EN_DGAA'] ?? 0)) . '</h2>
            <p>En Proceso</p>
        </div>
    </div>
    
    <table>
        <thead><tr><th>Etapa del Contrato (V3)</th><th>Cantidad</th></tr></thead>
        <tbody>';
        foreach ($stats_contratos as $estado => $cantidad) {
            $html .= '<tr><td>' . $estado . '</td><td>' . $cantidad . '</td></tr>';
        }
$html .= '
        </tbody>
    </table>

    <div class="section-title">2. Resumen de CITES y Memorandums</div>
    <div class="stats-grid">
        <div class="stat-box">
            <h2>' . $total_int . '</h2>
            <p>Notas Internas</p>
        </div>
        <div class="stat-box">
            <h2>' . $total_ext . '</h2>
            <p>Notas Externas</p>
        </div>
        <div class="stat-box">
            <h2>' . $total_memos . '</h2>
            <p>Memorandums</p>
        </div>
    </div>

    <div class="section-title">3. Resumen de Usuarios</div>
    <div class="stats-grid">
        <div class="stat-box" style="width:100%;">
            <h2>' . $total_usuarios . '</h2>
            <p>Usuarios Activos en el Sistema</p>
        </div>
    </div>

    <div class="footer">
        Documento generado automáticamente por el Sistema de Seguimiento RRHH V3.
    </div>
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'Arial');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('Reporte_Global_V3_' . date('Ymd') . '.pdf', ['Attachment' => false]);
exit;
?>