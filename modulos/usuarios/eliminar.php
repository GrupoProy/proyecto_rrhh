<?php
// modulos/usuarios/eliminar.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) {
    redirect('login.php');
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('modulos/usuarios/index.php');

// No permitir eliminarse a sí mismo
if ($id === $_SESSION['user_id']) {
    setAlert('No puedes eliminar tu propio usuario', 'error');
    redirect('modulos/usuarios/index.php');
}

$db = db();

// En lugar de borrar físicamente, desactivamos al usuario (soft delete)
query("UPDATE usuarios SET activo = 0 WHERE id = ?", [$id]);
setAlert('✅ Usuario desactivado correctamente', 'success');
redirect('modulos/usuarios/index.php');
?>