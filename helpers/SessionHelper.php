<?php
// helpers/SessionHelper.php

class SessionHelper {

    // ====================================================
    // INICIAR SESIÓN
    // ====================================================
    public static function iniciarSession($usuario_id) {
        // Generar token único
        $token = bin2hex(random_bytes(32));
        $_SESSION['token_session'] = $token;
        $_SESSION['ultima_actividad'] = time();

        // Registrar en BD
        query("
            INSERT INTO sesiones (usuario_id, token_sesion, ip_address, user_agent)
            VALUES (?, ?, ?, ?)
        ", [
            $usuario_id,
            $token,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }

    // ====================================================
    // ACTUALIZAR ACTIVIDAD
    // ====================================================
    public static function actualizarActividad() {
        if (!isset($_SESSION['token_session'])) return;

        $_SESSION['ultima_actividad'] = time();

        query("
            UPDATE sesiones
            SET fecha_ultima_actividad = NOW()
            WHERE token_sesion = ?
        ", [$_SESSION['token_session']]);
    }

    // ====================================================
    // VERIFICAR INACTIVIDAD
    // ====================================================
    public static function verificarInactividad() {
        // Si no hay sesión activa, no hacer nada
        if (!isset($_SESSION['user_id'])) return true;

        // Si nunca se registró actividad, permitir
        if (!isset($_SESSION['ultima_actividad'])) return true;

        $tiempo_transcurrido = time() - $_SESSION['ultima_actividad'];

        // Si excede el tiempo de inactividad
        if ($tiempo_transcurrido > TIEMPO_INACTIVIDAD) {
            self::cerrarSession('EXPIRADA', 'Sesión expirada por inactividad');
            return false;
        }

        // Actualizar última actividad
        self::actualizarActividad();
        return true;
    }

    // ====================================================
    // CERRAR SESIÓN
    // ====================================================
    public static function cerrarSession($estado = 'CERRADA', $motivo = null) {
        // Marcar sesión como cerrada en BD
        if (isset($_SESSION['token_session'])) {
            query("
                UPDATE sesiones
                SET fecha_cierre = NOW(), estado = ?, motivo_cierre = ?
                WHERE token_sesion = ?
            ", [$estado, $motivo, $_SESSION['token_session']]);
        }

        // Destruir sesión PHP
        session_unset();
        session_destroy();

        // Redirigir al login
        if (!headers_sent()) {
            header('Location: ' . SITE_URL . 'login.php?motivo=' . $estado);
        }
        exit;
    }

    // ====================================================
    // LIMPIAR SESIONES EXPIRADAS (Cron opcional)
    // ====================================================
    public static function limpiarSesionesExpiradas() {
        query("
            UPDATE sesiones
            SET estado = 'EXPIRADA',
                fecha_cierre = NOW(),
                motivo_cierre = 'Limpieza automática'
            WHERE estado = 'ACTIVA'
            AND fecha_ultima_actividad < DATE_SUB(NOW(), INTERVAL 2 HOUR)
        ");
    }
}
?>