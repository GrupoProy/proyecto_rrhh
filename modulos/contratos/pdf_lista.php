<?php
// modulos/contratos/pdf_lista.php - PDF de lista de derivación (Multi-diseño V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) die('Acceso no autorizado');

$lista_id = (int)($_GET['lista_id'] ?? 0);
if (!$lista_id) die('No se especificó una lista válida');

// Obtener datos de la lista
$lista = fetchOne("
    SELECT l.*, 
           u_origen.nombre AS origen_nombre,
           u_destino.nombre AS destino_nombre,
           u.nombre_completo AS derivado_por_nombre
    FROM listas_contratos l
    LEFT JOIN unidades u_origen ON l.area_origen = u_origen.id
    LEFT JOIN unidades u_destino ON l.area_destino = u_destino.id
    LEFT JOIN usuarios u ON l.derivado_por = u.id
    WHERE l.id = ?
", [$lista_id]);

if (!$lista) die('Lista no encontrada');

// Obtener postulantes (ORDENADOS ALFABÉTICAMENTE)
$postulantes = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre, ud.nombre AS unidad_destino_nombre
    FROM lista_contratos_postulantes lcp
    INNER JOIN postulantes p ON lcp.postulante_id = p.id
    LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
    WHERE lcp.lista_id = ?
    ORDER BY p.nombre_completo ASC
", [$lista_id]);

require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// ============================================
// FUNCIONES PARA CADA TIPO DE PDF
// ============================================

// DISEÑO 1: Oficialía/Dirección -> Dotación (Original / Copia)
function generarHojaDireccion($postulantes, $lista, $es_copia = false) {
    $etiqueta = $es_copia ? 'COPIA - DOTACION' : 'ORIGINAL - ENTREGADO';
    $cols_total = $es_copia ? 6 : 7;

    $html = '
    <div class="tipo-hoja">' . $etiqueta . '</div>
    <div class="header">
        <div class="header-left">
            <h1>LISTA DE DERIVACIÓN: </h1>
            <p><strong>Origen: Direccion de Recursos Humanos</strong>  &nbsp;|&nbsp; <strong>Destino:</strong> ' . $lista['destino_nombre'] . '</p>
            <p><strong>Derivado por:</strong> ' . $lista['derivado_por_nombre'] . ' &nbsp;|&nbsp; <strong>Fecha:</strong> ' . formatDateTime($lista['fecha_derivacion']) . '</p>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Nro</th>
                <th>Nombre</th>' . ($es_copia ? '' : '<th>Evaluador</th>') . '
                <th>Cargo</th>
                <th>Fecha Inicio</th>
                <th>Fecha Fin</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>';

    if (empty($postulantes)) {
        $html .= '<tr><td colspan="' . $cols_total . '" style="text-align:center;padding:20px;">No hay postulantes en esta lista</td></tr>';
    } else {
        $i = 1;
        foreach ($postulantes as $p) {
            $estado_color = '#6c757d';
            if ($p['estado'] === 'EN_DOTACION') $estado_color = '#1A2A6C';
            elseif ($p['estado'] === 'EN_DGAA') $estado_color = '#c9a84c';
            elseif ($p['estado'] === 'FINALIZADO') $estado_color = '#1B5E20';

            $celda_evaluador = $es_copia ? '' : '<td>' . sanitize($p['evaluador'] ?? '-') . '</td>';

            $html .= '
            <tr>
                <td>' . $i++ . '</td>
                <td>' . sanitize($p['nombre_completo']) . '</td>' . $celda_evaluador . '
                <td>' . sanitize($p['cargo']) . '</td>
                <td>' . formatDate($p['fecha_inicio']) . '</td>
                <td>' . formatDate($p['fecha_fin']) . '</td>
                <td><span style="color:' . $estado_color . '; font-weight:bold;">' . $p['estado'] . '</span></td>
            </tr>';
        }
    }

    $html .= '
        </tbody>
    </table>
    <br><br><br><br>
    <table class="firmas-table">
        <tr>
            <td style="text-align: center; width: 50%;">
                <br><br><br>
                <div class="linea-firma"></div>
                <strong>Recibido por (Destino)</strong><br>
                Nombre, Firma y Sello
            </td>
             <td>
            </td>  
        </tr>
    </table>
    <div class="footer">Sistema de Seguimiento RRHH - Documento generado el ' . date('d/m/Y H:i') . '</div>';

    return $html;
}

// DISEÑO 2: Dotación -> DGAA (Formato Horizontal con columnas de tu imagen)
function generarHojaDGAA($postulantes, $lista) {
    $html = '
    <div style="text-align: center; margin-bottom: 20px;">
        <h1 style="color: #8B0000; font-size: 22px; margin: 0 0 10px 0;">LISTA DE DERIVACIÓN A DGAA</h1>
        <p style="margin: 2px 0; font-size: 11px;"><strong>Elaborado por:</strong> ' . $lista['derivado_por_nombre'] . '</p>
        <p style="margin: 2px 0; font-size: 11px;"><strong>Fecha de Generación:</strong> ' . formatDateTime($lista['fecha_derivacion']) . '</p>
        <p style="margin: 2px 0; font-size: 11px;"><strong>Estado:</strong> ' . $lista['estado'] . '</p>
    </div>

    <div style="background: #f8f9fa; border: 1px solid #ddd; padding: 10px; font-weight: bold; font-size: 11px; margin-bottom: 10px;">
        Total de postulantes: ' . count($postulantes) . '
    </div>

    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background: #8B0000; color: white;">
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">Tipo Contrato</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">Nombre Completo</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">CI</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">Cargo</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">Unidad</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">F. Solicitud</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">F. Inicio</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">F. Fin</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">Evaluación</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 9px;">N° OFMA</th>
            </tr>
        </thead>
        <tbody>';

    foreach ($postulantes as $p) {
        $html .= '
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;"><span style="background: #e3f2fd; color: #1565c0; padding: 2px 6px; border-radius: 4px; font-weight: bold; font-size: 8px;">' . sanitize($p['tipo_contrato'] ?? 'N/A') . '</span></td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;">' . sanitize($p['nombre_completo']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;">' . sanitize($p['ci'] ?? '-') . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;">' . sanitize($p['cargo']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;">' . sanitize($p['unidad_destino_nombre'] ?? '-') . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;">' . formatDate($p['fecha_solicitud']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;">' . formatDate($p['fecha_inicio']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;">' . formatDate($p['fecha_fin']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;">' . formatDate($p['evaluacion']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 9px;"><strong>' . sanitize($p['numero_ofma'] ?? '-') . '</strong></td>
        </tr>';
    }

    $html .= '
        </tbody>
    </table>
    <div style="position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 8px; color: #999; border-top: 1px solid #ddd; padding-top: 10px;">
        Seguimiento RRHH - Documento generado automáticamente el ' . date('d/m/Y H:i') . '
    </div>';

    return $html;
}

// DISEÑO 3: DGAA -> Kardex/Planillas (Diseño V1 Mejorado)
function generarHojaKardex($postulantes, $lista) {
    // ✅ ORDENAR POR N° DIC (para que sea igual que la imagen 1)
    usort($postulantes, function($a, $b) use ($lista) {
        $dic_a = fetchOne("SELECT nro_dic FROM lista_contratos_postulantes WHERE lista_id = ? AND postulante_id = ?", [$lista['id'], $a['id']])['nro_dic'] ?? '';
        $dic_b = fetchOne("SELECT nro_dic FROM lista_contratos_postulantes WHERE lista_id = ? AND postulante_id = ?", [$lista['id'], $b['id']])['nro_dic'] ?? '';
        return strnatcmp($dic_a, $dic_b);
    });

    $html = '
    <div style="text-align: center; border-top: 1px solid #1A2A6C; border-bottom: 1px solid #1A2A6C; padding: 5px; margin-bottom: 10px;">
        <span style="font-weight: bold; color: #1A2A6C; letter-spacing: 2px; font-size: 10px;">ORIGINAL</span>
    </div>
    <div style="text-align: center; margin-bottom: 5px;">
        <h1 style="color: #8B0000; font-size: 20px; margin: 0 0 10px 0; font-weight: bold;">LISTA DE DERIVACIÓN FINAL - PLANILLAS Y KARDEX</h1>
    </div>

    <div style="margin-bottom: 10px; font-size: 11px;">
        <strong>Total: ' . count($postulantes) . ' postulantes</strong> &nbsp;&nbsp; <strong>Fecha:</strong> ' . date('d/m/Y') . '
    </div>

    <table style="width: 100%; border-collapse: collapse; border: 1px solid #ddd;">
        <thead>
            <tr style="background: #8B0000; color: white;">
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 10px;">N° DIC</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 10px;">N° OFMA</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 10px;">NOMBRE COMPLETO</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 10px;">CARGO</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 10px;">TIPO CONTRATO</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 10px;">FECHA INICIO</th>
                <th style="padding: 8px; border: 1px solid #6B0000; text-align: left; font-size: 10px;">FECHA FIN</th>
            </tr>
        </thead>
        <tbody>';

    foreach ($postulantes as $p) {
        $lcp = fetchOne("SELECT nro_dic FROM lista_contratos_postulantes WHERE lista_id = ? AND postulante_id = ?", [$lista['id'], $p['id']]);
        
        $html .= '
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 10px;"><strong>' . sanitize($lcp['nro_dic'] ?? '-') . '</strong></td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 10px;">' . sanitize($p['numero_ofma'] ?? '-') . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 10px;">' . sanitize($p['nombre_completo']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 10px;">' . sanitize($p['cargo']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 10px;">' . sanitize($p['tipo_contrato'] ?? '-') . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 10px;">' . formatDate($p['fecha_inicio']) . '</td>
            <td style="padding: 8px; border: 1px solid #ddd; font-size: 10px;">' . formatDate($p['fecha_fin']) . '</td>
        </tr>';
    }

    $html .= '
        </tbody>
    </table>
    
    <br><br><br><br><br><br><br>
    <table style="width: 100%; margin-top: 40px;">
        <tr>
            <td style="text-align: center; width: 50%;">
                <br><br>
                <div style="border-top: 1px solid #000; width: 70%; margin: 0 auto 5px auto;"></div>
                <strong>Sello (UAPyR) Kardex / Planillas</strong>
            </td>
        </tr>
    </table>
    <div style="position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 8px; color: #999; border-top: 1px solid #ddd; padding-top: 10px;">
        Seguimiento RRHH - Documento generado automáticamente el ' . date('d/m/Y H:i') . '
    </div>';

    return $html;
}

// ============================================
// ENSAMBLAJE DEL HTML SEGÚN TIPO DE LISTA
// ============================================
$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
    @page { margin: 5mm; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #333; }
    
    /* Estilos Diseño 1 */
    .tipo-hoja { text-align: center; font-size: 12px; font-weight: bold; border: 1px solid #333; padding: 5px; margin-bottom: 20px; background: #f0f0f0; letter-spacing: 2px; }
    .header { border-bottom: 3px solid #8B0000; padding-bottom: 15px; margin-bottom: 20px; }
    .header-left h1 { color: #8B0000; font-size: 18px; margin: 0 0 10px 0; }
    .header-left p { margin: 3px 0; color: #444; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #8B0000; color: white; padding: 8px 10px; text-align: left; font-size: 11px; }
    td { padding: 8px 10px; border-bottom: 1px solid #ddd; font-size: 10px; }
    .firmas-table { width: 100%; margin-top: 60px; page-break-inside: avoid; }
    .linea-firma { border-top: 1px solid #000; width: 80%; margin: 0 auto 5px auto; }
    .footer { position: absolute; bottom: 0; width: 100%; text-align: center; color: #999; font-size: 9px; border-top: 1px solid #ddd; padding-top: 10px; }
    .page-break { page-break-before: always; }
</style></head><body>';

if ($lista['tipo'] === 'DIRECCION_DOTACION') {
    // DISEÑO 1 (Original y Copia)
    $html .= generarHojaDireccion($postulantes, $lista, false);
    $html .= '<div class="page-break"></div>';
    $html .= generarHojaDireccion($postulantes, $lista, true);
    $paper = 'Letter';
    $orientation = 'landscape';

} elseif ($lista['tipo'] === 'DOTACION_DGAA') {
    // DISEÑO 2 (Formato de tu imagen)
    $html .= generarHojaDGAA($postulantes, $lista);
    $paper = 'A4';
    $orientation = 'landscape';

} else {
    // DISEÑO 3 (Kardex / Planillas Final)
    // ✅ ORDENAR POR N° DIC ANTES DE GENERAR EL PDF
    usort($postulantes, function($a, $b) use ($lista) {
        $dic_a = fetchOne("SELECT nro_dic FROM lista_contratos_postulantes WHERE lista_id = ? AND postulante_id = ?", [$lista['id'], $a['id']])['nro_dic'] ?? '';
        $dic_b = fetchOne("SELECT nro_dic FROM lista_contratos_postulantes WHERE lista_id = ? AND postulante_id = ?", [$lista['id'], $b['id']])['nro_dic'] ?? '';
        return strnatcmp($dic_a, $dic_b); // Orden natural (DIC-1, DIC-2, DIC-10)
    });

    $html .= generarHojaKardex($postulantes, $lista);
    $paper = 'A4';
    $orientation = 'landscape';
}

$html .= '</body></html>';

// Renderizar PDF
$options = new Options();
$options->set('defaultFont', 'Helvetica');
$options->set('isRemoteEnabled', true); 

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper($paper, $orientation);
$dompdf->render();

$nombre_archivo = 'Lista_' . $lista['numero_lista'] . '_' . $lista['tipo'] . '.pdf';
$dompdf->stream($nombre_archivo, ['Attachment' => false]);
exit;
?>