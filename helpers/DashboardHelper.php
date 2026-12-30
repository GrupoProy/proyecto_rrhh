<?php
// helpers/DashboardHelper.php

class DashboardHelper {

    // ====================================================
    // DETERMINAR EL TIPO DE DASHBOARD
    // ====================================================
    public static function getTipoDashboard() {
        if (!isLoggedIn()) return null;

        $codigo = $_SESSION['user_unidad_codigo'] ?? '';
        $role = $_SESSION['user_role'] ?? '';

        // ADMIN: Acceso total
        if ($role === 'ADMIN') {
            return 'completo';
        }

        // Tipo 1: Director y Administración
        if ($role === 'DIRECTOR' || $codigo === 'DIRECCION') {
            return 'completo';
        }

        // Tipo 5,6: Usuarios Externos (Oficialía y Legal) - Por si acaso aún los tienes
        if ($codigo === 'OFICIALIA' || $codigo === 'LEGAL') {
            return 'externo';
        }

        // Tipo 2,3,4: UAPyR, Bienestar Social, UDECP
        return 'unidad';
    }

    // ====================================================
    // DATOS PARA DASHBOARD COMPLETO
    // ====================================================
    public static function getDatosCompleto() {
        $user_id = $_SESSION['user_id'];

        return [
            'solicitudes_pendientes' => fetchOne("SELECT COUNT(*) as total FROM solicitudes WHERE asignado_id = ? AND estado NOT IN ('COMPLETADA', 'VENCIDA')", [$user_id])['total'] ?? 0,
            'total_solicitudes' => fetchOne("SELECT COUNT(*) as total FROM solicitudes WHERE asignado_id = ? OR creador_id = ?", [$user_id, $user_id])['total'] ?? 0,
            'total_internas' => fetchOne("SELECT COUNT(*) as total FROM notas_internas")['total'] ?? 0,
            'total_externas' => fetchOne("SELECT COUNT(*) as total FROM notas_externas")['total'] ?? 0,
            'total_memorandums' => fetchOne("SELECT COUNT(*) as total FROM memorandums")['total'] ?? 0,
            'ultimo_interno' => fetchOne("SELECT valor FROM configuracion_sistema WHERE clave = 'ultimo_cite_interno'")['valor'] ?? 0,
            'ultimo_externo' => fetchOne("SELECT valor FROM configuracion_sistema WHERE clave = 'ultimo_cite_externo'")['valor'] ?? 0,
            
            // ADAPTADO A LOS ESTADOS REALES DE LA V3
            'contratos' => [
                'direccion' => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'REGISTRADO_DIRECCION_RRHH'")['total'] ?? 0,
                'dotacion' => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado IN ('DERIVADO_A_DOTACION', 'EN_DOTACION')")['total'] ?? 0,
                'dgaa' => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado IN ('DERIVADO_A_DGAA', 'EN_DGAA')")['total'] ?? 0,
                'finalizados' => fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE estado = 'FINALIZADO'")['total'] ?? 0,
                'total' => fetchOne("SELECT COUNT(*) as total FROM postulantes")['total'] ?? 0,
            ],
            
            'usuarios_activos' => fetchOne("SELECT COUNT(*) as total FROM usuarios WHERE activo = 1")['total'] ?? 0,
            'sesiones_activas' => fetchOne("SELECT COUNT(*) as total FROM sesiones WHERE estado = 'ACTIVA'")['total'] ?? 0
        ];
    }

    // ====================================================
    // DATOS PARA DASHBOARD DE UNIDAD
    // ====================================================
    public static function getDatosUnidad() {
        $user_id = $_SESSION['user_id'];
        $unidad_id = $_SESSION['user_unidad_id'];

        return [
            'solicitudes_pendientes' => fetchOne("SELECT COUNT(*) as total FROM solicitudes WHERE asignado_id = ? AND estado NOT IN ('COMPLETADA', 'VENCIDA')", [$user_id])['total'] ?? 0,
            'mis_solicitudes' => fetchOne("SELECT COUNT(*) as total FROM solicitudes WHERE asignado_id = ? OR creador_id = ?", [$user_id, $user_id])['total'] ?? 0,
            'total_internas' => fetchOne("SELECT COUNT(*) as total FROM notas_internas")['total'] ?? 0,
            'total_externas' => fetchOne("SELECT COUNT(*) as total FROM notas_externas")['total'] ?? 0,
            'ultimo_interno' => fetchOne("SELECT valor FROM configuracion_sistema WHERE clave = 'ultimo_cite_interno'")['valor'] ?? 0,
            'ultimo_externo' => fetchOne("SELECT valor FROM configuracion_sistema WHERE clave = 'ultimo_cite_externo'")['valor'] ?? 0,
            'companeros_unidad' => fetchOne("SELECT COUNT(*) as total FROM usuarios WHERE unidad_id = ? AND activo = 1", [$unidad_id])['total'] ?? 0,
        ];
    }

    // ====================================================
    // DATOS PARA DASHBOARD EXTERNO (Oficialía / Legal)
    // ====================================================
    public static function getDatosExterno() {
        $codigo = $_SESSION['user_unidad_codigo'] ?? '';
        $user_id = $_SESSION['user_id'];
        $unidad_id = $_SESSION['user_unidad_id'];

        $datos = [
            'unidad' => $codigo,
            'pendientes_recibir' => 0,
            'pendientes_derivar' => 0,
            'contratos_hoy' => 0,
            'listas_pendientes' => []
        ];

        if ($codigo === 'OFICIALIA') {
            $datos['registrados_hoy'] = fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE DATE(fecha_ingreso) = CURDATE() AND creado_por = ?", [$user_id])['total'] ?? 0;
            $datos['total_registrados'] = fetchOne("SELECT COUNT(*) as total FROM postulantes WHERE creado_por = ?", [$user_id])['total'] ?? 0;
            $datos['pendientes_recibir'] = fetchOne("SELECT COUNT(*) as total FROM listas_contratos WHERE area_destino = ? AND estado = 'ENVIADA'", [$unidad_id])['total'] ?? 0;
            $datos['pendientes_derivar'] = fetchOne("SELECT COUNT(*) as total FROM listas_contratos WHERE area_origen = ? AND estado = 'RECIBIDA'", [$unidad_id])['total'] ?? 0;
        } elseif ($codigo === 'LEGAL') {
            $datos['contratos_firmados_hoy'] = fetchOne("SELECT COUNT(*) as total FROM lista_contratos_postulantes WHERE DATE(fecha_firma_contrato) = CURDATE()")['total'] ?? 0;
            $datos['total_firmados'] = fetchOne("SELECT COUNT(*) as total FROM lista_contratos_postulantes WHERE fecha_firma_contrato IS NOT NULL")['total'] ?? 0;
            $datos['pendientes_recibir'] = fetchOne("SELECT COUNT(*) as total FROM listas_contratos WHERE area_destino = ? AND estado = 'ENVIADA'", [$unidad_id])['total'] ?? 0;
        }

        $datos['listas_pendientes'] = fetchAll("
            SELECT l.*, 
                   u_origen.nombre AS area_origen_nombre,
                   u_origen.codigo AS area_origen_codigo,
                   usr.nombre_completo AS derivado_por_nombre
            FROM listas_contratos l
            LEFT JOIN unidades u_origen ON l.area_origen = u_origen.id
            LEFT JOIN usuarios usr ON l.derivado_por = usr.id
            WHERE l.area_destino = ? AND l.estado = 'ENVIADA'
            ORDER BY l.fecha_derivacion DESC
            LIMIT 5
        ", [$unidad_id]);

        return $datos;
    }
}
?>