<?php
// modulos/cites/ver_externa.php - Ver Nota Externa
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$id = (int)($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

if (!$id || !validarToken($id, $token, 'nota_externa')) {
    setAlert('Acceso no autorizado', 'error');
    redirect('modulos/cites/externas.php');
}

$nota = fetchOne("
    SELECT n.*, u.nombre_completo AS elaborado_por_nombre
    FROM notas_externas n
    LEFT JOIN usuarios u ON n.elaborado_por = u.id
    WHERE n.id = ?
", [$id]);

if (!$nota) {
    setAlert('Nota no encontrada', 'error');
    redirect('modulos/cites/externas.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['firmar'])) {
            query("UPDATE notas_externas SET firmado = 1 WHERE id = ?", [$id]);
            setAlert('Nota firmada', 'success');
        } elseif (isset($_POST['archivar'])) {
            query("UPDATE notas_externas SET archivado = 1, estado = 'COMPLETADO' WHERE id = ?", [$id]);
            setAlert('Nota archivada', 'success');
        }
        redirect('modulos/cites/ver_externa.php?id=' . $id . '&token=' . $token);
    } catch (Exception $e) {
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}

$page_title = 'Ver Nota Externa';
$active = 'externas';

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-envelope"></i> Nota Externa <?= htmlspecialchars($nota['numero_cite']) ?>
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
                    <tr><td style="padding:8px 0;color:#666;">Fecha:</td><td><?= formatDate($nota['fecha']) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Destinatario:</td><td><?= htmlspecialchars($nota['destinatario']) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Cargo:</td><td><?= htmlspecialchars($nota['cargo']) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Institución:</td><td><?= htmlspecialchars($nota['institucion_destinataria']) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;vertical-align:top;">Referencia:</td><td><?= nl2br(htmlspecialchars($nota['referencia'])) ?></td></tr>
                    <tr><td style="padding:8px 0;color:#666;">Elaborado por:</td><td><?= htmlspecialchars($nota['elaborado_por_nombre'] ?? '-') ?></td></tr>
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

<?php include_once '../../includes/footer.php'; ?>