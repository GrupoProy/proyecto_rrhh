
<?php
// includes/funciones.php

require_once __DIR__ . '/../helpers/SessionHelper.php';
require_once __DIR__ . '/../helpers/DashboardHelper.php';
require_once __DIR__ . '/../helpers/ContratosHelper.php';

// ==============================================
// AUTENTICACIÓN
// ==============================================
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
    SessionHelper::verificarInactividad();
}

function requireRole($roles = []) {
    requireLogin();
    if (!in_array($_SESSION['user_role'] ?? '', (array)$roles)) {
        die('Acceso denegado');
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
    return ($_SESSION['user_role'] ?? '') === 'DIRECTOR';
}

function isSecretaria() {
    return ($_SESSION['user_es_secretaria'] ?? false) == 1;
}

function isJefeUnidad() {
    return ($_SESSION['user_es_jefe'] ?? false) == 1;
}

function esUsuarioExterno() {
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

function now() {
    return date('Y-m-d H:i:s');
}

function today() {
    return date('Y-m-d');
}

// ==============================================
// ALERTAS FLOTANTES
// ==============================================
function setAlert($message, $type = 'success') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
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
// GENERACIÓN DE NÚMEROS (CITES, MEMOS, LISTAS)
// ==============================================
function generarNumeroCITE($tipo) {
    $db = db();
    $key = $tipo == 'interna' ? 'ultimo_cite_interno' : 'ultimo_cite_externo';
    
    $db->beginTransaction();
    $sql = "SELECT valor FROM configuracion_sistema WHERE clave = ? FOR UPDATE";
    $stmt = $db->prepare($sql);
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    $numero = ($result ? (int)$result['valor'] : 0) + 1;
    
    $sql = "UPDATE configuracion_sistema SET valor = ? WHERE clave = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$numero, $key]);
    
    $db->commit();
    return $numero;
}

function generarNumeroMemo($tipo) {
    $db = db();
    $sql = "SELECT MAX(CAST(SUBSTRING_INDEX(numero_memorandum, '-', -1) AS UNSIGNED)) as ultimo 
            FROM memorandums 
            WHERE numero_memorandum LIKE ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$tipo . '-%']);
    $result = $stmt->fetch();
    $ultimo = $result['ultimo'] ?? 0;
    $nuevo = $ultimo + 1;
    return $tipo . '-' . str_pad($nuevo, 4, '0', STR_PAD_LEFT);
}

function generarNumeroLista($tipo) {
    $db = db();
    $prefix = date('Ymd') . '-' . strtoupper(substr($tipo, 0, 3));
    $sql = "SELECT COUNT(*) as total FROM listas_contratos WHERE numero_lista LIKE ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$prefix . '%']);
    $result = $stmt->fetch();
    $siguiente = ($result['total'] ?? 0) + 1;
    return $prefix . '-' . str_pad($siguiente, 3, '0', STR_PAD_LEFT);
}

function generarNroDIC() {
    $db = db();
    $year = date('Y');
    $month = date('m');
    
    $sql = "SELECT valor FROM configuracion_sistema WHERE clave = 'ultimo_nro_dic'";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch();
    $ultimo = ($result ? (int)$result['valor'] : 0) + 1;
    
    $sql = "UPDATE configuracion_sistema SET valor = ? WHERE clave = 'ultimo_nro_dic'";
    $stmt = $db->prepare($sql);
    $stmt->execute([$ultimo]);
    
    return "DIC-$year-$month-" . str_pad($ultimo, 4, '0', STR_PAD_LEFT);
}

// ==============================================
// UPLOAD DE ARCHIVOS
// ==============================================
function uploadFile($file, $folder, $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Error al subir el archivo'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed)) {
        return ['error' => 'Tipo de archivo no permitido'];
    }
    
    $filename = time() . '_' . uniqid() . '.' . $extension;
    $path = $_SERVER['DOCUMENT_ROOT'] . '/proyecto_rrhh/uploads/' . $folder . '/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $path)) {
        return ['error' => 'Error al mover el archivo'];
    }
    
    return ['success' => true, 'filename' => $filename];
}

// ==============================================
// CARGOS (LISTA ESTÁTICA PARA POSTULANTES)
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
// UNIDADES DE DESTINO (POSTULANTES)
// ==============================================
function getUnidadesDestino() {
    return fetchAll("SELECT * FROM unidades_destino ORDER BY nombre");
}

function getUnidadDestinoById($id) {
    return fetchOne("SELECT * FROM unidades_destino WHERE id = ?", [$id]);
}

// ==============================================
// UNIDADES DEL SISTEMA (USUARIOS)
// ==============================================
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
    if ($tipo) {
        $sql .= " AND tipo = ?";
        $params[] = $tipo;
    }
    $sql .= " ORDER BY departamento, nro_orden, tipo DESC";
    return fetchAll($sql, $params);
}

function getSenadorById($id) {
    return fetchOne("SELECT * FROM senadores WHERE id = ?", [$id]);
}

// ==============================================
// PASO ASIGNADO (Usuarios Externos)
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
function bloquearUsuarioExterno($modulo_actual = '') {
    if (!esUsuarioExterno()) return true;

    $codigo = $_SESSION['user_unidad_codigo'] ?? '';

    if ($codigo === 'OFICIALIA' && strpos($modulo_actual, 'contratos') === false) {
        setAlert('No tiene permisos para acceder a este módulo', 'error');
        redirect('modulos/contratos/ingreso.php');
    }

    if ($codigo === 'LEGAL' && strpos($modulo_actual, 'contratos') === false) {
        setAlert('No tiene permisos para acceder a este módulo', 'error');
        redirect('modulos/contratos/firma_contrato.php');
    }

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
    ", [
        $postulante_id,
        $tipo,
        $area_origen,
        $area_destino,
        $_SESSION['user_id'],
        $observaciones
    ]);
}

function getMovimientosPostulante($postulante_id) {
    return fetchAll("
        SELECT
            m.*,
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
// ESTADOS DE CONTRATOS (Badges)
// ==============================================
function getEstadoContratoBadge($estado) {
    $badges = [
        'REGISTRADO_OFICIALIA' => '<span class="badge bg-secondary">REGISTRADO</span>',
        'DERIVADO_A_DOTACION' => '<span class="badge bg-info">DERIVADO A DOTACIÓN</span>',
        'EN_DOTACION' => '<span class="badge bg-primary">EN DOTACIÓN</span>',
        'APROBADO_DOTACION' => '<span class="badge bg-success">APROBADO</span>',
        'RECHAZADO_DOTACION' => '<span class="badge bg-danger">RECHAZADO</span>',
        'DEVUELTO_UNIDAD_ORIGEN' => '<span class="badge bg-warning text-dark">DEVUELTO</span>',
        'DERIVADO_A_LEGAL' => '<span class="badge bg-info">DERIVADO A LEGAL</span>',
        'EN_LEGAL' => '<span class="badge bg-primary">EN LEGAL</span>',
        'APROBADO_LEGAL' => '<span class="badge bg-success">CONTRATO FIRMADO</span>',
        'RECHAZADO_LEGAL' => '<span class="badge bg-danger">RECHAZADO LEGAL</span>',
        'DERIVADO_A_OFICIALIA' => '<span class="badge bg-info">A OFICIALÍA</span>',
        'EN_OFICIALIA' => '<span class="badge bg-primary">EN OFICIALÍA</span>',
        'DERIVADO_A_RRHH' => '<span class="badge bg-info">A RRHH</span>',
        'EN_RRHH' => '<span class="badge bg-primary">EN RRHH</span>',
        'FINALIZADO' => '<span class="badge bg-dark">FINALIZADO</span>'
    ];
    return $badges[$estado] ?? $estado;
}

// ==============================================
// OBTENER DATOS DEL USUARIO EN SESIÓN
// ==============================================
function getUserData() {
    if (!isLoggedIn()) return null;
    return fetchOne("
        SELECT
            u.*,
            un.codigo AS unidad_codigo,
            un.nombre AS unidad_nombre,
            un.es_externa,
            un.paso_asignado
        FROM usuarios u
        LEFT JOIN unidades un ON u.unidad_id = un.id
        WHERE u.id = ?
    ", [$_SESSION['user_id']]);
}

function getUnidades() {
    return [
        'Presidencia',
        'Secretaría General',
        'Jefatura de Gabinete',
        'Unidad de Protocolo y Eventos',
        'Relaciones Internacionales',
        'Oficialía Mayor',
        'Unidad de Planificación',
        'Unidad de Auditoría Interna',
        'Unidad de Transparencia',
        'Unidad de Tecnologías de Información',
        'Unidad de Análisis Legislativo',
        'Unidad de Archivos',
        'Unidad de Hemiciclo',
        'Unidad de Seguimiento, Control Legislativo y Redacción',
        'Unidad de Participación y Deliberación Ciudadana',
        'Dirección de Comunicación y Prensa',
        'Unidad de Prensa',
        'Unidad de Editorial e Imagen Legislativa',
        'Dirección Gral. de Asuntos Legales',
        'Unidad de Análisis Legal',
        'Unidad de Gestión Legal',
        'Dirección Gral. de Asuntos Administrativos',
        'Adm. NE-ALP',
        'Gestión Documental',
        'Departamento Financiero',
        'Departamento Adtvo. de Bienes y Servicios',
        'Área de apoyo de pasajes',
        'Área de apoyo de Transportes',
        'Unidad de Presupuestos',
        'Unidad de Contrataciones',
        'Unidad de Contabilidad',
        'Unidad de Activos Fijos',
        'Unidad de Tesorería',
        'Unidad de Almacenes',
        'Unidad de Servicios Generales',
        'Dirección de Recursos Humanos',
        'Unidad Administ. de Personal y Registros',
        'Unidad de Desarrollo de Evaluación y Capacitación de Personal',
        'Unidad de Bienestar Social',
        'Comisión Constitución, derechos humanos, legislación y sistema electoral',
        'Comisión Política Social, Educación y Salud',
        'Comisión Economía Plural, Producción, Industria e Industrialización',
        'Comisión Naciones y Pueblos Indígena Originario Campesinos e Interculturalidad',
        'Comisión Organización Territorial del Estado y Autonomías',
        'Comisión Política Internacional',
        'Comisión Tierra y Territorio, Recursos Naturales y Medio Ambiente',
        'Comisión Justicia Plural, Ministerio Público y defensa legal del Estado',
        'Comisión Seguridad del Estado, Fuerzas Armadas y Policía Boliviana',
        'Comisión Planificación, Política Económica y Finanzas',
        'Comisión Ética y Transparencia',
        'Comité Constitución, Legislación e Interpretación Legislativa y Constitucional',
        'Comité Sistema Electoral, Derechos Humanos y Equidad Social',
        'Comité de Educación, Salud, Ciencia, Tecnología y Deporte',
        'Comité Vivienda, Régimen Laboral, Seguridad Industrial y Seguridad Social',
        'Comité Energía, Hidrocarburos, Minería y Metalurgia',
        'Comité Economía Plural, Desarrollo Productivo, Obras Públicas e Infraestructura',
        'Comité Naciones y Pueblos Indígena Originario Campesinos',
        'Comité Culturas, Interculturalidad y Patrimonio Cultural',
        'Comité Autonomías Municipales, Indígena Originario Campesinas y Regionales',
        'Comité Autonomías Departamentales',
        'Comité Asuntos Exteriores, Interparlamentarios y Organismos Internacionales',
        'Comité Relaciones Económicas Internacionales',
        'Comité Tierra y Territorio, Recursos Naturales (Recursos Hídricos y Forestales)',
        'Comité Medio Ambiente, Biodiversidad, Amazonía, Áreas Protegidas y Cambio Climático',
        'Comité Justicia Plural y Consejo de la Magistratura',
        'Comité Ministerio Público y Defensa legal del Estado',
        'Comité Fuerzas Armadas y Policía Boliviana',
        'Comité Seguridad del Estado y Lucha Contra el Narcotráfico',
        'Comité Planificación Presupuesto Inversión Pública y Contraloría General del Estado',
        'Comité Políticas Financiera, Monetaria, Tributaria y de Seguros',
        'BRIGADA PARLAMENTARIA DE La Paz',
        'BRIGADA PARLAMENTARIA DE Chuquisaca',
        'BRIGADA PARLAMENTARIA DE Santa Cruz',
        'BRIGADA PARLAMENTARIA DE Cochabamba',
        'BRIGADA PARLAMENTARIA DE Potosí',
        'BRIGADA PARLAMENTARIA DE Oruro',
        'BRIGADA PARLAMENTARIA DE Tarija',
        'BRIGADA PARLAMENTARIA DE Beni',
        'BRIGADA PARLAMENTARIA DE Pando',
        'BANCADA PDC',
        'BANCADA LIBRE',
        'BANCADA UNIDAD'
    ];
}
?>