<?php
// modulos/memorandums/index.php - Listado de Memorándums
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';
// Bloquear usuarios externos
bloquearUsuarioExterno('cites');
if (!isLoggedIn()) {
    redirect('login.php');
}

// Verificar permisos (solo ver)
if (!puedeVerMemos()) {
    setAlert('No tiene permisos para acceder a este módulo', 'error');
    redirect('');
}

$db = db();
$page_title = 'Memorándums';
$active = 'memorandums';

// Filtro por tipo
$tipo_filtro = $_GET['tipo'] ?? '';

// Obtener tipos para el filtro
$tipos = fetchAll("SELECT * FROM memorandum_tipos WHERE activo = 1 ORDER BY nombre");

// Obtener memorándums con o sin filtro
if ($tipo_filtro) {
    $memos = fetchAll("
        SELECT 
            m.*,
            t.codigo AS tipo_codigo,
            t.nombre AS tipo_nombre,
            u_dir.nombre_completo AS destinatario_nombre,
            u_firma.nombre_completo AS firma_nombre
        FROM memorandums m
        LEFT JOIN memorandum_tipos t ON m.tipo_id = t.id
        LEFT JOIN funcionarios u_dir ON m.dirigido_a = u_dir.id
        LEFT JOIN funcionarios u_firma ON m.firma = u_firma.id
        WHERE t.codigo = ?
        ORDER BY m.fecha_creacion DESC
    ", [$tipo_filtro]);
} else {
    $memos = fetchAll("
        SELECT 
            m.*,
            t.codigo AS tipo_codigo,
            t.nombre AS tipo_nombre,
            u_dir.nombre_completo AS destinatario_nombre,
            u_firma.nombre_completo AS firma_nombre
        FROM memorandums m
        LEFT JOIN memorandum_tipos t ON m.tipo_id = t.id
        LEFT JOIN funcionarios u_dir ON m.dirigido_a = u_dir.id
        LEFT JOIN funcionarios u_firma ON m.firma = u_firma.id
        ORDER BY m.fecha_creacion DESC
    ");
}

$puede_crear = puedeGestionarMemos();

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div>
                <h4 style="color:#1a2a6b;margin:0;">
                    <i class="fas fa-memo" style="color:#800020;"></i> Memorándums
                </h4>
                <?php if ($tipo_filtro): ?>
                    <span class="badge bg-primary" style="font-size:14px;">
                        Filtro: <?= $tipo_filtro ?>
                        <a href="<?= SITE_URL ?>modulos/memorandums/index.php" style="color:white;text-decoration:none;margin-left:5px;">✕</a>
                    </span>
                <?php endif; ?>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <!-- Filtro por tipo -->
                <select id="filtroTipo" class="form-select" style="width:auto;min-width:150px;" onchange="location.href='<?= SITE_URL ?>modulos/memorandums/index.php?tipo='+this.value">
                    <option value="">Todos los tipos</option>
                    <?php foreach ($tipos as $t): ?>
                        <option value="<?= $t['codigo'] ?>" <?= $t['codigo'] == $tipo_filtro ? 'selected' : '' ?>>
                            <?= $t['nombre'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <?php if ($puede_crear): ?>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php" class="btn btn-primary-custom btn-sm">
                        <i class="fas fa-plus"></i> Nuevo Memo
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card-custom">
    <div class="table-responsive">
        <table class="table table-hover table-custom">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Tipo</th>
                    <th>Fecha</th>
                    <th>Destinatario</th>
                    <th>Firma</th>
                    <th>Etapa</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($memos)): ?>
                    <tr><td colspan="8" class="text-center text-muted">No hay memorándums registrados</td></tr>
                <?php else: ?>
                    <?php foreach ($memos as $m): ?>
                        <tr>
                            <td><strong><?= sanitize($m['numero_memorandum']) ?></strong></td>
                            <td>
                                <span class="badge bg-secondary"><?= sanitize($m['tipo_codigo']) ?></span>
                            </td>
                            <td><?= $m['fecha_emision'] ? formatDate($m['fecha_emision']) : '-' ?></td>
                            <td><?= sanitize($m['destinatario_nombre'] ?? 'N/A') ?></td>
                            <td><?= sanitize($m['firma_nombre'] ?? 'N/A') ?></td>
                            <td><?= sanitize($m['etapa'] ?? '-') ?></td>
                            <td>
                                <span class="badge bg-info"><?= $m['estado'] ?></span>
                            </td>
                            <td>
                                <button onclick="verMemo(<?= $m['id'] ?>)" class="btn btn-primary btn-sm" title="Ver detalle">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function verMemo(id) {
    // Función para ver detalle del memo (modal o página)
    alert('Función de detalle en desarrollo para el memo ID: ' + id);
    // window.location.href = '<?= SITE_URL ?>modulos/memorandums/ver.php?id=' + id;
}
</script>

<?php include_once '../../includes/footer.php'; ?>