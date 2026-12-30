<?php
// modulos/contratos/reactivar.php - Reactivar trámite devuelto (V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$postulante_id = (int)($_POST['postulante_id'] ?? 0);

if (!$postulante_id) {
    setAlert('Datos inválidos', 'error');
    redirect('modulos/contratos/revision.php');
}

try {
    $nuevo_estado = ContratosHelper::reactivarTramite($postulante_id);
    setAlert("✅ Trámite reactivado. Nuevo estado: $nuevo_estado", 'success');
} catch (Exception $e) {
    setAlert('Error: ' . $e->getMessage(), 'error');
}

// Redirigir según quién reactivó
$cargo = $_SESSION['user_cargo'] ?? '';
$es_dotacion = (strpos(strtolower($cargo), 'dotacion') !== false);
redirect($es_dotacion ? 'modulos/contratos/revision.php' : 'modulos/contratos/registro_direccion.php');
?>