<?php
// modulos/cites/nueva_externa.php - Crear Nota Externa
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');
if (!CitesHelper::puedeCrearCites()) {
    setAlert('No tiene permisos para crear notas', 'error');
    redirect('modulos/cites/externas.php');
}

$db = db();
$page_title = 'Nueva Nota Externa';
$active = 'externas';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $requeridos = ['fecha', 'destinatario', 'cargo', 'institucion_destinataria', 'referencia'];
        foreach ($requeridos as $campo) {
            if (empty($_POST[$campo])) throw new Exception("El campo '$campo' es obligatorio");
        }

        $cuerpo_html = $_POST['cuerpo_html'] ?? '';
        if (empty(trim(strip_tags($cuerpo_html)))) {
            throw new Exception('El cuerpo de la nota es obligatorio');
        }

        if ($db->inTransaction()) $db->rollBack();
        $db->beginTransaction();

        $numero_cite =generarNumeroCITE('externa');

        $stmt = $db->prepare("
            INSERT INTO notas_externas (
                numero_cite, fecha, destinatario, cargo, institucion_destinataria,
                referencia, elaborado_por, estado, creado_por
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDIENTE', ?)
        ");
        
        $stmt->execute([
            $numero_cite,
            $_POST['fecha'],
            sanitize($_POST['destinatario']),
            sanitize($_POST['cargo']),
            sanitize($_POST['institucion_destinataria']),
            sanitize($_POST['referencia']),
            $_SESSION['user_id'],
            $_SESSION['user_id']
        ]);

        $nota_id = $db->lastInsertId();
        $db->commit();

        // Generar Word
        $resultado = CitesHelper::generarWordNotaExternaDesdeHTML(
            $nota_id,
            $cuerpo_html,
            [
                'numero_cite' => $numero_cite,
                'fecha' => $_POST['fecha'],
                'destinatario' => sanitize($_POST['destinatario']),
                'cargo' => sanitize($_POST['cargo']),
                'institucion_destinataria' => sanitize($_POST['institucion_destinataria']),
                'referencia' => sanitize($_POST['referencia']),
                'elaborado_por_nombre' => $_SESSION['user_nombre'],
                'elaborado_por_cargo' => $_SESSION['user_cargo'] ?? ''
            ]
        );

        if ($resultado['success']) {
            setAlert('✅ Nota externa creada: ' . $numero_cite . '. El Word se descargará automáticamente.', 'success');
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $resultado['filename'] . '"');
            header('Content-Length: ' . filesize($resultado['path']));
            readfile($resultado['path']);
            
            // 🔥 NUEVO: Script para redirigir al index después de la descarga
            echo "<script>window.location.href = '" . SITE_URL . "modulos/cites/externas.php';</script>";
            exit;
        }

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js"></script>

<style>
    .campo-grupo {
        background: #faf8f5;
        border-left: 4px solid #C9A84C;
        border-radius: 8px;
        padding: 15px 20px;
        margin-bottom: 18px;
    }
    .campo-grupo label {
        font-weight: 700;
        color: #1A2A6C;
        font-size: 13px;
        margin-bottom: 6px;
        display: block;
    }
    .ck-editor__editable {
        min-height: 350px !important;
        font-family: 'Montserrat', sans-serif;
        font-size: 13px;
        line-height: 1.6;
    }
</style>

<div class="main-content">
    <div class="row mb-4">
        <div class="col-12">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h4 style="color:#1a2a6b;margin:0;font-weight:800;">
                        <i class="fas fa-plus-circle" style="color:#C9A84C;"></i>
                        Nueva Nota Externa
                    </h4>
                </div>
                <a href="<?= SITE_URL ?>modulos/cites/externas.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>

    <div class="card-custom" style="max-width:1000px;margin:0 auto;">
        <form method="POST" id="formNota">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="campo-grupo">
                        <label>Fecha *</label>
                        <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="col-md-8 mb-3">
                    <div class="campo-grupo">
                        <label>Destinatario *</label>
                        <input type="text" name="destinatario" class="form-control" placeholder="Nombre completo" required maxlength="150">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <div class="campo-grupo">
                        <label>Cargo *</label>
                        <input type="text" name="cargo" class="form-control" placeholder="Ej: Ministro de..." required maxlength="100">
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="campo-grupo">
                        <label>Institución Destinataria *</label>
                        <input type="text" name="institucion_destinataria" class="form-control" placeholder="Ej: Ministerio de Economía..." required maxlength="150">
                    </div>
                </div>
            </div>

            <div class="campo-grupo" style="border-left-color: #C9A84C;">
                <label style="color:#8B6914;">
                    <i class="fas fa-tag"></i> Referencia (Asunto) *
                </label>
                <input type="text" name="referencia" class="form-control" placeholder="Ej: Solicitud de información sobre..." required maxlength="255">
            </div>

            <div class="campo-grupo" style="border-left-color: #1A2A6C;">
                <label style="color:#1A2A6C;">
                    <i class="fas fa-align-left"></i> Cuerpo de la Nota *
                </label>
                <textarea name="cuerpo_html" id="cuerpo_html" style="display:none;"></textarea>
                <div id="editor"></div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="<?= SITE_URL ?>modulos/cites/externas.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary-custom">
                    <i class="fas fa-save"></i> Guardar y Descargar Word
                </button>
            </div>
        </form>
    </div>
</div>

<script>
ClassicEditor
    .create(document.querySelector('#editor'), {
        toolbar: ['bold', 'italic', 'underline', '|', 'alignment', '|', 'undo', 'redo'],
        language: 'es',
        placeholder: 'Escriba el cuerpo de la nota aquí...'
    })
    .then(editor => {
        document.getElementById('formNota').addEventListener('submit', function(e) {
            document.getElementById('cuerpo_html').value = editor.getData();
        });
    })
    .catch(error => { console.error(error); });
</script>

<?php include_once '../../includes/footer.php'; ?>