<?php
// modulos/instructivos/index.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$db = db();
$page_title = 'Instructivos';
$active = 'instructivos';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['crear'])) {
        $fecha = $_POST['fecha'];
        $dirigido_a = sanitize($_POST['dirigido_a']);
        try {
            $db->beginTransaction();
            $total = fetchOne("SELECT COUNT(*) as total FROM instructivos WHERE eliminado = 0")['total'] ?? 0;
            $nuevo_nro = $total + 1;
            query("INSERT INTO instructivos (nro, fecha, dirigido_a, eliminado) VALUES (?, ?, ?, 0)", [$nuevo_nro, $fecha, $dirigido_a]);
            $db->commit();
            setAlert('✅ Instructivo N° ' . $nuevo_nro . ' registrado.', 'success');
            redirect('modulos/instructivos/index.php');
        } catch (Exception $e) { $db->rollBack(); setAlert('Error: ' . $e->getMessage(), 'error'); }
    }
    if (isset($_POST['editar'])) {
        $id = (int)$_POST['id_editar'];
        $fecha = $_POST['edit_fecha'];
        $dirigido_a = sanitize($_POST['edit_dirigido_a']);
        query("UPDATE instructivos SET fecha = ?, dirigido_a = ? WHERE id = ?", [$fecha, $dirigido_a, $id]);
        setAlert('✅ Instructivo actualizado.', 'success');
        redirect('modulos/instructivos/index.php');
    }
}

if (isset($_GET['eliminar'])) {
    query("UPDATE instructivos SET eliminado = 1 WHERE id = ?", [(int)$_GET['eliminar']]);
    setAlert('Instructivo eliminado. Correlativo liberado.', 'warning');
    redirect('modulos/instructivos/index.php');
}
if (isset($_GET['archivar'])) {
    query("UPDATE instructivos SET archivado = 1 WHERE id = ?", [(int)$_GET['archivar']]);
    setAlert('Instructivo archivado.', 'success');
    redirect('modulos/instructivos/index.php');
}

$instructivos = fetchAll("SELECT * FROM instructivos WHERE eliminado = 0 ORDER BY nro ASC");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h4 style="color:#1a2a6b;margin:0;font-weight:800;"><i class="fas fa-clipboard-list" style="color:#1A2A6C;"></i> Instructivos</h4>
                <button onclick="abrirModalCrear()" class="btn btn-primary-custom btn-sm"><i class="fas fa-plus"></i> Nuevo Instructivo</button>
            </div>
        </div>
    </div>

    <div class="card-custom">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>N°</th><th>Fecha</th><th>Dirigido a</th><th>Estado</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($instructivos)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No hay instructivos activos.</td></tr>
                    <?php else: ?>
                        <?php foreach ($instructivos as $i): ?>
                            <tr>
                                <td><strong><?= $i['nro'] ?></strong></td>
                                <td><?= formatDate($i['fecha']) ?></td>
                                <td><?= htmlspecialchars($i['dirigido_a']) ?></td>
                                <td>
                                    <?php if ($i['archivado']): ?>
                                        <span class="badge bg-secondary">ARCHIVADO</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">ACTIVO</span>
                                    <?php endif; ?>
                                </td>
                                <td style="display:flex;gap:5px;">
                                    <button class="btn btn-sm btn-warning" onclick="abrirModalEditar(<?= htmlspecialchars(json_encode($i)) ?>)"><i class="fas fa-edit"></i></button>
                                    <a href="?eliminar=<?= $i['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar? El número quedará libre.')"><i class="fas fa-trash"></i></a>
                                    <?php if (!$i['archivado']): ?>
                                        <a href="?archivar=<?= $i['id'] ?>" class="btn btn-sm btn-secondary" onclick="return confirm('¿Archivar?')"><i class="fas fa-box"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CREAR -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header"><h5><i class="fas fa-plus"></i> Nuevo Instructivo</h5><button class="close-modal" onclick="cerrarModal('modalCrear')">&times;</button></div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="crear" value="1">
                <div class="mb-3"><label class="form-label">Fecha *</label><input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <div class="mb-3"><label class="form-label">Dirigido a *</label><input type="text" name="dirigido_a" class="form-control" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-primary-custom">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #8B6914, #C9A84C);"><h5><i class="fas fa-edit"></i> Editar Instructivo</h5><button class="close-modal" onclick="cerrarModal('modalEditar')">&times;</button></div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="editar" value="1">
                <input type="hidden" name="id_editar" id="edit_id">
                <div class="mb-3"><label class="form-label">Fecha *</label><input type="date" name="edit_fecha" id="edit_fecha" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Dirigido a *</label><input type="text" name="edit_dirigido_a" id="edit_dirigido_a" class="form-control" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary-custom">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalCrear() { document.getElementById('modalCrear').classList.add('active'); document.body.style.overflow = 'hidden'; }
function cerrarModal(id) { document.getElementById(id).classList.remove('active'); document.body.style.overflow = ''; }
function abrirModalEditar(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_fecha').value = data.fecha;
    document.getElementById('edit_dirigido_a').value = data.dirigido_a;
    document.getElementById('modalEditar').classList.add('active');
    document.body.style.overflow = 'hidden';
}
</script>

<?php include_once '../../includes/footer.php'; ?>