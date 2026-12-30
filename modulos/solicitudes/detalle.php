<?php
// modulos/solicitudes/detalle.php - Ver Detalle de Solicitud
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$id = (int)($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

// Validar Token de Seguridad
if (!$id || !validarToken($id, $token, 'solicitud')) {
    setAlert('Acceso no autorizado o enlace inválido', 'error');
    redirect('modulos/solicitudes/index.php');
}

$db = db();
$page_title = 'Detalle Solicitud';
$active = 'solicitudes';

$solicitud = fetchOne("
    SELECT s.*, 
           u.nombre_completo as asignado_nombre,
           c.nombre_completo as creador_nombre
    FROM solicitudes s
    LEFT JOIN usuarios u ON s.asignado_id = u.id
    LEFT JOIN usuarios c ON s.creador_id = c.id
    WHERE s.id = ?
", [$id]);

if (!$solicitud) {
    setAlert('Solicitud no encontrada', 'error');
    redirect('modulos/solicitudes/index.php');
}

// Verificar que el usuario tenga acceso
if ($solicitud['asignado_id'] != $_SESSION['user_id'] && 
    $solicitud['creador_id'] != $_SESSION['user_id'] && 
    !isDirector() && !isAdmin()) {
    setAlert('No tiene acceso a esta solicitud', 'error');
    redirect('modulos/solicitudes/index.php');
}

// Completar solicitud
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['completar'])) {
    if ($_SESSION['user_id'] != $solicitud['asignado_id'] && !isAdmin()) {
        setAlert('Solo el asignado puede completar la solicitud', 'error');
    } else {
        if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
            $upload = uploadFile($_FILES['archivo'], 'solicitudes');
            if (isset($upload['error'])) {
                setAlert('Error al subir archivo: ' . $upload['error'], 'error');
            } else {
                query("UPDATE solicitudes SET estado = 'COMPLETADA', archivo_adjunto = ?, fecha_completado = NOW() WHERE id = ?", 
                      [$upload['filename'], $id]);
                setAlert('✅ Solicitud completada exitosamente', 'success');
                redirect("modulos/solicitudes/detalle.php?id={$id}&token={$token}");
            }
        } else {
            setAlert('Debe adjuntar un archivo de respaldo', 'error');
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
                <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                    <i class="fas fa-file-signature" style="color:#800020;"></i> Solicitud #<?= $solicitud['id'] ?>
                </h4>
                <a href="<?= SITE_URL ?>modulos/solicitudes/index.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card-custom">
                <h5 style="color:#1a2a6b;font-weight:800;margin-bottom:20px;"><?= sanitize($solicitud['titulo']) ?></h5>
                
                <div style="background:#faf8f5;padding:15px;border-radius:8px;margin-bottom:20px;font-size:14px;line-height:1.6;">
                    <?= nl2br(sanitize($solicitud['descripcion'])) ?>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Asignado a:</strong><br><?= sanitize($solicitud['asignado_nombre'] ?? 'N/A') ?></p>
                        
                        <!-- 👇 AQUI OCULTAMOS EL CREADOR 👇 -->
                        <?php if (isDirector() || isAdmin()): ?>
                            <p><strong>Creador:</strong><br><?= sanitize($solicitud['creador_nombre'] ?? 'N/A') ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Fecha Límite:</strong><br><?= formatDate($solicitud['fecha_limite']) ?></p>
                        <p><strong>Fecha Creación:</strong><br><?= formatDateTime($solicitud['fecha_creacion']) ?></p>
                    </div>
                </div>

                <?php if ($solicitud['archivo_adjunto']): ?>
                    <div style="margin-top:15px;border-top:1px solid #eee;padding-top:15px;">
                        <a href="<?= SITE_URL ?>uploads/solicitudes/<?= $solicitud['archivo_adjunto'] ?>" target="_blank" class="btn btn-primary btn-sm">
                            <i class="fas fa-download"></i> Descargar Archivo Adjunto
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card-custom">
                <h6 style="color:#1a2a6b;font-weight:800;margin-bottom:15px;">Estado de la Tarea</h6>
                <div style="text-align:center;margin-bottom:20px;">
                    <?php if ($solicitud['estado'] === 'PENDIENTE'): ?>
                        <span class="badge bg-warning text-dark" style="font-size:14px;padding:10px 20px;">PENDIENTE</span>
                    <?php elseif ($solicitud['estado'] === 'EN_PROCESO'): ?>
                        <span class="badge bg-info" style="font-size:14px;padding:10px 20px;">EN PROCESO</span>
                    <?php elseif ($solicitud['estado'] === 'COMPLETADA'): ?>
                        <span class="badge bg-success" style="font-size:14px;padding:10px 20px;">COMPLETADA</span>
                    <?php else: ?>
                        <span class="badge bg-danger" style="font-size:14px;padding:10px 20px;">VENCIDA</span>
                    <?php endif; ?>
                </div>

                <!-- BOTÓN DE GOOGLE CALENDAR -->
                <?php 
                $titulo_gcal = urlencode('Solicitud: ' . $solicitud['titulo']);
                $desc_gcal = urlencode($solicitud['descripcion']);
                $fecha_inicio = date('Ymd', strtotime($solicitud['fecha_limite'])) . 'T090000';
                $fecha_fin = date('Ymd', strtotime($solicitud['fecha_limite'])) . 'T100000';
                $url_calendar = "https://calendar.google.com/calendar/render?action=TEMPLATE&text={$titulo_gcal}&details={$desc_gcal}&dates={$fecha_inicio}/{$fecha_fin}";
                ?>
                <a href="<?= $url_calendar ?>" target="_blank" class="btn btn-outline-primary w-100 mb-3" style="border-color:#4285F4;color:#4285F4;">
                    <i class="fab fa-google"></i> Agendar Recordatorio
                </a>

                <!-- FORMULARIO PARA COMPLETAR (Solo si está pendiente) -->
                <?php if ($solicitud['estado'] !== 'COMPLETADA' && ($_SESSION['user_id'] == $solicitud['asignado_id'] || isAdmin())): ?>
                    <div style="border-top:1px solid #eee;padding-top:20px;margin-top:10px;">
                        <h6 style="color:#1a2a6b;font-weight:800;font-size:13px;">Completar Solicitud</h6>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label" style="font-size:12px;">Archivo de respaldo *</label>
                                <input type="file" name="archivo" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.jpg,.png" required>
                            </div>
                            <button type="submit" name="completar" class="btn btn-success w-100 btn-sm">
                                <i class="fas fa-check"></i> Marcar como Completada
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>