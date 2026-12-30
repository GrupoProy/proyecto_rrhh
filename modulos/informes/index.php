<?php
// modulos/informes/index.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$db = db();
$page_title = 'Informes';
$active = 'informes';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['crear'])) {
        $fecha = $_POST['fecha'];
        $destinatario_nombre = sanitize($_POST['destinatario_nombre']);
        $destinatario_cargo = sanitize($_POST['destinatario_cargo']);
        $destinatario_institucion = sanitize($_POST['destinatario_institucion']);
        $referencia = sanitize($_POST['referencia']);
        $archivo_adjunto = null;
        if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['archivo'], 'informes');
            if (!isset($upload['error'])) $archivo_adjunto = $upload['filename'];
        }
        try {
            $db->beginTransaction();
            $total = fetchOne("SELECT COUNT(*) as total FROM informes WHERE eliminado = 0")['total'] ?? 0;
            $nuevo_nro = $total + 1;
            query("INSERT INTO informes (nro, fecha, destinatario_nombre, destinatario_cargo, destinatario_institucion, referencia, elaborado_por, archivo_adjunto, eliminado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)",
                [$nuevo_nro, $fecha, $destinatario_nombre, $destinatario_cargo, $destinatario_institucion, $referencia, $_SESSION['user_id'], $archivo_adjunto]);
            $db->commit();
            setAlert('✅ Informe N° ' . $nuevo_nro . ' registrado.', 'success');
            redirect('modulos/informes/index.php');
        } catch (Exception $e) { $db->rollBack(); setAlert('Error: ' . $e->getMessage(), 'error'); }
    }
    
    if (isset($_POST['editar'])) {
        $id = (int)$_POST['id_editar'];
        $fecha = $_POST['edit_fecha'];
        $destinatario_nombre = sanitize($_POST['edit_destinatario_nombre']);
        $destinatario_cargo = sanitize($_POST['edit_destinatario_cargo']);
        $destinatario_institucion = sanitize($_POST['edit_destinatario_institucion']);
        $referencia = sanitize($_POST['edit_referencia']);
        query("UPDATE informes SET fecha = ?, destinatario_nombre = ?, destinatario_cargo = ?, destinatario_institucion = ?, referencia = ? WHERE id = ?",
            [$fecha, $destinatario_nombre, $destinatario_cargo, $destinatario_institucion, $referencia, $id]);
        setAlert('✅ Informe actualizado.', 'success');
        redirect('modulos/informes/index.php');
    }
}

if (isset($_GET['eliminar'])) {
    query("UPDATE informes SET eliminado = 1 WHERE id = ?", [(int)$_GET['eliminar']]);
    setAlert('Informe eliminado. Correlativo liberado.', 'warning');
    redirect('modulos/informes/index.php');
}

$informes = fetchAll("SELECT i.*, u.nombre_completo as elaborado_por_nombre FROM informes i LEFT JOIN usuarios u ON i.elaborado_por = u.id WHERE i.eliminado = 0 ORDER BY i.nro ASC");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h4 style="color:#1a2a6b;margin:0;font-weight:800;"><i class="fas fa-file-alt" style="color:#28a745;"></i> Informes</h4>
                <button onclick="abrirModalCrear()" class="btn btn-primary-custom btn-sm"><i class="fas fa-plus"></i> Nuevo Informe</button>
            </div>
        </div>
    </div>

    <div class="card-custom">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>N°</th><th>Fecha</th><th>Destinatario</th><th>Cargo</th><th>Institución</th><th>Referencia</th><th>Elaborado por</th><th>Archivo</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($informes)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No hay informes activos.</td></tr>
                    <?php else: ?>
                        <?php foreach ($informes as $i): ?>
                            <tr>
                                <td><strong><?= $i['nro'] ?></strong></td>
                                <td><?= formatDate($i['fecha']) ?></td>
                                <td><?= htmlspecialchars($i['destinatario_nombre']) ?></td>
                                <td><?= htmlspecialchars($i['destinatario_cargo']) ?></td>
                                <td><?= htmlspecialchars($i['destinatario_institucion']) ?></td>
                                <td><?= htmlspecialchars($i['referencia']) ?></td>
                                <td><?= htmlspecialchars($i['elaborado_por_nombre']) ?></td>
                                <td>
                                    <?php if ($i['archivo_adjunto']): ?>
                                        <a href="<?= SITE_URL ?>uploads/informes/<?= $i['archivo_adjunto'] ?>" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-download"></i></a>
                                    <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                                </td>
                                <td style="display:flex;gap:5px;">
                                    <button class="btn btn-sm btn-warning" onclick="abrirModalEditar(<?= htmlspecialchars(json_encode($i)) ?>)"><i class="fas fa-edit"></i></button>
                                    <a href="?eliminar=<?= $i['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar? El número quedará libre.')"><i class="fas fa-trash"></i></a>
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
    <div class="modal-box" style="max-width:700px;">
        <div class="modal-header"><h5><i class="fas fa-plus"></i> Nuevo Informe</h5><button class="close-modal" onclick="cerrarModal('modalCrear')">&times;</button></div>
        <form method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="crear" value="1">
                <div class="row">
                    <div class="col-md-4 mb-3"><label class="form-label">Fecha *</label><input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-md-8 mb-3"><label class="form-label">Nombre Destinatario *</label><input type="text" name="destinatario_nombre" class="form-control" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Cargo *</label><input type="text" name="destinatario_cargo" class="form-control" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Institución *</label><input type="text" name="destinatario_institucion" class="form-control" required></div>
                    <div class="col-12 mb-3"><label class="form-label">Referencia *</label><textarea name="referencia" class="form-control" rows="2" required></textarea></div>
                    <div class="col-12 mb-3"><label class="form-label">Archivo Adjunto (Opcional)</label><input type="file" name="archivo" class="form-control" accept=".pdf,.doc,.docx,.jpg,.png"></div>
                </div>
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
    <div class="modal-box" style="max-width:700px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #8B6914, #C9A84C);"><h5><i class="fas fa-edit"></i> Editar Informe</h5><button class="close-modal" onclick="cerrarModal('modalEditar')">&times;</button></div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="editar" value="1">
                <input type="hidden" name="id_editar" id="edit_id">
                <div class="row">
                    <div class="col-md-4 mb-3"><label class="form-label">Fecha *</label><input type="date" name="edit_fecha" id="edit_fecha" class="form-control" required></div>
                    <div class="col-md-8 mb-3"><label class="form-label">Nombre Destinatario *</label><input type="text" name="edit_destinatario_nombre" id="edit_destinatario_nombre" class="form-control" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Cargo *</label><input type="text" name="edit_destinatario_cargo" id="edit_destinatario_cargo" class="form-control" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Institución *</label><input type="text" name="edit_destinatario_institucion" id="edit_destinatario_institucion" class="form-control" required></div>
                    <div class="col-12 mb-3"><label class="form-label">Referencia *</label><textarea name="edit_referencia" id="edit_referencia" class="form-control" rows="2" required></textarea></div>
                </div>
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
    document.getElementById('edit_destinatario_nombre').value = data.destinatario_nombre;
    document.getElementById('edit_destinatario_cargo').value = data.destinatario_cargo;
    document.getElementById('edit_destinatario_institucion').value = data.destinatario_institucion;
    document.getElementById('edit_referencia').value = data.referencia;
    document.getElementById('modalEditar').classList.add('active');
    document.body.style.overflow = 'hidden';
}
</script>

<?php include_once '../../includes/footer.php'; ?>