<?php
// helpers/CitesHelper.php

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

class CitesHelper {

    // ====================================================
    // FUNCIÓN PARA FORMATEAR FECHA EN ESPAÑOL
    // ====================================================
    private static function formatearFechaEspanol($fecha) {
        if (!$fecha) return '';
        $timestamp = strtotime($fecha);
        
        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 
            5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto', 
            9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
        ];
        
        $dia = date('d', $timestamp);
        $mes = $meses[(int)date('m', $timestamp)];
        $anio = date('Y', $timestamp);
        
        return "{$dia} de {$mes} de {$anio}";
    }

    // ====================================================
    // GENERAR WORD DE NOTA INTERNA
    // ====================================================
    public static function generarWordNotaInternaDesdeHTML($nota_id, $cuerpo_html, $datos) {
        $plantilla = __DIR__ . '/../assets/plantillas/nota_interna.docx';
        if (!file_exists($plantilla)) {
            throw new Exception('La plantilla nota_interna.docx no existe en assets/plantillas/');
        }

        $templateProcessor = new TemplateProcessor($plantilla);

        // 1. Reemplazar datos simples (Aquí le pasamos el texto completo si quieres que salga el prefijo)
        // Si en tu plantilla pusiste solo ${CITE}, aquí le agregamos el prefijo:
        $texto_cite_completo = 'CS.DIR.RR.HH.NI – N.°' . $datos['numero_cite'];
        $templateProcessor->setValue('CITE', $texto_cite_completo);
        
        $templateProcessor->setValue('FECHA', self::formatearFechaEspanol($datos['fecha']));
        $templateProcessor->setValue('DESTINATARIO', $datos['destinatario']);
        $templateProcessor->setValue('CARGO', $datos['cargo']);
        $templateProcessor->setValue('INSTITUCION_DESTINATARIA', $datos['institucion']);
        $templateProcessor->setValue('REFERENCIA', $datos['referencia']);
        $templateProcessor->setValue('ELABORADO_POR', $datos['elaborado_por_nombre'] . ' - ' . ($datos['elaborado_por_cargo'] ?? ''));

        // 2. Procesar el cuerpo HTML (Convertirlo a texto con saltos de línea)
        $texto_limpio = str_replace(['<p>', '</p>', '<br>', '<br/>', '<br />'], "\n", $cuerpo_html);
        $texto_limpio = strip_tags($texto_limpio); 
        $texto_limpio = html_entity_decode($texto_limpio, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto_limpio = trim($texto_limpio);

        // 3. Reemplazamos ${CUERPO}
        $templateProcessor->setValue('CUERPO', htmlspecialchars($texto_limpio));

        // 4. Guardar y retornar
        $filename = 'nota_interna_' . $datos['numero_cite'] . '.docx';
        $path = __DIR__ . '/../uploads/cites/' . $filename;

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $templateProcessor->saveAs($path);

        return [
            'success' => true,
            'filename' => $filename,
            'path' => $path
        ];
    }

    // ====================================================
    // GENERAR WORD DE NOTA EXTERNA
    // ====================================================
    public static function generarWordNotaExternaDesdeHTML($nota_id, $cuerpo_html, $datos) {
        $plantilla = __DIR__ . '/../assets/plantillas/nota_externa.docx';
        if (!file_exists($plantilla)) {
            throw new Exception('La plantilla nota_externa.docx no existe en assets/plantillas/');
        }

        $templateProcessor = new TemplateProcessor($plantilla);

        // Lo mismo para la externa: agregamos el prefijo en el código
        $texto_cite_completo = 'CS.DIR.RR.HH.NE – N.° ' . $datos['numero_cite'];
        $templateProcessor->setValue('CITE', $texto_cite_completo);

        $templateProcessor->setValue('FECHA', self::formatearFechaEspanol($datos['fecha']));
        $templateProcessor->setValue('DESTINATARIO', $datos['destinatario']);
        $templateProcessor->setValue('CARGO', $datos['cargo']);
        $templateProcessor->setValue('INSTITUCION_DESTINATARIA', $datos['institucion_destinataria']);
        $templateProcessor->setValue('REFERENCIA', $datos['referencia']);
        $templateProcessor->setValue('ELABORADO_POR', $datos['elaborado_por_nombre'] . ' - ' . ($datos['elaborado_por_cargo'] ?? ''));

        $texto_limpio = str_replace(['<p>', '</p>', '<br>', '<br/>', '<br />'], "\n", $cuerpo_html);
        $texto_limpio = strip_tags($texto_limpio);
        $texto_limpio = html_entity_decode($texto_limpio, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto_limpio = trim($texto_limpio);

        $templateProcessor->setValue('CUERPO', htmlspecialchars($texto_limpio));

        $filename = 'nota_externa_' . $datos['numero_cite'] . '_' . time() . '.docx';
        $path = __DIR__ . '/../uploads/cites/' . $filename;

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $templateProcessor->saveAs($path);

        return [
            'success' => true,
            'filename' => $filename,
            'path' => $path
        ];
    }

    // ====================================================
    // ESTADÍSTICAS Y PERMISOS
    // ====================================================
    public static function getEstadisticas() {
        return [
            'internas_total' => fetchOne("SELECT COUNT(*) as total FROM notas_internas")['total'] ?? 0,
            'internas_pendientes' => fetchOne("SELECT COUNT(*) as total FROM notas_internas WHERE estado = 'PENDIENTE'")['total'] ?? 0,
            'internas_completadas' => fetchOne("SELECT COUNT(*) as total FROM notas_internas WHERE estado = 'COMPLETADO'")['total'] ?? 0,
            'internas_anuladas' => fetchOne("SELECT COUNT(*) as total FROM notas_internas WHERE estado = 'ANULADO'")['total'] ?? 0,
            'externas_total' => fetchOne("SELECT COUNT(*) as total FROM notas_externas")['total'] ?? 0,
            'externas_pendientes' => fetchOne("SELECT COUNT(*) as total FROM notas_externas WHERE estado = 'PENDIENTE'")['total'] ?? 0,
            'externas_completadas' => fetchOne("SELECT COUNT(*) as total FROM notas_externas WHERE estado = 'COMPLETADO'")['total'] ?? 0,
            'externas_anuladas' => fetchOne("SELECT COUNT(*) as total FROM notas_externas WHERE estado = 'ANULADO'")['total'] ?? 0,
        ];
    }

    public static function puedeCrearCites() {
        if (isAdmin() || isDirector()) return true;
        $bloqueo = fetchOne("SELECT bloqueo_cites FROM usuarios WHERE id = ?", [$_SESSION['user_id']]);
        return ($bloqueo['bloqueo_cites'] ?? 0) == 0;
    }
}
?>