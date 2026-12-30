<?php
// modulos/cites/externas.php - Lista de Notas Externas
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$db = db();
$page_title = 'Notas Externas';
$active = 'externas';
$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$es_direccion = ($unidad_codigo === 'DIRECCION' || isDirector() || isAdmin());

// ============================================
// PROCESAR ACCIONES RÁPIDAS
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_rapida'])) {
    $nota_id = (int)$_POST['nota_id'];
    $accion = $_POST['accion_rapida'];
    
    try {
        $nota = fetchOne("SELECT creado_por, firmado, archivado FROM notas_externas WHERE id = ?", [$nota_id]);
        
        if ($accion === 'anular' && !$es_direccion && $nota['creado_por'] != $_SESSION['user_id']) {
            throw new Exception('No tiene permisos para anular esta nota');
        }
        
        if (in_array($accion, ['firmar', 'archivar']) && !$es_direccion) {
            throw new Exception('No tiene permisos para realizar esta acción');
        }

        if ($accion === 'firmar') {
            query("UPDATE notas_externas SET firmado = 1 WHERE id = ?", [$nota_id]);
            setAlert('Nota marcada como firmada', 'success');
        } elseif ($accion === 'archivar') {
            query("UPDATE notas_externas SET archivado = 1, estado = 'COMPLETADO' WHERE id = ?", [$nota_id]);
            setAlert('Nota archivada correctamente', 'success');
        } elseif ($accion === 'anular') {
            query("UPDATE notas_externas SET estado = 'ANULADO', motivo_anulacion = 'Anulado' WHERE id = ?", [$nota_id]);
            setAlert('Nota anulada', 'warning');
        }
    } catch (Exception $e) {
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
    redirect('modulos/cites/externas.php');
}

// ============================================
// FILTROS Y BÚSQUEDA
// ============================================
$filtro_estado = $_GET['estado'] ?? '';
$filtro_busqueda = $_GET['busqueda'] ?? '';
$filtro_mis_notas = isset($_GET['mis_notas']) && $_GET['mis_notas'] == '1';

$sql = "SELECT n.*, u.nombre_completo AS elaborado_por_nombre
        FROM notas_externas n
        LEFT JOIN usuarios u ON n.elaborado_por = u.id
        WHERE 1=1";
$params = [];

if ($filtro_estado) {
    $sql .= " AND n.estado = ?";
    $params[] = $filtro_estado;
}

if ($filtro_busqueda) {
    $sql .= " AND (n.numero_cite LIKE ? OR n.destinatario LIKE ? OR n.institucion_destinataria LIKE ? OR n.referencia LIKE ?)";
    $params[] = "%$filtro_busqueda%";
    $params[] = "%$filtro_busqueda%";
    $params[] = "%$filtro_busqueda%";
    $params[] = "%$filtro_busqueda%";
}

if ($filtro_mis_notas) {
    $sql .= " AND n.creado_por = ?";
    $params[] = $_SESSION['user_id'];
}

$sql .= " ORDER BY CAST(n.numero_cite AS UNSIGNED) DESC LIMIT 200";
$notas = fetchAll($sql, $params);

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    .tabla-cites-container {
        max-height: calc(100vh - 340px);
        overflow-y: auto;
        overflow-x: auto;
        border-radius: 10px;
        border: 1px solid #e0e0e0;
        background: white;
    }
    .tabla-cites {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
    /* Quitamos el nowrap global o controlamos cada columna */
    }

    /* Destinatario e Institución/Cargo: con límite de ancho y salto de línea */
    .tabla-cites td:nth-child(3),
    .tabla-cites td:nth-child(4) {
        white-space: normal;
        max-width: 180px;
        min-width: 130px;
    }

    /* Referencia: le damos buen espacio para que no se aplaste en 4 líneas */
    .tabla-cites td.referencia {
        white-space: normal;
        min-width: 250px;
        max-width: 320px;
        font-size: 10px;
    }

    /* Columnas fijas cortas (N° CITE, Fecha, Elaborado, Estado, Acciones) */
    .tabla-cites td:nth-child(1),
    .tabla-cites td:nth-child(2),
    .tabla-cites td:nth-child(6),
    .tabla-cites td:nth-child(7),
    .tabla-cites td:nth-child(8) {
        white-space: nowrap;
    }
    .tabla-cites thead th {
        position: sticky;
        top: 0;
        z-index: 100;
        background: linear-gradient(135deg, #8B6914, #C9A84C) !important;
        color: white !important;
        padding: 12px 10px;
        text-align: left;
        font-size: 10px;
        font-weight: 700;
        border-bottom: 2px solid #6B5000;
    }
    .tabla-cites tbody td {
        padding: 9px 10px;
        border-bottom: 1px solid #f0ece7;
        vertical-align: middle;
    }
    .tabla-cites tbody tr:hover {
        background: rgba(201, 168, 76, 0.08);
    }
    .tabla-cites td.referencia {
        white-space: normal;
        max-width: 300px;
        font-size: 10px;
    }
    .badge-estado {
        font-size: 10px;
        padding: 4px 10px;
        border-radius: 12px;
        font-weight: 700;
        display: inline-block;
    }
    .badge-pendiente { background: #fff3cd; color: #856404; }
    .badge-completado { background: #d4edda; color: #155724; }
    .badge-anulado { background: #f8d7da; color: #721c24; text-decoration: line-through; }
    .fila-anulada { opacity: 0.6; background: #f8f9fa !important; }
    
    .btn-accion {
        width: 26px;
        height: 26px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        border: none;
        color: white;
        font-size: 11px;
        transition: all 0.2s;
        margin-right: 3px;
    }
    .btn-accion:hover { transform: translateY(-2px); opacity: 0.9; color: white; }
    .btn-ver { background: #17a2b8; }
    .btn-word { background: #28a745; }
    .btn-firmar { background: #007bff; }
    .btn-archivar { background: #6c757d; }
    .btn-editar { background: #ffc107; color: #333; }
    .btn-anular { background: #dc3545; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-envelope" style="color:#C9A84C;"></i>
                        Cuaderno de Notas Externas
                    </h4>
                </div>
                <div style="display:flex;gap:10px;">
                    <?php if (CitesHelper::puedeCrearCites()): ?>
                        <a href="<?= SITE_URL ?>modulos/cites/nueva_externa.php" class="btn btn-primary-custom btn-sm">
                            <i class="fas fa-plus"></i> Nueva Nota
                        </a>
                    <!-- BOTÓN DE PDF (SOLO DIRECCIÓN) -->
                    <?php if (($_SESSION['user_unidad_codigo'] ?? '') === 'DIRECCION' || isDirector() || isAdmin()): ?>
                        <button onclick="abrirModalPDF()" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf"></i> Exportar PDF
                        </button>
                    <?php endif; ?>
                    <?php endif; ?>
                    <a href="<?= SITE_URL ?>" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card-custom mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label style="font-size:0.75rem;font-weight:600;">Búsqueda</label>
                <input type="text" name="busqueda" class="form-control form-control-sm"
                       placeholder="N° CITE, destinatario..." value="<?= htmlspecialchars($filtro_busqueda) ?>">
            </div>
            <div class="col-md-2">
                <label style="font-size:0.75rem;font-weight:600;">Estado</label>
                <select name="estado" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="PENDIENTE" <?= $filtro_estado == 'PENDIENTE' ? 'selected' : '' ?>>Pendiente</option>
                    <option value="COMPLETADO" <?= $filtro_estado == 'COMPLETADO' ? 'selected' : '' ?>>Completado</option>
                    <option value="ANULADO" <?= $filtro_estado == 'ANULADO' ? 'selected' : '' ?>>Anulado</option>
                </select>
            </div>
            <div class="col-md-4">
                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" name="mis_notas" value="1" id="checkMisNotas" <?= $filtro_mis_notas ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="form-check-label" for="checkMisNotas" style="font-size:12px; font-weight:600;">Ver solo mis notas</label>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary-custom btn-sm w-100">
                    <i class="fas fa-search"></i> Filtrar
                </button>
                <a href="<?= SITE_URL ?>modulos/cites/externas.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Tabla -->
    <div class="card-custom">
        <div class="tabla-cites-container">
            <table class="tabla-cites">
                <thead>
                    <tr>
                        <th>N° CITE</th>
                        <th>Fecha</th>
                        <th>Destinatario</th>
                        <th>Institución</th>
                        <th>Referencia</th>
                        <th>Elaborado por</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($notas)): ?>
                        <tr><td colspan="8" class="text-center text-muted" style="padding:40px;">No hay notas externas registradas</td></tr>
                    <?php else: ?>
                        <?php foreach ($notas as $n): ?>
                            <tr class="<?= $n['estado'] === 'ANULADO' ? 'fila-anulada' : '' ?>">
                                <td><strong><?= htmlspecialchars($n['numero_cite']) ?></strong></td>
                                <td><?= formatDate($n['fecha']) ?></td>
                                <td><?= htmlspecialchars($n['destinatario']) ?></td>
                                <td><?= htmlspecialchars($n['institucion_destinataria']) ?></td>
                                <td class="referencia"><?= htmlspecialchars(substr($n['referencia'], 0, 80)) ?>...</td>
                                <td><?= htmlspecialchars($n['elaborado_por_nombre'] ?? '-') ?></td>
                                <td>
                                    <?php if ($n['estado'] === 'PENDIENTE'): ?>
                                        <span class="badge-estado badge-pendiente">PENDIENTE</span>
                                    <?php elseif ($n['estado'] === 'COMPLETADO'): ?>
                                        <span class="badge-estado badge-completado">COMPLETADO</span>
                                    <?php else: ?>
                                        <span class="badge-estado badge-anulado">ANULADO</span>
                                    <?php endif; ?>
                                </td>
                                <td style="min-width: 120px;">
                                    <!-- BOTÓN VER (TODOS) -->
                                    <a href="<?= urlSegura('modulos/cites/ver_externa.php', $n['id'], 'nota_externa') ?>" 
                                       class="btn-accion btn-ver" title="Ver Detalle">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <!-- ACCIONES SOLO PARA DIRECCIÓN -->
                                    <?php if ($es_direccion && $n['estado'] === 'PENDIENTE'): ?>
                                        <?php if (!$n['firmado']): ?>
                                            <button type="button" class="btn-accion btn-firmar" title="Marcar como Firmado" 
                                                    onclick="accionRapida(<?= $n['id'] ?>, 'firmar', '¿Marcar esta nota como firmada?')">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($n['firmado'] && !$n['archivado']): ?>
                                            <button type="button" class="btn-accion btn-archivar" title="Archivar Nota" 
                                                    onclick="accionRapida(<?= $n['id'] ?>, 'archivar', '¿Archivar esta nota?')">
                                                <i class="fas fa-box"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <!-- ANULAR (DIRECCIÓN O CREADOR) -->
                                    <?php if ($n['estado'] === 'PENDIENTE' && ($es_direccion || $n['creado_por'] == $_SESSION['user_id'])): ?>
                                        <button type="button" class="btn-accion btn-anular" title="Anular Nota" 
                                                onclick="accionRapida(<?= $n['id'] ?>, 'anular', '¿Estás seguro de ANULAR esta nota?')">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                    <?php endif; ?>

                                    <!-- EDITAR (SOLO DIRECCIÓN) -->
                                    <?php if ($es_direccion && $n['estado'] !== 'ANULADO'): ?>
                                        <a href="<?= urlSegura('modulos/cites/editar_externa.php', $n['id'], 'nota_externa') ?>" 
                                           class="btn-accion btn-editar" title="Editar Nota">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Formulario Oculto para Acciones Rápidas -->
<form id="formAccionRapida" method="POST" style="display:none;">
    <input type="hidden" name="accion_rapida" id="inputAccionRapida">
    <input type="hidden" name="nota_id" id="inputNotaId">
</form>

<script>
function accionRapida(id, accion, mensaje) {
    if (confirm(mensaje)) {
        document.getElementById('inputNotaId').value = id;
        document.getElementById('inputAccionRapida').value = accion;
        document.getElementById('formAccionRapida').submit();
    }
}
</script>
<!-- MODAL: EXPORTAR PDF -->
<div class="modal-overlay" id="modalPDF">
    <div class="modal-box" style="max-width:550px;">
        <div class="modal-header" style="background: #8B0000;">
            <h5><i class="fas fa-file-pdf"></i> Exportar a PDF</h5>
            <button class="close-modal" onclick="cerrarModalPDF()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Desde Correlativo *</label>
                    <input type="number" id="pdf_desde" class="form-control" required placeholder="Ej: 1">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Hasta Correlativo *</label>
                    <input type="number" id="pdf_hasta" class="form-control" required placeholder="Ej: 17">
                </div>
            </div>

            <div class="alert alert-info" style="font-size:12px;">
                <i class="fas fa-info-circle"></i> 
                <strong>Libro Completo:</strong> Genera todas las hojas y rellena la última hasta llegar al múltiplo de 5.<br><br>
                <strong>Completar Hoja:</strong> Genera solo las filas vacías con los bordes exactos para que las imprimas sobre una hoja que ya tiene correlativos anteriores.
            </div>
        </div>
        <div class="modal-footer" style="justify-content: space-between;">
            <button type="button" class="btn btn-secondary" onclick="cerrarModalPDF()">Cancelar</button>
            <div>
                <button type="button" class="btn btn-primary-custom" onclick="generarPDF('normal')">
                    <i class="fas fa-book"></i> Libro Completo
                </button>
                <button type="button" class="btn btn-warning" onclick="generarPDF('completar')">
                    <i class="fas fa-fill-drip"></i> Completar Hoja
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function abrirModalPDF() { document.getElementById('modalPDF').classList.add('active'); document.body.style.overflow = 'hidden'; }
function cerrarModalPDF() { document.getElementById('modalPDF').classList.remove('active'); document.body.style.overflow = ''; }

function generarPDF(modo) {
    let desde = document.getElementById('pdf_desde').value;
    let hasta = document.getElementById('pdf_hasta').value;
    
    if (!desde || !hasta) {
        alert('Por favor, ingrese ambos correlativos.');
        return;
    }
    
    let url = '<?= SITE_URL ?>modulos/cites/<?= $active === "internas" ? "pdf_internas" : "pdf_externas" ?>.php?desde=' + desde + '&hasta=' + hasta;
    
    if (modo === 'completar') {
        url += '&modo=completar';
    }
    
    window.open(url, '_blank');
}
</script>
<?php include_once '../../includes/footer.php'; ?>