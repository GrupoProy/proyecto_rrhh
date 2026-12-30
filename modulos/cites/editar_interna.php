<?php
// modulos/cites/editar_interna.php - Editar Nota Interna
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

// SEGURIDAD: Solo el Director o Admin pueden editar
if (!isAdmin() && !isDirector()) {
    setAlert('No tiene permisos para editar notas', 'error');
    redirect('modulos/cites/internas.php');
}

$id = (int)($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

// Validar token
if (!$id || !validarToken($id, $token, 'nota_interna')) {
    setAlert('Acceso no autorizado', 'error');
    redirect('modulos/cites/internas.php');
}

$db = db();
$nota = fetchOne("SELECT * FROM notas_internas WHERE id = ?", [$id]);

if (!$nota) {
    setAlert('Nota no encontrada', 'error');
    redirect('modulos/cites/internas.php');
}

if ($nota['estado'] === 'ANULADO') {
    setAlert('No se puede editar una nota anulada', 'warning');
    redirect('modulos/cites/internas.php');
}

$page_title = 'Editar Nota Interna';
$active = 'internas';

// PROCESAR EDICIÓN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $requeridos = ['fecha', 'destinatario', 'cargo', 'referencia'];
        foreach ($requeridos as $campo) {
            if (empty($_POST[$campo])) throw new Exception("El campo '$campo' es obligatorio");
        }

        $stmt = $db->prepare("
            UPDATE notas_internas 
            SET fecha = ?, destinatario = ?, cargo = ?, institucion = ?, referencia = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $_POST['fecha'],
            sanitize($_POST['destinatario']),
            sanitize($_POST['cargo']),
            sanitize($_POST['institucion'] ?? 'Cámara de Senadores'),
            sanitize($_POST['referencia']),
            $id
        ]);

        setAlert('✅ Nota interna actualizada correctamente', 'success');
        redirect('modulos/cites/internas.php');

    } catch (Exception $e) {
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-edit" style="color:#ffc107;"></i>
                        Editar Nota Interna <?= htmlspecialchars($nota['numero_cite']) ?>
                    </h4>
                </div>
                <a href="<?= SITE_URL ?>modulos/cites/internas.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>

    <div class="card-custom" style="max-width:1000px;margin:0 auto;">
        <form method="POST">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label" style="font-weight:600;">Fecha *</label>
                    <input type="date" name="fecha" class="form-control" value="<?= $nota['fecha'] ?>" required>
                </div>
                <div class="col-md-8 mb-3">
                    <label class="form-label" style="font-weight:600;">Destinatario *</label>
                    <input type="text" name="destinatario" class="form-control" value="<?= htmlspecialchars($nota['destinatario']) ?>" required maxlength="150">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" style="font-weight:600;">Cargo *</label>
                    <input type="text" name="cargo" class="form-control" value="<?= htmlspecialchars($nota['cargo']) ?>" required maxlength="100">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" style="font-weight:600;">Institución</label>
                    <input type="text" name="institucion" class="form-control" value="<?= htmlspecialchars($nota['institucion']) ?>" maxlength="100">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label" style="font-weight:600;">Referencia (Asunto) *</label>
                <input type="text" name="referencia" class="form-control" value="<?= htmlspecialchars($nota['referencia']) ?>" required maxlength="255">
            </div>

            <div class="alert alert-warning" style="font-size:13px;">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Nota:</strong> Por seguridad, el cuerpo de la nota no se puede editar desde aquí (ya que no se almacena en la BD). Si necesita cambiar el cuerpo, deberá crear una nueva nota y anular esta.
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="<?= SITE_URL ?>modulos/cites/internas.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary-custom">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>