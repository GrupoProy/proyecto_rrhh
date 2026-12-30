<?php
// modulos/correspondencia/sellado_masivo.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');

$db = db();
$page_title = 'Sellado Masivo';
$active = 'correspondencia';

// ============================================
// INICIALIZAR LISTA TEMPORAL EN SESIÓN
// ============================================
if (!isset($_SESSION['sellado_lista'])) {
    $_SESSION['sellado_lista'] = [];
}

// ============================================
// AGREGAR / QUITAR DE LA LISTA TEMPORAL
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_lista'])) {
    $accion = $_POST['accion_lista'];
    
    if ($accion === 'agregar') {
        $correlativos_nuevos = array_map('intval', $_POST['correlativos'] ?? []);
        // Unimos las nuevas con las que ya estaban
        $_SESSION['sellado_lista'] = array_unique(array_merge($_SESSION['sellado_lista'], $correlativos_nuevos));
        setAlert('Correlativos agregados a la lista de trabajo.', 'success');
    } elseif ($accion === 'quitar') {
        $correlativo_quitar = (int)($_POST['correlativo'] ?? 0);
        $_SESSION['sellado_lista'] = array_diff($_SESSION['sellado_lista'], [$correlativo_quitar]);
        setAlert('Correlativo quitado.', 'info');
    } elseif ($accion === 'limpiar') {
        $_SESSION['sellado_lista'] = [];
        setAlert('Lista de trabajo vaciada.', 'info');
    }
    redirect('modulos/correspondencia/sellado_masivo.php');
}

// ============================================
// PROCESAR SELLADO MASIVO (DE LA LISTA TEMPORAL)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_sellos'])) {
    $correspondencia_ids = $_POST['correspondencia_id'] ?? [];
    $unidad_destino = $_POST['unidad_destino'] ?? [];
    $fecha_recepcion = $_POST['fecha_recepcion'] ?? [];
    $hora_recepcion = $_POST['hora_recepcion'] ?? [];
    $nro_correlativo_unidad = $_POST['nro_correlativo_unidad'] ?? [];

    try {
        $db->beginTransaction();
        $contador = 0;

        for ($i = 0; $i < count($correspondencia_ids); $i++) {
            if (!empty($unidad_destino[$i]) && !empty($correspondencia_ids[$i])) {
                query("INSERT INTO correspondencia_movimientos (correspondencia_id, unidad_destino, fecha_recepcion, hora_recepcion, nro_correlativo_unidad, registrado_por) VALUES (?, ?, ?, ?, ?, ?)",
                    [$correspondencia_ids[$i], sanitize($unidad_destino[$i]), $fecha_recepcion[$i], $hora_recepcion[$i], sanitize($nro_correlativo_unidad[$i]), $_SESSION['user_id']]);
                $contador++;
                
                // Obtener el correlativo para quitarlo de la lista temporal
                $corr = fetchOne("SELECT nro_correlativo FROM correspondencia WHERE id = ?", [$correspondencia_ids[$i]])['nro_correlativo'];
                $_SESSION['sellado_lista'] = array_diff($_SESSION['sellado_lista'], [$corr]);
            }
        }
        $db->commit();
        setAlert("✅ Se han registrado $contador sellos.", 'success');
        redirect('modulos/correspondencia/sellado_masivo.php');
    } catch (Exception $e) {
        $db->rollBack();
        setAlert('Error al guardar: ' . $e->getMessage(), 'error');
    }
}

// ============================================
// OBTENER DATOS
// ============================================
$ver_todas = isset($_GET['ver_todas']) && $_GET['ver_todas'] == '1';
$buscar = $_GET['buscar'] ?? '';

// Consulta para la lista de selección (parte superior)
$sql_buscar = "SELECT c.*, 
               (SELECT COUNT(*) FROM correspondencia_movimientos m WHERE m.correspondencia_id = c.id) as total_movimientos
               FROM correspondencia c
               WHERE (SELECT COUNT(*) FROM correspondencia_movimientos m WHERE m.correspondencia_id = c.id) < 3";
if (!$ver_todas) $sql_buscar .= " AND (SELECT COUNT(*) FROM correspondencia_movimientos m WHERE m.correspondencia_id = c.id) = 0";
if ($buscar) $sql_buscar .= " AND (c.nro_correlativo LIKE ? OR c.remitente LIKE ? OR c.referencia LIKE ?)";
$sql_buscar .= " ORDER BY c.nro_correlativo DESC LIMIT 100";
$params_buscar = [];
if ($buscar) { $params_buscar = ["%$buscar%", "%$buscar%", "%$buscar%"]; }
$lista_disponible = fetchAll($sql_buscar, $params_buscar);

// Consulta para la tabla de sellado (solo los de la lista temporal)
$correspondencias = [];
if (!empty($_SESSION['sellado_lista'])) {
    $ids = implode(',', array_map('intval', $_SESSION['sellado_lista']));
    $correspondencias = fetchAll("
        SELECT c.*, (SELECT COUNT(*) FROM correspondencia_movimientos m WHERE m.correspondencia_id = c.id) as total_movimientos
        FROM correspondencia c
        WHERE c.nro_correlativo IN ($ids)
        ORDER BY c.nro_correlativo ASC
    ");
}

$lista_unidades = fetchAll("SELECT nombre FROM unidades_correspondencia ORDER BY nombre");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-stamp" style="color:#8B6914;"></i> Sellado Masivo (Lista de Trabajo)
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">Selecciona los correlativos que deseas sellar y agrégalos a la lista.</p>
                </div>
                <a href="<?= SITE_URL ?>modulos/correspondencia/index.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Volver al Libro</a>
            </div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- SECCIÓN 1: BUSCADOR / AGREGADOR              -->
    <!-- ============================================ -->
    <div class="card-custom mb-4">
        <h6 style="color:#1a2a6b;font-weight:800;margin-bottom:15px;"><i class="fas fa-search"></i> Buscar y Agregar Correlativos</h6>
        
        <form method="GET" class="row g-2 align-items-end mb-3">
            <div class="col-md-6">
                <label class="form-label" style="font-size:12px;">Buscar por N° Correlativo, Remitente o Referencia</label>
                <input type="text" name="buscar" class="form-control form-control-sm" value="<?= htmlspecialchars($buscar) ?>" placeholder="Ej: 270, 281...">
            </div>
            <div class="col-md-3">
                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" name="ver_todas" value="1" id="checkVerTodas" <?= $ver_todas ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="form-check-label" for="checkVerTodas" style="font-size:12px; font-weight:600;">Incluir las que ya tienen 1 o 2 sellos</label>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary-custom btn-sm w-100"><i class="fas fa-search"></i> Buscar</button>
                <a href="sellado_masivo.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i></a>
            </div>
        </form>

        <form method="POST">
            <input type="hidden" name="accion_lista" value="agregar">
            <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                <table class="table table-sm table-bordered" style="font-size:12px;">
                    <thead class="table-light" style="position: sticky; top: 0; z-index: 10;">
                        <tr>
                            <th style="width: 30px;"><input type="checkbox" id="selectAllDisponibles"></th>
                            <th>N° Corr.</th>
                            <th>Referencia</th>
                            <th>Remitente</th>
                            <th>Movimientos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lista_disponible)): ?>
                            <tr><td colspan="5" class="text-center text-muted">No se encontraron correlativos disponibles.</td></tr>
                        <?php else: ?>
                            <?php foreach ($lista_disponible as $c): ?>
                                <tr>
                                    <td><input type="checkbox" name="correlativos[]" value="<?= $c['nro_correlativo'] ?>"></td>
                                    <td class="text-center font-weight-bold" style="color:#8B0000;"><?= $c['nro_correlativo'] ?></td>
                                    <td><?= htmlspecialchars(substr($c['referencia'], 0, 60)) ?>...</td>
                                    <td><?= htmlspecialchars($c['remitente']) ?></td>
                                    <td class="text-center"><?= $c['total_movimientos'] ?>/3</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($lista_disponible)): ?>
                <div class="text-end mt-2">
                    <button type="submit" class="btn btn-info btn-sm text-white"><i class="fas fa-plus"></i> Agregar Seleccionados a la Lista de Trabajo</button>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- ============================================ -->
    <!-- SECCIÓN 2: LISTA DE TRABAJO (SELLADO)        -->
    <!-- ============================================ -->
    <div class="card-custom">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
            <h6 style="color:#1a2a6b;font-weight:800;margin:0;"><i class="fas fa-clipboard-list"></i> Lista de Trabajo para Sellado (<?= count($correspondencias) ?>)</h6>
            <?php if (!empty($correspondencias)): ?>
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="accion_lista" value="limpiar">
                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('¿Vaciar toda la lista de trabajo?')"><i class="fas fa-trash"></i> Vaciar Lista</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($correspondencias)): ?>
            <div class="alert alert-info text-center py-4">
                <i class="fas fa-inbox fs-2 d-block mb-2"></i>
                No has seleccionado ningún correlativo. Busca y agrega los que necesitas sellar.
            </div>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="guardar_sellos" value="1">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle" style="font-size:12px;">
                        <thead class="table-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="width: 60px; text-align:center;">N° Corr.</th>
                                <th>Referencia</th>
                                <th style="width: 200px;">Unidad que Recibe</th>
                                <th style="width: 130px;">Fecha Recepción</th>
                                <th style="width: 100px;">Hora</th>
                                <th style="width: 130px;">N° Corr. Unidad</th>
                                <th style="width: 50px;">Quitar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($correspondencias as $c): ?>
                                <tr>
                                    <td class="text-center font-weight-bold" style="font-size:14px; color:#8B0000;"><?= $c['nro_correlativo'] ?></td>
                                    <td><?= htmlspecialchars(substr($c['referencia'], 0, 50)) ?>...</td>
                                    <td>
                                        <input type="hidden" name="correspondencia_id[]" value="<?= $c['id'] ?>">
                                        <select name="unidad_destino[]" class="form-select form-select-sm select2-unidad">
                                            <option value="">Omitir / Buscar...</option>
                                            <?php foreach ($lista_unidades as $u): ?>
                                                <option value="<?= htmlspecialchars($u['nombre']) ?>"><?= htmlspecialchars($u['nombre']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td><input type="date" name="fecha_recepcion[]" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></td>
                                    <td><input type="time" name="hora_recepcion[]" class="form-control form-control-sm" value="<?= date('H:i') ?>"></td>
                                    <td><input type="text" name="nro_correlativo_unidad[]" class="form-control form-control-sm" placeholder="Ej: 1234"></td>
                                    <td class="text-center">
                                        <!-- Formulario pequeño para quitar un solo correlativo -->
                                        <button type="submit" name="accion_lista" value="quitar" formnovalidate onclick="document.getElementById('inputQuitar').value='<?= $c['nro_correlativo'] ?>'" class="btn btn-sm btn-outline-danger" title="Quitar de la lista"><i class="fas fa-times"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <input type="hidden" name="correlativo" id="inputQuitar" value="">
                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-primary-custom"><i class="fas fa-save"></i> Guardar Sellos de la Lista</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.select2-unidad').select2({ placeholder: 'Buscar unidad...', allowClear: true, width: '100%' });
});

document.getElementById('selectAllDisponibles')?.addEventListener('change', function() {
    document.querySelectorAll('input[name="correlativos[]"]').forEach(cb => cb.checked = this.checked);
});
</script>

<?php include_once '../../includes/footer.php'; ?>