<?php
// modulos/contratos/recepcionar.php - Procesar recepción de listas (V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('modulos/contratos/index.php');
}

$lista_id = (int)($_POST['lista_id'] ?? 0);
$accion = $_POST['accion'] ?? '';

if (!$lista_id || !in_array($accion, ['confirmar', 'rechazar'])) {
    setAlert('Datos inválidos', 'error');
    redirect('modulos/contratos/index.php');
}

try {
    if ($accion === 'confirmar') {
        ContratosHelper::confirmarRecepcion($lista_id);
        setAlert('Recepción confirmada exitosamente', 'success');
    } elseif ($accion === 'rechazar') {
        $motivo = sanitize($_POST['motivo'] ?? '');
        if (empty($motivo)) throw new Exception('El motivo es obligatorio');
        ContratosHelper::rechazarLista($lista_id, $motivo);
        setAlert('Lista rechazada y devuelta', 'warning');
    }
} catch (Exception $e) {
    setAlert('Error: ' . $e->getMessage(), 'error');
}

redirect('modulos/contratos/index.php');
?>