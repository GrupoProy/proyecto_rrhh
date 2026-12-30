<?php
// includes/funciones.php

require_once __DIR__ . '/../helpers/SessionHelper.php';
require_once __DIR__ . '/../helpers/DashboardHelper.php';

// ==============================================
// HELPER DE CONTRATOS
// ==============================================
if (file_exists(__DIR__ . '/../helpers/ContratosHelper.php')) {
    require_once __DIR__ . '/../helpers/ContratosHelper.php';
}

// ==============================================
// HELPER DE CITES
// ==============================================
if (file_exists(__DIR__ . '/../helpers/CitesHelper.php')) {
    require_once __DIR__ . '/../helpers/CitesHelper.php';
}

// ==============================================
// AUTENTICACIÓN
// ==============================================
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return ($_SESSION['user_role'] ?? '') === 'ADMIN';
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
    //SessionHelper::verificarInactividad();
}

function requireRole($roles = []) {
    requireLogin();
    if (!in_array($_SESSION['user_role'] ?? '', (array)$roles)) {
        setAlert('No tiene permisos para acceder a este módulo', 'error');
        redirect('');
    }
}

function redirect($url) {
    header('Location: ' . SITE_URL . $url);
    exit;
}

// ==============================================
// ROLES BÁSICOS
// ==============================================
function isDirector() {
    return ($_SESSION['user_role'] ?? '') === 'DIRECTOR' || isAdmin();
}

function isSecretaria() {
    return ($_SESSION['user_es_secretaria'] ?? false) == 1;
}

function isJefeUnidad() {
    return ($_SESSION['user_es_jefe'] ?? false) == 1;
}

function esUsuarioExterno() {
    if (isAdmin()) return false;
    return ($_SESSION['user_es_externa'] ?? false) == 1;
}

// ==============================================
// SANITIZACIÓN
// ==============================================
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function sanitizeArray($array) {
    return array_map('sanitize', $array);
}

// ==============================================
// VALIDACIÓN DE PETICIONES SEGURAS
// ==============================================
function verificarAccesoModulo($roles_permitidos = [], $unidades_permitidas = []) {
    requireLogin();
    if (isAdmin()) return true;

    $user_role = $_SESSION['user_role'] ?? '';
    $user_unidad = $_SESSION['user_unidad_codigo'] ?? '';

    if (!empty($roles_permitidos) && !in_array($user_role, $roles_permitidos)) {
        setAlert('No tiene permisos para acceder a este módulo', 'error');
        redirect('');
    }
    if (!empty($unidades_permitidas) && !in_array($user_unidad, $unidades_permitidas)) {
        setAlert('Su unidad no tiene acceso a este módulo', 'error');
        redirect('');
    }
    return true;
}

// ==============================================
// FECHAS
// ==============================================
function formatDate($date, $format = 'd/m/Y') {
    if (!$date || $date === '0000-00-00') return '';
    return date($format, strtotime($date));
}

function formatDateTime($date, $format = 'd/m/Y H:i') {
    if (!$date) return '';
    return date($format, strtotime($date));
}

function now() { return date('Y-m-d H:i:s'); }
function today() { return date('Y-m-d'); }

// ==============================================
// ALERTAS FLOTANTES
// ==============================================
function setAlert($message, $type = 'success') {
    $_SESSION['alert'] = ['message' => $message, 'type' => $type];
}

function getAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        return $alert;
    }
    return null;
}

// ==============================================
// GENERACIÓN DE NÚMEROS
// ==============================================
function generarNumeroCITE($tipo) {
    $db = db();
    $key = $tipo == 'interna' ? 'ultimo_cite_interno' : 'ultimo_cite_externo';
    
    // Hacemos la consulta directa, SIN beginTransaction ni commit
    $stmt = $db->prepare("SELECT valor FROM configuracion_sistema WHERE clave = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    
    $numero = ($result ? (int)$result['valor'] : 0) + 1;
    
    $stmt = $db->prepare("UPDATE configuracion_sistema SET valor = ? WHERE clave = ?");
    $stmt->execute([$numero, $key]);
    
    return $numero;
}

function generarNumeroMemo($tipo) {
    $db = db();
    $stmt = $db->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(numero_memorandum, '-', -1) AS UNSIGNED)) as ultimo FROM memorandums WHERE numero_memorandum LIKE ?");
    $stmt->execute([$tipo . '-%']);
    $result = $stmt->fetch();
    $ultimo = $result['ultimo'] ?? 0;
    return $tipo . '-' . str_pad($ultimo + 1, 4, '0', STR_PAD_LEFT);
}

function generarNumeroLista($tipo) {
    $db = db();
    $prefixes = [
        'DIRECCION_DOTACION'    => 'DIR',
        'DOTACION_DGAA'         => 'DGA',
        'DGAA_KARDEX_PLANILLAS' => 'KAR',
    ];
    $prefix = date('Ymd') . '-' . ($prefixes[$tipo] ?? 'GEN');
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM listas_contratos WHERE numero_lista LIKE ?");
    $stmt->execute([$prefix . '%']);
    $result = $stmt->fetch();
    $siguiente = ($result['total'] ?? 0) + 1;
    return $prefix . '-' . str_pad($siguiente, 3, '0', STR_PAD_LEFT);
}

function generarNroDIC() {
    $db = db();
    $year = date('Y');
    $month = date('m');
    $stmt = $db->prepare("SELECT valor FROM configuracion_sistema WHERE clave = 'ultimo_nro_dic'");
    $stmt->execute();
    $result = $stmt->fetch();
    $ultimo = ($result ? (int)$result['valor'] : 0) + 1;
    $stmt = $db->prepare("UPDATE configuracion_sistema SET valor = ? WHERE clave = 'ultimo_nro_dic'");
    $stmt->execute([$ultimo]);
    return "DIC-$year-$month-" . str_pad($ultimo, 4, '0', STR_PAD_LEFT);
}

// ==============================================
// UPLOAD DE ARCHIVOS
// ==============================================
function uploadFile($file, $folder, $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']) {
    if ($file['error'] !== UPLOAD_ERR_OK) return ['error' => 'Error al subir el archivo'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed)) return ['error' => 'Tipo de archivo no permitido'];
    $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $path = $_SERVER['DOCUMENT_ROOT'] . '/proyecto_rrhh_v2/uploads/' . $folder . '/' . $filename;
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $path)) return ['error' => 'Error al mover el archivo'];
    return ['success' => true, 'filename' => $filename];
}

// ==============================================
// CARGOS
// ==============================================
function getCargos() {
    return [
        'ASESOR GENERAL', 'JEFE DE GABINETE', 'ASESOR I', 'ASESOR II', 'ASESOR III',
        'ASESOR IV', 'ASESOR V', 'ASESOR VI', 'ASESOR VII', 'ASESOR VIII',
        'COORDINADOR I', 'COORDINADOR II', 'COORDINADOR III', 'COORDINADOR IV', 'COORDINADOR V',
        'TECNICO', 'ADMINISTRATIVO I', 'ADMINISTRATIVO II', 'ADMINISTRATIVO III', 'AUXILIAR DE SERVICIOS'
    ];
}

// ==============================================
// UNIDADES
// ==============================================
function getUnidadesDestino() {
    return fetchAll("SELECT * FROM unidades_destino ORDER BY nombre");
}
function getUnidadDestinoById($id) {
    return fetchOne("SELECT * FROM unidades_destino WHERE id = ?", [$id]);
}
function getUnidadesSistema() {
    return fetchAll("SELECT * FROM unidades WHERE activo = 1 ORDER BY nombre");
}
function getUnidadSistemaById($id) {
    return fetchOne("SELECT * FROM unidades WHERE id = ?", [$id]);
}
function getUnidadSistemaByCodigo($codigo) {
    return fetchOne("SELECT * FROM unidades WHERE codigo = ?", [$codigo]);
}

// ==============================================
// SENADORES
// ==============================================
function getSenadores($tipo = null) {
    $sql = "SELECT * FROM senadores WHERE activo = 1";
    $params = [];
    if ($tipo) { $sql .= " AND tipo = ?"; $params[] = $tipo; }
    $sql .= " ORDER BY departamento, nro_orden, tipo DESC";
    return fetchAll($sql, $params);
}
function getSenadorById($id) {
    return fetchOne("SELECT * FROM senadores WHERE id = ?", [$id]);
}

// ==============================================
// PASO ASIGNADO
// ==============================================
function getPasoAsignado() {
    if (!isLoggedIn()) return null;
    return fetchOne("
        SELECT un.es_externa, un.paso_asignado, un.codigo, un.nombre
        FROM usuarios u
        INNER JOIN unidades un ON u.unidad_id = un.id
        WHERE u.id = ?
    ", [$_SESSION['user_id']]);
}
function getUnidadUsuario() {
    if (!isLoggedIn()) return null;
    return fetchOne("
        SELECT un.*
        FROM usuarios u
        INNER JOIN unidades un ON u.unidad_id = un.id
        WHERE u.id = ?
    ", [$_SESSION['user_id']]);
}

// ==============================================
// BLOQUEO DE USUARIOS EXTERNOS
// ==============================================
//function bloquearUsuarioExterno($modulo_actual = '') {
//    if (isAdmin()) return true;
//    if (!esUsuarioExterno()) return true;
//    $codigo = $_SESSION['user_unidad_codigo'] ?? '';
//    if ($codigo === 'OFICIALIA' && strpos($modulo_actual, 'contratos') === false) {
//        setAlert('No tiene permisos para acceder a este módulo', 'error');
//        redirect('modulos/contratos/ingreso.php');
//    }
//    if ($codigo === 'LEGAL' && strpos($modulo_actual, 'contratos') === false) {
//        setAlert('No tiene permisos para acceder a este módulo', 'error');
//        redirect('modulos/contratos/firma_contrato.php');
//    }
//    return true;
//}
function bloquearUsuarioExterno($modulo_actual = '') {
    // V3: ya no existen usuarios externos de OFICIALIA ni LEGAL
    return true;
}

// ==============================================
// MOVIMIENTOS DE CONTRATOS
// ==============================================
function registrarMovimiento($postulante_id, $tipo, $area_origen = null, $area_destino = null, $observaciones = null) {
    return query("
        INSERT INTO movimientos_contratos
        (postulante_id, tipo, area_origen, area_destino, usuario_id, observaciones)
        VALUES (?, ?, ?, ?, ?, ?)
    ", [$postulante_id, $tipo, $area_origen, $area_destino, $_SESSION['user_id'], $observaciones]);
}
function getMovimientosPostulante($postulante_id) {
    return fetchAll("
        SELECT m.*, 
               u_origen.nombre AS area_origen_nombre, 
               u_destino.nombre AS area_destino_nombre, 
               usr.nombre_completo AS usuario_nombre
        FROM movimientos_contratos m
        LEFT JOIN unidades u_origen ON m.area_origen = u_origen.id
        LEFT JOIN unidades u_destino ON m.area_destino = u_destino.id
        LEFT JOIN usuarios usr ON m.usuario_id = usr.id
        WHERE m.postulante_id = ?
        ORDER BY m.fecha ASC
    ", [$postulante_id]);
}

// ==============================================
// ESTADOS (Badges)
// ==============================================
function getEstadoContratoBadge($estado) {
    $badges = [
        'REGISTRADO_DIRECCION_RRHH' => '<span class="badge bg-secondary">REGISTRADO DIR. RRHH</span>',
        'DERIVADO_A_DOTACION'       => '<span class="badge bg-info">DERIVADO A DOTACIÓN</span>',
        'EN_DOTACION'               => '<span class="badge bg-primary">EN DOTACIÓN</span>',
        'APROBADO_DOTACION'         => '<span class="badge bg-success">APROBADO</span>',
        'DEVUELTO_UNIDAD_ORIGEN'    => '<span class="badge bg-warning text-dark">DEVUELTO</span>',
        'DERIVADO_A_DGAA'           => '<span class="badge bg-info">DERIVADO A DGAA</span>',
        'EN_DGAA'                   => '<span class="badge bg-primary">EN DGAA</span>',
        'FINALIZADO'                => '<span class="badge bg-dark">FINALIZADO</span>',
    ];
    return $badges[$estado] ?? $estado;
}

// ==============================================
// DATOS DEL USUARIO EN SESIÓN
// ==============================================
function getUserData() {
    if (!isLoggedIn()) return null;
    return fetchOne("
        SELECT u.*, 
               un.codigo AS unidad_codigo, 
               un.nombre AS unidad_nombre, 
               un.es_externa, 
               un.paso_asignado
        FROM usuarios u
        LEFT JOIN unidades un ON u.unidad_id = un.id
        WHERE u.id = ?
    ", [$_SESSION['user_id']]);
}
?>