<?php
// modulos/solicitudes/nueva.php - Crear Solicitud
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$puede_crear = (isDirector() || isAdmin() || $unidad_codigo === 'DIRECCION');

if (!isLoggedIn() || !$puede_crear) {
    redirect('login.php');
}

$db = db();
$page_title = 'Nueva Solicitud';
$active = 'solicitudes';

// Obtener usuarios para asignar
$usuarios = fetchAll("SELECT id, nombre_completo, cargo FROM usuarios WHERE activo = 1 AND id != ? ORDER BY nombre_completo", 
                     [$_SESSION['user_id']]);

// Variables para Google Calendar
$gcal_url = '';
$solicitud_creada = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = sanitize($_POST['titulo'] ?? '');
    $descripcion = sanitize($_POST['descripcion'] ?? '');
    $fecha_limite = $_POST['fecha_limite'] ?? '';
    $asignado_id = (int)($_POST['asignado_id'] ?? 0);
    
    if (empty($titulo) || empty($descripcion) || empty($fecha_limite) || !$asignado_id) {
        setAlert('Todos los campos son obligatorios', 'error');
    } else {
        query("
            INSERT INTO solicitudes (titulo, descripcion, fecha_limite, creador_id, asignado_id, estado)
            VALUES (?, ?, ?, ?, ?, 'PENDIENTE')
        ", [$titulo, $descripcion, $fecha_limite, $_SESSION['user_id'], $asignado_id]);
        
        // Generar el enlace para Google Calendar
        $titulo_gcal = urlencode('Solicitud: ' . $titulo);
        $desc_gcal = urlencode($descripcion . "\n\nSistema RRHH");
        $fecha_inicio = date('Ymd', strtotime($fecha_limite)) . 'T090000';
        $fecha_fin = date('Ymd', strtotime($fecha_limite)) . 'T100000';
        $gcal_url = "https://calendar.google.com/calendar/render?action=TEMPLATE&text={$titulo_gcal}&details={$desc_gcal}&dates={$fecha_inicio}/{$fecha_fin}";
        
        $solicitud_creada = true;
        setAlert('Solicitud creada exitosamente', 'success');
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
                    <i class="fas fa-plus" style="color:#800020;"></i> Nueva Solicitud
                </h4>
                <a href="<?= SITE_URL ?>modulos/solicitudes/index.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>

    <div class="card-custom" style="max-width:700px; margin: 0 auto;">
        <?php if ($solicitud_creada): ?>
            <!-- PANTALLA DE ÉXITO Y GOOGLE CALENDAR -->
            <div class="text-center" style="padding:30px;">
                <i class="fas fa-check-circle" style="font-size:64px;color:#28a745;margin-bottom:20px;"></i>
                <h5 style="color:#1A2A6B;font-weight:800;">¡Solicitud Creada Exitosamente!</h5>
                <p style="color:#666;margin-bottom:30px;">La tarea ha sido asignada. Para no olvidar la fecha límite, puedes agendarla en tu calendario:</p>
                
                <a href="<?= $gcal_url ?>" target="_blank" class="btn btn-primary-custom" style="background:#4285F4;border:none;padding:12px 25px;font-size:15px;">
                    <i class="fab fa-google"></i> Agendar en Google Calendar
                </a>
                
                <br><br>
                <a href="<?= SITE_URL ?>modulos/solicitudes/index.php" class="btn btn-secondary btn-sm mt-3">
                    Ir a Mis Solicitudes
                </a>
            </div>
        <?php else: ?>
            <!-- FORMULARIO NORMAL -->
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label" style="font-weight:600;">Título *</label>
                    <input type="text" name="titulo" class="form-control" required placeholder="Ej: Auditoría Interna 2026">
                </div>
                <div class="mb-3">
                    <label class="form-label" style="font-weight:600;">Descripción *</label>
                    <textarea name="descripcion" class="form-control" rows="4" required placeholder="Detalle de la solicitud..."></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" style="font-weight:600;">Asignar a *</label>
                        <select name="asignado_id" class="form-select select2" required>
                            <option value="">Seleccionar funcionario...</option>
                            <?php foreach ($usuarios as $u): ?>
                                <option value="<?= $u['id'] ?>"><?= sanitize($u['nombre_completo']) ?> (<?= sanitize($u['cargo']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" style="font-weight:600;">Fecha Límite *</label>
                        <input type="date" name="fecha_limite" class="form-control" required min="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="<?= SITE_URL ?>modulos/solicitudes/index.php" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary-custom">
                        <i class="fas fa-save"></i> Crear Solicitud
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.select2').select2({
        placeholder: 'Buscar funcionario...',
        allowClear: true,
        width: '100%'
    });
});
</script>

<?php include_once '../../includes/footer.php'; ?>