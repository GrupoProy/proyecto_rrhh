<?php
// api/postulante_get.php - Obtener datos de un postulante para editar
session_start();
require_once '../config/database.php';
require_once '../includes/funciones.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no válido']);
    exit;
}

$db = db();
$postulante = fetchOne("SELECT * FROM postulantes WHERE id = ?", [$id]);

if ($postulante) {
    echo json_encode([
        'success' => true,
        'id' => $postulante['id'],
        'nombre_completo' => $postulante['nombre_completo'],
        'ci' => $postulante['ci'],
        'cargo' => $postulante['cargo'],
        'fecha_inicio' => $postulante['fecha_inicio'],
        'fecha_fin' => $postulante['fecha_fin'],
        'numero_ofma' => $postulante['numero_ofma'],
        'tipo_contrato' => $postulante['tipo_contrato'],
        'unidad' => $postulante['unidad'],
        'fecha_solicitud' => $postulante['fecha_solicitud'],
        'evaluacion' => $postulante['evaluacion']
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Postulante no encontrado']);
}