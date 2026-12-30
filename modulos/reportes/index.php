<?php
// modulos/reportes/index.php - Panel de Reportes (Accesos Directos)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) {
    setAlert('No tiene permisos para acceder a los reportes', 'error');
    redirect('');
}

$db = db();
$page_title = 'Centro de Reportes';
$active = 'reportes';

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    .reporte-card { background: white; border-radius: 14px; padding: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); transition: all 0.4s; height: 100%; border-top: 5px solid #8B0000; text-align: center; }
    .reporte-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(139,0,0,0.15); }
    .reporte-card .icon-grande { font-size: 40px; color: #8B0000; margin-bottom: 15px; opacity: 0.9; }
    .reporte-card h5 { font-weight: 800; color: #1A2A6B; margin-bottom: 10px; font-size: 15px; }
    .reporte-card p { color: #666; font-size: 12px; margin-bottom: 20px; min-height: 35px; }
    .reporte-card .btn-generar { width: 100%; padding: 10px; font-size: 13px; font-weight: 600; border-radius: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12 text-center">
            <h3 style="color:#1a2a6b;margin:0;font-weight:800;"><i class="fas fa-chart-pie" style="color:#800020;"></i> Centro de Reportes</h3>
            <p style="color:#666;margin-top:10px;font-size:14px;">Genere reportes consolidados de todos los módulos del sistema.</p>
        </div>
    </div>

    <div class="row g-4 mt-2">
        <!-- 1. Resumen Global -->
        <div class="col-md-6 col-lg-4">
            <div class="reporte-card">
                <i class="fas fa-file-alt icon-grande"></i>
                <h5>Resumen Global</h5>
                <p>Estado general de todos los módulos del sistema.</p>
                <a href="pdf_global.php" target="_blank" class="btn btn-primary-custom btn-generar">
                    <i class="fas fa-file-pdf"></i> Generar PDF Global
                </a>
            </div>
        </div>

        <!-- 2. Contratos: General (Alfabético) -->
        <div class="col-md-6 col-lg-4">
            <div class="reporte-card" style="border-top-color: #1A2A6C;">
                <i class="fas fa-file-contract icon-grande" style="color: #1A2A6C;"></i>
                <h5>Contratos (General)</h5>
                <p>Listado completo de contratos ordenado alfabéticamente.</p>
                <a href="pdf_contratos_general.php" target="_blank" class="btn btn-primary-custom btn-generar" style="background:#1A2A6C;">
                    <i class="fas fa-file-pdf"></i> Generar PDF
                </a>
            </div>
        </div>

        <!-- 3. Contratos: Por Senador -->
        <div class="col-md-6 col-lg-4">
            <div class="reporte-card" style="border-top-color: #17a2b8;">
                <i class="fas fa-user-tie icon-grande" style="color: #17a2b8;"></i>
                <h5>Contratos por Senador</h5>
                <p>Listado de contratos agrupados por el senador solicitante.</p>
                <a href="pdf_contratos_senador.php" target="_blank" class="btn btn-primary-custom btn-generar" style="background:#17a2b8;">
                    <i class="fas fa-file-pdf"></i> Generar PDF
                </a>
            </div>
        </div>

        <!-- 4. Contratos: Por Fechas/Listas -->
        <div class="col-md-6 col-lg-4">
            <div class="reporte-card" style="border-top-color: #c9a84c;">
                <i class="fas fa-calendar-alt icon-grande" style="color: #c9a84c;"></i>
                <h5>Contratos por Fechas y Listas</h5>
                <p>Listado de contratos agrupados por fecha de derivación.</p>
                <a href="pdf_contratos_fechas.php" target="_blank" class="btn btn-primary-custom btn-generar" style="background:#c9a84c; color:#333;">
                    <i class="fas fa-file-pdf"></i> Generar PDF
                </a>
            </div>
        </div>

        <!-- 5. Reporte de CITES -->
        <div class="col-md-6 col-lg-4">
            <div class="reporte-card" style="border-top-color: #28a745;">
                <i class="fas fa-envelope-open-text icon-grande" style="color: #28a745;"></i>
                <h5>Reporte de CITES</h5>
                <p>Listado completo de Notas Internas y Externas.</p>
                <a href="pdf_cites.php" target="_blank" class="btn btn-primary-custom btn-generar" style="background:#28a745;">
                    <i class="fas fa-file-pdf"></i> Generar PDF
                </a>
            </div>
        </div>

        <!-- 6. Reporte de Correspondencia -->
        <div class="col-md-6 col-lg-4">
            <div class="reporte-card" style="border-top-color: #6f42c1;">
                <i class="fas fa-mail-bulk icon-grande" style="color: #6f42c1;"></i>
                <h5>Reporte de Correspondencia</h5>
                <p>Estadísticas de envíos, recepciones y estados de la correspondencia.</p>
                <a href="pdf_correspondencia.php" target="_blank" class="btn btn-primary-custom btn-generar" style="background:#6f42c1;">
                    <i class="fas fa-file-pdf"></i> Generar PDF
                </a>
            </div>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>