<?php
// modulos/comunicados/index.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$db = db();
$page_title = 'Comunicados';
$active = 'comunicados';

// ============================================
// PROCESAR ACCIONES (CREAR, EDITAR, ELIMINAR)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // CREAR
    if (isset($_POST['crear'])) {
        $fecha = $_POST['fecha'];
        $dirigido_a = sanitize($_POST['dirigido_a']);
        $referencia = sanitize($_POST['referencia']);
        
        try {
            $db->beginTransaction();
            // Contamos los NO eliminados para asignar el correlativo (libera el número)
            $total = fetchOne("SELECT COUNT(*) as total FROM comunicados WHERE eliminado = 0")['total'] ?? 0;
            $nuevo_nro = $total + 1;
            
            query("INSERT INTO comunicados (nro, fecha, dirigido_a, referencia, elaborado_por, eliminado) VALUES (?, ?, ?, ?, ?, 0)",
                [$nuevo_nro, $fecha, $dirigido_a, $referencia, $_SESSION['user_id']]);
            
            $db->commit();
            setAlert('✅ Comunicado N° ' . $nuevo_nro . ' registrado.', 'success');
            redirect('modulos/comunicados/index.php');
        } catch (Exception $e) {
            $db->rollBack();
            setAlert('Error: ' . $e->getMessage(), 'error');
        }
    }
    
    // EDITAR
    if (isset($_POST['editar'])) {
        $id = (int)$_POST['id_editar'];
        $fecha = $_POST['edit_fecha'];
        $dirigido_a = sanitize($_POST['edit_dirigido_a']);
        $referencia = sanitize($_POST['edit_referencia']);
        
        try {
            query("UPDATE comunicados SET fecha = ?, dirigido_a = ?, referencia = ? WHERE id = ?",
                [$fecha, $dirigido_a, $referencia, $id]);
            setAlert('✅ Comunicado actualizado.', 'success');
            redirect('modulos/comunicados/index.php');
        } catch (Exception $e) {
            setAlert('Error: ' . $e->getMessage(), 'error');
        }
    }
}

// ELIMINAR LÓGICO (Por GET)
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    query("UPDATE comunicados SET eliminado = 1 WHERE id = ?", [$id]);
    setAlert('Comunicado eliminado. El correlativo está disponible de nuevo.', 'warning');
    redirect('modulos/comunicados/index.php');
}

// ARCHIVAR
if (isset($_GET['archivar'])) {
    $id = (int)$_GET['archivar'];
    query("UPDATE comunicados SET archivado = 1 WHERE id = ?", [$id]);
    setAlert('Comunicado archivado.', 'success');
    redirect('modulos/comunicados/index.php');
}

// OBTENER DATOS (SOLO LOS NO ELIMINADOS)
$comunicados = fetchAll("
    SELECT c.*, u.nombre_completo as elaborado_por_nombre 
    FROM comunicados c
    LEFT JOIN usuarios u ON c.elaborado_por = u.id
    WHERE c.eliminado = 0
    ORDER BY c.nro ASC
");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h4 style="color:#1a2a6b;margin:0;font-weight:800;"><i class="fas fa-bullhorn" style="color:#800020;"></i> Comunicados</h4>
                <button onclick="abrirModalCrear()" class="btn btn-primary-custom btn-sm"><i class="fas fa-plus"></i> Nuevo Comunicado</button>
            </div>
        </div>
    </div>

    <div class="card-custom">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>N°</th>
                        <th>Fecha</th>
                        <th>Dirigido a</th>
                        <th>Referencia</th>
                        <th>Elaborado por</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($comunicados)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay comunicados activos.</td></tr>
                    <?php else: ?>
                        <?php foreach ($comunicados as $c): ?>
                            <tr>
                                <td><strong><?= $c['nro'] ?></strong></td>
                                <td><?= formatDate($c['fecha']) ?></td>
                                <td><?= htmlspecialchars($c['dirigido_a']) ?></td>
                                <td><?= htmlspecialchars($c['referencia']) ?></td>
                                <td><?= htmlspecialchars($c['elaborado_por_nombre']) ?></td>
                                <td>
                                    <?php if ($c['archivado']): ?>
                                        <span class="badge bg-secondary">ARCHIVADO</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">ACTIVO</span>
                                    <?php endif; ?>
                                </td>
                                <td style="display:flex;gap:5px;">
                                    <button class="btn btn-sm btn-warning" title="Editar" onclick="abrirModalEditar(<?= htmlspecialchars(json_encode($c)) ?>)"><i class="fas fa-edit"></i></button>
                                    <a href="?eliminar=<?= $c['id'] ?>" class="btn btn-sm btn-danger" title="Eliminar" onclick="return confirm('¿Eliminar este comunicado? El número quedará libre.')"><i class="fas fa-trash"></i></a>
                                    <?php if (!$c['archivado']): ?>
                                        <a href="?archivar=<?= $c['id'] ?>" class="btn btn-sm btn-secondary" title="Archivar" onclick="return confirm('¿Archivar?')"><i class="fas fa-box"></i></a>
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

<!-- MODAL: CREAR COMUNICADO -->
<div class="modal-overlay" id="modalCrear">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header"><h5><i class="fas fa-plus"></i> Nuevo Comunicado</h5><button class="close-modal" onclick="cerrarModal('modalCrear')">&times;</button></div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="crear" value="1">
                <div class="mb-3"><label class="form-label">Fecha *</label><input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                <div class="mb-3"><label class="form-label">Dirigido a *</label><input type="text" name="dirigido_a" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Referencia *</label><textarea name="referencia" class="form-control" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalCrear')">Cancelar</button>
                <button type="submit" class="btn btn-primary-custom">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDITAR COMUNICADO -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #8B6914, #C9A84C);"><h5><i class="fas fa-edit"></i> Editar Comunicado</h5><button class="close-modal" onclick="cerrarModal('modalEditar')">&times;</button></div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="editar" value="1">
                <input type="hidden" name="id_editar" id="edit_id">
                <div class="mb-3"><label class="form-label">Fecha *</label><input type="date" name="edit_fecha" id="edit_fecha" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Dirigido a *</label><input type="text" name="edit_dirigido_a" id="edit_dirigido_a" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Referencia *</label><textarea name="edit_referencia" id="edit_referencia" class="form-control" rows="3" required></textarea></div>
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
    document.getElementById('edit_referencia').value = data.referencia;
    document.getElementById('modalEditar').classList.add('active');
    document.body.style.overflow = 'hidden';
}
</script>

<?php include_once '../../includes/footer.php'; ?>