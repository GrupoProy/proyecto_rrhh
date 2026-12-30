<?php
// modulos/reportes/pdf_contratos_listas.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) die('Acceso denegado');

$db = db();

// Hacemos un JOIN con la tabla de listas para obtener la fecha y el número de lista
$postulantes = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre, ud.nombre AS unidad_destino_nombre, lcp.numero_contrato, lcp.nro_dic,
           l.numero_lista, l.fecha_derivacion, l.tipo AS tipo_lista
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
    LEFT JOIN lista_contratos_postulantes lcp ON p.id = lcp.postulante_id
    LEFT JOIN listas_contratos l ON lcp.lista_id = l.id
    ORDER BY l.fecha_derivacion ASC, l.numero_lista ASC, p.nombre_completo ASC
");

require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
    body { font-family: Arial, sans-serif; font-size: 9px; }
    .header { text-align: center; border-bottom: 3px solid #8B0000; padding-bottom: 10px; margin-bottom: 15px; }
    .header h1 { color: #8B0000; margin: 0; font-size: 18px; }
    h3 { background: #fdf5e6; padding: 8px; color: #8B6914; border-left: 4px solid #c9a84c; margin-top: 20px; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #c9a84c; color: #333; padding: 6px; text-align: left; font-size: 8px; }
    td { padding: 5px 6px; border-bottom: 1px solid #ddd; font-size: 8px; }
</style></head><body>
    <div class="header"><h1>REPORTE DE CONTRATOS POR LISTAS Y FECHAS</h1><p>Generado el ' . date('d/m/Y H:i') . '</p></div>';

$lista_actual = '';
foreach ($postulantes as $p) {
    $id_lista = $p['numero_lista'] ?? 'SIN LISTA';
    $fecha_derivacion = $p['fecha_derivacion'] ? date('d/m/Y', strtotime($p['fecha_derivacion'])) : 'Sin fecha';
    
    $llave_lista = $fecha_derivacion . '|' . $id_lista;

    // Si cambia la lista o la fecha, imprimimos el encabezado de agrupación
    if ($llave_lista !== $lista_actual) {
        if ($lista_actual !== '') {
            $html .= '</tbody></table>';
        }
        
        $tipo = $p['tipo_lista'] ? str_replace('_', ' → ', $p['tipo_lista']) : '';
        
        $html .= '<h3><i class="fas fa-file-alt"></i> Lista: ' . sanitize($id_lista) . ' &nbsp;|&nbsp; Fecha: ' . $fecha_derivacion;
        if ($tipo) $html .= ' &nbsp;|&nbsp; Flujo: ' . $tipo;
        $html .= '</h3>';
        
        $html .= '<table><thead><tr><th>N° OFMA</th><th>Nombre Completo</th><th>C.I.</th><th>Cargo</th><th>Senador</th><th>Unidad Destino</th><th>N° Contrato</th></tr></thead><tbody>';
        $lista_actual = $llave_lista;
    }

    $html .= '<tr><td>' . sanitize($p['numero_ofma'] ?? '-') . '</td><td>' . sanitize($p['nombre_completo']) . '</td><td>' . sanitize($p['ci'] ?? '-') . '</td><td>' . sanitize($p['cargo']) . '</td><td>' . sanitize($p['senador_nombre'] ?? '-') . '</td><td>' . sanitize($p['unidad_destino_nombre'] ?? '-') . '</td><td>' . sanitize($p['numero_contrato'] ?? '-') . '</td></tr>';
}
$html .= '</tbody></table></body></html>';

$options = new Options(); $options->set('defaultFont', 'Arial');
$dompdf = new Dompdf($options); $dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape'); $dompdf->render();
$dompdf->stream('Reporte_Contratos_Por_Listas_' . date('Ymd') . '.pdf', ['Attachment' => false]);
exit;
?>