<?php
// modulos/contratos/revision.php - Paso 2: Evaluación de Dotación (V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$db = db();
$page_title = 'Evaluación - Dotación';
$active = 'revision';

$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$cargo = $_SESSION['user_cargo'] ?? '';
$es_dotacion = (strpos(strtolower($cargo), 'dotacion') !== false);
$puede_evaluar = ($es_dotacion || $unidad_codigo === 'DIRECCION' || isDirector() || isAdmin());

if (!$puede_evaluar) {
    setAlert('No tiene permisos para acceder a este módulo', 'error');
    redirect('modulos/contratos/index.php');
}

// ============================================
// PROCESAR EVALUACIÓN
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion'])) {
    $accion = $_POST['accion'];
    $postulante_id = (int)($_POST['postulante_id'] ?? 0);

    if (!$postulante_id) {
        setAlert('Postulante no válido', 'error');
        redirect('modulos/contratos/revision.php');
    }

    try {
        $db->beginTransaction();
        if ($accion == 'aprobar') {
            $p = fetchOne("SELECT * FROM postulantes WHERE id = ? AND estado = 'EN_DOTACION'", [$postulante_id]);
            if (!$p) throw new Exception('El postulante no está en estado de evaluación');
            query("UPDATE postulantes SET estado = 'APROBADO_DOTACION' WHERE id = ?", [$postulante_id]);
            registrarMovimiento($postulante_id, 'APROBACION', $_SESSION['user_unidad_id'], null, 'Aprobado por Dotación');
            setAlert('Postulante aprobado', 'success');
        } elseif ($accion === 'rechazar') {
            $motivo = sanitize($_POST['motivo'] ?? '');
            if (empty($motivo)) throw new Exception('El motivo de rechazo es obligatorio');
            $p = fetchOne("SELECT * FROM postulantes WHERE id = ? AND estado = 'EN_DOTACION'", [$postulante_id]);
            if (!$p) throw new Exception('El postulante no está en estado de evaluación');
            query("UPDATE postulantes SET estado = 'DEVUELTO_UNIDAD_ORIGEN', motivo_rechazo = ?, fecha_rechazo = NOW(), rechazado_por = ? WHERE id = ?",
                [$motivo, $_SESSION['user_id'], $postulante_id]);
            registrarMovimiento($postulante_id, 'RECHAZO', $_SESSION['user_unidad_id'], null, 'Rechazado por Dotación: ' . $motivo);
            setAlert('⚠️ Postulante rechazado.', 'warning');
        }
        $db->commit();
    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
    redirect('modulos/contratos/revision.php');
}

$listas_pendientes = ContratosHelper::getListasPendientesRecepcion();

$postulantes_evaluar = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre, l.numero_lista, l.fecha_recepcion
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN lista_contratos_postulantes lcp ON p.id = lcp.postulante_id
    LEFT JOIN listas_contratos l ON lcp.lista_id = l.id
    WHERE p.estado = 'EN_DOTACION'
    ORDER BY l.fecha_recepcion ASC, p.nombre_completo ASC
");

$postulantes_aprobados = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    WHERE p.estado = 'APROBADO_DOTACION' ORDER BY p.nombre_completo ASC
");

$postulantes_rechazados = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre, u.nombre_completo AS rechazado_por_nombre
    FROM postulantes p LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN usuarios u ON p.rechazado_por = u.id
    WHERE p.estado = 'DEVUELTO_UNIDAD_ORIGEN' ORDER BY p.fecha_rechazo DESC LIMIT 20
");

$listas_generadas = fetchAll("
    SELECT l.*, u.nombre_completo as derivado_por_nombre,
           (SELECT COUNT(*) FROM lista_contratos_postulantes WHERE lista_id = l.id) as total
    FROM listas_contratos l
    LEFT JOIN usuarios u ON l.derivado_por = u.id
    WHERE l.tipo = 'DIRECCION_DOTACION'
    ORDER BY l.fecha_derivacion DESC
");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    .tabla-contratos-container { max-height: calc(100vh - 500px); overflow-y: auto; overflow-x: auto; border-radius: 10px; border: 1px solid #e0e0e0; background: white; }
    .tabla-contratos { width: 100%; border-collapse: collapse; font-size: 12px; white-space: nowrap; }
    .tabla-contratos thead th { position: sticky; top: 0; z-index: 100; background: linear-gradient(135deg, #0D1B4A, #1A2A6C) !important; color: white !important; padding: 12px 10px; text-align: left; font-size: 11px; font-weight: 700; border-bottom: 2px solid #0A1338; white-space: nowrap; }
    .tabla-contratos tbody td { padding: 9px 10px; border-bottom: 1px solid #f0ece7; vertical-align: middle; }
    .tabla-contratos tbody tr:hover { background: rgba(26, 42, 108, 0.05); }
    .estado-badge { font-size: 10px; padding: 4px 10px; border-radius: 12px; color: white; font-weight: 700; white-space: nowrap; }
    .section-card { background: white; border-radius: 14px; padding: 22px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .section-card .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 12px; border-bottom: 2px solid #f0ece7; }
    .section-card .section-header h6 { color: #1A2A6C; margin: 0; font-size: 14px; font-weight: 800; }
    .bandeja-card { background: linear-gradient(135deg, #e7f3ff 0%, #f0f7ff 100%); border-left: 5px solid #1A2A6C; border-radius: 12px; padding: 18px 22px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
    .btn-aprobar { background: linear-gradient(135deg, #1B5E20, #2E7D32); color: white; border: none; padding: 6px 14px; border-radius: 8px; font-size: 11px; font-weight: 700; cursor: pointer; }
    .btn-rechazar { background: linear-gradient(135deg, #7F0000, #B71C1C); color: white; border: none; padding: 6px 14px; border-radius: 8px; font-size: 11px; font-weight: 700; cursor: pointer; }
    .motivo-textarea { border: 2px solid #dc3545; border-radius: 10px; min-height: 120px; font-size: 13px; }
    .contador-caracteres { font-size: 11px; color: #666; text-align: right; margin-top: 5px; }
    .fila-rechazada { background: #fff5f5 !important; opacity: 0.85; }
    .fila-rechazada td { color: #721c24; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-clipboard-check" style="color:#1A2A6C;"></i>
                        Paso 2: Evaluación de Dotación
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">
                        Recibe la lista de Dirección RRHH, evalúa y deriva a DGAA
                    </p>
                </div>
                <div style="display:flex;gap:10px;">
                    <!-- <button onclick="verListas()" class="btn btn-info btn-sm">
                        <i class="fas fa-folder-open"></i> Ver Listas Generadas
                    </button> -->
                    <a href="<?= SITE_URL ?>modulos/contratos/index.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver al Panel
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($listas_pendientes)): ?>
        <div class="section-card" style="background:#fff8e1;border:2px solid #ffc107;">
            <div class="section-header" style="border-bottom-color:#ffc107;">
                <h6 style="color:#8B6914;"><i class="fas fa-inbox"></i> Listas pendientes de recepcionar (<?= count($listas_pendientes) ?>)</h6>
            </div>
            <?php foreach ($listas_pendientes as $lista): ?>
                <div class="bandeja-card">
                    <div>
                        <div style="font-weight:700;color:#1A2A6C;font-size:15px;"><i class="fas fa-file-alt"></i> <?= htmlspecialchars($lista['numero_lista']) ?></div>
                        <div style="font-size:12px;color:#666;margin-top:5px;">
                            <i class="fas fa-user"></i> Derivado por: <strong><?= htmlspecialchars($lista['derivado_por_nombre']) ?></strong>
                            &nbsp;|&nbsp; <i class="fas fa-clock"></i> <?= formatDateTime($lista['fecha_derivacion']) ?>
                            &nbsp;|&nbsp; <i class="fas fa-users"></i> <?= $lista['total_postulantes'] ?> postulante(s)
                        </div>
                    </div>
                    <form method="POST" action="<?= SITE_URL ?>modulos/contratos/recepcionar.php" style="margin:0;">
                        <input type="hidden" name="lista_id" value="<?= $lista['id'] ?>">
                        <input type="hidden" name="accion" value="confirmar">
                        <button type="submit" class="btn btn-primary-custom btn-sm"><i class="fas fa-check"></i> Recepcionar</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- POSTULANTES EN EVALUACIÓN -->
    <div class="section-card">
        <div class="section-header">
            <h6><i class="fas fa-clipboard-list"></i> Postulantes en evaluación <span class="badge ms-2" style="background:#1A2A6C;color:white;"><?= count($postulantes_evaluar) ?></span></h6>
        </div>
        <div class="tabla-contratos-container">
            <table class="tabla-contratos">
                <thead>
                    <tr><th>N° OFMA</th><th>Nombre Completo</th><th>Cargo</th><th>Senador</th><th>F. Inicio</th><th>F. Fin</th><th>Recibido</th><th>Acciones</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($postulantes_evaluar)): ?>
                        <tr><td colspan="8" class="text-center text-muted" style="padding:40px;"><i class="fas fa-inbox" style="font-size:36px;opacity:0.3;display:block;margin-bottom:10px;"></i> No hay postulantes pendientes de evaluación</td></tr>
                    <?php else: ?>
                        <?php foreach ($postulantes_evaluar as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['numero_ofma']) ?></strong></td>
                                <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                <td><?= htmlspecialchars($p['cargo']) ?></td>
                                <td><?= htmlspecialchars($p['senador_nombre'] ?? '-') ?></td>
                                <td><?= formatDate($p['fecha_inicio']) ?></td>
                                <td><?= formatDate($p['fecha_fin']) ?></td>
                                <td><?php if ($p['fecha_recepcion']): ?><small class="text-success"><?= formatDateTime($p['fecha_recepcion']) ?></small><?php else: ?><small class="text-muted">-</small><?php endif; ?></td>
                                <td>
                                    <button class="btn-aprobar" onclick="aprobar(<?= $p['id'] ?>)"><i class="fas fa-check"></i> Aprobar</button>
                                    <button class="btn-rechazar" onclick="abrirModalRechazo(<?= $p['id'] ?>, '<?= htmlspecialchars($p['nombre_completo']) ?>')"><i class="fas fa-times"></i> Rechazar</button>
                                    <a href="<?= urlSegura('modulos/contratos/ver_postulante.php', $p['id'], 'postulante') ?>" class="btn btn-info btn-sm" title="Ver detalle"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- APROBADOS -->
    <div class="section-card">
        <div class="section-header">
            <h6><i class="fas fa-check-circle" style="color:#28a745;"></i> Aprobados - Listos para derivar a DGAA <span class="badge ms-2" style="background:#28a745;color:white;"><?= count($postulantes_aprobados) ?></span></h6>
        </div>
        <div class="tabla-contratos-container">
            <table class="tabla-contratos">
                <thead><tr><th>N° OFMA</th><th>Nombre Completo</th><th>Cargo</th><th>Senador</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php if (empty($postulantes_aprobados)): ?>
                        <tr><td colspan="5" class="text-center text-muted" style="padding:20px;">No hay postulantes aprobados pendientes de derivar</td></tr>
                    <?php else: ?>
                        <?php foreach ($postulantes_aprobados as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['numero_ofma']) ?></strong></td>
                                <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                <td><?= htmlspecialchars($p['cargo']) ?></td>
                                <td><?= htmlspecialchars($p['senador_nombre'] ?? '-') ?></td>
                                <td>
                                    <a href="<?= urlSegura('modulos/contratos/ver_postulante.php', $p['id'], 'postulante') ?>" class="btn btn-info btn-sm"><i class="fas fa-eye"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (!empty($postulantes_aprobados)): ?>
            <div class="row mt-3"><div class="col-md-12 text-end"><a href="<?= SITE_URL ?>modulos/contratos/derivacion.php" class="btn btn-primary-custom btn-sm"><i class="fas fa-arrow-right"></i> Ir a Derivación a DGAA (Paso 3)</a></div></div>
        <?php endif; ?>
    </div>

    <!-- HISTORIAL RECHAZOS -->
    <?php if (!empty($postulantes_rechazados)): ?>
        <div class="section-card">
            <div class="section-header"><h6><i class="fas fa-times-circle" style="color:#dc3545;"></i> Historial de rechazos</h6></div>
            <div class="tabla-contratos-container">
                <table class="tabla-contratos">
                    <thead><tr><th>N° OFMA</th><th>Nombre</th><th>Motivo</th><th>Fecha</th><th>Rechazado por</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($postulantes_rechazados as $p): ?>
                            <tr class="fila-rechazada">
                                <td><strong><?= htmlspecialchars($p['numero_ofma']) ?></strong></td>
                                <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                <td style="white-space: normal; max-width: 300px; font-size: 11px;"><?= htmlspecialchars(substr($p['motivo_rechazo'], 0, 100)) ?>...</td>
                                <td><?= formatDateTime($p['fecha_rechazo']) ?></td>
                                <td><?= htmlspecialchars($p['rechazado_por_nombre'] ?? '-') ?></td>
                                <td><button class="btn btn-warning btn-sm" onclick="reactivarTramite(<?= $p['id'] ?>, '<?= htmlspecialchars($p['nombre_completo']) ?>')"><i class="fas fa-redo"></i> Reactivar</button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL RECHAZO -->
<div class="modal-overlay" id="modalRechazo">
    <div class="modal-box" style="max-width:550px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #7F0000, #B71C1C);"><h5><i class="fas fa-times-circle"></i> Rechazar Postulante</h5><button class="close-modal" onclick="cerrarModal('modalRechazo')">&times;</button></div>
        <form method="POST" id="formRechazo">
            <input type="hidden" name="accion" value="rechazar">
            <input type="hidden" name="postulante_id" id="rechazoPostulanteId">
            <div class="modal-body">
                <div style="background:#fff5f5;border-left:4px solid #dc3545;padding:12px 15px;border-radius:6px;margin-bottom:20px;">
                    <div style="font-size:12px;color:#721c24;"><i class="fas fa-exclamation-triangle"></i> Vas a rechazar al postulante:</div>
                    <div style="font-weight:700;color:#8B0000;font-size:15px;margin-top:5px;" id="rechazoNombre">-</div>
                </div>
                <label class="form-label" style="font-weight:600;color:#721c24;">Motivo del rechazo *</label>
                <textarea name="motivo" id="motivoRechazo" class="form-control motivo-textarea" required placeholder="Explique detalladamente..." maxlength="500"></textarea>
                <div class="contador-caracteres"><span id="contadorMotivo">0</span> / 500 caracteres</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalRechazo')">Cancelar</button>
                <button type="submit" class="btn btn-danger"><i class="fas fa-times"></i> Confirmar Rechazo</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL LISTAS -->
<!-- MODAL LISTAS (Paso 2) -->
<div class="modal-overlay" id="modalListas">
    <div class="modal-box" style="max-width: 1000px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #0D1B4A, #1A2A6C);">
            <h5 style="color:white;margin:0;"><i class="fas fa-folder-open"></i> Listas Recibidas (Dirección → Dotación)</h5>
            <button class="close-modal" style="color:white;opacity:1;" onclick="cerrarModal('modalListas')">&times;</button>
        </div>
        <div class="modal-body" style="padding:15px;overflow-x:auto;max-height:600px;background:#f8f9fa;">
            <?php if (empty($listas_generadas)): ?>
                <p class="text-muted text-center py-3">No hay listas generadas aún.</p>
            <?php else: ?>
                <?php foreach ($listas_generadas as $l): ?>
                    <div class="card mb-3" style="border-left: 4px solid #1A2A6C; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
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
                                        <thead style="background:#e7f3ff;">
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

<form method="POST" id="formAprobar" style="display:none;"><input type="hidden" name="accion" value="aprobar"><input type="hidden" name="postulante_id" id="aprobarPostulanteId"></form>

<script>
function cerrarModal(id) { document.getElementById(id).classList.remove('active'); document.body.style.overflow = ''; }
function verListas() { document.getElementById('modalListas').classList.add('active'); document.body.style.overflow = 'hidden'; }
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', function(e) { if (e.target === this) { this.classList.remove('active'); document.body.style.overflow = ''; } });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { document.querySelectorAll('.modal-overlay.active').forEach(m => { m.classList.remove('active'); document.body.style.overflow = ''; }); }
});
function aprobar(id, nombre) {
    // ✅ Sin confirm, ejecuta directo
    document.getElementById('aprobarPostulanteId').value = id;
    document.getElementById('formAprobar').submit();
}
function abrirModalRechazo(id, nombre) {
    document.getElementById('rechazoPostulanteId').value = id;
    document.getElementById('rechazoNombre').textContent = nombre;
    document.getElementById('motivoRechazo').value = '';
    document.getElementById('contadorMotivo').textContent = '0';
    document.getElementById('modalRechazo').classList.add('active');
    document.body.style.overflow = 'hidden';
}
document.getElementById('motivoRechazo')?.addEventListener('input', function() { document.getElementById('contadorMotivo').textContent = this.value.length; });
document.getElementById('formRechazo')?.addEventListener('submit', function(e) {
    const motivo = document.getElementById('motivoRechazo').value.trim();
    if (motivo.length < 10) { e.preventDefault(); alert('El motivo debe ser más detallado (mínimo 10 caracteres)'); return; }
    if (!confirm('¿Confirmar el rechazo?')) { e.preventDefault(); }
});
function reactivarTramite(id, nombre) {
    if (!confirm(`¿Reactivar el trámite de ${nombre}?\n\nEl postulante volverá a estado EN_DOTACION.`)) return;
    const form = document.createElement('form'); form.method = 'POST'; form.action = '<?= SITE_URL ?>modulos/contratos/reactivar.php';
    const inputId = document.createElement('input'); inputId.type = 'hidden'; inputId.name = 'postulante_id'; inputId.value = id;
    form.appendChild(inputId); document.body.appendChild(form); form.submit();
}
</script>
<?php include_once '../../includes/footer.php'; ?>