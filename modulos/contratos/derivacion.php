<?php
// modulos/contratos/derivacion.php - Paso 3: Derivación a DGAA (V3 - Diseño V1)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$db = db();
$page_title = 'Derivación a DGAA';
$active = 'derivacion';

$cargo = $_SESSION['user_cargo'] ?? '';
$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$es_dotacion = (strpos(strtolower($cargo), 'dotacion') !== false);
$puede_derivar = ($es_dotacion || $unidad_codigo === 'DIRECCION' || isDirector() || isAdmin());

if (!$puede_derivar) {
    setAlert('No tiene permisos para acceder a este módulo', 'error');
    redirect('modulos/contratos/index.php');
}

// ============================================
// PROCESAR DERIVACIÓN A DGAA
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['postulantes'])) {
    $postulantes_ids = $_POST['postulantes'];
    $observaciones = sanitize($_POST['observaciones'] ?? '');
    $lista_existente = (int)($_POST['lista_existente'] ?? 0);

    if (empty($postulantes_ids)) {
        setAlert('Seleccione al menos un postulante', 'error');
    } else {
        try {

            foreach ($postulantes_ids as $postulante_id) {
                $ci = sanitize($_POST['ci_' . $postulante_id] ?? '');
                $tipo_contrato = sanitize($_POST['tipo_contrato_' . $postulante_id] ?? '');
                $unidad_destino_id = (int)($_POST['unidad_destino_' . $postulante_id] ?? 0);
                $fecha_solicitud = $_POST['fecha_solicitud_' . $postulante_id] ?? '';
                $evaluacion = $_POST['evaluacion_' . $postulante_id] ?? '';

                if (empty($ci) || empty($tipo_contrato) || !$unidad_destino_id || empty($fecha_solicitud) || empty($evaluacion)) {
                    $nombre = fetchOne("SELECT nombre_completo FROM postulantes WHERE id = ?", [$postulante_id])['nombre_completo'] ?? 'Desconocido';
                    throw new Exception('Faltan datos para: ' . $nombre);
                }

                query("UPDATE postulantes SET ci = ?, tipo_contrato = ?, unidad_destino_id = ?, fecha_solicitud = ?, evaluacion = ? WHERE id = ?",
                    [$ci, $tipo_contrato, $unidad_destino_id, $fecha_solicitud, $evaluacion, $postulante_id]);

                registrarMovimiento($postulante_id, 'EDICION', $_SESSION['user_unidad_id'], null, 'Datos completados antes de derivar a DGAA');
            }

            if ($lista_existente > 0) {
                $lista = fetchOne("SELECT * FROM listas_contratos WHERE id = ? AND estado = 'ENVIADA' AND tipo = 'DOTACION_DGAA'", [$lista_existente]);
                if (!$lista) throw new Exception('La lista seleccionada no está disponible');
                
                $unidad_dgaa = getUnidadSistemaByCodigo('DGAA');
                
                foreach ($postulantes_ids as $postulante_id) {
                    $existe = fetchOne("SELECT id FROM lista_contratos_postulantes WHERE lista_id = ? AND postulante_id = ?", [$lista_existente, $postulante_id]);
                    if (!$existe) query("INSERT INTO lista_contratos_postulantes (lista_id, postulante_id) VALUES (?, ?)", [$lista_existente, $postulante_id]);
                    
                    query("UPDATE postulantes SET estado = 'EN_DGAA' WHERE id = ?", [$postulante_id]);
                    registrarMovimiento($postulante_id, 'DERIVACION', $_SESSION['user_unidad_id'], $unidad_dgaa['id'], 'Agregado a lista existente ' . $lista['numero_lista']);
                }
                setAlert('✅ Postulantes agregados a la lista ' . $lista['numero_lista'], 'success');
            } else {
                // ESTA FUNCIÓN YA HACE SU PROPIO COMMIT INTERNO
                $resultado = ContratosHelper::crearLista('DOTACION_DGAA', $postulantes_ids, $observaciones);
                $_SESSION['pdf_pendiente'] = $resultado['lista_id'];
                setAlert('✅ Lista ' . $resultado['numero_lista'] . ' derivada a DGAA', 'success');
            }

            redirect('modulos/contratos/derivacion.php');
            
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack(); // <-- LA SOLUCIÓN ESTÁ AQUÍ
            setAlert('Error: ' . $e->getMessage(), 'error');
        }
    }
}

$postulantes = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    WHERE p.estado = 'APROBADO_DOTACION'
    ORDER BY p.fecha_ingreso ASC
");

$listas_disponibles = fetchAll("
    SELECT l.*, (SELECT COUNT(*) FROM lista_contratos_postulantes WHERE lista_id = l.id) AS total
    FROM listas_contratos l
    WHERE l.tipo = 'DOTACION_DGAA' AND l.estado = 'ENVIADA'
    ORDER BY l.fecha_derivacion DESC
");

$derivaciones_previas = fetchAll("
    SELECT l.id AS lista_id, l.numero_lista, l.fecha_derivacion, l.fecha_recepcion, l.estado,
           (SELECT COUNT(*) FROM lista_contratos_postulantes WHERE lista_id = l.id) AS total
    FROM listas_contratos l
    WHERE l.tipo = 'DOTACION_DGAA'
    ORDER BY l.fecha_derivacion DESC LIMIT 15
");

$unidades_destino = getUnidadesDestino();

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    /* Estilos idénticos a tu V1 para inputs */
    .tabla-contratos-container { max-height: calc(100vh - 480px); overflow-y: auto; overflow-x: auto; border-radius: 10px; border: 1px solid #e0e0e0; background: white; }
    .tabla-contratos { width: 100%; border-collapse: collapse; font-size: 0.75rem; }
    .tabla-contratos thead th { position: sticky; top: 0; z-index: 100; background: linear-gradient(135deg, #8B6914, #c9a84c) !important; color: white !important; padding: 8px 10px; text-align: left; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .tabla-contratos tbody td { padding: 5px 8px; border-bottom: 1px solid #f0ece7; vertical-align: middle; }
    
    /* Inputs mini */
    .tabla-contratos input[type="text"], 
    .tabla-contratos input[type="date"] { font-size: 0.7rem; padding: 4px 6px; border: 1px solid #ced4da; border-radius: 4px; width: 100%; }
    
    /* Estilos Select2 para tabla */
    .select2-container--default .select2-selection--single { height: 26px !important; font-size: 0.7rem !important; border-radius: 4px !important; border-color: #ced4da !important; background: #fff !important; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 26px !important; font-size: 0.7rem !important; padding-left: 6px !important; padding-right: 20px !important; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 24px !important; }
    .select2-container--default .select2-dropdown { font-size: 0.7rem !important; z-index: 9999; }
    
    .section-card { background: white; border-radius: 14px; padding: 22px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 12px; border-bottom: 2px solid #f0ece7; }
    .section-header h6 { color: #8B6914; margin: 0; font-size: 14px; font-weight: 800; }
    .lista-item { background: linear-gradient(135deg, #fff8e1 0%, #fffbf0 100%); border-left: 5px solid #c9a84c; border-radius: 10px; padding: 15px 18px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-paper-plane" style="color:#c9a84c;"></i>
                        Paso 3: Derivación a DGAA
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">Complete los datos de los postulantes aprobados y derive a DGAA</p>
                </div>
                <div style="display:flex;gap:10px;">
                    <button onclick="verListas()" class="btn btn-info btn-sm"><i class="fas fa-folder-open"></i> Ver Listas Generadas</button>
                    <a href="<?= SITE_URL ?>modulos/contratos/index.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Volver al Panel</a>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <h6><i class="fas fa-clipboard-check"></i> Postulantes aprobados pendientes de derivación <span class="badge ms-2" style="background:#c9a84c;color:#333;"><?= count($postulantes) ?></span></h6>
        </div>
        <form method="POST" id="formDerivacion">
            <div class="tabla-contratos-container">
                <table class="tabla-contratos">
                    <thead>
                        <tr>
                            <th style="width:25px;"><input type="checkbox" id="selectAll"></th>
                            <th>Nombre</th>
                            <th>C.I. *</th>
                            <th>Cargo</th>
                            <th>F. Inicio</th>
                            <th>F. Fin</th>
                            <th>N° OFMA</th>
                            <th>Tipo Contrato *</th>
                            <th style="width:220px;">Unidad Destino *</th>
                            <th>F. Solicitud *</th>
                            <th>Evaluación *</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($postulantes)): ?>
                            <tr><td colspan="11" class="text-center text-muted" style="padding:40px;">
                                <i class="fas fa-inbox" style="font-size:36px;opacity:0.3;display:block;margin-bottom:10px;"></i>
                                No hay postulantes aprobados pendientes de derivar
                            </td></tr>
                        <?php else: ?>
                            <?php foreach ($postulantes as $p): ?>
                                <tr>
                                    <td><input type="checkbox" name="postulantes[]" value="<?= $p['id'] ?>"></td>
                                    <td><strong><?= htmlspecialchars($p['nombre_completo']) ?></strong></td>
                                    <td><input type="text" name="ci_<?= $p['id'] ?>" placeholder="C.I." maxlength="100" value="<?= htmlspecialchars($p['ci'] ?? '') ?>"></td>
                                    <td><?= htmlspecialchars($p['cargo']) ?></td>
                                    <td><?= formatDate($p['fecha_inicio']) ?></td>
                                    <td><?= formatDate($p['fecha_fin']) ?></td>
                                    <td><strong><?= htmlspecialchars($p['numero_ofma']) ?></strong></td>
                                    <td>
                                        <select name="tipo_contrato_<?= $p['id'] ?>" style="font-size:0.7rem;padding:4px 6px;border:1px solid #ced4da;border-radius:4px;width:100%;">
                                            <option value="">Tipo</option>
                                            <?php foreach (['NUEVO', 'RECONTRATO', 'MODIFICATORIO', 'REINGRESO'] as $t): ?>
                                                <option value="<?= $t ?>" <?= ($p['tipo_contrato'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="unidad_destino_<?= $p['id'] ?>" class="select2-unidad" style="width:100%;">
                                            <option value="">Buscar unidad...</option>
                                            <?php foreach ($unidades_destino as $u): ?>
                                                <option value="<?= $u['id'] ?>" <?= ($p['unidad_destino_id'] ?? 0) == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nombre']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="date" name="fecha_solicitud_<?= $p['id'] ?>" value="<?= $p['fecha_solicitud'] ?? '' ?>"></td>
                                    <td><input type="date" name="evaluacion_<?= $p['id'] ?>" value="<?= $p['evaluacion'] ?? date('Y-m-d') ?>"></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (!empty($postulantes)): ?>
                <div class="row mt-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Agregar a lista existente (opcional)</label>
                        <select name="lista_existente" class="form-select form-select-sm" style="font-size:0.75rem;">
                            <option value="0">➕ Crear nueva lista</option>
                            <?php foreach ($listas_disponibles as $l): ?>
                                <option value="<?= $l['id'] ?>">📂 <?= htmlspecialchars($l['numero_lista']) ?> (<?= $l['total'] ?> postulantes)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" style="font-size:0.75rem;font-weight:600;">Observaciones</label>
                        <input type="text" name="observaciones" class="form-control form-control-sm" placeholder="Opcional..." style="font-size:0.75rem;">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary-custom btn-sm w-100" style="font-size:0.75rem;">
                            <i class="fas fa-paper-plane"></i> Derivar a DGAA
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!empty($derivaciones_previas)): ?>
        <div class="section-card">
            <div class="section-header"><h6><i class="fas fa-history"></i> Historial de derivaciones a DGAA</h6></div>
            <?php foreach ($derivaciones_previas as $d): ?>
                <div class="lista-item">
                    <div>
                        <div style="font-weight:700;color:#8B6914;font-size:14px;"><i class="fas fa-file-alt"></i> <?= htmlspecialchars($d['numero_lista']) ?> <span class="badge bg-secondary ms-2" style="font-size:10px;"><?= $d['total'] ?> postulantes</span></div>
                        <div style="font-size:12px;color:#666;margin-top:3px;">
                            📤 Derivado: <?= formatDateTime($d['fecha_derivacion']) ?>
                            <?php if ($d['fecha_recepcion']): ?> &nbsp;|&nbsp; <span class="text-success">📥 Recibido: <?= formatDateTime($d['fecha_recepcion']) ?></span>
                            <?php else: ?> &nbsp;|&nbsp; <span class="text-warning">⏳ Pendiente de recepción</span><?php endif; ?>
                        </div>
                    </div>
                    <a href="<?= SITE_URL ?>modulos/contratos/pdf_lista.php?lista_id=<?= $d['lista_id'] ?>" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-file-pdf"></i> PDF</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL LISTAS -->
<!-- MODAL LISTAS (Diseño V1 mejorado) -->
<div class="modal-overlay" id="modalListas">
    <div class="modal-box" style="max-width: 1000px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #8B0000, #6B0000);">
            <h5 style="color:white;margin:0;"><i class="fas fa-folder-open"></i> Listas Generadas</h5>
            <button class="close-modal" style="color:white;opacity:1;" onclick="cerrarModal('modalListas')">&times;</button>
        </div>
        <div class="modal-body" style="padding:15px;overflow-x:auto;max-height:600px;background:#f8f9fa;">
            <?php if (empty($derivaciones_previas)): ?>
                <p class="text-muted text-center py-3">No hay listas generadas aún.</p>
            <?php else: ?>
                <?php foreach ($derivaciones_previas as $l): ?>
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
                                    <a href="<?= SITE_URL ?>modulos/contratos/pdf_lista.php?lista_id=<?= $l['lista_id'] ?>" target="_blank" class="btn btn-primary btn-sm">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                </div>
                            </div>
                            
                            <?php
                            // Obtenemos los postulantes de esta lista específica
                            $postulantes_lista = fetchAll("
                                SELECT p.nombre_completo, p.ci, p.cargo, p.tipo_contrato, p.numero_ofma, 
                                       ud.nombre as unidad, p.fecha_solicitud, p.evaluacion
                                FROM lista_contratos_postulantes lcp
                                JOIN postulantes p ON lcp.postulante_id = p.id
                                LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
                                WHERE lcp.lista_id = ?
                                ORDER BY p.nombre_completo ASC
                            ", [$l['lista_id']]);
                            ?>
                            
                            <?php if (!empty($postulantes_lista)): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0" style="font-size:0.75rem; background:white;">
                                        <thead style="background:#f5f0eb;">
                                            <tr>
                                                <th>Contrato</th>
                                                <th>Nombre</th>
                                                <th>CI</th>
                                                <th>Cargo</th>
                                                <th>Unidad</th>
                                                <th>F. Solicitud</th>
                                                <th>Evaluación</th>
                                                <th>N° OFMA</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($postulantes_lista as $p): ?>
                                                <tr>
                                                    <td><span class="badge bg-secondary" style="font-size:0.65rem;"><?= htmlspecialchars($p['tipo_contrato'] ?? 'N/A') ?></span></td>
                                                    <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                                    <td><?= htmlspecialchars($p['ci'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($p['cargo']) ?></td>
                                                    <td><?= htmlspecialchars($p['unidad'] ?? '-') ?></td>
                                                    <td><?= $p['fecha_solicitud'] ? formatDate($p['fecha_solicitud']) : '-' ?></td>
                                                    <td><?= $p['evaluacion'] ? formatDate($p['evaluacion']) : '-' ?></td>
                                                    <td><strong><?= htmlspecialchars($p['numero_ofma'] ?? '-') ?></strong></td>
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

<?php if (isset($_SESSION['pdf_pendiente'])): ?>
<script>window.open('<?= SITE_URL ?>modulos/contratos/pdf_lista.php?lista_id=<?= $_SESSION['pdf_pendiente'] ?>', '_blank');</script>
<?php unset($_SESSION['pdf_pendiente']); endif; ?>

<script>
document.getElementById('selectAll')?.addEventListener('change', function() {
    document.querySelectorAll('input[name="postulantes[]"]').forEach(cb => cb.checked = this.checked);
});
function verListas() { document.getElementById('modalListas').classList.add('active'); document.body.style.overflow = 'hidden'; }
function cerrarModal(id) { document.getElementById(id).classList.remove('active'); document.body.style.overflow = ''; }

$(document).ready(function() {
    // Select2 para la unidad en la tabla
    $('.select2-unidad').each(function() {
        $(this).select2({
            placeholder: 'Buscar unidad...',
            allowClear: true,
            width: '100%',
            dropdownParent: $('#formDerivacion') // Para que no se salga de la tabla
        });
    });
});
</script>
<?php include_once '../../includes/footer.php'; ?>