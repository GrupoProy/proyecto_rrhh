<?php
// modulos/contratos/consulta.php - Consulta General (V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

// ============================================
// PERMISOS
// ============================================
$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$user_cargo = strtolower($_SESSION['user_cargo'] ?? '');
$es_dotacion = (strpos($user_cargo, 'dotacion') !== false);
$es_kardex = (strpos($user_cargo, 'kardex') !== false);
$es_planillas = (strpos($user_cargo, 'planillas') !== false);
$es_direccion = ($unidad_codigo === 'DIRECCION' || isAdmin() || isDirector());

if (!$es_direccion && !$es_dotacion && !$es_kardex && !$es_planillas) { // ✅ AGREGAR AQUÍ
    setAlert('No tiene permisos para acceder a este módulo.', 'error');
    redirect('');
}

// ✅ SOLO ESTOS PUEDEN VER EL BOTÓN DE LA LUPA
$puede_ver_detalle = ($es_direccion || $es_dotacion);

$db = db();
$page_title = 'Consulta General';
$active = 'consulta_contratos';

$filtro_estado = $_GET['estado'] ?? '';
$filtro_busqueda = $_GET['busqueda'] ?? '';
$filtro_fecha_desde = $_GET['fecha_desde'] ?? '';
$filtro_fecha_hasta = $_GET['fecha_hasta'] ?? '';
$tipo_fecha = $_GET['tipo_fecha'] ?? 'fecha_inicio'; // ✅ NUEVO FILTRO

$sql = "SELECT p.*, 
               s.nombre_completo AS senador_nombre,
               ud.nombre AS unidad_destino_nombre,
               (SELECT lcp.nro_dic 
                FROM lista_contratos_postulantes lcp 
                WHERE lcp.postulante_id = p.id AND lcp.nro_dic IS NOT NULL 
                LIMIT 1) AS nro_dic
        FROM postulantes p
        LEFT JOIN senadores s ON p.senador_id = s.id
        LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
        WHERE 1=1";
$params = [];

if ($filtro_estado) { $sql .= " AND p.estado = ?"; $params[] = $filtro_estado; }
if ($filtro_busqueda) {
    $sql .= " AND (p.nombre_completo LIKE ? OR p.ci LIKE ? OR p.numero_ofma LIKE ?)";
    $params[] = "%$filtro_busqueda%"; $params[] = "%$filtro_busqueda%"; $params[] = "%$filtro_busqueda%";
}

// ✅ FILTRO DINÁMICO DE FECHAS
if ($filtro_fecha_desde) { 
    $sql .= " AND DATE(p.{$tipo_fecha}) >= DATE(?)"; 
    $params[] = $filtro_fecha_desde; 
}
if ($filtro_fecha_hasta) { 
    $sql .= " AND DATE(p.{$tipo_fecha}) <= DATE(?)"; 
    $params[] = $filtro_fecha_hasta; 
}

$sql .= " ORDER BY p.fecha_ingreso DESC LIMIT 500";

$postulantes = fetchAll($sql, $params);

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    .tabla-consulta-container { max-height: calc(100vh - 340px); overflow: auto; border-radius: 10px; border: 1px solid #e0e0e0; background: white; }
    .tabla-consulta { width: 100%; border-collapse: collapse; font-size: 11px; white-space: nowrap; }
    .tabla-consulta thead th { position: sticky; top: 0; z-index: 100; background: linear-gradient(135deg, #6B0000, #8B0000) !important; color: white !important; padding: 10px; text-align: left; font-size: 10px; font-weight: 700; }
    .tabla-consulta tbody td { padding: 7px 10px; border-bottom: 1px solid #f0ece7; }
    .tabla-consulta tbody tr:hover { background: rgba(201, 168, 76, 0.08); }
    .tabla-consulta td.celda-unidad { white-space: normal !important; word-wrap: break-word; max-width: 200px; min-width: 180px; font-size: 10px; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;"><i class="fas fa-search"></i> Consulta General de Contratos</h4>
                </div>
                <div style="display:flex;gap:10px;">
                     <?php if ($puede_ver_detalle): ?>
                    <a href="<?= SITE_URL ?>modulos/contratos/pdf_reporte_estado.php?<?= http_build_query($_GET) ?>" target="_blank" class="btn btn-primary-custom btn-sm">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </a>        
                        <?php endif; ?>
                    <a href="<?= SITE_URL ?><?= ($es_kardex || $es_planillas) ? '' : 'modulos/contratos/index.php' ?>" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card-custom mb-3">
        <form method="GET" class="row g-2">
            <div class="col-md-3">
                <label style="font-size:0.75rem;font-weight:600;">Búsqueda</label>
                <input type="text" name="busqueda" class="form-control form-control-sm" placeholder="Nombre, CI, N° OFMA..." value="<?= htmlspecialchars($filtro_busqueda) ?>">
            </div>
            <div class="col-md-2">
                <label style="font-size:0.75rem;font-weight:600;">Estado</label>
                <select name="estado" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="REGISTRADO_DIRECCION_RRHH" <?= $filtro_estado == 'REGISTRADO_DIRECCION_RRHH' ? 'selected' : '' ?>>Registrado Dir. RRHH</option>
                    <option value="DERIVADO_A_DOTACION" <?= $filtro_estado == 'DERIVADO_A_DOTACION' ? 'selected' : '' ?>>Derivado a Dotación</option>
                    <option value="EN_DOTACION" <?= $filtro_estado == 'EN_DOTACION' ? 'selected' : '' ?>>En Dotación</option>
                    <option value="APROBADO_DOTACION" <?= $filtro_estado == 'APROBADO_DOTACION' ? 'selected' : '' ?>>Aprobado Dotación</option>
                    <option value="DEVUELTO_UNIDAD_ORIGEN" <?= $filtro_estado == 'DEVUELTO_UNIDAD_ORIGEN' ? 'selected' : '' ?>>Devuelto</option>
                    <option value="DERIVADO_A_DGAA" <?= $filtro_estado == 'DERIVADO_A_DGAA' ? 'selected' : '' ?>>Derivado a DGAA</option>
                    <option value="EN_DGAA" <?= $filtro_estado == 'EN_DGAA' ? 'selected' : '' ?>>En DGAA</option>
                    <option value="FINALIZADO" <?= $filtro_estado == 'FINALIZADO' ? 'selected' : '' ?>>Finalizado</option>
                </select>
            </div>
            
            <!-- ✅ SELECTOR DE TIPO DE FECHA -->
            <div class="col-md-2">
                <label style="font-size:0.75rem;font-weight:600;">Filtrar Fechas Por:</label>
                <select name="tipo_fecha" class="form-select form-select-sm">
                    <option value="fecha_inicio" <?= $tipo_fecha == 'fecha_inicio' ? 'selected' : '' ?>>F. Inicio</option>
                    <option value="fecha_fin" <?= $tipo_fecha == 'fecha_fin' ? 'selected' : '' ?>>F. Fin</option>
                    <option value="fecha_solicitud" <?= $tipo_fecha == 'fecha_solicitud' ? 'selected' : '' ?>>F. Solicitud</option>
                    <option value="fecha_ingreso" <?= $tipo_fecha == 'fecha_ingreso' ? 'selected' : '' ?>>F. Ingreso Sistema</option>
                </select>
            </div>

            <div class="col-md-2">
                <label style="font-size:0.75rem;font-weight:600;">Desde</label>
                <input type="date" name="fecha_desde" class="form-control form-control-sm" value="<?= $filtro_fecha_desde ?>">
            </div>
            <div class="col-md-2">
                <label style="font-size:0.75rem;font-weight:600;">Hasta</label>
                <input type="date" name="fecha_hasta" class="form-control form-control-sm" value="<?= $filtro_fecha_hasta ?>">
            </div>
            <div class="col-md-1 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary-custom btn-sm w-100"><i class="fas fa-search"></i></button>
            </div>
        </form>
    </div>

    <div class="card-custom">
        <h6 style="color:#1a2a6b;font-size:0.9rem;margin-bottom:15px;font-weight:800;">
            Resultados: <span class="badge bg-primary"><?= count($postulantes) ?></span> postulantes
        </h6>
        <div class="tabla-consulta-container">
            <table class="tabla-consulta">
                <thead>
                    <tr>
                        <th>Estado</th><th>N° OFMA</th><th>Evaluador</th><th>Nombre</th><th>C.I.</th><th>Cargo</th>
                        <th>Unidad Destino</th><th>F. Inicio</th><th>F. Fin</th>
                        <th>F. Solicitud</th><th>F. Evaluación</th><th>N° DIC</th>
                        <?php if ($puede_ver_detalle): ?>
                            <th>Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($postulantes)): ?>
                        <tr><td colspan="<?= $puede_ver_detalle ? '13' : '12' ?>" class="text-center text-muted" style="padding:20px;">No hay resultados</td></tr>
                    <?php else: ?>
                        <?php foreach ($postulantes as $p): ?>
                            <tr>
                                <td>
                                    <?php
                                    $colores = [
                                        'REGISTRADO_DIRECCION_RRHH' => '#6c757d',
                                        'DERIVADO_A_DOTACION' => '#17a2b8',
                                        'EN_DOTACION' => '#1A2A6C',
                                        'APROBADO_DOTACION' => '#28a745',
                                        'DEVUELTO_UNIDAD_ORIGEN' => '#dc3545',
                                        'DERIVADO_A_DGAA' => '#17a2b8',
                                        'EN_DGAA' => '#c9a84c',
                                        'FINALIZADO' => '#1B5E20',
                                    ];
                                    $color = $colores[$p['estado']] ?? '#6c757d';
                                    ?>
                                    <span style="background:<?= $color ?>;color:white;font-size:9px;padding:3px 8px;border-radius:10px;font-weight:700;"><?= $p['estado'] ?></span>
                                </td>
                                <td><strong><?= htmlspecialchars($p['numero_ofma'] ?? '-') ?></strong></td>
                                <td><?= htmlspecialchars($p['evaluador'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                <td><?= htmlspecialchars($p['ci'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($p['cargo']) ?></td>
                                <td class="celda-unidad"><?= htmlspecialchars($p['unidad_destino_nombre'] ?? '-') ?></td>
                                <td><?= formatDate($p['fecha_inicio']) ?></td>
                                <td><?= formatDate($p['fecha_fin']) ?></td>
                                <td><?= formatDate($p['fecha_solicitud']) ?></td>
                                <td><?= formatDate($p['evaluacion']) ?></td>
                                <td><?= htmlspecialchars($p['nro_dic'] ?? '-') ?></td>
                                
                                <!-- ✅ SOLO DIRECCIÓN Y DOTACIÓN VEN LA LUPA -->
                                <?php if ($puede_ver_detalle): ?>
                                    <td>
                                        <a href="<?= urlSegura('modulos/contratos/ver_postulante.php', $p['id'], 'postulante') ?>" class="btn btn-info btn-sm" title="Ver detalle"><i class="fas fa-eye"></i></a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../../includes/footer.php'; ?>