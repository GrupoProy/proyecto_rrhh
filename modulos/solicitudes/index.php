<?php
// modulos/solicitudes/index.php - Listado de Solicitudes
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$db = db();
$page_title = 'Solicitudes';
$active = 'solicitudes';

$user_id = $_SESSION['user_id'];
$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';

// Permiso para crear: Director, Admin o cualquiera de la Dirección de RRHH
$puede_crear = (isDirector() || isAdmin() || $unidad_codigo === 'DIRECCION');

// Obtener solicitudes del usuario
$solicitudes = fetchAll("
    SELECT s.*, 
           u.nombre_completo as asignado_nombre,
           c.nombre_completo as creador_nombre
    FROM solicitudes s
    LEFT JOIN usuarios u ON s.asignado_id = u.id
    LEFT JOIN usuarios c ON s.creador_id = c.id
    WHERE s.asignado_id = ? OR s.creador_id = ?
    ORDER BY s.fecha_creacion DESC
", [$user_id, $user_id]);

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-file-signature" style="color:#800020;"></i> Mis Solicitudes
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">Gestión de tareas y solicitudes de auditoría/reportes</p>
                </div>
                <?php if ($puede_crear): ?>
                    <a href="<?= SITE_URL ?>modulos/solicitudes/nueva.php" class="btn btn-primary-custom btn-sm">
                        <i class="fas fa-plus"></i> Nueva Solicitud
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card-custom">
        <div class="tabla-contratos-container">
            <table class="tabla-contratos" style="width:100%;">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Asignado a</th>
                        <th>Fecha Límite</th>
                        <th>Tiempo Restante</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($solicitudes)): ?>
                        <tr><td colspan="6" class="text-center text-muted" style="padding:30px;">No hay solicitudes registradas</td></tr>
                    <?php else: ?>
                        <?php foreach ($solicitudes as $s): ?>
                            <?php 
                                // Cálculo de tiempo
                                $fecha_limite = new DateTime($s['fecha_limite']);
                                $hoy = new DateTime(date('Y-m-d'));
                                $diferencia = $hoy->diff($fecha_limite);
                                $dias_restantes = (int)$diferencia->format('%r%a');
                                
                                $texto_tiempo = '';
                                $color_tiempo = '';
                                
                                if ($s['estado'] === 'COMPLETADA') {
                                    $texto_tiempo = 'Completada';
                                    $color_tiempo = '#28a745';
                                } elseif ($dias_restantes < 0) {
                                    $texto_tiempo = 'Vencida hace ' . abs($dias_restantes) . ' días';
                                    $color_tiempo = '#dc3545';
                                } elseif ($dias_restantes == 0) {
                                    $texto_tiempo = 'Vence HOY';
                                    $color_tiempo = '#ffc107';
                                } else {
                                    $texto_tiempo = 'Quedan ' . $dias_restantes . ' días';
                                    $color_tiempo = $dias_restantes <= 3 ? '#ffc107' : '#17a2b8';
                                }
                            ?>
                            <tr>
                                <td><strong><?= sanitize($s['titulo']) ?></strong></td>
                                <td><?= sanitize($s['asignado_nombre'] ?? 'N/A') ?></td>
                                <td><?= formatDate($s['fecha_limite']) ?></td>
                                <td>
                                    <span style="color:<?= $color_tiempo ?>;font-weight:700;font-size:11px;">
                                        <i class="fas fa-clock"></i> <?= $texto_tiempo ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($s['estado'] === 'PENDIENTE'): ?>
                                        <span class="badge bg-warning text-dark">PENDIENTE</span>
                                    <?php elseif ($s['estado'] === 'EN_PROCESO'): ?>
                                        <span class="badge bg-info">EN PROCESO</span>
                                    <?php elseif ($s['estado'] === 'COMPLETADA'): ?>
                                        <span class="badge bg-success">COMPLETADA</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">VENCIDA</span>
                                    <?php endif; ?>
                                </td>
                                <td style="display:flex;gap:5px;">
                                    <a href="<?= SITE_URL ?>modulos/solicitudes/detalle.php?id=<?= $s['id'] ?>&token=<?= generarToken($s['id'], 'solicitud') ?>" class="btn btn-info btn-sm" title="Ver Detalle">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <?php 
                                    // Generar enlace a Google Calendar
                                    $titulo_gcal = urlencode('Solicitud: ' . $s['titulo']);
                                    $desc_gcal = urlencode($s['descripcion']);
                                    $fecha_inicio = date('Ymd', strtotime($s['fecha_limite'])) . 'T090000';
                                    $fecha_fin = date('Ymd', strtotime($s['fecha_limite'])) . 'T100000';
                                    $url_calendar = "https://calendar.google.com/calendar/render?action=TEMPLATE&text={$titulo_gcal}&details={$desc_gcal}&dates={$fecha_inicio}/{$fecha_fin}";
                                    ?>
                                    <a href="<?= $url_calendar ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Agendar en Google Calendar">
                                        <i class="fab fa-google"></i>
                                    </a>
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