<?php
// login.php
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

require_once 'config/database.php';
require_once 'includes/funciones.php';

// Si ya está logueado, redirigir al dashboard
if (isLoggedIn()) {
    redirect('');
}

$error = '';
$motivo = $_GET['motivo'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Por favor, ingrese correo y contraseña';
    } else {
        $user = fetchOne("
            SELECT u.*, un.codigo AS unidad_codigo, un.es_externa, un.paso_asignado
            FROM usuarios u
            LEFT JOIN unidades un ON u.unidad_id = un.id
            WHERE u.email = ? AND u.activo = 1
        ", [$email]);

        if ($user && password_verify($password, $user['password_hash'])) {
            // Datos básicos
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nombre'] = $user['nombre_completo'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_cargo'] = $user['cargo'];
            $_SESSION['user_unidad_id'] = $user['unidad_id'];
            $_SESSION['user_unidad_codigo'] = $user['unidad_codigo'];

            // Detectar si es Admin
            if ($user['email'] === ADMIN_EMAIL) {
                $_SESSION['user_role'] = 'ADMIN';
                $_SESSION['user_es_jefe'] = 1;
                $_SESSION['user_es_secretaria'] = 0;
                $_SESSION['user_es_externa'] = 0;
                $_SESSION['user_paso_asignado'] = null;
            } else {
                $_SESSION['user_role'] = $user['es_director'] ? 'DIRECTOR' : 'SERVIDOR';
                $_SESSION['user_es_jefe'] = $user['es_jefe_unidad'];
                $_SESSION['user_es_secretaria'] = $user['es_secretaria'];
                $_SESSION['user_es_externa'] = $user['es_externa'];
                $_SESSION['user_paso_asignado'] = $user['paso_asignado'];
            }

            // Registrar inicio de sesión
            SessionHelper::iniciarSession($user['id']);

            // Redirigir según tipo de usuario
            if ($_SESSION['user_es_externa'] == 1) {
                if ($user['paso_asignado'] == 'paso_1') {
                    redirect('modulos/contratos/ingreso.php');
                } elseif ($user['paso_asignado'] == 'paso_3') {
                    redirect('modulos/contratos/firma_contrato.php');
                } else {
                    redirect('modulos/contratos/index.php');
                }
            } else {
                redirect('');
            }
        } else {
            $error = 'Correo o contraseña incorrectos';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - <?= SITE_NAME ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo SITE_URL; ?>assets/img/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo SITE_URL; ?>assets/img/favicon-16x16.png">
    <link rel="shortcut icon" href="<?php echo SITE_URL; ?>assets/img/favicon.ico">
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Montserrat', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #1A0A0A 0%, #3D0C0C 25%, #5C1010 50%, #6B0000 75%, #1A2A6C 100%);
            padding: 20px;
        }
        .login-container {
            background: white;
            border-radius: 20px;
            padding: 45px 40px;
            width: 420px;
            max-width: 95%;
            box-shadow: 0 30px 80px rgba(0,0,0,0.6);
            position: relative;
            overflow: hidden;
        }
        .login-container::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 5px;
            background: linear-gradient(90deg, #6B0000, #C9A84C, #0D1B4A);
        }
        .login-logo { text-align: center; margin-bottom: 30px; }
        .login-logo img { max-height: 80px; width: auto; margin-bottom: 10px; }
        .login-logo h1 { color: #1A2A6C; font-size: 22px; font-weight: 800; }
        .login-logo h1 span { color: #8B0000; }
        .login-logo p { color: #6B5B50; font-size: 13px; margin-top: 2px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; color: #333; margin-bottom: 6px; font-size: 14px; }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e8e0d8;
            border-radius: 10px;
            font-size: 14px;
            transition: 0.3s;
        }
        .form-group input:focus {
            border-color: #8B0000;
            outline: none;
            box-shadow: 0 0 0 4px rgba(139,0,0,0.12);
        }
        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #6B0000, #8B0000);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 4px 15px rgba(139,0,0,0.3);
        }
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(139,0,0,0.4);
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #B71C1C;
        }
        .info-motivo {
            background: #fff3cd;
            color: #856404;
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            border-left: 4px solid #ffc107;
            text-align: center;
        }
        .text-muted {
            color: #999;
            font-size: 13px;
            text-align: center;
            margin-top: 20px;
        }
        .text-muted i { margin-right: 5px; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">
            <img src="<?= SITE_URL ?>assets/img/logo.png" alt="<?= SITE_NAME ?>">
            <h1><?= SITE_NAME ?></h1>
            <p>Sistema de Seguimiento - Dirección de RRHH</p>
        </div>

        <?php if ($motivo === 'EXPIRADA'): ?>
            <div class="info-motivo">
                <i class="fas fa-clock"></i> Tu sesión expiró por inactividad. Vuelve a iniciar sesión.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Correo Electrónico</label>
                <input type="email" name="email" placeholder="ejemplo@rrhh.com" required autofocus>
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="password" placeholder="*********" required>
            </div>
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
            </button>
        </form>

        <div class="text-muted">
            <i class="fas fa-shield-alt"></i> Sistema Seguro - Sesión de 15 min
        </div>
    </div>
</body>
</html>