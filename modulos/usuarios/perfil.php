<?php
// modulos/usuarios/perfil.php - Mi Perfil
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$db = db();
$page_title = 'Mi Perfil';
$active = 'perfil';

$user = fetchOne("SELECT u.*, un.nombre as unidad_nombre FROM usuarios u LEFT JOIN unidades un ON u.unidad_id = un.id WHERE u.id = ?", [$_SESSION['user_id']]);

if (!$user) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_actual = $_POST['password_actual'] ?? '';
    $password_nueva = $_POST['password_nueva'] ?? '';
    $password_confirmar = $_POST['password_confirmar'] ?? '';
    
    if (empty($password_actual) || empty($password_nueva) || empty($password_confirmar)) {
        setAlert('Todos los campos son obligatorios', 'error');
    } elseif (!password_verify($password_actual, $user['password_hash'])) {
        setAlert('❌ La contraseña actual es incorrecta', 'error');
    } elseif (strlen($password_nueva) < 6) {
        setAlert('❌ La nueva contraseña debe tener al menos 6 caracteres', 'error');
    } elseif ($password_nueva !== $password_confirmar) {
        setAlert('❌ Las contraseñas no coinciden', 'error');
    } else {
        $hash = password_hash($password_nueva, PASSWORD_DEFAULT);
        query("UPDATE usuarios SET password_hash = ? WHERE id = ?", [$hash, $_SESSION['user_id']]);
        setAlert('✅ Contraseña actualizada exitosamente', 'success');
        redirect('modulos/usuarios/perfil.php');
    }
}

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                    <i class="fas fa-user-cog" style="color:#800020;"></i> Mi Perfil
                </h4>
                <a href="<?= SITE_URL ?>" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver al Dashboard
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <!-- Tarjeta de Información -->
        <div class="col-md-5 mb-4">
            <div class="card-custom text-center" style="border-top: 5px solid #8B0000;">
                <div style="font-size:5rem; color:#8B0000; margin-bottom: 15px;">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h4 style="color:#1a2a6b;font-weight:800;"><?= sanitize($user['nombre_completo']) ?></h4>
                <p class="text-muted mb-3"><?= sanitize($user['email']) ?></p>
                
                <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
                    <span class="badge bg-primary p-2"><i class="fas fa-briefcase"></i> <?= sanitize($user['cargo']) ?></span>
                    <span class="badge bg-info text-dark p-2"><i class="fas fa-building"></i> <?= sanitize($user['unidad_nombre'] ?? 'Sin Unidad') ?></span>
                </div>
            </div>
        </div>
        
        <!-- Tarjeta de Cambio de Contraseña -->
        <div class="col-md-7 mb-4">
            <div class="card-custom" style="border-top: 5px solid #1A2A6C;">
                <h5 style="color:#1a2a6b;font-weight:800;margin-bottom:20px;">
                    <i class="fas fa-lock"></i> Cambiar Contraseña
                </h5>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label" style="font-weight:600;">Contraseña Actual *</label>
                        <input type="password" name="password_actual" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" style="font-weight:600;">Nueva Contraseña *</label>
                        <input type="password" name="password_nueva" class="form-control" required>
                        <small class="text-muted">Mínimo 6 caracteres</small>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label" style="font-weight:600;">Confirmar Nueva Contraseña *</label>
                        <input type="password" name="password_confirmar" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary-custom w-100" style="background: #1A2A6C;">
                        <i class="fas fa-save"></i> Actualizar Contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>