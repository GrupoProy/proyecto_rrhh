<?php
// modulos/contratos/reportes.php - Reportes V3
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin() && ($_SESSION['user_unidad_codigo'] ?? '') !== 'DIRECCION')) {
    setAlert('Solo el Director/Admin/Dirección puede acceder a reportes', 'error');
    redirect('modulos/contratos/index.php');
}

$db = db();
$page_title = 'Reportes de Contratos';
$active = 'reportes';

$stats = ContratosHelper::getEstadisticas();

$tiempos_promedio = fetchAll("
    SELECT m.tipo,
        AVG(TIMESTAMPDIFF(HOUR, m.fecha, (
            SELECT MIN(fecha) FROM movimientos_contratos m2 
            WHERE m2.postulante_id = m.postulante_id AND m2.fecha > m.fecha
        ))) AS horas_promedio,
        COUNT(*) AS total
    FROM movimientos_contratos m
    GROUP BY m.tipo
    ORDER BY m.tipo
");

$por_unidad = fetchAll("
    SELECT ud.nombre AS unidad, COUNT(p.id) AS total
    FROM postulantes p
    INNER JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
    WHERE p.unidad_destino_id IS NOT NULL
    GROUP BY ud.id
    ORDER BY total DESC
    LIMIT 10
");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    .stat-reporte { background: white; border-radius: 14px; padding: 25px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.06); transition: all 0.3s; height: 100%; }
    .stat-reporte:hover { transform: translateY(-5px); box-shadow: 0 12px 30px rgba(139,0,0,0.15); }
    .stat-reporte .valor { font-size: 42px; font-weight: 800; line-height: 1; margin-bottom: 8px; letter-spacing: -1px; }
    .stat-reporte .label { font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 1px; font-weight: 700; }
    .barra-progreso { background: #f0ece7; border-radius: 10px; height: 10px; overflow: hidden; margin-top: 5px; }
    .barra-progreso .relleno { background: linear-gradient(90deg, #6B0000, #1A2A6C); height: 100%; border-radius: 10px; transition: width 0.8s ease; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;"><i class="fas fa-chart-bar"></i> Reportes y Estadísticas</h4>
                    <p style="color:#666;font-size:13px;margin:5px 0 0 0;">Análisis del flujo de contratos</p>
                </div>
                <div style="display:flex;gap:10px;">
                    <button onclick="abrirModalReporte()" class="btn btn-success btn-sm">
                        <i class="fas fa-file-pdf"></i> Reporte por Estado
                    </button>
                    <a href="<?= SITE_URL ?>modulos/contratos/index.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-reporte">
                <div class="valor" style="color:#1B5E20;"><?= $stats['finalizados'] ?></div>
                <div class="label">Finalizados</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-reporte">
                <div class="valor" style="color:#c9a84c;"><?= $stats['en_dgaa'] ?></div>
                <div class="label">En DGAA</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-reporte">
                <div class="valor" style="color:#1A2A6C;"><?= $stats['en_dotacion'] + $stats['aprobados_dotacion'] ?></div>
                <div class="label">En Dotación</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-reporte">
                <div class="valor" style="color:#dc3545;"><?= $stats['rechazados'] ?></div>
                <div class="label">Devueltos</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card-custom">
                <h6 style="color:#1a2a6b;margin-bottom:15px;font-weight:800;"><i class="fas fa-stopwatch"></i> Tiempos Promedio por Etapa</h6>
                <table class="table table-sm">
                    <thead><tr><th style="font-size:12px;">Etapa</th><th style="font-size:12px;">Horas Promedio</th><th style="font-size:12px;">Movimientos</th></tr></thead>
                    <tbody>
                        <?php foreach ($tiempos_promedio as $t): ?>
                            <?php if ($t['horas_promedio']): ?>
                                <tr>
                                    <td style="font-size:12px;"><?= htmlspecialchars($t['tipo']) ?></td>
                                    <td style="font-size:12px;"><strong><?= round($t['horas_promedio'], 1) ?> hrs</strong></td>
                                    <td style="font-size:12px;"><?= $t['total'] ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card-custom">
                <h6 style="color:#1a2a6b;margin-bottom:15px;font-weight:800;"><i class="fas fa-building"></i> Top 10 Unidades Destino</h6>
                <?php 
                $max = !empty($por_unidad) ? $por_unidad[0]['total'] : 1;
                foreach ($por_unidad as $u): 
                    $porcentaje = round(($u['total'] / $max) * 100, 1);
                ?>
                    <div style="margin-bottom:12px;">
                        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
                            <span><?= htmlspecialchars($u['unidad']) ?></span>
                            <strong><?= $u['total'] ?></strong>
                        </div>
                        <div class="barra-progreso"><div class="relleno" style="width:<?= $porcentaje ?>%;"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- MODAL REPORTE POR ESTADO -->
<div class="modal-overlay" id="modalReporte">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #1B5E20, #28a745);">
            <h5 style="color:white;margin:0;"><i class="fas fa-filter"></i> Generar Reporte por Estado</h5>
            <button class="close-modal" style="color:white;opacity:1;" onclick="cerrarModal('modalReporte')">&times;</button>
        </div>
        <form action="<?= SITE_URL ?>modulos/contratos/pdf_reporte_estado.php" method="GET" target="_blank">
            <div class="modal-body">
                <label class="form-label" style="font-weight:600;">Seleccione el Estado</label>
                <select name="estado" class="form-select" required>
                    <option value="">Todos los Estados</option>
                    <option value="REGISTRADO_DIRECCION_RRHH">Registrado Dir. RRHH</option>
                    <option value="DERIVADO_A_DOTACION">Derivado a Dotación</option>
                    <option value="EN_DOTACION">En Dotación</option>
                    <option value="APROBADO_DOTACION">Aprobado Dotación</option>
                    <option value="DEVUELTO_UNIDAD_ORIGEN">Devuelto</option>
                    <option value="DERIVADO_A_DGAA">Derivado a DGAA</option>
                    <option value="EN_DGAA">En DGAA</option>
                    <option value="FINALIZADO">Finalizado</option>
                </select>
                <div class="alert alert-info mt-3" style="font-size:12px;">
                    <i class="fas fa-info-circle"></i> Se generará un PDF con todos los contratos que se encuentren en el estado seleccionado.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalReporte')">Cancelar</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-file-pdf"></i> Generar PDF</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalReporte() {
    document.getElementById('modalReporte').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function cerrarModal(id) {
    document.getElementById(id).classList.remove('active');
    document.body.style.overflow = '';
}
</script>
<?php include_once '../../includes/footer.php'; ?>