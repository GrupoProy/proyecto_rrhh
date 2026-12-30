<?php
// api/nota_get.php - Obtener datos de una nota para editar
session_start();
require_once '../config/database.php';
require_once '../includes/funciones.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

// Solo Director puede obtener datos para editar
if (!isDirector()) {
    echo json_encode(['success' => false, 'message' => 'Sin permisos']);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$tipo = $_GET['tipo'] ?? 'interna';

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no válido']);
    exit;
}

$db = db();
$tabla = $tipo === 'interna' ? 'notas_internas' : 'notas_externas';
$nota = fetchOne("SELECT * FROM $tabla WHERE id = ?", [$id]);

if ($nota) {
    echo json_encode(['success' => true] + $nota);
} else {
    echo json_encode(['success' => false, 'message' => 'Nota no encontrada']);
}