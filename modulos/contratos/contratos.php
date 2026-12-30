<?php
// modulos/contratos/contratos.php - Paso 4: N° DIC y Derivación a Kardex/Planillas (V3)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$db = db();
$page_title = 'N° DIC y Kardex/Planillas';
$active = 'contratos_finales';

$unidad_codigo = $_SESSION['user_unidad_codigo'] ?? '';
$es_dotacion = (strpos(strtolower($cargo = $_SESSION['user_cargo'] ?? ''), 'dotacion') !== false);

// SOLO Dirección RRHH (o admin/director)
$puede_finalizar = ($unidad_codigo === 'DIRECCION' || isDirector() || isAdmin());

if (!$puede_finalizar) {
    setAlert('No tiene permisos para acceder a este módulo', 'error');
    redirect('modulos/contratos/index.php');
}

// ============================================
// PROCESAR N° DIC + KARDEX
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['postulantes'])) {
    $postulantes_ids = $_POST['postulantes'];
    $observaciones = sanitize($_POST['observaciones'] ?? '');
    $lista_existente = (int)($_POST['lista_existente'] ?? 0);

    if (empty($postulantes_ids)) {
        setAlert('Seleccione al menos un postulante', 'error');
    } else {
        try {
            $nro_dic_por_postulante = [];
            foreach ($postulantes_ids as $pid) {
                $nro_dic_por_postulante[$pid] = sanitize($_POST['nro_dic_' . $pid] ?? '');
                
                // Validación amigable
                if (empty($nro_dic_por_postulante[$pid])) {
                    $nombre = fetchOne("SELECT nombre_completo FROM postulantes WHERE id = ?", [$pid])['nombre_completo'] ?? 'Desconocido';
                    throw new Exception('Falta asignar el N° DIC para: ' . $nombre);
                }
            }

            // Si se seleccionó una lista existente, actualizamos el Helper para que acepte ese parámetro
            // (Por ahora el Helper crea una nueva, así que pasamos el ID de lista para simular la unión)
            $resultado = ContratosHelper::asignarDICyDerivar($nro_dic_por_postulante, $observaciones, $lista_existente);
            
            $_SESSION['pdf_pendiente'] = $resultado['lista_id'];
            setAlert('✅ N° DIC asignados y lista ' . $resultado['numero_lista'] . ' enviada a Kardex/Planillas.', 'success');
            redirect('modulos/contratos/contratos.php');
        } catch (Exception $e) {
            setAlert('Error: ' . $e->getMessage(), 'error');
        }
    }
}

// ============================================
// OBTENER DATOS
// ============================================
$postulantes_en_dgaa = fetchAll("
    SELECT p.*, s.nombre_completo AS senador_nombre, ud.nombre AS unidad_destino_nombre
    FROM postulantes p
    LEFT JOIN senadores s ON p.senador_id = s.id
    LEFT JOIN unidades_destino ud ON p.unidad_destino_id = ud.id
    WHERE p.estado = 'EN_DGAA'
    ORDER BY p.nombre_completo ASC
");

$contratos_finalizados = fetchAll("
    SELECT p.*, 
           (SELECT lcp.nro_dic FROM lista_contratos_postulantes lcp WHERE lcp.postulante_id = p.id AND lcp.nro_dic IS NOT NULL LIMIT 1) AS nro_dic,
           (SELECT l.numero_lista FROM lista_contratos_postulantes lcp JOIN listas_contratos l ON lcp.lista_id = l.id WHERE lcp.postulante_id = p.id AND l.tipo = 'DGAA_KARDEX_PLANILLAS' LIMIT 1) AS lista_kardex,
           (SELECT l.fecha_derivacion FROM lista_contratos_postulantes lcp JOIN listas_contratos l ON lcp.lista_id = l.id WHERE lcp.postulante_id = p.id AND l.tipo = 'DGAA_KARDEX_PLANILLAS' LIMIT 1) AS fecha_derivacion_kardex
    FROM postulantes p
    WHERE p.estado = 'FINALIZADO'
    ORDER BY p.nombre_completo ASC
    LIMIT 50
");

// Listas de Kardex ya creadas (por si se quiere agregar a una existente)
$listas_kardex = fetchAll("
    SELECT l.*, u.nombre_completo as derivado_por_nombre,
           (SELECT COUNT(*) FROM lista_contratos_postulantes WHERE lista_id = l.id) as total
    FROM listas_contratos l
    LEFT JOIN usuarios u ON l.derivado_por = u.id
    WHERE l.tipo = 'DGAA_KARDEX_PLANILLAS'
    ORDER BY l.fecha_derivacion DESC
");

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
    /* Tabla más grande */
    .tabla-contratos-container { max-height: calc(100vh - 380px); overflow-y: auto; overflow-x: auto; border-radius: 10px; border: 1px solid #e0e0e0; background: white; }
    .tabla-contratos { width: 100%; border-collapse: collapse; font-size: 12px; }
    .tabla-contratos thead th { position: sticky; top: 0; z-index: 100; background: linear-gradient(135deg, #1B5E20, #28a745) !important; color: white !important; padding: 12px 10px; text-align: left; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .tabla-contratos tbody td { padding: 7px 8px; border-bottom: 1px solid #f0ece7; }
    .tabla-contratos input { font-size: 11px; padding: 5px 7px; border: 1px solid #ddd; border-radius: 5px; width: 100%; }
    
    /* Efecto Hover para que la fila brille */
    .tabla-contratos tbody tr { transition: all 0.2s ease; }
    .tabla-contratos tbody tr:hover { 
        background-color: rgba(26, 42, 108, 0.08) !important; 
        box-shadow: inset 0 0 10px rgba(26, 42, 108, 0.05);
        transform: scale(1.002);
    }

    .section-card { background: white; border-radius: 14px; padding: 22px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
    .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 12px; border-bottom: 2px solid #f0ece7; }
    .section-header h6 { color: #1B5E20; margin: 0; font-size: 14px; font-weight: 800; }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-flag-checkered" style="color:#28a745;"></i>
                        Paso 4: N° DIC y Derivación a Kardex/Planillas
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">Asignar N° DIC a los contratos que ya regresaron de DGAA y enviar a Kardex/Planillas</p>
                </div>
                <div style="display:flex;gap:10px;">
                    <button onclick="verListasKardex()" class="btn btn-info btn-sm">
                        <i class="fas fa-folder-open"></i> Ver Listas a Kardex
                    </button>
                    <a href="<?= SITE_URL ?>modulos/contratos/index.php" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver al Panel
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <h6><i class="fas fa-hashtag"></i> Contratos en DGAA pendientes de N° DIC <span class="badge ms-2" style="background:#28a745;color:white;"><?= count($postulantes_en_dgaa) ?></span></h6>
        </div>
        <form method="POST">
            <div class="tabla-contratos-container">
                <table class="tabla-contratos">
                    <thead>
                        <tr>
                            <th style="width:30px;"><input type="checkbox" id="selectAll"></th>
                            <th>N° OFMA</th>
                            <th>N° DIC *</th>
                            <th>Nombre Completo</th>
                            <th>C.I.</th>
                            <th>Cargo</th>
                            <th>Unidad Destino</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($postulantes_en_dgaa)): ?>
                            <tr><td colspan="7" class="text-center text-muted" style="padding:40px;"><i class="fas fa-inbox" style="font-size:36px;opacity:0.3;display:block;margin-bottom:10px;"></i> No hay contratos pendientes de N° DIC</td></tr>
                        <?php else: ?>
                            <?php foreach ($postulantes_en_dgaa as $p): ?>
                                <tr>
                                    <td><input type="checkbox" name="postulantes[]" value="<?= $p['id'] ?>"></td>
                                    <td><strong><?= htmlspecialchars($p['numero_ofma']) ?></strong></td>
                                    <td><input type="text" name="nro_dic_<?= $p['id'] ?>" placeholder="Ej: DIC-001" maxlength="50"></td>
                                    <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                    <td><?= htmlspecialchars($p['ci'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($p['cargo']) ?></td>
                                    <td><?= htmlspecialchars($p['unidad_destino_nombre'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (!empty($postulantes_en_dgaa)): ?>
                <!-- Selector de lista y observaciones -->
                <div class="row mt-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label" style="font-size:12px;font-weight:600;">Agregar a lista existente (opcional)</label>
                        <select name="lista_existente" class="form-select form-select-sm">
                            <option value="0">➕ Crear nueva lista</option>
                            <?php foreach ($listas_kardex as $l): ?>
                                <option value="<?= $l['id'] ?>">📂 <?= htmlspecialchars($l['numero_lista']) ?> (<?= $l['total'] ?> postulantes)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" style="font-size:12px;font-weight:600;">Observaciones</label>
                        <input type="text" name="observaciones" class="form-control form-control-sm" placeholder="Opcional...">
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary-custom btn-sm w-100">
                            <i class="fas fa-check-double"></i> Asignar N° DIC y Derivar
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Historial de Finalizados -->
    <div class="section-card">
        <div class="section-header">
            <h6><i class="fas fa-check-double" style="color:#28a745;"></i> Contratos finalizados (historial)</h6>
        </div>
        <div class="tabla-contratos-container" style="max-height: 300px;">
            <table class="tabla-contratos">
                <thead><tr><th>N° OFMA</th><th>Nombre</th><th>Cargo</th><th>N° DIC</th><th>Lista Kardex</th><th>F. Derivación Kardex</th></tr></thead>
                <tbody>
                    <?php if (empty($contratos_finalizados)): ?>
                        <tr><td colspan="6" class="text-center text-muted" style="padding:20px;">No hay contratos finalizados</td></tr>
                    <?php else: ?>
                        <?php foreach ($contratos_finalizados as $c): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($c['numero_ofma']) ?></strong></td>
                                <td><?= htmlspecialchars($c['nombre_completo']) ?></td>
                                <td><?= htmlspecialchars($c['cargo']) ?></td>
                                <td><span class="badge bg-dark"><?= htmlspecialchars($c['nro_dic'] ?? '-') ?></span></td>
                                <td><small><?= htmlspecialchars($c['lista_kardex'] ?? '-') ?></small></td>
                                <td><?= formatDateTime($c['fecha_derivacion_kardex']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL LISTAS KARDEX -->
<div class="modal-overlay" id="modalListasKardex">
    <div class="modal-box" style="max-width: 1000px;">
        <div class="modal-header" style="background: linear-gradient(135deg, #1B5E20, #28a745);">
            <h5 style="color:white;margin:0;"><i class="fas fa-folder-open"></i> Listas Enviadas a Kardex / Planillas</h5>
            <button class="close-modal" style="color:white;opacity:1;" onclick="cerrarModal('modalListasKardex')">&times;</button>
        </div>
        <div class="modal-body" style="padding:15px;overflow-x:auto;max-height:600px;background:#f8f9fa;">
            <?php if (empty($listas_kardex)): ?>
                <p class="text-muted text-center py-3">No hay listas enviadas a Kardex aún.</p>
            <?php else: ?>
                <?php foreach ($listas_kardex as $l): ?>
                    <div class="card mb-3" style="border-left: 4px solid #28a745; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                        <div class="card-body p-3">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:10px;">
                                <div style="font-size:0.9rem;">
                                    <strong><?= formatDateTime($l['fecha_derivacion']) ?></strong>
                                    <span class="badge bg-secondary ms-2"><?= $l['total'] ?> postulantes</span>
                                    <span class="badge bg-success ms-1">ENVIADA</span>
                                </div>
                                <div>
                                    <a href="<?= SITE_URL ?>modulos/contratos/pdf_lista.php?lista_id=<?= $l['id'] ?>" target="_blank" class="btn btn-primary btn-sm">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                </div>
                            </div>
                            
                            <?php
                            $postulantes_lista = fetchAll("
                                SELECT p.nombre_completo, p.ci, p.cargo, p.numero_ofma, 
                                       p.fecha_inicio, p.fecha_fin, lcp.nro_dic
                                FROM lista_contratos_postulantes lcp
                                JOIN postulantes p ON lcp.postulante_id = p.id
                                WHERE lcp.lista_id = ?
                                ORDER BY p.nombre_completo ASC
                            ", [$l['id']]);
                            ?>
                            
                            <?php if (!empty($postulantes_lista)): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0" style="font-size:0.75rem; background:white;">
                                        <thead style="background:#e8f5e9;">
                                            <tr>
                                                <th>N° DIC</th>
                                                <th>N° OFMA</th>
                                                <th>Nombre</th>
                                                <th>C.I.</th>
                                                <th>Cargo</th>
                                                <th>F. Inicio</th>
                                                <th>F. Fin</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($postulantes_lista as $p): ?>
                                                <tr>
                                                    <td><strong><?= htmlspecialchars($p['nro_dic'] ?? '-') ?></strong></td>
                                                    <td><?= htmlspecialchars($p['numero_ofma'] ?? '-') ?></td>
                                                    <td><?= htmlspecialchars($p['nombre_completo']) ?></td>
                                                    <td><?= htmlspecialchars($p['ci'] ?? '-') ?></td>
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
            <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalListasKardex')">Cerrar</button>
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

function verListasKardex() {
    document.getElementById('modalListasKardex').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function cerrarModal(id) {
    document.getElementById(id).classList.remove('active');
    document.body.style.overflow = '';
}

document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) { this.classList.remove('active'); document.body.style.overflow = ''; }
    });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.active').forEach(m => { m.classList.remove('active'); document.body.style.overflow = ''; });
    }
});
</script>
<?php include_once '../../includes/footer.php'; ?>