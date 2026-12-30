<?php
// modulos/cites/ver_interna.php - Ver Nota Interna
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$id = (int)($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

if (!$id || !validarToken($id, $token, 'nota_interna')) {
    setAlert('Acceso no autorizado', 'error');
    redirect('modulos/cites/internas.php');
}

$nota = fetchOne("
    SELECT n.*, u.nombre_completo AS elaborado_por_nombre
    FROM notas_internas n
    LEFT JOIN usuarios u ON n.elaborado_por = u.id
    WHERE n.id = ?
", [$id]);

if (!$nota) {
    setAlert('Nota no encontrada', 'error');
    redirect('modulos/cites/internas.php');
}

// ============================================
// ACCIONES (Firmar, Archivar, Anular)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['firmar'])) {
            query("UPDATE notas_internas SET firmado = 1 WHERE id = ?", [$id]);
            setAlert('Nota marcada como firmada', 'success');
        } elseif (isset($_POST['archivar'])) {
            query("UPDATE notas_internas SET archivado = 1, estado = 'COMPLETADO' WHERE id = ?", [$id]);
            setAlert('Nota archivada', 'success');
        } elseif (isset($_POST['anular'])) {
            if (!isAdmin() && !isDirector()) {
                $creador = fetchOne("SELECT creado_por FROM notas_internas WHERE id = ?", [$id]);
                if ($creador['creado_por'] != $_SESSION['user_id']) {
                    throw new Exception('No tiene permisos para anular esta nota');
                }
            }
            query("UPDATE notas_internas SET estado = 'ANULADO', motivo_anulacion = ? WHERE id = ?",
                  [sanitize($_POST['motivo_anulacion'] ?? ''), $id]);
            setAlert('Nota anulada', 'warning');
        }
        redirect('modulos/cites/ver_interna.php?id=' . $id . '&token=' . $token);
    } catch (Exception $e) {
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}

$page_title = 'Ver Nota Interna';
$active = 'internas';

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-book"></i> Nota Interna <?= htmlspecialchars($nota['numero_cite']) ?>
                    </h4>
                </div>
                <div style="display:flex;gap:10px;">
                    <a href="javascript:history.back()" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card-custom">
                <h6 style="color:#1a2a6b;margin-bottom:20px;font-weight:800;">
                    <i class="fas fa-info-circle"></i> Datos de la Nota
                </h6>
                <table style="width:100%;font-size:13px;">
                    <tr><td style="padding:8px 0;color:#666;width:35%;">N° CITE:</td><td><strong><?= htmlspecialchars($nota['numero_cite']) ?></strong></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Fecha:</td><td><?= formatDate($nota['fecha'], 'd/m/Y') ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Destinatario:</td><td><?= htmlspecialchars($nota['destinatario']) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Cargo:</td><td><?= htmlspecialchars($nota['cargo']) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Institución:</td><td><?= htmlspecialchars($nota['institucion']) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;vertical-align:top;">Referencia:</td><td><?= nl2br(htmlspecialchars($nota['referencia'])) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Elaborado por:</td><td><?= htmlspecialchars($nota['elaborado_por_nombre'] ?? '-') ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Estado:</td><td><?= getEstadoContratoBadge($nota['estado']) ?></td></tr>
                </table>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card-custom">
                <h6 style="color:#1a2a6b;margin-bottom:15px;font-weight:800;">
                    <i class="fas fa-tasks"></i> Acciones
                </h6>
                <?php if ($nota['estado'] === 'PENDIENTE'): ?>
                    <form method="POST" style="display:flex;flex-direction:column;gap:10px;">
                        <?php if (!$nota['firmado']): ?>
                            <button type="submit" name="firmar" class="btn btn-primary-custom btn-sm">
                                <i class="fas fa-signature"></i> Marcar como Firmada
                            </button>
                        <?php endif; ?>
                        <?php if ($nota['firmado']): ?>
                            <button type="submit" name="archivar" class="btn btn-success btn-sm">
                                <i class="fas fa-archive"></i> Archivar
                            </button>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <p class="text-muted">Esta nota ya está <?= strtolower($nota['estado']) ?>.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Anulación -->
<div class="modal-overlay" id="modalAnular">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #7F0000, #B71C1C);">
            <h5><i class="fas fa-ban"></i> Anular Nota</h5>
            <button class="close-modal" onclick="cerrarModal('modalAnular')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <label class="form-label">Motivo de anulación *</label>
                <textarea name="motivo_anulacion" class="form-control" rows="3" required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalAnular')">Cancelar</button>
                <button type="submit" name="anular" class="btn btn-danger">Confirmar Anulación</button>
            </div>
        </form>
    </div>
</div>

<script>
function mostrarAnulacion() {
    document.getElementById('modalAnular').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function cerrarModal(id) {
    document.getElementById(id).classList.remove('active');
    document.body.style.overflow = '';
}
</script>

<?php include_once '../../includes/footer.php'; ?>