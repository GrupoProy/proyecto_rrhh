<?php
// modulos/contratos/index.php - Panel principal V3 (4 pasos)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// ============================================
// PERMISOS V3
// ============================================
$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$cargo = $_SESSION['user_cargo'] ?? '';
$es_dotacion = (strpos(strtolower($cargo), 'dotacion') !== false);
$es_direccion = ($unidad_codigo === 'DIRECCION');

if (!isAdmin() && !isDirector() && !$es_dotacion && !$es_direccion) {
    setAlert('No tiene permisos para acceder a este módulo', 'error');
    redirect('');
}

$db = db();
$page_title = 'Contratos';
$active = 'contratos';

$stats = ContratosHelper::getEstadisticas();
$listas_pendientes = ContratosHelper::getListasPendientesRecepcion();

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    .paso-card {
        background: white; border-radius: 14px; padding: 22px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        height: 100%; border-left: 5px solid #8B0000;
        text-decoration: none; color: inherit; display: block;
        position: relative; overflow: hidden;
    }
    .paso-card:hover { transform: translateY(-8px); box-shadow: 0 15px 35px rgba(139,0,0,0.15); color: inherit; text-decoration: none; }
    .paso-card .paso-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
    .paso-card .paso-numero { width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #6B0000, #8B0000); color: white; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 800; box-shadow: 0 5px 15px rgba(139,0,0,0.3); }
    .paso-card .paso-contador { font-size: 32px; font-weight: 800; color: #1A2A6C; line-height: 1; letter-spacing: -1px; }
    .paso-card .paso-nombre { font-size: 15px; font-weight: 700; color: #1A2A6C; margin-bottom: 6px; }
    .paso-card .paso-desc { font-size: 12px; color: #666; margin-bottom: 12px; line-height: 1.4; }
    .paso-card .paso-badge { display: inline-block; font-size: 10px; padding: 4px 12px; border-radius: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    .paso-card.paso-dir { border-left-color: #6c757d; }
    .paso-card.paso-dir .paso-numero { background: linear-gradient(135deg, #4a4a4a, #6c757d); }
    .paso-card.paso-dot { border-left-color: #1A2A6C; }
    .paso-card.paso-dot .paso-numero { background: linear-gradient(135deg, #0D1B4A, #1A2A6C); }
    .paso-card.paso-dgaa { border-left-color: #c9a84c; }
    .paso-card.paso-dgaa .paso-numero { background: linear-gradient(135deg, #8B6914, #c9a84c); }
    .paso-card.paso-dic { border-left-color: #28a745; }
    .paso-card.paso-dic .paso-numero { background: linear-gradient(135deg, #1B5E20, #28a745); }
    .paso-card.paso-rechazado { border-left-color: #dc3545; }
    .paso-card.paso-rechazado .paso-numero { background: linear-gradient(135deg, #7F0000, #dc3545); }

    .bandeja-card {
        background: linear-gradient(135deg, #fff8e1 0%, #fffbf0 100%);
        border-left: 5px solid #ffc107; border-radius: 12px;
        padding: 18px 22px; margin-bottom: 12px;
        display: flex; justify-content: space-between; align-items: center;
        flex-wrap: wrap; gap: 12px;
    }
    .stat-total { background: linear-gradient(135deg, #4A0000, #8B0000); color: white; border-radius: 14px; padding: 30px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; box-shadow: 0 10px 30px rgba(139, 0, 0, 0.3); position: relative; overflow: hidden; }
    .stat-total .numero { font-size: 48px; font-weight: 800; line-height: 1; letter-spacing: -2px; }
    .stat-total .label { font-size: 13px; text-transform: uppercase; letter-spacing: 2px; opacity: 0.8; margin-top: 5px; font-weight: 600; }
    .stat-total .icon { font-size: 80px; opacity: 0.15; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-file-contract" style="color:#800020;"></i>
                        Módulo de Contratos
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">Gestión del flujo de contratación — Dirección RRHH → Dotación → DGAA → Kardex</p>
                </div>
                <div style="display:flex;gap:10px;">
                    <a href="<?= SITE_URL ?>modulos/contratos/consulta.php" class="btn btn-info btn-sm">
                        <i class="fas fa-search"></i> Consulta
                    </a>
                    <?php if (isAdmin() || isDirector() || $es_direccion): ?>
                        <a href="<?= SITE_URL ?>modulos/contratos/reportes.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-chart-bar"></i> Reportes
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($listas_pendientes)): ?>
        <div class="card-custom" style="background:#fff8e1;border:2px solid #ffc107;margin-bottom:25px;">
            <h6 style="color:#8B6914;margin-bottom:15px;font-weight:700;">
                <i class="fas fa-inbox"></i> Tienes <?= count($listas_pendientes) ?> lista(s) pendiente(s) de recepcionar
            </h6>
            <?php foreach ($listas_pendientes as $lista): ?>
                <div class="bandeja-card">
                    <div>
                        <div style="font-size:16px;font-weight:700;color:#1A2A6C;">
                            <i class="fas fa-file-alt"></i> <?= htmlspecialchars($lista['numero_lista']) ?>
                        </div>
                        <div style="font-size:12px;color:#666;display:flex;gap:15px;flex-wrap:wrap;margin-top:4px;">
                            <span><i class="fas fa-user"></i> Derivado por: <strong><?= htmlspecialchars($lista['derivado_por_nombre']) ?></strong></span>
                            <span><i class="fas fa-clock"></i> <?= formatDateTime($lista['fecha_derivacion']) ?></span>
                            <span><i class="fas fa-users"></i> <?= $lista['total_postulantes'] ?> postulante(s)</span>
                        </div>
                    </div>
                    <form method="POST" action="<?= SITE_URL ?>modulos/contratos/recepcionar.php" style="margin:0;">
                        <input type="hidden" name="lista_id" value="<?= $lista['id'] ?>">
                        <input type="hidden" name="accion" value="confirmar">
                        <button type="submit" class="btn btn-primary-custom btn-sm">
                            <i class="fas fa-check"></i> Recepcionar
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="stat-total">
        <div>
            <div class="numero"><?= $stats['total'] ?></div>
            <div class="label">Trámites Totales</div>
        </div>
        <i class="fas fa-file-contract icon"></i>
    </div>

    <h5 style="color:#1a2a6b;margin-bottom:18px;font-weight:800;">
        <i class="fas fa-tasks"></i> Flujo de Contratación
    </h5>
    <div class="row g-3">

        <!-- PASO 1: Dirección RRHH -->
        <div class="col-md-6 col-lg-3">
            <a href="<?= SITE_URL ?>modulos/contratos/registro_direccion.php" class="paso-card paso-dir">
                <div class="paso-header">
                    <div class="paso-numero">1</div>
                    <div class="paso-contador"><?= $stats['direccion_rrhh'] ?></div>
                </div>
                <div class="paso-nombre">Registro Dir. RRHH</div>
                <div class="paso-desc">Registrar postulantes y derivar a Dotación</div>
                <span class="paso-badge" style="background:#6c757d;color:white;">DIRECCIÓN RRHH</span>
            </a>
        </div>

        <!-- PASO 2: Dotación (Evaluación) -->
        <div class="col-md-6 col-lg-3">
            <a href="<?= SITE_URL ?>modulos/contratos/revision.php" class="paso-card paso-dot">
                <div class="paso-header">
                    <div class="paso-numero">2</div>
                    <div class="paso-contador"><?= $stats['en_dotacion'] + $stats['derivados_dotacion'] ?></div>
                </div>
                <div class="paso-nombre">Evaluación Dotación</div>
                <div class="paso-desc">Revisar, aprobar o rechazar postulantes</div>
                <span class="paso-badge" style="background:#1A2A6C;color:white;">RRHH - DOTACIÓN</span>
            </a>
        </div>

        <!-- PASO 3: Derivación a DGAA -->
        <div class="col-md-6 col-lg-3">
            <a href="<?= SITE_URL ?>modulos/contratos/derivacion.php" class="paso-card paso-dgaa">
                <div class="paso-header">
                    <div class="paso-numero">3</div>
                    <div class="paso-contador"><?= $stats['aprobados_dotacion'] ?></div>
                </div>
                <div class="paso-nombre">Derivación a DGAA</div>
                <div class="paso-desc">Completar datos y derivar a DGAA</div>
                <span class="paso-badge" style="background:#c9a84c;color:#333;">DOTACIÓN → DGAA</span>
            </a>
        </div>

        <!-- PASO 4: N° DIC + Kardex -->
        <div class="col-md-6 col-lg-3">
            <a href="<?= SITE_URL ?>modulos/contratos/contratos.php" class="paso-card paso-dic">
                <div class="paso-header">
                    <div class="paso-numero">4</div>
                    <div class="paso-contador"><?= $stats['en_dgaa'] ?></div>
                </div>
                <div class="paso-nombre">N° DIC y Kardex</div>
                <div class="paso-desc">Asignar N° DIC y derivar a Planillas/Kardex</div>
                <span class="paso-badge" style="background:#28a745;color:white;">DIRECCIÓN RRHH</span>
            </a>
        </div>

        <!-- Devueltos -->
        <?php if ($stats['rechazados'] > 0): ?>
            <div class="col-md-6 col-lg-3">
                <a href="<?= SITE_URL ?>modulos/contratos/consulta.php?estado=DEVUELTO_UNIDAD_ORIGEN" class="paso-card paso-rechazado">
                    <div class="paso-header">
                        <div class="paso-numero">!</div>
                        <div class="paso-contador" style="color:#dc3545;"><?= $stats['rechazados'] ?></div>
                    </div>
                    <div class="paso-nombre">Devueltos</div>
                    <div class="paso-desc">Trámites rechazados pendientes de subsanar</div>
                    <span class="paso-badge" style="background:#dc3545;color:white;">ATENCIÓN</span>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Reportes rápidos -->
    <h5 style="color:#1a2a6b;margin: 30px 0 18px 0;font-weight:800;">
        <i class="fas fa-chart-line"></i> Reportes Rápidos
    </h5>
    <div class="row g-3">
        <div class="col-md-4">
            <a href="<?= SITE_URL ?>modulos/contratos/consulta.php" class="card-custom" style="text-decoration:none;color:inherit;display:block;">
                <div style="display:flex;align-items:center;gap:15px;">
                    <i class="fas fa-search" style="font-size:36px;color:#1A2A6C;"></i>
                    <div>
                        <div style="font-weight:700;color:#1A2A6b;font-size:15px;">Consulta General</div>
                        <div style="font-size:12px;color:#666;">Buscar trámites</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="<?= SITE_URL ?>modulos/contratos/contratos.php" class="card-custom" style="text-decoration:none;color:inherit;display:block;">
                <div style="display:flex;align-items:center;gap:15px;">
                    <i class="fas fa-hashtag" style="font-size:36px;color:#28a745;"></i>
                    <div>
                        <div style="font-weight:700;color:#1A2A6b;font-size:15px;">Asignar N° DIC</div>
                        <div style="font-size:12px;color:#666;">Contratos en DGAA</div>
                    </div>
                </div>
            </a>
        </div>
        <?php if (isAdmin() || isDirector() || $es_direccion): ?>
        <div class="col-md-4">
            <a href="<?= SITE_URL ?>modulos/contratos/reportes.php" class="card-custom" style="text-decoration:none;color:inherit;display:block;">
                <div style="display:flex;align-items:center;gap:15px;">
                    <i class="fas fa-chart-bar" style="font-size:36px;color:#c9a84c;"></i>
                    <div>
                        <div style="font-weight:700;color:#1A2A6b;font-size:15px;">Reportes Detallados</div>
                        <div style="font-size:12px;color:#666;">Estadísticas y tiempos</div>
                    </div>
                </div>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>