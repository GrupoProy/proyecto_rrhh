<?php
// api/cites_guardar.php - Guardar CITE (AJAX)
session_start();
require_once '../config/database.php';
require_once '../includes/funciones.php';

// Verificar autenticación
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

// Verificar bloqueo de CITES
$user_id = $_SESSION['user_id'];
$bloqueado = fetchOne("SELECT bloqueo_cites FROM usuarios WHERE id = ?", [$user_id]);

if ($bloqueado && $bloqueado['bloqueo_cites'] == 1) {
    echo json_encode([
        'success' => false,
        'message' => 'Ud. tiene bloqueado el ingreso de CITES. Debe firmar el cuaderno físico.'
    ]);
    exit;
}

$tipo = $_POST['tipo'] ?? 'interna';
$fecha = $_POST['fecha'] ?? '';
$destinatario = sanitize($_POST['destinatario'] ?? '');
$cargo = sanitize($_POST['cargo'] ?? '');
$referencia = sanitize($_POST['referencia'] ?? '');

// Validar campos obligatorios
if (empty($fecha) || empty($destinatario) || empty($cargo) || empty($referencia)) {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
    exit;
}

$db = db();

try {
    if ($tipo === 'interna') {
        $institucion = sanitize($_POST['institucion'] ?? 'Cámara de Senadores');
        $numero_cite = generarNumeroCITE('interna');
        
        query("
            INSERT INTO notas_internas (
                numero_cite, fecha, destinatario, cargo, institucion,
                referencia, elaborado_por, creado_por, estado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'PENDIENTE')
        ", [
            $numero_cite,
            $fecha,
            $destinatario,
            $cargo,
            $institucion,
            $referencia,
            $_SESSION['user_id'],
            $_SESSION['user_id']
        ]);
        
        echo json_encode([
            'success' => true,
            'numero_cite' => $numero_cite,
            'message' => 'Nota interna creada exitosamente'
        ]);
        
    } else {
        $institucion = sanitize($_POST['institucion_destinataria'] ?? '');
        if (empty($institucion)) {
            echo json_encode(['success' => false, 'message' => 'La institución es obligatoria']);
            exit;
        }
        
        $numero_cite = generarNumeroCITE('externa');
        
        query("
            INSERT INTO notas_externas (
                numero_cite, fecha, destinatario, cargo, institucion_destinataria,
                referencia, elaborado_por, creado_por, estado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'PENDIENTE')
        ", [
            $numero_cite,
            $fecha,
            $destinatario,
            $cargo,
            $institucion,
            $referencia,
            $_SESSION['user_id'],
            $_SESSION['user_id']
        ]);
        
        echo json_encode([
            'success' => true,
            'numero_cite' => $numero_cite,
            'message' => 'Nota externa creada exitosamente'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}