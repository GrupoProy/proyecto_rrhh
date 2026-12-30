<?php
// modulos/usuarios/nuevo.php - Crear nuevo usuario (solo Director/Admin)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();
require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn() || (!isDirector() && !isAdmin())) {
    redirect('login.php');
}

$db = db();
$page_title = 'Nuevo Usuario';
$active = 'usuarios';

$error = '';
$unidades = getUnidadesSistema(); // Jalamos de la tabla `unidades`

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitize($_POST['nombre_completo'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $cargo = sanitize($_POST['cargo'] ?? '');
    $unidad_id = (int)($_POST['unidad_id'] ?? 0);
    $es_director = isset($_POST['es_director']) ? 1 : 0;
    $es_jefe = isset($_POST['es_jefe']) ? 1 : 0;
    $es_secretaria = isset($_POST['es_secretaria']) ? 1 : 0;
    
    // Validaciones
    if (empty($nombre) || empty($email) || empty($password) || empty($cargo) || !$unidad_id) {
        $error = 'Todos los campos son obligatorios';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        $existe = fetchOne("SELECT id FROM usuarios WHERE email = ?", [$email]);
        if ($existe) {
            $error = 'El correo electrónico ya está registrado';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            query("
                INSERT INTO usuarios (nombre_completo, email, password_hash, cargo, unidad_id, es_director, es_jefe_unidad, es_secretaria, activo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
            ", [$nombre, $email, $hash, $cargo, $unidad_id, $es_director, $es_jefe, $es_secretaria]);
            
            setAlert('✅ Usuario creado exitosamente', 'success');
            redirect('modulos/usuarios/index.php');
        }
    }
}

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<style>
.unidad-card {
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 8px;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 10px;
}
.unidad-card:hover, .unidad-card.selected {
    border-color: #8B0000;
    background: #fef5f5;
}
.unidad-card input[type="radio"] {
    width: 18px;
    height: 18px;
    accent-color: #8B0000;
}
.unidad-card .info { flex: 1; }
.unidad-card .info .nombre { font-weight: 600; color: #1A2A6C; font-size: 14px; }
.unidad-card .info .desc { font-size: 11px; color: #666; margin-top: 2px; }
.unidad-card .icon { font-size: 24px; color: #8B0000; opacity: 0.7; }
</style>
<div class="main-content">
<div class="row mb-4">
    <div class="col-12">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <h4 style="color:#1a2a6b;margin:0;">
                <i class="fas fa-user-plus" style="color:#800020;"></i> Nuevo Usuario
            </h4>
            <a href="<?= SITE_URL ?>modulos/usuarios/index.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-7">
        <div class="card-custom">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST" id="formUsuario">
                <div class="mb-3">
                    <label class="form-label">Nombre Completo *</label>
                    <input type="text" name="nombre_completo" class="form-control" required placeholder="Ej: Juan Pérez">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Correo Electrónico *</label>
                    <input type="email" name="email" class="form-control" required placeholder="ejemplo@rrhh.com">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Contraseña *</label>
                    <input type="password" name="password" class="form-control" required placeholder="Mínimo 6 caracteres" minlength="6">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Cargo *</label>
                    <input type="text" name="cargo" class="form-control" required placeholder="Ej: Secretaria, Técnico, etc.">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Unidad / Área *</label>
                    <div id="unidadesContainer">
                        <?php foreach ($unidades as $u): ?>
                            <label class="unidad-card" onclick="seleccionarUnidad(this)">
                                <input type="radio" name="unidad_id" value="<?= $u['id'] ?>" required>
                                <div class="icon"><i class="fas fa-building"></i></div>
                                <div class="info">
                                    <div class="nombre"><?= htmlspecialchars($u['nombre']) ?></div>
                                    <div class="desc">
                                        <?php if ($u['es_externa']): ?>
                                            <span class="badge bg-warning text-dark" style="font-size:10px;">Acceso Externo (Contratos)</span>
                                        <?php else: ?>
                                            Acceso general al sistema
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="es_director" id="esDirector" class="form-check-input">
                            <label class="form-check-label" for="esDirector">
                                <strong>Es Director</strong><br>
                                <small class="text-muted">Acceso total</small>
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="es_jefe" id="esJefe" class="form-check-input">
                            <label class="form-check-label" for="esJefe">
                                <strong>Es Jefe</strong><br>
                                <small class="text-muted">Puede crear memos</small>
                            </label>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="es_secretaria" id="esSecretaria" class="form-check-input">
                            <label class="form-check-label" for="esSecretaria">
                                <strong>Es Secretaria</strong><br>
                                <small class="text-muted">Permisos especiales</small>
                            </label>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary-custom">
                    <i class="fas fa-save"></i> Crear Usuario
                </button>
            </form>
        </div>
    </div>
    
    <!-- Panel informativo -->
    <div class="col-md-5">
        <div class="card-custom" style="border-left:4px solid #1A2A6C;">
            <h6 style="color:#1A2A6C;margin-bottom:15px;">
                <i class="fas fa-info-circle"></i> Información de Unidades
            </h6>
            <div style="font-size:13px;">
                <p class="text-muted" style="margin:5px 0 0 0;font-size:12px;">
                    Las unidades marcadas como <strong>"Acceso Externo"</strong> (como Oficialía o Legal) solo verán el módulo de Contratos correspondiente a su paso. Las demás unidades tienen acceso a todos los módulos generales.
                </p>
            </div>
        </div>
        
        <div class="card-custom" style="border-left:4px solid #8B0000;">
            <h6 style="color:#8B0000;margin-bottom:10px;">
                <i class="fas fa-exclamation-triangle"></i> Recomendaciones
            </h6>
            <ul style="font-size:12px;padding-left:20px;margin:0;color:#666;">
                <li>Use contraseñas seguras (mínimo 6 caracteres)</li>
                <li>El correo electrónico debe ser único</li>
                <li>Solo marque "Es Director" para el Director General</li>
                <li>Solo marque "Es Jefe" para los jefes de unidad</li>
            </ul>
        </div>
    </div>
</div>
</div>
<script>
function seleccionarUnidad(elemento) {
    document.querySelectorAll('.unidad-card').forEach(card => card.classList.remove('selected'));
    elemento.classList.add('selected');
}
document.getElementById('formUsuario')?.addEventListener('submit', function(e) {
    const unidadSeleccionada = document.querySelector('input[name="unidad_id"]:checked');
    if (!unidadSeleccionada) {
        e.preventDefault();
        alert('Por favor, seleccione una unidad');
        return false;
    }
});
</script>

<?php include_once '../../includes/footer.php'; ?>