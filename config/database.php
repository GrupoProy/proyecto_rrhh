<?php
// config/database.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ============================================
// CONFIGURACIÓN DE BASE DE DATOS
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'seguimiento_rrhh_v2');
define('DB_USER', 'root');
define('DB_PASS', 's3N4D0R?2026?');
define('DB_CHARSET', 'utf8mb4');

// ============================================
// CONFIGURACIÓN DEL SISTEMA
// ============================================
define('SITE_URL', 'http://172.16.30.230/proyecto_rrhh_v2/');
//define('SITE_URL', 'http://192.168.100.249/proyecto_rrhh/'); pc ronny
//define('SITE_URL', 'http://localhost/proyecto_rrhh/'); pc sin puerto
define('SITE_NAME', 'Seguimiento RRHH');
define('APP_VERSION', '2.0.0');
// ============================================
// CONFIGURACIÓN DE SESIONES
// ============================================
define('TIEMPO_INACTIVIDAD', 15 * 60); // 15 minutos en segundos

// ============================================
// SEGURIDAD - TOKEN SECRETO (Para ocultar IDs)
// ============================================
// ⚠️ CAMBIA ESTO POR UNA CLAVE ÚNICA Y LARGA
define('SECRET_KEY', 'C4mb14_3st4_C1av3_S3cr3t4_2026_RRHH_S3nad0!@#');
define('ADMIN_EMAIL', 'admin@rrhh.com'); // Email del superadmin

// ============================================
// ZONA HORARIA
// ============================================
date_default_timezone_set('America/La_Paz');

// ============================================
// FUNCIÓN DE CONEXIÓN PDO
// ============================================
function db() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }
    return $pdo;
}

// ============================================
// HELPERS PDO (Sentencias Preparadas - ANTI SQL INJECTION)
// ============================================
function query($sql, $params = []) {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetchOne($sql, $params = []) {
    return query($sql, $params)->fetch();
}

function fetchAll($sql, $params = []) {
    return query($sql, $params)->fetchAll();
}

function lastInsertId() {
    return db()->lastInsertId();
}

// ============================================
// TOKEN DE SEGURIDAD (Ocultar IDs en URLs)
// ============================================
/**
 * Genera un token seguro a partir de un ID.
 */
function generarToken($id, $tabla = 'default') {
    $data = $id . '|' . $tabla . '|' . SECRET_KEY;
    return hash_hmac('sha256', $data, SECRET_KEY);
}

/**
 * Valida un token y devuelve el ID original si es correcto.
 */
function validarToken($id, $token, $tabla = 'default') {
    if (empty($id) || empty($token)) return false;
    $token_correcto = generarToken($id, $tabla);
    return hash_equals($token_correcto, $token);
}

/**
 * Genera una URL segura con token.
 */
function urlSegura($base_url, $id, $tabla = 'default', $extra = []) {
    $params = array_merge(['id' => $id, 'token' => generarToken($id, $tabla)], $extra);
    return SITE_URL . $base_url . '?' . http_build_query($params);
}
?>