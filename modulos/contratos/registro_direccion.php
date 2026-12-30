<?php
// modulos/contratos/registro_direccion.php - Paso 1: Registro por Dirección RRHH
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$db = db();
$page_title = 'Registro de Postulantes';
$active = 'registro_direccion';

// ============================================
// PERMISOS
// ============================================
$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$cargo = $_SESSION['user_cargo'] ?? '';
$es_dotacion = (strpos(strtolower($cargo), 'dotacion') !== false);
$puede_registrar = ($unidad_codigo === 'DIRECCION') || $es_dotacion || isAdmin() || isDirector();

if (!$puede_registrar) {
    setAlert('No tiene permisos para acceder a este módulo', 'error');
    redirect('modulos/contratos/index.php');
}

// ============================================
// PROCESAR NUEVO REGISTRO (AJAX)
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajax_registro'])) {
    // ✅ Forzar que warnings no se impriman en la respuesta
    ini_set('display_errors', '0');
    error_reporting(E_ALL);

    $response = ['success' => false, 'message' => ''];
    try {
        $requeridos = ['numero_ofma', 'nombre_completo', 'cargo', 'fecha_inicio', 'fecha_fin', 'senador_id', 'evaluador'];
        foreach ($requeridos as $campo) {                    // ✅ foreach DE VUELTA
            if (empty($_POST[$campo])) {
                throw new Exception("El campo '$campo' es obligatorio");
            }
        }

        $evaluadores_validos = ['JUANITA', 'ALISON', 'TAMAR', 'ANEL'];
        $evaluador_post = $_POST['evaluador'] ?? null;
        if ($evaluador_post !== null && $evaluador_post !== '' && !in_array($evaluador_post, $evaluadores_validos, true)) {
            throw new Exception('Evaluador no válido');
        }

        $existe = fetchOne("SELECT id FROM postulantes WHERE numero_ofma = ?", [$_POST['numero_ofma']]);
        if ($existe) {
            throw new Exception('El N° de OFMA ya está registrado');
        }

        $db->beginTransaction();

        query("
            INSERT INTO postulantes (
                numero_ofma, nombre_completo, cargo, fecha_inicio, fecha_fin,
                senador_id, evaluador, estado, creado_por
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'REGISTRADO_DIRECCION_RRHH', ?)
        ", [
            sanitize($_POST['numero_ofma']),
            sanitize($_POST['nombre_completo']),
            sanitize($_POST['cargo']),
            $_POST['fecha_inicio'],
            $_POST['fecha_fin'],
            (int)$_POST['senador_id'],
            $evaluador_post ?: null,                               // ✅ evaluador en posición 7
            $_SESSION['user_id']                             // ✅ creado_por en posición 8
        ]);

        $postulante_id = lastInsertId();
        registrarMovimiento($postulante_id, 'REGISTRO', $_SESSION['user_unidad_id'], null, 'Postulante registrado por Dirección RRHH');

        $db->commit();
        $response['success'] = true;
        $response['message'] = 'Postulante registrado exitosamente';
        $response['id'] = $postulante_id;
    } catch (Throwable $e) {                                 // ✅ Throwable, no Exception
        if ($db->inTransaction()) $db->rollBack();
        $response['message'] = $e->getMessage();
    }

    // ✅ Limpiar cualquier output accidental (warnings, espacios, BOM)
    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// ============================================
// PROCESAR DERIVACIÓN A DOTACIÓN
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['derivar'])) {
    $postulantes_ids = $_POST['postulantes'] ?? [];
    $observaciones = sanitize($_POST['observaciones'] ?? '');

    if (empty($postulantes_ids)) {
        setAlert('Seleccione al menos un postulante', 'error');
    } else {
        try {
            $resultado = ContratosHelper::crearLista('DIRECCION_DOTACION', $postulantes_ids, $observaciones);
            $_SESSION['pdf_pendiente'] = $resultado['lista_id'];
            $_SESSION['pdf_numero'] = $resultado['numero_lista'];
            setAlert('Lista ' . $resultado['numero_lista'] . ' derivada exitosamente.', 'success');
            redirect('modulos/contratos/registro_direccion.php');
        } catch (Exception $e) {
            setAlert('Error: ' . $e->getMessage(), 'error');
        }
    }
}

// ============================================
// OBTENER DATOS
// ============================================
$senadores = getSenadores();
$cargos = getCargos();

$postulantes_pendientes = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    WHERE p.estado = 'REGISTRADO_DIRECCION_RRHH'
    ORDER BY p.fecha_ingreso DESC
");

$postulantes_derivados = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre,
           l.id AS lista_id, l.numero_lista, l.fecha_derivacion, l.fecha_recepcion, l.estado AS lista_estado
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN lista_contratos_postulantes lcp ON p.id = lcp.postulante_id
    LEFT JOIN listas_contratos l ON lcp.lista_id = l.id
    WHERE p.estado IN ('DERIVADO_A_DOTACION', 'EN_DOTACION', 'APROBADO_DOTACION', 'DEVUELTO_UNIDAD_ORIGEN')
    ORDER BY l.fecha_derivacion DESC LIMIT 50
");

$listas_generadas = fetchAll("
    SELECT l.*, u.nombre_completo as derivado_por_nombre,
           (SELECT COUNT(*) FROM lista_contratos_postulantes WHERE lista_id = l.id) as total
    FROM listas_contratos l
    LEFT JOIN usuarios u ON l.derivado_por = u.id
    WHERE l.tipo = 'DIRECCION_DOTACION'
    ORDER BY l.fecha_derivacion DESC
");
$listas_pendientes = fetchAll("
    SELECT l.*, (SELECT COUNT(*) FROM lista_contratos_postulantes WHERE lista_id = l.id) AS total
    FROM listas_contratos l
    WHERE l.tipo = 'DIRECCION_DOTACION' AND l.estado = 'ENVIADA'
    ORDER BY l.fecha_derivacion DESC
");
$carga_evaluadores = [];
$evaluadores_lista = ['JUANITA', 'ALISON', 'TAMAR', 'ANEL'];

foreach ($evaluadores_lista as $ev) {
    $postulantes_ev = fetchAll("
        SELECT id, nombre_completo, numero_ofma, estado
        FROM postulantes
        WHERE evaluador = ?
        ORDER BY nombre_completo ASC
    ", [$ev]);

    $carga_evaluadores[] = [
        'evaluador' => $ev,
        'total' => count($postulantes_ev),
        'postulantes' => $postulantes_ev
    ];
}

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    .tabla-contratos-container { max-height: calc(100vh - 450px); overflow-y: auto; overflow-x: auto; border-radius: 10px; border: 1px solid #e0e0e0; background: white; }
    .tabla-contratos { width: 100%; border-collapse: collapse; font-size: 12px; white-space: nowrap; }
    .tabla-contratos thead th { position: sticky; top: 0; z-index: 100; background: linear-gradient(135deg, #6B0000, #8B0000) !important; color: white !important; padding: 12px 10px; text-align: left; font-size: 11px; font-weight: 700; border-bottom: 2px solid #4A0000; white-space: nowrap; }
    .tabla-contratos tbody td { padding: 9px 10px; border-bottom: 1px solid #f0ece7; vertical-align: middle; }
    .tabla-contratos tbody tr:hover { background: rgba(201, 168, 76, 0.08); }
    .estado-badge { font-size: 10px; padding: 4px 10px; border-radius: 12px; color: white; font-weight: 700; white-space: nowrap; }
    .form-section { border-left: 4px solid #8B0000; padding-left: 18px; margin-bottom: 22px; }
    .form-section-title { font-size: 12px; font-weight: 800; color: #8B0000; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 12px; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-user-plus" style="color:#6c757d;"></i>
                        Paso 1: Registro de Postulantes (Dirección RRHH)
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">
                        Dirección RRHH registra los datos del postulante y deriva a Dotación
                    </p>
                </div>
                <div style="display:flex;gap:10px;">
                    <button onclick="verListas()" class="btn btn-info btn-sm">
                        <i class="fas fa-folder-open"></i> Ver Listas Generadas
                    </button>
                    <button onclick="verCargaEvaluadores()" class="btn btn-warning btn-sm">
                        <i class="fas fa-users"></i> Carga por Evaluador
                    </button>
                    <button onclick="abrirModalRegistro()" class="btn btn-primary-custom btn-sm">
                        <i class="fas fa-plus"></i> Nuevo Postulante
                    </button>
                    <a href="<?= SITE_URL ?>modulos/contratos/index.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver al Panel
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card-custom">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
            <h6 style="color:#1a2a6b;margin:0;font-size:14px;font-weight:800;">
                Postulantes pendientes de derivar
                <span class="badge bg-warning text-dark ms-2"><?= count($postulantes_pendientes) ?></span>
            </h6>
        </div>

        <form method="POST" id="formDerivar">
            <div class="tabla-contratos-container">
                <table class="tabla-contratos">
                    <thead>
                        <tr>
                            <th style="width:30px;"><input type="checkbox" id="selectAll"></th>
                            <th>N° OFMA</th>
                            <th>Nombre Completo</th>
                            <th>Cargo</th>
                            <th>Senador</th>
                            <th>F. Inicio</th>
                            <th>F. Fin</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($postulantes_pendientes)): ?>
                            <tr><td colspan="10" class="text-center text-muted" style="padding:40px;">
                                <i class="fas fa-inbox" style="font-size:36px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                                No hay postulantes pendientes de derivar
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($postulantes_pendientes as $p): ?>
                                <tr>
                                    <td><input type="checkbox" name="postulantes[]" value="<?= $p['id'] ?>"></td>
                                    <td><strong><?= htmlspecialchars($p['numero_ofma']) ?></strong></td>
                                    <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                    <td><?= htmlspecialchars($p['cargo']) ?></td>
                                    <td><?= htmlspecialchars($p['senador_nombre'] ?? '-') ?></td>
                                    <td><?= formatDate($p['fecha_inicio']) ?></td>
                                    <td><?= formatDate($p['fecha_fin']) ?></td>
                                    <td><span class="estado-badge" style="background:#6c757d;">REGISTRADO</span></td>
                                    <td>
                                        <a href="<?= urlSegura('modulos/contratos/ver_postulante.php', $p['id'], 'postulante') ?>" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

                        <?php if (!empty($postulantes_pendientes)): ?>
                <div class="row mt-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label" style="font-size:12px;font-weight:600;">Agregar a lista existente (opcional)</label>
                        <select name="lista_existente" class="form-select form-select-sm">
                            <option value="0">➕ Crear nueva lista</option>
                            <?php foreach ($listas_pendientes as $l): ?>
                                <option value="<?= $l['id'] ?>">
                                    📂 <?= htmlspecialchars($l['numero_lista']) ?> (<?= $l['total'] ?> postulantes)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" style="font-size:12px;font-weight:600;">Observaciones (opcional)</label>
                        <input type="text" name="observaciones" class="form-control form-control-sm" placeholder="Notas sobre esta derivación...">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" name="derivar" value="1" class="btn btn-primary-custom btn-sm w-100">
                            <i class="fas fa-paper-plane"></i> Derivar
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <div class="card-custom" style="margin-top:20px;">
        <h6 style="color:#1a2a6b;margin-bottom:15px;font-size:14px;font-weight:800;">
            <i class="fas fa-history"></i> Historial de Derivaciones
        </h6>
        <div class="tabla-contratos-container">
            <table class="tabla-contratos">
                <thead>
                    <tr><th>N° Lista</th><th>N° OFMA</th><th>Nombre</th><th>F. Derivación</th><th>F. Recepción</th><th>Estado Lista</th><th>Estado Postulante</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($postulantes_derivados)): ?>
                        <tr><td colspan="8" class="text-center text-muted" style="padding:20px;">No hay derivaciones previas</td></tr>
                    <?php else: ?>
                        <?php foreach ($postulantes_derivados as $p): ?>
                            <tr>
                                <td><?php if ($p['numero_lista']): ?><strong><?= htmlspecialchars($p['numero_lista']) ?></strong><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                                <td><?= htmlspecialchars($p['numero_ofma']) ?></td>
                                <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                <td><?= formatDateTime($p['fecha_derivacion']) ?></td>
                                <td><?php if ($p['fecha_recepcion']): ?><span class="text-success"><?= formatDateTime($p['fecha_recepcion']) ?></span><?php else: ?><span class="text-muted">Pendiente</span><?php endif; ?></td>
                                <td>
                                    <?php
                                    $colores_lista = ['ENVIADA' => '#ffc107', 'RECIBIDA' => '#28a745', 'RECHAZADA' => '#dc3545', 'DEVUELTA' => '#6c757d'];
                                    $color = $colores_lista[$p['lista_estado']] ?? '#6c757d';
                                    ?>
                                    <span class="estado-badge" style="background:<?= $color ?>;color:<?= $p['lista_estado'] == 'ENVIADA' ? '#333' : 'white' ?>"><?= $p['lista_estado'] ?></span>
                                </td>
                                <td><span class="estado-badge" style="background:#1A2A6C;"><?= $p['estado'] ?></span></td>
                                <td>
                                    <a href="<?= urlSegura('modulos/contratos/ver_postulante.php', $p['id'], 'postulante') ?>" class="btn btn-info btn-sm"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL REGISTRO -->
<div class="modal-overlay" id="modalRegistro">
    <div class="modal-box" style="max-width:750px;">
        <div class="modal-header">
            <h5><i class="fas fa-user-plus"></i> Registrar Nuevo Postulante</h5>
            <button class="close-modal" onclick="cerrarModal('modalRegistro')">&times;</button>
        </div>
        <form id="formRegistro">
            <div class="modal-body">
                <div id="errorRegistro" class="alert alert-danger" style="display:none;"></div>
                <div class="form-section">
                    <div class="form-section-title">Datos del Trámite</div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:12px;">N° de OFMA *</label>
                        <input type="text" name="numero_ofma" class="form-control form-control-sm" required placeholder="Ej: 8492" maxlength="50">
                    </div>
                </div>
                <div class="form-section">
                    <div class="form-section-title">Datos del Postulante</div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:12px;">Nombre Completo *</label>
                        <input type="text" name="nombre_completo" class="form-control form-control-sm" required placeholder="Ej: JUAN PÉREZ LÓPEZ" maxlength="150">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:12px;">Cargo *</label>
                        <select name="cargo" class="form-select form-select-sm select2-cargo" required>
                            <option value="">Seleccionar cargo...</option>
                            <?php foreach ($cargos as $c): ?>
                                <option value="<?= $c ?>"><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label" style="font-size:12px;">Fecha Inicio *</label>
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label" style="font-size:12px;">Fecha Fin *</label>
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" required>
                        </div>
                    </div>
                </div>
                <div class="form-section">
                    <div class="form-section-title">Evaluador Asignado</div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:12px;">¿Quién evaluará este contrato? *</label>
                        <div style="display:flex;gap:15px;flex-wrap:wrap;padding:8px 0;">
                            <?php foreach (['JUANITA','ALISON','TAMAR','ANEL'] as $ev): ?>
                                <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;">
                                    <input type="radio" name="evaluador" value="<?= $ev ?>" >
                                    <?= $ev ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                                <div class="form-section">
                    <div class="form-section-title">Senador Solicitante</div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:12px;">Senador *</label>
                        <select name="senador_id" class="form-select form-select-sm select2-senador">
                            <option value="">Buscar senador...</option>
                            <?php
                            $departamento_actual = '';
                            foreach ($senadores as $s):
                                if ($departamento_actual != $s['departamento']):
                                    if ($departamento_actual != '') echo '</optgroup>';
                                    $departamento_actual = $s['departamento'];
                                    echo '<optgroup label="' . htmlspecialchars($departamento_actual) . '">';
                                endif;
                            ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nombre_completo']) ?> (<?= $s['tipo'] ?>)</option>
                            <?php endforeach; ?>
                            <?php if ($departamento_actual != '') echo '</optgroup>'; ?>
                        </select>
                    </div>
                </div>
                <!--<div class="alert alert-info" style="font-size:12px;">
                    <i class="fas fa-info-circle"></i> El postulante se registrará con estado <strong>REGISTRADO_DIRECCION_RRHH</strong>. Después podrás derivarlo a Dotación.
                </div>-->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalRegistro')">Cancelar</button>
                <button type="submit" class="btn btn-primary-custom" id="btnGuardarRegistro"><i class="fas fa-save"></i> Registrar Postulante</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL LISTAS (Paso 1) -->
<div class="modal-overlay" id="modalListas">
    <div class="modal-box" style="max-width: 1000px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #6B0000, #8B0000);">
            <h5 style="color:white;margin:0;"><i class="fas fa-folder-open"></i> Listas Generadas (Dirección → Dotación)</h5>
            <button class="close-modal" style="color:white;opacity:1;" onclick="cerrarModal('modalListas')">&times;</button>
        </div>
        <div class="modal-body" style="padding:15px;overflow-x:auto;max-height:600px;background:#f8f9fa;">
            <?php if (empty($listas_generadas)): ?>
                <p class="text-muted text-center py-3">No hay listas generadas aún.</p>
            <?php else: ?>
                <?php foreach ($listas_generadas as $l): ?>
                    <div class="card mb-3" style="border-left: 4px solid #8B0000; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                        <div class="card-body p-3">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:10px;">
                                <div style="font-size:0.9rem;">
                                    <strong><?= formatDateTime($l['fecha_derivacion']) ?></strong>
                                    <span class="badge bg-secondary ms-2"><?= $l['total'] ?> postulantes</span>
                                    <?php if ($l['estado'] === 'PENDIENTE' || $l['estado'] === 'ENVIADA'): ?>
                                        <span class="badge bg-warning text-dark ms-1">PENDIENTE</span>
                                    <?php else: ?>
                                        <span class="badge bg-success ms-1">RECIBIDA</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <a href="<?= SITE_URL ?>modulos/contratos/pdf_lista.php?lista_id=<?= $l['id'] ?>" target="_blank" class="btn btn-primary btn-sm">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                </div>
                            </div>
                            
                            <?php
                            $postulantes_lista = fetchAll("
                                SELECT p.nombre_completo, p.ci, p.cargo, p.tipo_contrato, p.numero_ofma, 
                                       p.fecha_inicio, p.fecha_fin
                                FROM lista_contratos_postulantes lcp
                                JOIN postulantes p ON lcp.postulante_id = p.id
                                WHERE lcp.lista_id = ?
                                ORDER BY p.nombre_completo ASC
                            ", [$l['id']]);
                            ?>
                            
                            <?php if (!empty($postulantes_lista)): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0" style="font-size:0.75rem; background:white;">
                                        <thead style="background:#f5f0eb;">
                                            <tr>
                                                <th>N° OFMA</th>
                                                <th>Nombre</th>
                                                <th>Cargo</th>
                                                <th>F. Inicio</th>
                                                <th>F. Fin</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($postulantes_lista as $p): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($p['numero_ofma'] ?? '-') ?></strong></td>
                                                    <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                                    <td><?= htmlspecialchars($p['cargo']) ?></td>
                                                    <td><?= formatDate($p['fecha_inicio']) ?></td>
                                                    <td><?= formatDate($p['fecha_fin']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalListas')">Cerrar</button>
        </div>
    </div>
</div>
<!-- MODAL CARGA POR EVALUADOR -->
<div class="modal-overlay" id="modalCargaEvaluadores">
    <div class="modal-box" style="max-width: 900px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #c9a84c, #8B6914);">
            <h5 style="color:white;margin:0;">
                <i class="fas fa-users"></i> Carga por Evaluador
            </h5>
            <button class="close-modal" style="color:white;opacity:1;" onclick="cerrarModal('modalCargaEvaluadores')">&times;</button>
        </div>
        <div class="modal-body" style="padding:20px;max-height:600px;overflow-y:auto;background:#f8f9fa;">
            <div class="row g-3">
                <?php foreach ($carga_evaluadores as $ce): ?>
                    <div class="col-md-6">
                        <div class="card" style="border-left: 4px solid #8B0000; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.08);">
                            <div class="card-body p-3">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                    <div>
                                        <h6 style="margin:0;font-weight:800;color:#1A2A6C;font-size:15px;">
                                            <i class="fas fa-user-tie" style="color:#8B0000;"></i>
                                            <?= htmlspecialchars($ce['evaluador']) ?>
                                        </h6>
                                    </div>
                                    <span class="badge" style="background:#8B0000;color:white;font-size:14px;padding:6px 12px;border-radius:20px;">
                                        <?= $ce['total'] ?> contrato<?= $ce['total'] == 1 ? '' : 's' ?>
                                    </span>
                                </div>

                                <?php if ($ce['total'] > 0): ?>
                                    <details style="cursor:pointer;">
                                        <summary style="font-size:12px;color:#666;font-weight:600;padding:5px 0;">
                                            Ver nombres (<?= $ce['total'] ?>)
                                        </summary>
                                        <ul style="list-style:none;padding:8px 0 0 0;margin:0;font-size:12px;">
                                            <?php foreach ($ce['postulantes'] as $p): ?>
                                                <li style="padding:5px 8px;border-bottom:1px solid #f0ece7;">
                                                    <?= htmlspecialchars($p['nombre_completo']) ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </details>
                                <?php else: ?>
                                    <p style="font-size:12px;color:#999;margin:0;font-style:italic;">
                                        Sin contratos asignados
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalCargaEvaluadores')">Cerrar</button>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['pdf_pendiente'])): ?>
<script>
    window.open('<?= SITE_URL ?>modulos/contratos/pdf_lista.php?lista_id=<?= $_SESSION['pdf_pendiente'] ?>', '_blank');
</script>
<?php unset($_SESSION['pdf_pendiente']); unset($_SESSION['pdf_numero']); endif; ?>

<script>
document.getElementById('selectAll')?.addEventListener('change', function() {
    document.querySelectorAll('input[name="postulantes[]"]').forEach(cb => cb.checked = this.checked);
});
function abrirModalRegistro() {
    document.getElementById('modalRegistro').classList.add('active');
    document.body.style.overflow = 'hidden';
    document.getElementById('formRegistro').reset();
    document.getElementById('errorRegistro').style.display = 'none';
}
function cerrarModal(id) {
    document.getElementById(id).classList.remove('active');
    document.body.style.overflow = '';
}
function verListas() {
    document.getElementById('modalListas').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function verCargaEvaluadores() {
    document.getElementById('modalCargaEvaluadores').classList.add('active');
    document.body.style.overflow = 'hidden';
}
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) { this.classList.remove('active'); document.body.style.overflow = ''; }
    });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { document.querySelectorAll('.modal-overlay.active').forEach(m => { m.classList.remove('active'); document.body.style.overflow = ''; }); }
});
document.getElementById('formRegistro').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnGuardarRegistro');
    const errorDiv = document.getElementById('errorRegistro');
    errorDiv.style.display = 'none';
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    btn.disabled = true;

    const formData = new FormData(this);
    formData.append('ajax_registro', '1');

    fetch('<?= SITE_URL ?>modulos/contratos/registro_direccion.php', { method: 'POST', body: formData })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // ✅ Sin alert, solo recarga
            cerrarModal('modalRegistro');
            location.reload();
        } else {
            errorDiv.textContent = '❌ ' + data.message;
            errorDiv.style.display = 'block';
        }
    })
    .catch(error => {
        errorDiv.textContent = '❌ Error al guardar: ' + error.message;
        errorDiv.style.display = 'block';
    })
    .finally(() => {
        btn.innerHTML = '<i class="fas fa-save"></i> Registrar Postulante';
        btn.disabled = false;
    });
});
$(document).ready(function() {
    $('.select2-cargo').select2({ placeholder: 'Buscar cargo...', allowClear: true, width: '100%', dropdownParent: $('#modalRegistro .modal-body') });
    $('.select2-senador').select2({ placeholder: 'Buscar senador...', allowClear: true, width: '100%', dropdownParent: $('#modalRegistro .modal-body') });
});
</script>
<?php include_once '../../includes/footer.php'; ?>