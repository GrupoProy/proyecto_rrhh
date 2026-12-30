<?php
// api/cites_acciones.php - Acciones sobre CITES (Firmar, Archivar, Anular)
session_start();
require_once '../config/database.php';
require_once '../includes/funciones.php';

// Verificar autenticación
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$accion = $_POST['accion'] ?? '';
$id = (int)($_POST['id'] ?? 0);
$tipo = $_POST['tipo'] ?? 'interna';
$motivo = $_POST['motivo'] ?? '';

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no válido']);
    exit;
}

$db = db();
$tabla = $tipo === 'interna' ? 'notas_internas' : 'notas_externas';

try {
    switch ($accion) {
        case 'firmar':
            // Solo Director puede firmar
            if (!isDirector()) {
                echo json_encode(['success' => false, 'message' => 'Solo el Director puede firmar']);
                exit;
            }
            query("UPDATE $tabla SET firmado = 1 WHERE id = ?", [$id]);
            break;
            
        case 'archivar':
            // Solo Director puede archivar
            if (!isDirector()) {
                echo json_encode(['success' => false, 'message' => 'Solo el Director puede archivar']);
                exit;
            }
            query("UPDATE $tabla SET archivado = 1 WHERE id = ?", [$id]);
            break;
            
        case 'anular':
            // Verificar que no esté ya anulado
            $nota = fetchOne("SELECT estado FROM $tabla WHERE id = ?", [$id]);
            if ($nota && $nota['estado'] === 'ANULADO') {
                echo json_encode(['success' => false, 'message' => 'Esta nota ya está anulada']);
                exit;
            }
            
            if (empty($motivo)) {
                echo json_encode(['success' => false, 'message' => 'Debe especificar un motivo de anulación']);
                exit;
            }
            
            query("UPDATE $tabla SET estado = 'ANULADO', motivo_anulacion = ? WHERE id = ?", [$motivo, $id]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            exit;
    }
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}