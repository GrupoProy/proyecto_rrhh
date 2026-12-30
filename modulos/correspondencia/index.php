<?php
// modulos/correspondencia/index.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');
// Restringir acceso solo a la Dirección
if (($_SESSION['user_unidad_codigo'] ?? '') !== 'DIRECCION') {
    setAlert('No tiene permisos para acceder a este módulo', 'error');
    redirect('');
}

$db = db();
$page_title = 'Correspondencia';
$active = 'correspondencia';

// ============================================
// PROCESAR NUEVA CORRESPONDENCIA
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_correspondencia'])) {
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $remitente = sanitize($_POST['remitente']);
    $nro_remitente = sanitize($_POST['nro_remitente']);
    $referencia = sanitize($_POST['referencia']);
    
    try {
        $db->beginTransaction();
        $ultimo = fetchOne("SELECT MAX(nro_correlativo) as ultimo FROM correspondencia")['ultimo'] ?? 0;
        $nuevo_nro = $ultimo + 1;
        
        query("
            INSERT INTO correspondencia (fecha, hora, nro_correlativo, remitente, nro_remitente, referencia, creado_por) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [$fecha, $hora, $nuevo_nro, $remitente, $nro_remitente, $referencia, $_SESSION['user_id']]);
        
        $db->commit();
        setAlert('✅ Correspondencia N° ' . $nuevo_nro . ' registrada.', 'success');
        redirect('modulos/correspondencia/index.php');
    } catch (Exception $e) {
        $db->rollBack();
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}

// ============================================
// PROCESAR NUEVO MOVIMIENTO
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_movimiento'])) {
    $correspondencia_id = (int)$_POST['correspondencia_id'];
    $unidad_destino = sanitize($_POST['unidad_destino']);
    $fecha_recepcion = $_POST['fecha_recepcion'];
    $hora_recepcion = $_POST['hora_recepcion'];
    $nro_correlativo_unidad = sanitize($_POST['nro_correlativo_unidad']);
    
    try {
        query("
            INSERT INTO correspondencia_movimientos (correspondencia_id, unidad_destino, fecha_recepcion, hora_recepcion, nro_correlativo_unidad, registrado_por) 
            VALUES (?, ?, ?, ?, ?, ?)
        ", [$correspondencia_id, $unidad_destino, $fecha_recepcion, $hora_recepcion, $nro_correlativo_unidad, $_SESSION['user_id']]);
        
        setAlert('✅ Movimiento registrado.', 'success');
        redirect('modulos/correspondencia/index.php');
    } catch (Exception $e) {
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}

// ============================================
// PROCESAR EDICIÓN
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_correspondencia'])) {
    $id = (int)$_POST['id_editar'];
    $fecha = $_POST['edit_fecha'];
    $hora = $_POST['edit_hora'];
    $remitente = sanitize($_POST['edit_remitente']);
    $nro_remitente = sanitize($_POST['edit_nro_remitente']);
    $referencia = sanitize($_POST['edit_referencia']);
    
    try {
        query("UPDATE correspondencia SET fecha=?, hora=?, remitente=?, nro_remitente=?, referencia=? WHERE id=?", 
              [$fecha, $hora, $remitente, $nro_remitente, $referencia, $id]);
        setAlert('✅ Correspondencia actualizada.', 'success');
        redirect('modulos/correspondencia/index.php');
    } catch (Exception $e) {
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}

// ============================================
// FILTROS Y BÚSQUEDA
// ============================================
$filtro_desde = $_GET['fecha_desde'] ?? '';
$filtro_hasta = $_GET['fecha_hasta'] ?? '';
$filtro_nro = $_GET['nro_correlativo'] ?? '';
$filtro_busqueda = $_GET['busqueda'] ?? '';

$sql = "SELECT c.*, u.nombre_completo as creador FROM correspondencia c LEFT JOIN usuarios u ON c.creado_por = u.id WHERE 1=1";
$params = [];

if ($filtro_desde) { $sql .= " AND c.fecha >= ?"; $params[] = $filtro_desde; }
if ($filtro_hasta) { $sql .= " AND c.fecha <= ?"; $params[] = $filtro_hasta; }
if ($filtro_nro) { $sql .= " AND c.nro_correlativo = ?"; $params[] = $filtro_nro; }
if ($filtro_busqueda) { 
    $sql .= " AND (c.remitente LIKE ? OR c.referencia LIKE ? OR c.nro_remitente LIKE ?)"; 
    $params[] = "%$filtro_busqueda%";
    $params[] = "%$filtro_busqueda%";
    $params[] = "%$filtro_busqueda%";
}

$sql .= " ORDER BY c.nro_correlativo DESC";
$correspondencias = fetchAll($sql, $params);

// Obtener todos los movimientos
$movimientos_raw = fetchAll("
    SELECT m.*, u.nombre_completo as registrado_por_nombre
    FROM correspondencia_movimientos m
    LEFT JOIN usuarios u ON m.registrado_por = u.id
    ORDER BY m.fecha_recepcion ASC, m.hora_recepcion ASC
");

$movimientos = [];
foreach ($movimientos_raw as $m) {
    $movimientos[$m['correspondencia_id']][] = $m;
}

$lista_remitentes = fetchAll("SELECT nombre FROM remitentes ORDER BY nombre");
$lista_unidades = fetchAll("SELECT nombre FROM unidades_correspondencia ORDER BY nombre");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<!-- Select2 CSS y JS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
    .tabla-libro { font-size: 13px; }
    .tabla-libro th { font-size: 12px; background: #8B0000; color: white; text-align: center; vertical-align: middle; }
    .tabla-libro td { vertical-align: middle; }
    
    .sello-stamp {
        border: 2px solid #1A2A6C;
        border-radius: 6px;
        padding: 6px;
        font-size: 11px;
        text-align: center;
        background: #f8f9fa;
        min-width: 130px;
        color: #333;
        margin: 3px;
        display: inline-block;
        box-shadow: 1px 1px 3px rgba(0,0,0,0.1);
    }
    .sello-stamp .unidad { font-weight: 800; color: #1A2A6C; border-bottom: 1px solid #ccc; padding-bottom: 3px; margin-bottom: 4px; text-transform: uppercase; font-size: 10px; }
    .sello-stamp .fecha-box { display: flex; justify-content: center; gap: 4px; margin: 4px 0; }
    .sello-stamp .fecha-box span { border: 1px solid #999; padding: 1px 4px; border-radius: 3px; font-weight: bold; }
        /* Evitar que el sidebar se trabe por los estilos de la tabla */
        .main-content {
            will-change: margin-left;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .sidebar {
            will-change: width;
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Optimizar la tabla para que no recalcule tanto */
        .tabla-cites {
            contain: content;
        }
        .sello-stamp {
            contain: layout style;
        }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                    <i class="fas fa-book" style="color:#800020;"></i> Libro de Correspondencia
                </h4>
                <div style="display:flex;gap:10px;">
                    <button onclick="abrirModalCorrespondencia()" class="btn btn-primary-custom btn-sm">
                        <i class="fas fa-plus"></i> Registrar Ingreso
                    </button>
                    <button onclick="window.location.href='sellado_masivo.php'" class="btn btn-warning btn-sm text-dark font-weight-bold">
                        <i class="fas fa-stamp"></i> Sellado Masivo
                    </button>
                    <button onclick="abrirModalPDF()" class="btn btn-danger btn-sm">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </button>
                    <button onclick="window.open('pdf_libro_con_sellos.php', '_blank')" class="btn btn-success btn-sm text-white font-weight-bold">
                        <i class="fas fa-file-pdf"></i> Cotejar libro (con Sellos)
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTROS -->
    <div class="card-custom mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" style="font-size:12px;">Búsqueda por Texto</label>
                <input type="text" name="busqueda" class="form-control form-control-sm" value="<?= htmlspecialchars($filtro_busqueda) ?>" placeholder="Remitente, referencia...">
            </div>
            <div class="col-md-2">
                <label class="form-label" style="font-size:12px;">Desde</label>
                <input type="date" name="fecha_desde" class="form-control form-control-sm" value="<?= $filtro_desde ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" style="font-size:12px;">Hasta</label>
                <input type="date" name="fecha_hasta" class="form-control form-control-sm" value="<?= $filtro_hasta ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" style="font-size:12px;">Nro. Correlativo</label>
                <input type="number" name="nro_correlativo" class="form-control form-control-sm" value="<?= $filtro_nro ?>" placeholder="Ej: 3575">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary-custom btn-sm w-100"><i class="fas fa-search"></i> Filtrar</button>
            </div>
        </form>
    </div>

    <div class="card-custom">
        <div class="table-responsive" style="max-height: 650px; overflow-y: auto; overflow-x: auto;">
            <table class="table table-bordered table-hover align-middle tabla-libro">
                <thead style="position: sticky; top: 0; z-index: 10;">
                    <tr>
                        <th style="width: 90px;">Fecha / Hora</th>
                        <th style="width: 70px;">Nro. Correlativo</th>
                        <th style="width: 140px;">Remitente</th>
                        <th style="width: 90px;">Nro. Remitente</th>
                        <th style="width: 200px;">Referencia</th>
                        <th style="width: 150px;">1er Destino</th>
                        <th style="width: 150px;">2do Destino</th>
                        <th style="width: 150px;">3er Destino</th>
                        <th style="width: 100px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($correspondencias)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No hay correspondencia registrada.</td></tr>
                    <?php else: ?>
                        <?php foreach ($correspondencias as $c): ?>
                            <tr>
                                <td class="text-center">
                                    <strong><?= formatDate($c['fecha']) ?></strong><br>
                                    <span class="text-muted"><?= date('H:i', strtotime($c['hora'])) ?></span>
                                </td>
                                <td class="text-center"><h5 class="mb-0 text-danger font-weight-bold"><?= $c['nro_correlativo'] ?></h5></td>
                                <td><?= htmlspecialchars($c['remitente']) ?></td>
                                <td class="text-center"><?= htmlspecialchars($c['nro_remitente']) ?></td>
                                <td><?= nl2br(htmlspecialchars($c['referencia'])) ?></td>
                                
                                <?php for ($i = 0; $i < 3; $i++): ?>
                                    <td class="text-center">
                                        <?php if (isset($movimientos[$c['id']][$i])): ?>
                                            <?php 
                                            $mov = $movimientos[$c['id']][$i]; 
                                            $unidad = strtoupper($mov['unidad_destino']);
                                            
                                            // Lógica de colores (igual que en el PDF)
                                            $bg_color = '#f8f9fa'; $border_color = '#1A2A6C'; $text_color = '#333';
                                            if (strpos($unidad, 'UAPYR') !== false) { $bg_color = '#e6f0ff'; $border_color = '#8B0000'; $text_color = '#8B0000'; }
                                            elseif (strpos($unidad, 'KARDEX') !== false) { $bg_color = '#e6ffe6'; $border_color = '#28a745'; $text_color = '#155724'; }
                                            elseif (strpos($unidad, 'BIENESTAR') !== false) { $bg_color = '#fff9e6'; $border_color = '#ffc107'; $text_color = '#856404'; }
                                            elseif (strpos($unidad, 'UDECP') !== false) { $bg_color = '#f3e5f5'; $border_color = '#6f42c1'; $text_color = '#4a148c'; }
                                            elseif (strpos($unidad, 'DIRECCION GENERAL DE ASUNTOS ADMINISTRATIVOS') !== false) { $bg_color = '#e0f7fa'; $border_color = '#17a2b8'; $text_color = '#0c5460'; }
                                            elseif (strpos($unidad, 'OFICIALIA MAYOR') !== false) { $bg_color = '#ffe6e6'; $border_color = '#dc3545'; $text_color = '#8B0000'; }
                                            elseif (strpos($unidad, 'DIRECCION GENERAL DE ASUNTOS LEGALES') !== false) { $bg_color = '#fff0e6'; $border_color = '#fd7e14'; $text_color = '#8a4b08'; }
                                            ?>
                                            <div class="sello-stamp" style="background:<?= $bg_color ?>; border-color:<?= $border_color ?>; color:<?= $text_color ?>;">
                                                <div class="unidad" style="border-bottom-color:<?= $border_color ?>;"><?= htmlspecialchars($mov['unidad_destino']) ?></div>
                                                <div style="font-weight:bold; font-size:11px;">RECIBIDO</div>
                                                <div class="fecha-box">
                                                    <span style="border-color:<?= $border_color ?>;"><?= formatDate($mov['fecha_recepcion']) ?></span>
                                                    <span style="border-color:<?= $border_color ?>;"><?= date('H:i', strtotime($mov['hora_recepcion'])) ?></span>
                                                </div>
                                                <div style="font-size:10px;">Correlativo:</div>
                                                <div style="font-weight:bold; font-size:12px; color:<?= $text_color ?>;"><?= htmlspecialchars($mov['nro_correlativo_unidad']) ?></div>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>

                                <td class="text-center">
                                    <div class="d-flex flex-column gap-1">
                                        <button class="btn btn-sm btn-primary" title="Sellar" onclick="abrirModalMovimiento(<?= $c['id'] ?>, '<?= htmlspecialchars($c['nro_correlativo']) ?>')">
                                            <i class="fas fa-stamp"></i>
                                        </button>
                                        
                                        <?php if (isset($movimientos[$c['id']]) && count($movimientos[$c['id']]) > 3): ?>
                                            <button class="btn btn-sm btn-info text-white" title="Ver todos los destinos" onclick="verTodosMovimientos(<?= $c['id'] ?>)">
                                                <i class="fas fa-eye"></i> +<?= count($movimientos[$c['id']]) - 3 ?>
                                            </button>
                                        <?php endif; ?>

                                        <button class="btn btn-sm btn-warning" title="Editar" onclick="abrirModalEditar(<?= htmlspecialchars(json_encode($c)) ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: NUEVA CORRESPONDENCIA -->
<div class="modal-overlay" id="modalCorrespondencia">
    <div class="modal-box" style="max-width:700px;">
        <div class="modal-header">
            <h5><i class="fas fa-plus"></i> Registrar Nueva Correspondencia</h5>
            <button class="close-modal" onclick="cerrarModal('modalCorrespondencia')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="crear_correspondencia" value="1">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fecha *</label>
                        <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Hora *</label>
                        <input type="time" name="hora" class="form-control" value="<?= date('H:i') ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Remitente *</label>
                        <div class="input-group">
                            <select name="remitente" id="select_remitente" class="form-select select2-remitente" required>
                                <option value="">Buscar remitente...</option>
                                <?php foreach ($lista_remitentes as $r): ?>
                                    <option value="<?= htmlspecialchars($r['nombre']) ?>"><?= htmlspecialchars($r['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn btn-success" onclick="abrirModalNuevoRemitente()" title="Agregar Nuevo Remitente"><i class="fas fa-plus"></i></button>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nro. Remitente</label>
                        <input type="text" name="nro_remitente" class="form-control" >
                    </div>
                    
                    <div class="col-12 mb-3">
                        <label class="form-label">Referencia *</label>
                        <textarea name="referencia" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalCorrespondencia')">Cancelar</button>
                <button type="submit" class="btn btn-primary-custom">Registrar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: NUEVO MOVIMIENTO (SELLO) -->
<div class="modal-overlay" id="modalMovimiento">
    <div class="modal-box" style="max-width:600px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #1A2A6C, #0D1B4A);">
            <h5><i class="fas fa-stamp"></i> Registrar Recepción (Sello)</h5>
            <button class="close-modal" onclick="cerrarModal('modalMovimiento')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="nuevo_movimiento" value="1">
                <input type="hidden" name="correspondencia_id" id="mov_correspondencia_id">
                
                <div class="alert alert-secondary text-center" style="font-weight:bold;">
                    Correspondencia N°: <span id="mov_nro_correlativo" style="color:#8B0000;font-size:18px;"></span>
                </div>

                <div class="mb-3">
                    <label class="form-label">Unidad que Recibe *</label>
                    <div class="input-group">
                        <select name="unidad_destino" id="select_unidad" class="form-select select2-unidad" required>
                            <option value="">Buscar unidad...</option>
                            <?php foreach ($lista_unidades as $u): ?>
                                <option value="<?= htmlspecialchars($u['nombre']) ?>"><?= htmlspecialchars($u['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-success" onclick="abrirModalNuevaUnidad()" title="Agregar Nueva Unidad"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fecha de Recepción *</label>
                        <input type="date" name="fecha_recepcion" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Hora de Recepción *</label>
                        <input type="time" name="hora_recepcion" class="form-control" value="<?= date('H:i') ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nro. Correlativo de la Unidad </label>
                    <input type="text" name="nro_correlativo_unidad" class="form-control" placeholder="Ej: 3572" >
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalMovimiento')">Cancelar</button>
                <button type="submit" class="btn btn-primary-custom">Guardar Sello</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDITAR CORRESPONDENCIA -->
<div class="modal-overlay" id="modalEditar">
    <div class="modal-box" style="max-width:700px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #8B6914, #C9A84C);">
            <h5><i class="fas fa-edit"></i> Editar Correspondencia</h5>
            <button class="close-modal" onclick="cerrarModal('modalEditar')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="editar_correspondencia" value="1">
                <input type="hidden" name="id_editar" id="edit_id">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Fecha *</label>
                        <input type="date" name="edit_fecha" id="edit_fecha" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Hora *</label>
                        <input type="time" name="edit_hora" id="edit_hora" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Remitente *</label>
                        <input type="text" name="edit_remitente" id="edit_remitente" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nro. Remitente</label>
                        <input type="text" name="edit_nro_remitente" id="edit_nro_remitente" class="form-control" >
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Referencia *</label>
                        <textarea name="edit_referencia" id="edit_referencia" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalEditar')">Cancelar</button>
                <button type="submit" class="btn btn-primary-custom">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EXPORTAR PDF -->
<div class="modal-overlay" id="modalPDF">
    <div class="modal-box" style="max-width:600px;">
        <div class="modal-header" style="background: #8B0000;">
            <h5><i class="fas fa-file-pdf"></i> Exportar a PDF</h5>
            <button class="close-modal" onclick="cerrarModal('modalPDF')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="row mb-4">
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
                <strong>Libro Completo:</strong> Genera todas las hojas y rellena la última hasta llegar al múltiplo de 5 (ej. 20).<br><br>
                <strong>Completar Hoja:</strong> Genera solo las filas vacías con los bordes exactos para que las imprimas sobre una hoja que ya tiene correlativos anteriores (Ej: para imprimir el 8 y 9 en una hoja que ya tiene del 6 al 7).
            </div>
        </div>
        <div class="modal-footer" style="justify-content: space-between;">
            <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalPDF')">Cancelar</button>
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
function generarPDF(modo) {
    let desde = document.getElementById('pdf_desde').value;
    let hasta = document.getElementById('pdf_hasta').value;
    
    if (!desde || !hasta) {
        alert('Por favor, ingrese ambos correlativos.');
        return;
    }
    
    let url = '';
    if (modo === 'normal') {
        url = 'pdf_libro.php?desde=' + desde + '&hasta=' + hasta;
    } else {
        url = 'pdf_completar.php?desde=' + desde + '&hasta=' + hasta;
    }
    
    window.open(url, '_blank');
}
</script>

<!-- MODAL PARA VER TODOS LOS MOVIMIENTOS -->
<div class="modal-overlay" id="modalTodosMovimientos">
    <div class="modal-box" style="max-width:900px;">
        <div class="modal-header" style="background: #1A2A6C;">
            <h5><i class="fas fa-route"></i> Historial Completo de Destinos</h5>
            <button class="close-modal" onclick="cerrarModal('modalTodosMovimientos')">&times;</button>
        </div>
        <div class="modal-body" style="max-height: 500px; overflow-y: auto;">
            <div id="lista_todos_movimientos" style="display:flex; flex-wrap:wrap; gap:10px; justify-content:center;">
                <!-- Se llena vía JS -->
            </div>
        </div>
    </div>
</div>

<!-- MODAL: AGREGAR NUEVO REMITENTE -->
<div class="modal-overlay" id="modalNuevoRemitente">
    <div class="modal-box" style="max-width:400px;">
        <div class="modal-header" style="background: #28a745;">
            <h5><i class="fas fa-plus"></i> Nuevo Remitente</h5>
            <button class="close-modal" onclick="cerrarModal('modalNuevoRemitente')">&times;</button>
        </div>
        <form id="formNuevoRemitente">
            <div class="modal-body">
                <label class="form-label">Nombre del Remitente *</label>
                <input type="text" id="nuevo_remitente_nombre" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalNuevoRemitente')">Cancelar</button>
                <button type="submit" class="btn btn-success">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: AGREGAR NUEVA UNIDAD -->
<div class="modal-overlay" id="modalNuevaUnidad">
    <div class="modal-box" style="max-width:400px;">
        <div class="modal-header" style="background: #28a745;">
            <h5><i class="fas fa-plus"></i> Nueva Unidad</h5>
            <button class="close-modal" onclick="cerrarModal('modalNuevaUnidad')">&times;</button>
        </div>
        <form id="formNuevaUnidad">
            <div class="modal-body">
                <label class="form-label">Nombre de la Unidad *</label>
                <input type="text" id="nueva_unidad_nombre" class="form-control" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalNuevaUnidad')">Cancelar</button>
                <button type="submit" class="btn btn-success">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.select2-remitente').select2({ placeholder: 'Buscar remitente...', allowClear: true, width: '100%', dropdownParent: $('#modalCorrespondencia') });
    $('.select2-unidad').select2({ placeholder: 'Buscar unidad...', allowClear: true, width: '100%', dropdownParent: $('#modalMovimiento') });
});

function abrirModalCorrespondencia() { document.getElementById('modalCorrespondencia').classList.add('active'); document.body.style.overflow = 'hidden'; }
function abrirModalMovimiento(id, nro) { 
    document.getElementById('mov_correspondencia_id').value = id; 
    document.getElementById('mov_nro_correlativo').textContent = nro;
    document.getElementById('modalMovimiento').classList.add('active'); 
    document.body.style.overflow = 'hidden'; 
}
function cerrarModal(id) { document.getElementById(id).classList.remove('active'); document.body.style.overflow = ''; }

function abrirModalEditar(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_fecha').value = data.fecha;
    document.getElementById('edit_hora').value = data.hora;
    document.getElementById('edit_remitente').value = data.remitente;
    document.getElementById('edit_nro_remitente').value = data.nro_remitente;
    document.getElementById('edit_referencia').value = data.referencia;
    document.getElementById('modalEditar').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function abrirModalPDF() { document.getElementById('modalPDF').classList.add('active'); document.body.style.overflow = 'hidden'; }

// VER TODOS LOS MOVIMIENTOS
const todosLosMovimientos = <?= json_encode($movimientos) ?>;
function verTodosMovimientos(id) {
    let contenedor = document.getElementById('lista_todos_movimientos');
    contenedor.innerHTML = '';
    if (todosLosMovimientos[id]) {
        todosLosMovimientos[id].forEach(mov => {
            contenedor.innerHTML += `
                <div class="sello-stamp" style="min-width: 180px; padding: 15px;">
                    <div class="unidad" style="font-size:12px;">${mov.unidad_destino}</div>
                    <div style="font-weight:bold; font-size:14px; margin: 5px 0;">RECIBIDO</div>
                    <div class="fecha-box" style="justify-content:center;">
                        <span>${mov.fecha_recepcion}</span>
                        <span>${mov.hora_recepcion}</span>
                    </div>
                    <div style="font-size:12px; margin-top:5px;">Correlativo:</div>
                    <div style="font-weight:bold; font-size:16px; color:#1A2A6C;">${mov.nro_correlativo_unidad}</div>
                    <div style="font-size:9px; color:#999; margin-top:5px;">Registrado por: ${mov.registrado_por_nombre || 'Sistema'}</div>
                </div>
            `;
        });
    }
    document.getElementById('modalTodosMovimientos').classList.add('active');
    document.body.style.overflow = 'hidden';
}

// MODALES PARA AGREGAR REMITENTE / UNIDAD
function abrirModalNuevoRemitente() { document.getElementById('modalNuevoRemitente').classList.add('active'); document.body.style.overflow = 'hidden'; }
function abrirModalNuevaUnidad() { document.getElementById('modalNuevaUnidad').classList.add('active'); document.body.style.overflow = 'hidden'; }

// ENVÍO AJAX PARA REMITENTE
document.getElementById('formNuevoRemitente').addEventListener('submit', function(e) {
    e.preventDefault();
    let nombre = document.getElementById('nuevo_remitente_nombre').value.trim();
    if (nombre !== "") {
        fetch('agregar_remitente.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'nombre=' + encodeURIComponent(nombre)
        }).then(res => res.json()).then(data => {
            if (data.success) {
                let newOption = new Option(nombre, nombre, true, true);
                $('#select_remitente').append(newOption).trigger('change');
                cerrarModal('modalNuevoRemitente');
                document.getElementById('formNuevoRemitente').reset();
            } else {
                alert('Error: ' + data.message);
            }
        }).catch(err => alert('Error de conexión'));
    }
});

// ENVÍO AJAX PARA UNIDAD
document.getElementById('formNuevaUnidad').addEventListener('submit', function(e) {
    e.preventDefault();
    let nombre = document.getElementById('nueva_unidad_nombre').value.trim();
    if (nombre !== "") {
        fetch('agregar_unidad.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'nombre=' + encodeURIComponent(nombre)
        }).then(res => res.json()).then(data => {
            if (data.success) {
                let newOption = new Option(nombre, nombre, true, true);
                $('#select_unidad').append(newOption).trigger('change');
                cerrarModal('modalNuevaUnidad');
                document.getElementById('formNuevaUnidad').reset();
            } else {
                alert('Error: ' + data.message);
            }
        }).catch(err => alert('Error de conexión'));
    }
});
</script>

<?php include_once '../../includes/footer.php'; ?>