<?php
// modulos/contratos/pdf_reporte_estado.php - Reporte PDF universal (V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) die('Acceso no autorizado');

$estado_filtro = $_GET['estado'] ?? '';
$busqueda = $_GET['busqueda'] ?? '';
$fecha_desde = $_GET['fecha_desde'] ?? '';
$fecha_hasta = $_GET['fecha_hasta'] ?? '';
$tipo_fecha = $_GET['tipo_fecha'] ?? 'fecha_inicio'; // ✅ NUEVO FILTRO

$nombre_estado = 'Todos los Estados';

$sql = "SELECT p.*, 
               s.nombre_completo AS senador_nombre,
               ud.nombre AS unidad_destino_nombre,
               (SELECT lcp.nro_dic FROM lista_contratos_postulantes lcp WHERE lcp.postulante_id = p.id AND lcp.nro_dic IS NOT NULL LIMIT 1) AS nro_dic,
               (SELECT MAX(m.fecha) FROM movimientos_contratos m WHERE m.postulante_id = p.id) AS ultimo_movimiento
        FROM postulantes p
        LEFT JOIN senadores s ON p.senador_id = s.id
        LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
        WHERE 1=1";
$params = [];

// Aplicar filtros
if ($estado_filtro) {
    $sql .= " AND p.estado = ?";
    $params[] = $estado_filtro;
    
    $estados_nombres = [
        'REGISTRADO_DIRECCION_RRHH' => 'Registrado Dir. RRHH',
        'DERIVADO_A_DOTACION' => 'Derivado a Dotación',
        'EN_DOTACION' => 'En Dotación',
        'APROBADO_DOTACION' => 'Aprobado Dotación',
        'DEVUELTO_UNIDAD_ORIGEN' => 'Devuelto a Unidad Origen',
        'DERIVADO_A_DGAA' => 'Derivado a DGAA',
        'EN_DGAA' => 'En DGAA',
        'FINALIZADO' => 'Finalizado'
    ];
    $nombre_estado = $estados_nombres[$estado_filtro] ?? $estado_filtro;
}

if ($busqueda) {
    $sql .= " AND (p.nombre_completo LIKE ? OR p.ci LIKE ? OR p.numero_ofma LIKE ?)";
    $params[] = "%$busqueda%"; $params[] = "%$busqueda%"; $params[] = "%$busqueda%";
}

// ✅ FILTRO DINÁMICO DE FECHAS EN EL PDF
if ($fecha_desde) {
    $sql .= " AND DATE(p.{$tipo_fecha}) >= DATE(?)";
    $params[] = $fecha_desde;
}

if ($fecha_hasta) {
    $sql .= " AND DATE(p.{$tipo_fecha}) <= DATE(?)";
    $params[] = $fecha_hasta;
}

$sql .= " ORDER BY p.nombre_completo ASC";
$postulantes = fetchAll($sql, $params);

require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
    @page { margin: 7mm; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #333; }
    .header { text-align: center; border-bottom: 2px solid #8B0000; padding-bottom: 15px; margin-bottom: 20px; }
    .header h1 { color: #8B0000; font-size: 20px; margin: 0 0 10px 0; }
    .header p { margin: 3px 0; color: #444; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #8B0000; color: white; padding: 8px 6px; text-align: left; font-size: 8px; border: 1px solid #6B0000; }
    td { padding: 6px; border: 1px solid #ddd; font-size: 8.5px; }
    tr:nth-child(even) { background-color: #fafafa; }
    .footer { position: fixed; bottom: 0; width: 100%; text-align: center; color: #999; font-size: 8px; border-top: 1px solid #ddd; padding-top: 10px; }
</style></head><body>';

$filtros_aplicados = [];
if ($estado_filtro) $filtros_aplicados[] = "Estado: <strong>$nombre_estado</strong>";
if ($busqueda) $filtros_aplicados[] = "Búsqueda: <strong>$busqueda</strong>";
if ($fecha_desde) $filtros_aplicados[] = "Desde (" . str_replace('_', ' ', $tipo_fecha) . "): <strong>" . formatDate($fecha_desde) . "</strong>";
if ($fecha_hasta) $filtros_aplicados[] = "Hasta (" . str_replace('_', ' ', $tipo_fecha) . "): <strong>" . formatDate($fecha_hasta) . "</strong>";

$texto_filtros = empty($filtros_aplicados) ? "Todos los registros" : implode(" &nbsp;|&nbsp; ", $filtros_aplicados);

$html .= '
<div class="header">
    <h1>REPORTE DE CONTRATOS</h1>
    <p><strong>Filtros aplicados:</strong> ' . $texto_filtros . '</p>
    <p><strong>Fecha de generación:</strong> ' . date('d/m/Y H:i') . '</p>
    <p><strong>Total de registros:</strong> ' . count($postulantes) . '</p>
</div>

<table>
    <thead>
        <tr>
            <th style="width: 4%;">Nro</th>
            <th style="width: 4%;">Evaluador</th>
            <th style="width: 8%;">N° OFMA</th>
            <th style="width: 22%;">Nombre Completo</th>
            <th style="width: 12%;">Cargo</th>
            <th style="width: 12%;">Unidad Destino</th>
            <th style="width: 8%;">Tipo Contr.</th>
            <th style="width: 6%;">F. Inicio</th>
            <th style="width: 8%;">F. Fin</th>
            <th style="width: 8%;">Último Mov.</th>
            <th style="width: 5%;">N° DIC</th>
            <th style="width: 5%;">Estado</th>
        </tr>
    </thead>
    <tbody>';

if (empty($postulantes)) {
    $html .= '<tr><td colspan="11" style="text-align:center;padding:20px;">No hay contratos que coincidan con los filtros</td></tr>';
} else {
    $i = 1;
    foreach ($postulantes as $p) {
        // Mostramos el estado cambiando guiones bajos por espacios
        $estado_mostrar = str_replace('_', ' ', $p['estado']);

        $html .= '
        <tr>
            <td>' . $i++ . '</td>
            <td>' . sanitize($p['evaluador'] ?? '-') . '</td>
            <td>' . sanitize($p['numero_ofma'] ?? '-') . '</td>
            <td>' . sanitize($p['nombre_completo']) . '</td>
            <td>' . sanitize($p['cargo']) . '</td>
            <td>' . sanitize($p['unidad_destino_nombre'] ?? '-') . '</td>
            <td style="text-align:center;">' . sanitize($p['tipo_contrato'] ?? '-') . '</td>
            <td>' . formatDate($p['fecha_inicio']) . '</td>
            <td>' . formatDate($p['fecha_fin']) . '</td>
            <td>' . ($p['ultimo_movimiento'] ? formatDateTime($p['ultimo_movimiento']) : '-') . '</td>
            <td><strong>' . sanitize($p['nro_dic'] ?? '-') . '</strong></td>
            <td style="color:#8B0000;font-weight:bold;">' . $estado_mostrar . '</td>
        </tr>';
    }
}

$html .= '
    </tbody>
</table>

<div class="footer">
    Sistema de Seguimiento RRHH - Documento oficial
</div>
</body></html>';

$options = new Options();
$options->set('defaultFont', 'Helvetica');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('Reporte_Contratos_' . date('Ymd_His') . '.pdf', ['Attachment' => false]);
exit;
?>