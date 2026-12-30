<?php
// index.php - Dashboard principal
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once 'config/database.php';
require_once 'includes/funciones.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$user_nombre = $_SESSION['user_nombre'];
$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';

// Redirigir a usuarios externos a su módulo
if (esUsuarioExterno()) {
    if ($unidad_codigo === 'OFICIALIA') {
        redirect('modulos/contratos/ingreso.php');
    } elseif ($unidad_codigo === 'LEGAL') {
        redirect('modulos/contratos/firma_contrato.php');
    }
}

$tipo_dashboard = DashboardHelper::getTipoDashboard();
$page_title = 'Dashboard';
$active = 'dashboard';

// Formatear fecha sin strftime (compatible PHP 8.1+)
$dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$fecha_actual = $dias[date('w')] . ', ' . date('d') . ' de ' . $meses[(int)date('n')] . ' de ' . date('Y');

include_once 'includes/header.php';
include_once 'includes/navbar.php';
?>

<!-- ESTILOS DEL DASHBOARD -->
<style>
    /* ============================================
       BANNER DE BIENVENIDA
       ============================================ */
    .welcome-banner {
        background: linear-gradient(135deg, #4A0000 0%, #8B0000 40%, #1A2A6C 100%);
        border-radius: 20px;
        padding: 35px 40px;
        color: white;
        margin-bottom: 30px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 15px 50px rgba(139, 0, 0, 0.3);
    }
    .welcome-banner::before {
        content: '';
        position: absolute;
        top: -80px; right: -80px;
        width: 300px; height: 300px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(201,168,76,0.15) 0%, transparent 70%);
    }
    .welcome-banner::after {
        content: '';
        position: absolute;
        bottom: -100px; left: -50px;
        width: 250px; height: 250px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
    }
    .welcome-banner .content { position: relative; z-index: 2; }
    .welcome-banner .saludo {
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 3px;
        opacity: 0.7;
        margin-bottom: 8px;
        font-weight: 600;
    }
    .welcome-banner h2 {
        font-size: 32px;
        font-weight: 800;
        margin: 0 0 8px 0;
        line-height: 1.2;
    }
    .welcome-banner h2 span { color: #C9A84C; }
    .welcome-banner p {
        opacity: 0.85;
        font-size: 15px;
        margin: 0 0 15px 0;
    }
    .welcome-banner .fecha {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255,255,255,0.15);
        backdrop-filter: blur(10px);
        padding: 8px 18px;
        border-radius: 30px;
        font-size: 13px;
        border: 1px solid rgba(255,255,255,0.2);
        font-weight: 500;
    }
    .welcome-banner .icono-decorativo {
        position: absolute;
        right: 40px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 120px;
        opacity: 0.08;
        z-index: 1;
    }

    /* ============================================
       STAT CARDS MODERNAS
       ============================================ */
    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        position: relative;
        overflow: hidden;
        height: 100%;
        border: none;
    }
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0;
        width: 5px; height: 100%;
        background: linear-gradient(180deg, #8B0000, #1A2A6C);
        transition: width 0.3s ease;
    }
    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(139, 0, 0, 0.15);
    }
    .stat-card:hover::before {
        width: 8px;
    }
    .stat-card .stat-icon {
        width: 55px;
        height: 55px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
        margin-bottom: 18px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
    .stat-card .stat-valor {
        font-size: 36px;
        font-weight: 800;
        color: #1A2A6C;
        line-height: 1;
        margin-bottom: 6px;
        letter-spacing: -1px;
    }
    .stat-card .stat-label {
        font-size: 12px;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
    }
    .stat-card .stat-extra {
        font-size: 12px;
        color: #999;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid #f0ece7;
    }

    /* ============================================
       MINI CARDS (Accesos Rápidos)
       ============================================ */
    .mini-card {
        background: white;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        display: flex;
        align-items: center;
        gap: 18px;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        text-decoration: none;
        color: inherit;
        height: 100%;
        border: 2px solid transparent;
    }
    .mini-card:hover {
        box-shadow: 0 12px 30px rgba(139, 0, 0, 0.12);
        transform: translateY(-5px);
        color: inherit;
        text-decoration: none;
        border-color: rgba(139, 0, 0, 0.1);
    }
    .mini-card .mini-icon {
        width: 55px;
        height: 55px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
        flex-shrink: 0;
        box-shadow: 0 6px 15px rgba(0,0,0,0.15);
    }
    .mini-card .mini-info h6 {
        margin: 0 0 4px 0;
        font-size: 15px;
        font-weight: 700;
        color: #1A2A6C;
    }
    .mini-card .mini-info p {
        margin: 0;
        font-size: 12px;
        color: #999;
    }

    /* ============================================
       SECTION TITLES
       ============================================ */
    .section-title {
        color: #1A2A6C;
        font-size: 17px;
        font-weight: 800;
        margin: 35px 0 20px 0;
        padding-bottom: 12px;
        border-bottom: 3px solid #f0ece7;
        display: flex;
        align-items: center;
        gap: 12px;
        position: relative;
    }
    .section-title::after {
        content: '';
        position: absolute;
        bottom: -3px; left: 0;
        width: 60px; height: 3px;
        background: linear-gradient(90deg, #8B0000, #C9A84C);
        border-radius: 3px;
    }
    .section-title i {
        color: #8B0000;
        font-size: 20px;
    }

    /* ============================================
       BANDEJA DE RECEPCIÓN
       ============================================ */
    .bandeja-item {
        background: linear-gradient(135deg, #fff8e1 0%, #fffbf0 100%);
        border-left: 5px solid #C9A84C;
        border-radius: 12px;
        padding: 18px 22px;
        margin-bottom: 12px;
        transition: all 0.3s ease;
        box-shadow: 0 2px 10px rgba(201, 168, 76, 0.1);
    }
    .bandeja-item:hover {
        transform: translateX(8px);
        box-shadow: 0 6px 20px rgba(201, 168, 76, 0.25);
    }
    .bandeja-item .info-principal {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }
    .bandeja-item .numero {
        font-weight: 800;
        color: #1A2A6C;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .bandeja-item .meta {
        font-size: 12px;
        color: #666;
        margin-top: 6px;
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }
    .bandeja-item .meta i { color: #8B0000; margin-right: 4px; }

    /* ============================================
       EMPTY STATE
       ============================================ */
    .empty-state {
        text-align: center;
        padding: 50px 30px;
        color: #999;
    }
    .empty-state i {
        font-size: 64px;
        opacity: 0.2;
        margin-bottom: 20px;
        display: block;
        color: #28a745;
    }
    .empty-state h5 {
        color: #28a745;
        font-weight: 700;
        margin-bottom: 8px;
    }

    /* ============================================
       RESPONSIVE
       ============================================ */
    @media (max-width: 768px) {
        .welcome-banner { padding: 25px; }
        .welcome-banner h2 { font-size: 22px; }
        .welcome-banner .icono-decorativo { display: none; }
        .stat-card .stat-valor { font-size: 28px; }
        .section-title { font-size: 15px; }
    }
</style>

<div class="main-content">

    <!-- ============================================ -->
    <!-- BANNER DE BIENVENIDA -->
    <!-- ============================================ -->
    <div class="welcome-banner">
        <div class="content">
            <div class="saludo">Bienvenido de nuevo</div>
            <h2><?= htmlspecialchars(explode(' ', $user_nombre)[0]) ?> <span>👋</span></h2>
            <p>
                <?php if ($tipo_dashboard === 'completo'): ?>
                    Panel de control general del sistema de seguimiento
                <?php elseif ($tipo_dashboard === 'unidad'): ?>
                    Panel de <?= htmlspecialchars($_SESSION['user_unidad_codigo'] ?? '') ?>
                <?php else: ?>
                    Bandeja de trabajo - <?= $unidad_codigo === 'OFICIALIA' ? 'Oficialía Mayor' : 'Legal' ?>
                <?php endif; ?>
            </p>
            <div class="fecha">
                <i class="fas fa-calendar-alt"></i>
                <?= $fecha_actual ?>
            </div>
        </div>
        <i class="fas fa-chart-line icono-decorativo"></i>
    </div>

    <!-- ============================================ -->
    <!-- DASHBOARD TIPO 1: COMPLETO -->
    <!-- ============================================ -->
    <?php if ($tipo_dashboard === 'completo'): ?>
        <?php $datos = DashboardHelper::getDatosCompleto(); ?>

        <div class="row g-4 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #6B0000, #8B0000);">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['solicitudes_pendientes'] ?></div>
                    <div class="stat-label">Solicitudes Pendientes</div>
                    <div class="stat-extra"><i class="fas fa-chart-pie"></i> de <?= $datos['total_solicitudes'] ?> totales</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #0D1B4A, #1A2A6C);">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['total_internas'] ?></div>
                    <div class="stat-label">Notas Internas</div>
                    <div class="stat-extra"><i class="fas fa-check-circle"></i> Total registradas</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #8B6914, #C9A84C);">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['total_externas'] ?></div>
                    <div class="stat-label">Notas Externas</div>
                    <div class="stat-extra"><i class="fas fa-check-circle"></i> Total registradas</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #1B5E20, #2E7D32);">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['total_memorandums'] ?></div>
                    <div class="stat-label">Memorandums</div>
                    <div class="stat-extra"><i class="fas fa-check-circle"></i> Total emitidos</div>
                </div>
            </div>
        </div>

        <!-- ESTADO DE CONTRATOS -->
                <!-- ESTADO DE CONTRATOS -->
        <div class="section-title"><i class="fas fa-file-contract"></i> Estado de Contratos</div>
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-2">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-valor" style="font-size: 28px; color: #6c757d;"><?= $datos['contratos']['direccion'] ?></div>
                    <div class="stat-label" style="font-size: 10px;">En Dirección RRHH</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-2">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-valor" style="font-size: 28px; color: #1A2A6C;"><?= $datos['contratos']['dotacion'] ?></div>
                    <div class="stat-label" style="font-size: 10px;">En Dotación</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-2">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-valor" style="font-size: 28px; color: #c9a84c;"><?= $datos['contratos']['dgaa'] ?></div>
                    <div class="stat-label" style="font-size: 10px;">En DGAA</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-2">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-valor" style="font-size: 28px; color: #28a745;"><?= $datos['contratos']['finalizados'] ?></div>
                    <div class="stat-label" style="font-size: 10px;">Finalizados</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-2">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-valor" style="font-size: 28px; color: #dc3545;"><?= $datos['contratos']['total'] - ($datos['contratos']['finalizados'] + $datos['contratos']['dgaa'] + $datos['contratos']['dotacion'] + $datos['contratos']['direccion']) ?></div>
                    <div class="stat-label" style="font-size: 10px;">Devueltos</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-2">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-valor" style="font-size: 28px; color: #8B0000;"><?= $datos['contratos']['total'] ?></div>
                    <div class="stat-label" style="font-size: 10px;">Total Trámites</div>
                </div>
            </div>
        </div>

        <!-- ACCESOS RÁPIDOS -->
        <div class="section-title"><i class="fas fa-bolt"></i> Accesos Rápidos</div>
        <div class="row g-3">
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/contratos/index.php" class="mini-card">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #6B0000, #8B0000);">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div class="mini-info">
                        <h6>Contratos</h6>
                        <p>Gestión completa</p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/cites/internas.php" class="mini-card">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #0D1B4A, #1A2A6C);">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="mini-info">
                        <h6>Notas Internas</h6>
                        <p>Cuaderno digital</p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/cites/externas.php" class="mini-card">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #8B6914, #C9A84C);">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="mini-info">
                        <h6>Notas Externas</h6>
                        <p>Cuaderno digital</p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/reportes/index.php" class="mini-card">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #1B5E20, #2E7D32);">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="mini-info">
                        <h6>Reportes</h6>
                        <p>PDF y Excel</p>
                    </div>
                </a>
            </div>
        </div>

        <!-- ESTADO DEL SISTEMA -->
        <div class="section-title"><i class="fas fa-server"></i> Estado del Sistema</div>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #00695C, #17a2b8); margin: 0 auto 15px;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-valor" style="font-size: 26px;"><?= $datos['usuarios_activos'] ?></div>
                    <div class="stat-label" style="font-size: 11px;">Usuarios Activos</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #1B5E20, #28a745); margin: 0 auto 15px;">
                        <i class="fas fa-signal"></i>
                    </div>
                    <div class="stat-valor" style="font-size: 26px;"><?= $datos['sesiones_activas'] ?></div>
                    <div class="stat-label" style="font-size: 11px;">Sesiones Activas</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card" style="text-align: center;">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #8B6914, #ffc107); margin: 0 auto 15px;">
                        <i class="fas fa-lock"></i>
                    </div>
                    <div class="stat-valor" style="font-size: 26px;"><?= fetchOne("SELECT COUNT(*) as total FROM usuarios WHERE bloqueo_cites = 1")['total'] ?? 0 ?></div>
                    <div class="stat-label" style="font-size: 11px;">Usuarios Bloqueados</div>
                </div>
            </div>
        </div>

    <!-- ============================================ -->
    <!-- DASHBOARD TIPO 2,3,4: UNIDAD -->
    <!-- ============================================ -->
    <?php elseif ($tipo_dashboard === 'unidad'): ?>
        <?php $datos = DashboardHelper::getDatosUnidad(); ?>
        
        <div class="row g-4 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #6B0000, #8B0000);">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['solicitudes_pendientes'] ?></div>
                    <div class="stat-label">Solicitudes Pendientes</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #0D1B4A, #1A2A6C);">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['mis_solicitudes'] ?></div>
                    <div class="stat-label">Mis Solicitudes Totales</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #8B6914, #C9A84C);">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['total_internas'] ?></div>
                    <div class="stat-label">Notas Internas</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #1B5E20, #2E7D32);">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['total_externas'] ?></div>
                    <div class="stat-label">Notas Externas</div>
                </div>
            </div>
        </div>

        <div class="section-title"><i class="fas fa-bolt"></i> Accesos Rápidos</div>
        <div class="row g-3">
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/solicitudes/index.php" class="mini-card">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #6B0000, #8B0000);">
                        <i class="fas fa-file-signature"></i>
                    </div>
                    <div class="mini-info">
                        <h6>Solicitudes</h6>
                        <p>Ver mis tareas</p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/cites/internas.php" class="mini-card">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #0D1B4A, #1A2A6C);">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="mini-info">
                        <h6>Notas Internas</h6>
                        <p>Último #<?= $datos['ultimo_interno'] ?></p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/cites/externas.php" class="mini-card">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #8B6914, #C9A84C);">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="mini-info">
                        <h6>Notas Externas</h6>
                        <p>Último #<?= $datos['ultimo_externo'] ?></p>
                    </div>
                </a>
            </div>
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/reportes/index.php" class="mini-card">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #1B5E20, #2E7D32);">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <div class="mini-info">
                        <h6>Reportes</h6>
                        <p>Descargar</p>
                    </div>
                </a>
            </div>
        </div>

    <!-- ============================================ -->
    <!-- DASHBOARD TIPO 5,6: USUARIOS EXTERNOS -->
    <!-- ============================================ -->
    <?php else: ?>
        <?php $datos = DashboardHelper::getDatosExterno(); ?>
        
        <div class="section-title"><i class="fas fa-chart-bar"></i> Mis Estadísticas</div>
        <div class="row g-4 mb-4">
            <?php if ($unidad_codigo === 'OFICIALIA'): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #0D1B4A, #1A2A6C);">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <div class="stat-valor"><?= $datos['registrados_hoy'] ?? 0 ?></div>
                        <div class="stat-label">Registrados Hoy</div>
                        <div class="stat-extra">Total: <?= $datos['total_registrados'] ?? 0 ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-md-6 col-lg-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #8B6914, #C9A84C);">
                            <i class="fas fa-file-signature"></i>
                        </div>
                        <div class="stat-valor"><?= $datos['contratos_firmados_hoy'] ?? 0 ?></div>
                        <div class="stat-label">Firmados Hoy</div>
                        <div class="stat-extra">Total: <?= $datos['total_firmados'] ?? 0 ?></div>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="col-md-6 col-lg-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #8B6914, #ffc107);">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <div class="stat-valor"><?= $datos['pendientes_recibir'] ?? 0 ?></div>
                    <div class="stat-label">Pendientes de Recepcionar</div>
                </div>
            </div>
            <?php if ($unidad_codigo === 'OFICIALIA'): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: linear-gradient(135deg, #1B5E20, #2E7D32);">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                        <div class="stat-valor"><?= $datos['pendientes_derivar'] ?? 0 ?></div>
                        <div class="stat-label">Pendientes de Derivar</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="section-title"><i class="fas fa-inbox"></i> Bandeja de Recepción</div>
        <?php if (empty($datos['listas_pendientes'])): ?>
            <div class="card-custom">
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h5>¡Bandeja limpia!</h5>
                    <p>No tienes listas pendientes de recepcionar.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card-custom">
                <?php foreach ($datos['listas_pendientes'] as $lista): ?>
                    <div class="bandeja-item">
                        <div class="info-principal">
                            <div>
                                <div class="numero">
                                    <i class="fas fa-file-alt"></i>
                                    <?= htmlspecialchars($lista['numero_lista']) ?>
                                </div>
                                <div class="meta">
                                    <span><i class="fas fa-user"></i> Derivado por: <strong><?= htmlspecialchars($lista['derivado_por_nombre']) ?></strong></span>
                                    <span><i class="fas fa-clock"></i> <?= formatDateTime($lista['fecha_derivacion']) ?></span>
                                </div>
                            </div>
                            <div>
                                <a href="<?= SITE_URL ?>modulos/contratos/<?= $unidad_codigo === 'OFICIALIA' ? 'ingreso' : 'firma_contrato' ?>.php"
                                   class="btn btn-primary-custom btn-sm">
                                    <i class="fas fa-check"></i> Recepcionar
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="row g-3 mt-4">
            <div class="col-12">
                <a href="<?= SITE_URL ?>modulos/contratos/<?= $unidad_codigo === 'OFICIALIA' ? 'ingreso' : 'firma_contrato' ?>.php"
                   class="mini-card" style="padding: 30px;">
                    <div class="mini-icon" style="background: linear-gradient(135deg, #6B0000, #8B0000); width: 70px; height: 70px; font-size: 32px;">
                        <i class="fas fa-file-contract"></i>
                    </div>
                    <div class="mini-info">
                        <h6 style="font-size: 20px;">Ir a mi Bandeja de Trabajo</h6>
                        <p style="font-size: 14px;">
                            <?= $unidad_codigo === 'OFICIALIA' ? 'Gestionar registro de postulantes' : 'Gestionar firma de contratos' ?>
                        </p>
                    </div>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include_once 'includes/footer.php'; ?>