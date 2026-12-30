<?php
// logout.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once 'config/database.php';
require_once 'helpers/SessionHelper.php';

// Si viene de la inactividad, le pasamos el motivo
$motivo = $_GET['motivo'] ?? 'CERRADA';
$mensaje = ($motivo === 'EXPIRADA') ? 'Sesión expirada por inactividad' : 'Cierre manual por el usuario';

// Cerrar sesión con el estado correspondiente
SessionHelper::cerrarSession($motivo, $mensaje);
?>