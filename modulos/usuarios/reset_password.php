<?php
// modulos/usuarios/reset_password.php - Resetear contraseña de otro usuario (solo Admin)
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || !isDirector()) {
    redirect('login.php');
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect('modulos/usuarios/index.php');
}

$db = db();
$page_title = 'Resetear Contraseña';
$active = 'usuarios';

$user = fetchOne("SELECT * FROM usuarios WHERE id = ?", [$id]);
if (!$user) {
    setAlert('Usuario no encontrado', 'error');
    redirect('modulos/usuarios/index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nueva_password = $_POST['nueva_password'] ?? '';
    $confirmar_password = $_POST['confirmar_password'] ?? '';
    
    if (empty($nueva_password) || empty($confirmar_password)) {
        $error = 'Todos los campos son obligatorios';
    } elseif (strlen($nueva_password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } elseif ($nueva_password !== $confirmar_password) {
        $error = 'Las contraseñas no coinciden';
    } else {
        $hash = password_hash($nueva_password, PASSWORD_DEFAULT);
        query("UPDATE usuarios SET password_hash = ? WHERE id = ?", [$hash, $id]);
        setAlert('✅ Contraseña reseteada exitosamente', 'success');
        redirect('modulos/usuarios/index.php');
    }
}

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>
<div class="main-content">
<div class="row mb-4">
    <div class="col-12">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <h4 style="color:#1a2a6b;margin:0;">
                <i class="fas fa-key" style="color:#800020;"></i> Resetear Contraseña
            </h4>
            <a href="<?= SITE_URL ?>modulos/usuarios/index.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
</div>

<div class="card-custom" style="max-width:500px;">
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> 
        Reseteando la contraseña de: <strong><?= sanitize($user['nombre_completo']) ?></strong>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Nueva Contraseña *</label>
            <input type="password" name="nueva_password" class="form-control" required>
            <small class="text-muted">Mínimo 6 caracteres</small>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Confirmar Nueva Contraseña *</label>
            <input type="password" name="confirmar_password" class="form-control" required>
        </div>
        
        <button type="submit" class="btn btn-primary-custom">
            <i class="fas fa-save"></i> Resetear Contraseña
        </button>
    </form>
</div>
</div>
<?php include_once '../../includes/footer.php'; ?>