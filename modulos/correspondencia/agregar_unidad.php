<?php
require_once '../../config/database.php';
require_once '../../includes/funciones.php';
session_start();

if (!isLoggedIn()) {
    die(json_encode(['success' => false, 'message' => 'No autorizado']));
}

$nombre = sanitize($_POST['nombre'] ?? '');
if (empty($nombre)) {
    die(json_encode(['success' => false, 'message' => 'El nombre no puede estar vacío']));
}

try {
    query("INSERT INTO unidades_correspondencia (nombre) VALUES (?)", [$nombre]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Esta unidad ya existe']);
}
?>