<?php
// modulos/contratos/ver_postulante.php - Ver detalle con timeline (V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$id = (int)($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

if (!$id || !validarToken($id, $token, 'postulante')) {
    setAlert('Acceso no autorizado o enlace inválido', 'error');
    redirect('modulos/contratos/index.php');
}

$postulante = fetchOne("
    SELECT p.*, s.nombre_completo AS senador_nombre, s.partido_politico AS senador_partido,
           ud.nombre AS unidad_destino_nombre, creador.nombre_completo AS creado_por_nombre,
           lcp.nro_dic
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
    LEFT JOIN usuarios creador ON p.creado_por = creador.id
    LEFT JOIN lista_contratos_postulantes lcp ON p.id = lcp.postulante_id
    WHERE p.id = ?
", [$id]);

// ============================================
// VALIDACIÓN ESTRICTA: SOLO DIRECCIÓN Y DOTACIÓN
// ============================================
$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$cargo_lower = strtolower($_SESSION['user_cargo'] ?? '');
$es_dotacion = (strpos($cargo_lower, 'dotacion') !== false);
$es_direccion = ($unidad_codigo === 'DIRECCION' || isAdmin() || isDirector());

if (!$es_direccion && !$es_dotacion) {
    setAlert('No tiene permisos para ver el detalle de este contrato.', 'error');
    redirect('modulos/contratos/consulta.php'); // Lo devuelve a la consulta
}

if (!$postulante) {
    setAlert('Postulante no encontrado', 'error');
    redirect('modulos/contratos/index.php');
}

$movimientos = getMovimientosPostulante($id);
$page_title = 'Detalle del Postulante';
$active = 'consulta_contratos';

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    .timeline { position: relative; padding-left: 45px; padding-top: 10px; }
    .timeline::before { content: ''; position: absolute; left: 18px; top: 0; bottom: 0; width: 3px; background: linear-gradient(180deg, #6B0000, #1A2A6C); border-radius: 3px; }
    .timeline-item { position: relative; padding-bottom: 28px; padding-left: 20px; }
    .timeline-item::before { content: ''; position: absolute; left: -35px; top: 4px; width: 18px; height: 18px; border-radius: 50%; background: #8B0000; border: 3px solid white; box-shadow: 0 0 0 3px #8B0000; z-index: 1; }
    .timeline-item.tipo-REGISTRO::before { background: #6c757d; box-shadow: 0 0 0 3px #6c757d; }
    .timeline-item.tipo-DERIVACION::before { background: #17a2b8; box-shadow: 0 0 0 3px #17a2b8; }
    .timeline-item.tipo-RECEPCION::before { background: #1A2A6C; box-shadow: 0 0 0 3px #1A2A6C; }
    .timeline-item.tipo-APROBACION::before { background: #28a745; box-shadow: 0 0 0 3px #28a745; }
    .timeline-item.tipo-RECHAZO::before { background: #dc3545; box-shadow: 0 0 0 3px #dc3545; }
    .timeline-item.tipo-REACTIVACION::before { background: #ffc107; box-shadow: 0 0 0 3px #ffc107; }
    .timeline-item.tipo-EDICION::before { background: #fd7e14; box-shadow: 0 0 0 3px #fd7e14; }
    .timeline-item.tipo-ASIGNACION_DIC::before { background: #c9a84c; box-shadow: 0 0 0 3px #c9a84c; }
    .timeline-item.tipo-DERIVACION_KARDEX::before { background: #6f42c1; box-shadow: 0 0 0 3px #6f42c1; }
    .timeline-item.tipo-FINALIZACION::before { background: #1B5E20; box-shadow: 0 0 0 3px #1B5E20; }
    .timeline-item .time { font-size: 11px; color: #666; font-weight: 700; margin-bottom: 4px; }
    .timeline-item .titulo { font-size: 14px; font-weight: 800; color: #1A2A6C; margin-bottom: 4px; }
    .timeline-item .descripcion { font-size: 12px; color: #666; background: #f8f9fa; padding: 10px 14px; border-radius: 8px; border-left: 3px solid #8B0000; }
    .dato-tabla { width: 100%; font-size: 13px; }
    .dato-tabla td { padding: 7px 0; vertical-align: top; }
    .dato-tabla td:first-child { color: #666; width: 42%; font-weight: 500; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-user-circle"></i> <?= htmlspecialchars($postulante['nombre_completo']) ?>
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">N° OFMA: <?= htmlspecialchars($postulante['numero_ofma'] ?? '-') ?></p>
                </div>
                <div style="display:flex;gap:10px;">
                    <button onclick="abrirModalEdicion()" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit"></i> Editar Datos
                    </button>
                    <a href="javascript:history.back()" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card-custom">
                <h6 style="color:#1a2a6b;margin-bottom:15px;font-size:14px;font-weight:800;"><i class="fas fa-info-circle"></i> Datos del Postulante</h6>
                <table class="dato-tabla">
                    <tr><td>N° OFMA:</td><td><strong><?= htmlspecialchars($postulante['numero_ofma'] ?? '-') ?></strong></td></tr>
                    <tr><td>Nombre:</td><td><?= htmlspecialchars($postulante['nombre_completo']) ?></td></tr>
                    <tr><td>C.I.:</td><td><?= htmlspecialchars($postulante['ci'] ?? '-') ?></td></tr>
                    <tr><td>Cargo:</td><td><?= htmlspecialchars($postulante['cargo']) ?></td></tr>
                    <tr><td>Tipo Contrato:</td><td><?= htmlspecialchars($postulante['tipo_contrato'] ?? '-') ?></td></tr>
                    <tr><td>Unidad Destino:</td><td><?= htmlspecialchars($postulante['unidad_destino_nombre'] ?? '-') ?></td></tr>
                    <tr><td>F. Inicio:</td><td><?= formatDate($postulante['fecha_inicio']) ?></td></tr>
                    <tr><td>F. Fin:</td><td><?= formatDate($postulante['fecha_fin']) ?></td></tr>
                    <tr><td>F. Solicitud:</td><td><?= formatDate($postulante['fecha_solicitud']) ?></td></tr>
                    <tr><td>F. Evaluación:</td><td><?= formatDate($postulante['evaluacion']) ?></td></tr>
                    <tr><td>N° DIC:</td><td><strong><?= htmlspecialchars($postulante['nro_dic'] ?? '-') ?></strong></td></tr>
                </table>
            </div>
            <div class="card-custom">
                <h6 style="color:#1a2a6b;margin-bottom:15px;font-size:14px;font-weight:800;"><i class="fas fa-flag"></i> Estado Actual</h6>
                <?= getEstadoContratoBadge($postulante['estado']) ?>
                <?php if ($postulante['motivo_rechazo']): ?>
                    <div style="margin-top:15px;background:#fff5f5;border-left:4px solid #dc3545;padding:12px;border-radius:8px;">
                        <div style="font-size:12px;font-weight:700;color:#721c24;">Motivo del rechazo:</div>
                        <div style="font-size:12px;color:#721c24;margin-top:5px;"><?= nl2br(htmlspecialchars($postulante['motivo_rechazo'])) ?></div>
                        <div style="font-size:11px;color:#999;margin-top:8px;"><?= formatDateTime($postulante['fecha_rechazo']) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card-custom">
                <h6 style="color:#1a2a6b;margin-bottom:15px;font-size:14px;font-weight:800;"><i class="fas fa-history"></i> Timeline del Trámite</h6>
                <?php if (empty($movimientos)): ?>
                    <p class="text-muted">No hay movimientos registrados</p>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($movimientos as $m): ?>
                            <div class="timeline-item tipo-<?= $m['tipo'] ?>">
                                <div class="time"><?= formatDateTime($m['fecha']) ?></div>
                                <div class="titulo">
                                    <?php
                                    $iconos = [
                                        'REGISTRO' => '📝 Registro',
                                        'DERIVACION' => '📤 Derivación',
                                        'RECEPCION' => '📥 Recepción',
                                        'APROBACION' => '✅ Aprobación',
                                        'RECHAZO' => '❌ Rechazo',
                                        'DEVOLUCION' => '↩️ Devolución',
                                        'REACTIVACION' => '🔄 Reactivación',
                                        'EDICION' => '✏️ Edición de datos',
                                        'ASIGNACION_DIC' => '🔢 Asignación N° DIC',
                                        'DERIVACION_KARDEX' => '📦 Derivación a Kardex/Planillas',
                                        'FINALIZACION' => '🏁 Finalización'
                                    ];
                                    echo $iconos[$m['tipo']] ?? $m['tipo'];
                                    ?>
                                </div>
                                <div class="descripcion">
                                    <?php if ($m['area_origen_nombre']): ?><div><strong>De:</strong> <?= htmlspecialchars($m['area_origen_nombre']) ?></div><?php endif; ?>
                                    <?php if ($m['area_destino_nombre']): ?><div><strong>Para:</strong> <?= htmlspecialchars($m['area_destino_nombre']) ?></div><?php endif; ?>
                                    <div><strong>Usuario:</strong> <?= htmlspecialchars($m['usuario_nombre']) ?></div>
                                    <?php if ($m['observaciones']): ?><div style="margin-top:5px;font-style:italic;">"<?= htmlspecialchars($m['observaciones']) ?>"</div><?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php
// PROCESAR EDICIÓN DESDE EL MODAL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_postulante'])) {
    try {
        $datos = [
            'numero_ofma' => sanitize($_POST['numero_ofma'] ?? ''),
            'nombre_completo' => sanitize($_POST['nombre_completo'] ?? ''),
            'ci' => sanitize($_POST['ci'] ?? ''),
            'cargo' => sanitize($_POST['cargo'] ?? ''),
            'tipo_contrato' => sanitize($_POST['tipo_contrato'] ?? ''),
            'unidad_destino_id' => (int)($_POST['unidad_destino_id'] ?? 0),
            'fecha_inicio' => $_POST['fecha_inicio'] ?? null,
            'fecha_fin' => $_POST['fecha_fin'] ?? null,
            'fecha_solicitud' => $_POST['fecha_solicitud'] ?? null,
            'evaluacion' => $_POST['evaluacion'] ?? null,
            'senador_id' => (int)($_POST['senador_id'] ?? 0),
        ];
        
        ContratosHelper::actualizarDatosPostulante($id, $datos);
        setAlert('✅ Datos actualizados correctamente', 'success');
        redirect("modulos/contratos/ver_postulante.php?id=$id&token=$token");
    } catch (Exception $e) {
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}
?>

<!-- MODAL DE EDICIÓN -->
<div class="modal-overlay" id="modalEditarPostulante">
    <div class="modal-box" style="max-width:800px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #c9a84c, #8B6914);">
            <h5 style="color:white;margin:0;"><i class="fas fa-edit"></i> Editar Datos del Postulante</h5>
            <button class="close-modal" style="color:white;opacity:1;" onclick="cerrarModal('modalEditarPostulante')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="editar_postulante" value="1">
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label class="form-label" style="font-size:12px;">N° OFMA</label>
                        <input type="text" name="numero_ofma" class="form-control form-control-sm" value="<?= htmlspecialchars($postulante['numero_ofma'] ?? '') ?>">
                    </div>
                    <div class="col-md-8 mb-2">
                        <label class="form-label" style="font-size:12px;">Nombre Completo *</label>
                        <input type="text" name="nombre_completo" class="form-control form-control-sm" value="<?= htmlspecialchars($postulante['nombre_completo']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label" style="font-size:12px;">C.I.</label>
                        <input type="text" name="ci" class="form-control form-control-sm" value="<?= htmlspecialchars($postulante['ci'] ?? '') ?>">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label" style="font-size:12px;">Cargo *</label>
                        <select name="cargo" class="form-select form-select-sm select2-cargo" required>
                            <?php foreach (getCargos() as $c): ?>
                                <option value="<?= $c ?>" <?= $c == $postulante['cargo'] ? 'selected' : '' ?>><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="form-label" style="font-size:12px;">Tipo Contrato</label>
                        <select name="tipo_contrato" class="form-select form-select-sm">
                            <option value="">Seleccionar</option>
                            <?php foreach (['NUEVO', 'RECONTRATO', 'MODIFICATORIO', 'REINGRESO'] as $t): ?>
                                <option value="<?= $t ?>" <?= $t == $postulante['tipo_contrato'] ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label" style="font-size:12px;">Senador Solicitante</label>
                        <select name="senador_id" class="form-select form-select-sm select2-senador">
                            <option value="">Ninguno</option>
                            <?php foreach (getSenadores() as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $s['id'] == $postulante['senador_id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['nombre_completo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label" style="font-size:12px;">Unidad Destino</label>
                        <select name="unidad_destino_id" class="form-select form-select-sm select2-unidad">
                            <option value="">Ninguna</option>
                            <?php foreach (getUnidadesDestino() as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= $u['id'] == $postulante['unidad_destino_id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label" style="font-size:12px;">F. Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?= $postulante['fecha_inicio'] ?? '' ?>">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label" style="font-size:12px;">F. Fin</label>
                        <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?= $postulante['fecha_fin'] ?? '' ?>">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label" style="font-size:12px;">F. Solicitud</label>
                        <input type="date" name="fecha_solicitud" class="form-control form-control-sm" value="<?= $postulante['fecha_solicitud'] ?? '' ?>">
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="form-label" style="font-size:12px;">Evaluación</label>
                        <input type="date" name="evaluacion" class="form-control form-control-sm" value="<?= $postulante['evaluacion'] ?? '' ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalEditarPostulante')">Cancelar</button>
                <button type="submit" class="btn btn-primary-custom"><i class="fas fa-save"></i> Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalEdicion() {
    document.getElementById('modalEditarPostulante').classList.add('active');
    document.body.style.overflow = 'hidden';
}
function cerrarModal(id) {
    document.getElementById(id).classList.remove('active');
    document.body.style.overflow = '';
}
$(document).ready(function() {
    $('.select2-cargo').select2({ width: '100%', dropdownParent: $('#modalEditarPostulante .modal-body') });
    $('.select2-senador').select2({ width: '100%', dropdownParent: $('#modalEditarPostulante .modal-body') });
    $('.select2-unidad').select2({ width: '100%', dropdownParent: $('#modalEditarPostulante .modal-body') });
});
</script>
<?php include_once '../../includes/footer.php'; ?>