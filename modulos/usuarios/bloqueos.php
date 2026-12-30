<?php
// modulos/usuarios/bloqueos.php - Gestión de Bloqueos CITES
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) {
    redirect('login.php');
}

$db = db();
$page_title = 'Bloqueos CITES';
$active = 'bloqueos';

// Procesar bloqueo/desbloqueo
if (isset($_GET['accion']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $accion = $_GET['accion'];
    
    if ($accion === 'bloquear') {
        query("UPDATE usuarios SET bloqueo_cites = 1 WHERE id = ?", [$id]);
        setAlert('Usuario bloqueado para CITES', 'success');
    } elseif ($accion === 'desbloquear') {
        query("UPDATE usuarios SET bloqueo_cites = 0 WHERE id = ?", [$id]);
        setAlert('Usuario desbloqueado para CITES', 'success');
    }
    redirect('modulos/usuarios/bloqueos.php');
}

$usuarios = fetchAll("SELECT * FROM usuarios WHERE activo = 1 ORDER BY nombre_completo");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                    <i class="fas fa-lock" style="color:#c9a84c;"></i> Gestión de Bloqueos CITES
                </h4>
                <a href="<?= SITE_URL ?>modulos/usuarios/index.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver a Usuarios
                </a>
            </div>
        </div>
    </div>

    <div class="card-custom">
        <div class="alert alert-info d-flex align-items-center gap-2" style="font-size:14px;">
            <i class="fas fa-info-circle fs-5"></i>
            <div>
                Los usuarios bloqueados no pueden registrar nuevos CITES hasta que firmen el cuaderno físico de control.
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Usuario</th>
                        <th>Cargo</th>
                        <th>Estado CITES</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><strong><?= sanitize($u['nombre_completo']) ?></strong></td>
                            <td><?= sanitize($u['cargo']) ?></td>
                            <td>
                                <?php if ($u['bloqueo_cites']): ?>
                                    <span class="badge bg-danger p-2"><i class="fas fa-lock me-1"></i> BLOQUEADO</span>
                                <?php else: ?>
                                    <span class="badge bg-success p-2"><i class="fas fa-check me-1"></i> ACTIVO</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($u['bloqueo_cites']): ?>
                                    <a href="?accion=desbloquear&id=<?= $u['id'] ?>" class="btn btn-success btn-sm">
                                        <i class="fas fa-unlock"></i> Desbloquear
                                    </a>
                                <?php else: ?>
                                    <a href="?accion=bloquear&id=<?= $u['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Bloquear este usuario para CITES?')">
                                        <i class="fas fa-lock"></i> Bloquear
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>