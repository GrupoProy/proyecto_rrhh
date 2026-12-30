<?php
// modulos/usuarios/index.php - Listado de Usuarios
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) {
    redirect('login.php');
}

$db = db();
$page_title = 'Usuarios';
$active = 'usuarios';

// Obtener todos los usuarios activos con el nombre de su unidad
$usuarios = fetchAll("
    SELECT u.*, un.nombre AS unidad_nombre
    FROM usuarios u
    LEFT JOIN unidades un ON u.unidad_id = un.id
    WHERE u.activo = 1 
    ORDER BY u.id
");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                    <i class="fas fa-users" style="color:#800020;"></i> Usuarios del Sistema
                </h4>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="<?= SITE_URL ?>modulos/usuarios/nuevo.php" class="btn btn-primary-custom btn-sm">
                        <i class="fas fa-user-plus"></i> Nuevo Usuario
                    </a>
                    <a href="<?= SITE_URL ?>modulos/usuarios/bloqueos.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-lock"></i> Bloqueos CITES
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card-custom">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Cargo</th>
                        <th>Unidad</th>
                        <th>Rol</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay usuarios registrados</td></tr>
                    <?php else: ?>
                        <?php foreach ($usuarios as $u): ?>
                            <tr>
                                <td><?= $u['id'] ?></td>
                                <td><strong><?= sanitize($u['nombre_completo']) ?></strong></td>
                                <td><?= sanitize($u['email']) ?></td>
                                <td><?= sanitize($u['cargo']) ?></td>
                                <td><?= htmlspecialchars($u['unidad_nombre'] ?? '-') ?></td>
                                <td>
                                    <?php if ($u['es_director']): ?>
                                        <span class="badge bg-danger">DIRECTOR</span>
                                    <?php elseif ($u['es_jefe_unidad']): ?>
                                        <span class="badge bg-warning text-dark">JEFE</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">FUNCIONARIO</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= SITE_URL ?>modulos/usuarios/reset_password.php?id=<?= $u['id'] ?>" class="btn btn-warning" title="Resetear contraseña">
                                            <i class="fas fa-key"></i>
                                        </a>
                                        <a href="<?= SITE_URL ?>modulos/usuarios/editar.php?id=<?= $u['id'] ?>" class="btn btn-primary" title="Editar usuario">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                            <a href="<?= SITE_URL ?>modulos/usuarios/eliminar.php?id=<?= $u['id'] ?>" class="btn btn-danger" title="Desactivar usuario" onclick="return confirm('¿Desactivar este usuario? No podrá iniciar sesión.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>