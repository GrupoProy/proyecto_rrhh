<?php
// modulos/usuarios/editar.php - Editar usuario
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

$db = db();
$page_title = 'Editar Usuario';
$active = 'usuarios';

$usuario = fetchOne("SELECT * FROM usuarios WHERE id = ?", [$id]);
if (!$usuario) {
    setAlert('Usuario no encontrado', 'error');
    redirect('modulos/usuarios/index.php');
}

$unidades = getUnidadesSistema();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitize($_POST['nombre_completo'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $cargo = sanitize($_POST['cargo'] ?? '');
    $unidad_id = (int)($_POST['unidad_id'] ?? 0);
    $es_director = isset($_POST['es_director']) ? 1 : 0;
    $es_jefe = isset($_POST['es_jefe']) ? 1 : 0;
    $es_secretaria = isset($_POST['es_secretaria']) ? 1 : 0;
    
    if (empty($nombre) || empty($email) || empty($cargo) || !$unidad_id) {
        $error = 'Todos los campos son obligatorios';
    } else {
        $existe = fetchOne("SELECT id FROM usuarios WHERE email = ? AND id != ?", [$email, $id]);
        if ($existe) {
            $error = 'El correo electrónico ya está registrado en otro usuario';
        } else {
            query("
                UPDATE usuarios SET 
                    nombre_completo = ?, email = ?, cargo = ?, unidad_id = ?, es_director = ?, es_jefe_unidad = ?, es_secretaria = ?
                WHERE id = ?
            ", [$nombre, $email, $cargo, $unidad_id, $es_director, $es_jefe, $es_secretaria, $id]);
            
            setAlert('✅ Usuario actualizado exitosamente', 'success');
            redirect('modulos/usuarios/index.php');
        }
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
                <i class="fas fa-user-edit" style="color:#800020;"></i> Editar Usuario
            </h4>
            <a href="<?= SITE_URL ?>modulos/usuarios/index.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
</div>

<div class="card-custom" style="max-width:800px; margin: 0 auto;">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Nombre Completo *</label>
                <input type="text" name="nombre_completo" class="form-control" required value="<?= htmlspecialchars($usuario['nombre_completo']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Correo Electrónico *</label>
                <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($usuario['email']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Cargo *</label>
                <input type="text" name="cargo" class="form-control" required value="<?= htmlspecialchars($usuario['cargo']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Unidad *</label>
                <select name="unidad_id" class="form-select" required>
                    <option value="">Seleccione...</option>
                    <?php foreach ($unidades as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $u['id'] == $usuario['unidad_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="form-check">
                    <input type="checkbox" name="es_director" id="esDirector" class="form-check-input" <?= $usuario['es_director'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="esDirector">Es Director</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-check">
                    <input type="checkbox" name="es_jefe" id="esJefe" class="form-check-input" <?= $usuario['es_jefe_unidad'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="esJefe">Es Jefe de Unidad</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-check">
                    <input type="checkbox" name="es_secretaria" id="esSecretaria" class="form-check-input" <?= $usuario['es_secretaria'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="esSecretaria">Es Secretaria</label>
                </div>
            </div>
        </div>
        
        <div class="d-flex justify-content-end">
            <a href="<?= SITE_URL ?>modulos/usuarios/index.php" class="btn btn-secondary me-2">Cancelar</a>
            <button type="submit" class="btn btn-primary-custom">
                <i class="fas fa-save"></i> Guardar Cambios
            </button>
        </div>
    </form>
</div>

<?php include_once '../../includes/footer.php'; ?>