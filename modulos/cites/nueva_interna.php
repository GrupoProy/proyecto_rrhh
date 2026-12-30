<?php
// modulos/cites/nueva_interna.php - Crear Nota Interna (Usa Plantilla Word)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once '../../config/database.php';
require_once '../../includes/funciones.php';

if (!isLoggedIn()) redirect('login.php');
if (!CitesHelper::puedeCrearCites()) {
    setAlert('No tiene permisos para crear notas', 'error');
    redirect('modulos/cites/internas.php');
}

$db = db();
$page_title = 'Nueva Nota Interna';
$active = 'internas';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 1. Validaciones previas
        $requeridos = ['fecha', 'destinatario', 'cargo', 'referencia'];
        foreach ($requeridos as $campo) {
            if (empty($_POST[$campo])) throw new Exception("El campo '$campo' es obligatorio");
        }

        $cuerpo_html = $_POST['cuerpo_html'] ?? '';
        if (empty(trim(strip_tags($cuerpo_html)))) {
            throw new Exception('El cuerpo de la nota es obligatorio');
        }

        // 2. Limpieza de seguridad (si quedó una transacción abierta por error)
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        // 3. Iniciar transacción
        $db->beginTransaction();

        // 4. Generar CITE y Guardar en BD
        $numero_cite =generarNumeroCITE('interna');

        $stmt = $db->prepare("
            INSERT INTO notas_internas (
                numero_cite, fecha, destinatario, cargo, institucion,
                referencia, elaborado_por, estado, creado_por
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDIENTE', ?)
        ");
        
        $stmt->execute([
            $numero_cite,
            $_POST['fecha'],
            sanitize($_POST['destinatario']),
            sanitize($_POST['cargo']),
            sanitize($_POST['institucion'] ?? 'Cámara de Senadores'),
            sanitize($_POST['referencia']),
            $_SESSION['user_id'],
            $_SESSION['user_id']
        ]);

        $nota_id = $db->lastInsertId();

        // 5. CERRAMOS LA TRANSACCIÓN AQUÍ (Para evitar el error de "active transaction")
        $db->commit();

        // 6. Generar el Word (Usando la plantilla)
        $resultado = CitesHelper::generarWordNotaInternaDesdeHTML(
            $nota_id,
            $cuerpo_html,
            [
                'numero_cite' => $numero_cite,
                'fecha' => $_POST['fecha'],
                'destinatario' => sanitize($_POST['destinatario']),
                'cargo' => sanitize($_POST['cargo']),
                'institucion' => sanitize($_POST['institucion'] ?? 'Cámara de Senadores'),
                'referencia' => sanitize($_POST['referencia']),
                'elaborado_por_nombre' => $_SESSION['user_nombre'],
                'elaborado_por_cargo' => $_SESSION['user_cargo'] ?? ''
            ]
        );

        // 7. Descargar el Word
        if ($resultado['success']) {
            setAlert('✅ Nota interna creada: ' . $numero_cite . '. El Word se descargará automáticamente.', 'success');
            
            // Forzar la descarga en el navegador
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $resultado['filename'] . '"');
            header('Content-Length: ' . filesize($resultado['path']));
            readfile($resultado['path']);
            
            // 🔥 NUEVO: Script para redirigir al index después de la descarga
            echo "<script>window.location.href = '" . SITE_URL . "modulos/cites/internas.php';</script>";
            exit;
        }

    } catch (Exception $e) {
        // Si algo falla, deshacemos los cambios en la BD
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setAlert('Error: ' . $e->getMessage(), 'error');
    }
}

include_once '../../includes/header.php';
include_once '../../includes/navbar.php';
?>

<!-- CKEditor 5 -->
<script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js"></script>

<style>
    .campo-grupo {
        background: #faf8f5;
        border-left: 4px solid #8B0000;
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
                        <i class="fas fa-plus-circle" style="color:#0D1B4A;"></i>
                        Nueva Nota Interna
                    </h4>
                    <p style="color:#666;margin:5px 0 0 0;font-size:13px;">
                        Complete los datos y el cuerpo. Al guardar, se registrará en la BD y se descargará el Word.
                    </p>
                </div>
                <a href="<?= SITE_URL ?>modulos/cites/internas.php" class="btn btn-secondary btn-sm">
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
                        <input type="text" name="cargo" class="form-control" placeholder="Ej: Presidente de la Cámara" required maxlength="100">
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="campo-grupo">
                        <label>Institución</label>
                        <input type="text" name="institucion" class="form-control" value="Cámara de Senadores" maxlength="100">
                    </div>
                </div>
            </div>

            <div class="campo-grupo" style="border-left-color: #C9A84C;">
                <label style="color:#8B6914;">
                    <i class="fas fa-tag"></i> Referencia (Asunto) *
                    <span style="font-weight:400;font-size:11px;color:#999;">(Esto SÍ se guarda en la base de datos)</span>
                </label>
                <input type="text" name="referencia" class="form-control" placeholder="Ej: Solicitud de información sobre..." required maxlength="255">
            </div>

            <div class="campo-grupo" style="border-left-color: #1A2A6C;">
                <label style="color:#1A2A6C;">
                    <i class="fas fa-align-left"></i> Cuerpo de la Nota *
                    <span style="font-weight:400;font-size:11px;color:#999;">(Solo se usa para generar el Word, NO se guarda en la BD)</span>
                </label>
                <textarea name="cuerpo_html" id="cuerpo_html" style="display:none;"></textarea>
                <div id="editor"></div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="<?= SITE_URL ?>modulos/cites/internas.php" class="btn btn-secondary">Cancelar</a>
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
        toolbar: [
            'bold', 'italic', 'underline', '|',
            'alignment', '|',
            'undo', 'redo'
        ],
        language: 'es',
        placeholder: 'Escriba el cuerpo de la nota aquí...'
    })
    .then(editor => {
        document.getElementById('formNota').addEventListener('submit', function(e) {
            document.getElementById('cuerpo_html').value = editor.getData();
        });
    })
    .catch(error => {
        console.error(error);
    });
</script>

<?php include_once '../../includes/footer.php'; ?>