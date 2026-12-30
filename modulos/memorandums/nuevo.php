<?php
// modulos/memorandums/nuevo.php - Crear Memorándum
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

// Verificar autenticación
if (!isLoggedIn()) {
    redirect('login.php');
}

$db = db();
$page_title = 'Nuevo Memorándum';
$active = 'memorandums';

$error = '';
$tipos = fetchAll("SELECT * FROM memorandum_tipos WHERE activo = 1 ORDER BY nombre");

// Obtener funcionarios para autocomplete
$funcionarios = fetchAll("SELECT id, nombre_completo, cargo FROM funcionarios WHERE activo = 1 ORDER BY nombre_completo");

// Obtener firmantes (solo los que firman)
$firmantes = fetchAll("
    SELECT id, nombre_completo, cargo 
    FROM funcionarios 
    WHERE nombre_completo IN ('JAVIER ZARATE TABORGA', 'FERNANDO PABLO MEDINA CALABACERO', 'PAUL STEVE CURCUY ITURRI')
    AND activo = 1
");

$tipo_seleccionado = $_GET['tipo'] ?? 'DESIG';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_codigo = $_POST['tipo_codigo'] ?? '';
    $fecha_emision = $_POST['fecha_emision'] ?? null;
    $dirigido_a = $_POST['dirigido_a'] ?? 0;
    $firma = $_POST['firma'] ?? null;
    $etapa = $_POST['etapa'] ?? '';
    
    // Campos según tipo
    $item = sanitize($_POST['item'] ?? '');
    $cargo = sanitize($_POST['cargo'] ?? '');
    $puesto = sanitize($_POST['puesto'] ?? '');
    $referencia = sanitize($_POST['referencia'] ?? '');
    $unidad_comision = sanitize($_POST['unidad_comision'] ?? '');
    $conclusion = $_POST['conclusion'] ?? null;
    
    // Validar según tipo
    $campos_requeridos = [
        'DESIG' => ['dirigido_a', 'firma', 'cargo', 'puesto', 'etapa'],
        'BAJA' => ['dirigido_a', 'firma', 'cargo', 'puesto', 'etapa'],
        'COMIS' => ['dirigido_a', 'unidad_comision', 'etapa'],
        'LLAMA' => ['dirigido_a', 'firma', 'referencia', 'etapa'],
        'PROMO' => ['dirigido_a', 'firma', 'cargo', 'puesto', 'etapa'],
        'TRANS' => ['dirigido_a', 'firma', 'cargo', 'puesto', 'etapa'],
        'INTER' => ['dirigido_a', 'firma', 'puesto', 'etapa'],
        'ASIGF' => ['dirigido_a', 'firma', 'etapa'],
        'RENUN' => ['dirigido_a', 'firma', 'cargo', 'puesto', 'etapa']
    ];
    
    $requeridos = $campos_requeridos[$tipo_codigo] ?? [];
    $valid = true;
    foreach ($requeridos as $campo) {
        if (empty($_POST[$campo])) {
            $valid = false;
            break;
        }
    }
    
    if (!$valid || empty($dirigido_a)) {
        $error = 'Complete todos los campos obligatorios';
    } else {
        try {
            // Obtener el tipo ID
            $tipo = fetchOne("SELECT id FROM memorandum_tipos WHERE codigo = ?", [$tipo_codigo]);
            
            if (!$tipo) {
                throw new Exception('Tipo de memorándum no válido');
            }
            
            // Generar número
            $numero = generarNumeroMemo($tipo_codigo);
            
            // Insertar
            query("
                INSERT INTO memorandums (
                    tipo_id, numero_memorandum, fecha_emision, dirigido_a, firma,
                    elaborado_por, item, cargo, puesto, etapa, referencia,
                    unidad_comision, conclusion, estado
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'EMITIDO')
            ", [
                $tipo['id'],
                $numero,
                $fecha_emision ?: null,
                $dirigido_a,
                $firma,
                $_SESSION['user_id'],
                $item ?: null,
                $cargo ?: null,
                $puesto ?: null,
                $etapa,
                $referencia ?: null,
                $unidad_comision ?: null,
                $conclusion ?: null
            ]);
            
            setAlert('Memorándum creado exitosamente. N°: ' . $numero, 'success');
            redirect('modulos/memorandums/index.php');
            
        } catch (Exception $e) {
            $error = 'Error al guardar: ' . $e->getMessage();
        }
    }
}

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <h4 style="color:#1a2a6b;margin:0;">
                <i class="fas fa-plus" style="color:#c9a84c;"></i> Nuevo Memorándum
            </h4>
            <a href="<?= SITE_URL ?>modulos/memorandums/index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
</div>

<div class="card-custom" style="max-width:900px;">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST" id="formMemo">
        <!-- Tipo -->
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Tipo *</label>
                <select name="tipo_codigo" class="form-select" onchange="location.href='<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo='+this.value">
                    <?php foreach ($tipos as $t): ?>
                        <option value="<?= $t['codigo'] ?>" <?= $t['codigo'] == $tipo_seleccionado ? 'selected' : '' ?>>
                            <?= sanitize($t['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Etapa *</label>
                <select name="etapa" class="form-select" required>
                    <option value="NOTIFICADO">NOTIFICADO</option>
                    <option value="REPRESENTADO">REPRESENTADO</option>
                    <option value="PENDIENTE">PENDIENTE</option>
                </select>
            </div>
        </div>
        
        <!-- Fecha de emisión (no requerido para PROMO y TRANS) -->
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">
                    Fecha de Emisión 
                    <?php if (!in_array($tipo_seleccionado, ['PROMO', 'TRANS'])): ?>
                        <span class="text-danger">*</span>
                    <?php endif; ?>
                </label>
                <input type="date" name="fecha_emision" class="form-control" value="<?= date('Y-m-d') ?>"
                       <?= in_array($tipo_seleccionado, ['PROMO', 'TRANS']) ? '' : 'required' ?>>
                <?php if (in_array($tipo_seleccionado, ['PROMO', 'TRANS'])): ?>
                    <small class="text-muted">Este tipo no requiere fecha</small>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Destinatario y Firma -->
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Dirigido a *</label>
                <select name="dirigido_a" class="form-select" required>
                    <option value="">Seleccionar...</option>
                    <?php foreach ($funcionarios as $f): ?>
                        <option value="<?= $f['id'] ?>"><?= sanitize($f['nombre_completo']) ?> (<?= sanitize($f['cargo']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">
                    Firma <?= $tipo_seleccionado === 'COMIS' ? '' : '*' ?>
                </label>
                <select name="firma" class="form-select" <?= $tipo_seleccionado === 'COMIS' ? '' : 'required' ?>>
                    <option value="">Seleccionar...</option>
                    <?php foreach ($firmantes as $f): ?>
                        <option value="<?= $f['id'] ?>"><?= sanitize($f['nombre_completo']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($tipo_seleccionado === 'COMIS'): ?>
                    <small class="text-muted">Comisión no requiere firma</small>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Campos específicos según tipo -->
        <?php
        // Cargar campos específicos según el tipo seleccionado
        $campos_extra = [];
        switch ($tipo_seleccionado) {
            case 'DESIG':
            case 'BAJA':
            case 'RENUN':
                ?>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Ítem</label>
                        <input type="text" name="item" class="form-control" placeholder="Ej: 80">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Cargo *</label>
                        <input type="text" name="cargo" class="form-control" required placeholder="Ej: SECRETARIO GENERAL">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Puesto *</label>
                        <input type="text" name="puesto" class="form-control" required placeholder="Ej: SECRETARIO GENERAL">
                    </div>
                </div>
                <?php
                break;
                
            case 'PROMO':
            case 'TRANS':
                ?>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Cargo *</label>
                        <input type="text" name="cargo" class="form-control" required placeholder="Ej: JEFE DE UNIDAD I">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Puesto *</label>
                        <input type="text" name="puesto" class="form-control" required placeholder="Ej: JEFE DE UNIDAD DE ANALISIS LEGAL">
                    </div>
                </div>
                <?php
                break;
                
            case 'COMIS':
                ?>
                <div class="row mb-3">
                    <div class="col-12">
                        <label class="form-label">Unidad donde se generará la comisión *</label>
                        <input type="text" name="unidad_comision" class="form-control" required placeholder="Ej: UNIDAD DE ANALISIS LEGAL">
                    </div>
                </div>
                <?php
                break;
                
            case 'LLAMA':
                ?>
                <div class="row mb-3">
                    <div class="col-12">
                        <label class="form-label">Referencia *</label>
                        <input type="text" name="referencia" class="form-control" required placeholder="Ej: LLAMADA DE ATENCION">
                    </div>
                </div>
                <?php
                break;
                
            case 'INTER':
                ?>
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Puesto *</label>
                        <input type="text" name="puesto" class="form-control" required placeholder="Ej: DIRECTOR DE RECURSOS HUMANOS">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha de Conclusión</label>
                        <input type="date" name="conclusion" class="form-control">
                    </div>
                </div>
                <?php
                break;
                
            case 'ASIGF':
                // No tiene campos adicionales
                break;
        }
        ?>
        
        <div class="row mt-3">
            <div class="col-12">
                <button type="submit" class="btn btn-primary-custom">
                    <i class="fas fa-save"></i> Guardar Memorándum
                </button>
                <a href="<?= SITE_URL ?>modulos/memorandums/index.php" class="btn btn-secondary">
                    Cancelar
                </a>
            </div>
        </div>
    </form>
</div>

<?php include_once '../../includes/footer.php'; ?>