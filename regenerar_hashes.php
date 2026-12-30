<?php
// regenerar_hashes.php - Crear/Actualizar usuarios del sistema

// ============================================
// CONFIGURACIÓN DE SESIÓN
// ============================================
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
session_start();

// ============================================
// REQUERIR ARCHIVOS
// ============================================
require_once 'config/database.php';
require_once 'includes/funciones.php';

// ============================================
// ACTIVAR ERRORES
// ============================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Regenerar Hashes - " . SITE_NAME . "</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f5f5f5;
            padding: 30px;
            max-width: 1000px;
            margin: 0 auto;
        }
        .container {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
        }
        h1 {
            color: #1a2a6b;
            border-bottom: 3px solid #800020;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        h2 { color: #1a2a6b; margin: 20px 0 10px 0; }
        .success { color: #27ae60; }
        .error { color: #c0392b; }
        .info { color: #2980b9; }
        .warning { color: #f39c12; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 13px;
        }
        table th {
            background: #1a2a6b;
            color: white;
            padding: 10px 12px;
            text-align: left;
        }
        table td {
            padding: 8px 12px;
            border-bottom: 1px solid #e0e0e0;
        }
        table tr:hover { background: #f5f5f5; }
        .badge {
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #cce5ff; color: #004085; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .resumen {
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .btn {
            display: inline-block;
            padding: 10px 25px;
            background: linear-gradient(135deg, #800020, #1a2a6b);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin-top: 15px;
            transition: 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(128,0,32,0.3);
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔑 Regenerar Hashes de Usuarios</h1>
        <p style='color:#666;margin-bottom:20px;'>
            Este script crea o actualiza los usuarios del sistema con sus contraseñas.
        </p>
        <hr>
";

// ============================================
// USUARIOS DEL SISTEMA
// ============================================
$usuarios = [
    // ========== DIRECCIÓN ==========
    [
        'email' => 'director@rrhh.com',
        'password' => '123456',
        'nombre' => 'Director General',
        'cargo' => 'Director de RRHH',
        'unidad' => 'DIRECCION',
        'es_director' => true,
        'es_jefe' => true
    ],
    [
        'email' => 'secretaria@rrhh.com',
        'password' => '123456',
        'nombre' => 'Secretaria Dirección',
        'cargo' => 'Secretaria',
        'unidad' => 'DIRECCION',
        'es_director' => false,
        'es_jefe' => false
    ],
    
    // ========== UAPyR ==========
    [
        'email' => 'jefe.uapyr@rrhh.com',
        'password' => '123456',
        'nombre' => 'Jefe UAPyR',
        'cargo' => 'Jefe de UAPyR',
        'unidad' => 'UAPYR',
        'es_director' => false,
        'es_jefe' => true
    ],
    [
        'email' => 'funcionario@rrhh.com',
        'password' => '123456',
        'nombre' => 'Funcionario UAPyR',
        'cargo' => 'Funcionario',
        'unidad' => 'UAPYR',
        'es_director' => false,
        'es_jefe' => false
    ],
    [
        'email' => 'dotacion@rrhh.com',
        'password' => '123456',
        'nombre' => 'Encargada de Dotación',
        'cargo' => 'Funcionaria Dotación',
        'unidad' => 'UAPYR',
        'es_director' => false,
        'es_jefe' => false
    ],
    [
        'email' => 'planillas@rrhh.com',
        'password' => '123456',
        'nombre' => 'Encargada de Planillas',
        'cargo' => 'Funcionaria Planillas',
        'unidad' => 'UAPYR',
        'es_director' => false,
        'es_jefe' => false
    ],
    [
        'email' => 'kardex@rrhh.com',
        'password' => '123456',
        'nombre' => 'Encargada de Kardex',
        'cargo' => 'Funcionaria Kardex',
        'unidad' => 'UAPYR',
        'es_director' => false,
        'es_jefe' => false
    ],
    
    // ========== BIENESTAR SOCIAL ==========
    [
        'email' => 'jefe.ubs@rrhh.com',
        'password' => '123456',
        'nombre' => 'Jefe de Bienestar Social',
        'cargo' => 'Jefe de UBS',
        'unidad' => 'BIENESTAR_SOCIAL',
        'es_director' => false,
        'es_jefe' => true
    ],
    [
        'email' => 'funcionario.ubs@rrhh.com',
        'password' => '123456',
        'nombre' => 'Funcionario Bienestar Social',
        'cargo' => 'Funcionario UBS',
        'unidad' => 'BIENESTAR_SOCIAL',
        'es_director' => false,
        'es_jefe' => false
    ],
    
    // ========== DECAP ==========
    [
        'email' => 'jefe.decap@rrhh.com',
        'password' => '123456',
        'nombre' => 'Jefe de DECAP',
        'cargo' => 'Jefe de DECAP',
        'unidad' => 'DECAP',
        'es_director' => false,
        'es_jefe' => true
    ],
    [
        'email' => 'funcionario.decap@rrhh.com',
        'password' => '123456',
        'nombre' => 'Funcionario DECAP',
        'cargo' => 'Funcionario DECAP',
        'unidad' => 'DECAP',
        'es_director' => false,
        'es_jefe' => false
    ],
];

echo "<h2>👤 Usuarios del Sistema</h2>";
echo "<table>
        <thead>
            <tr>
                <th>Email</th>
                <th>Nombre</th>
                <th>Cargo</th>
                <th>Unidad</th>
                <th>Rol</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>";

$total_ok = 0;
$total_fail = 0;
$total_creados = 0;
$total_actualizados = 0;

foreach ($usuarios as $usuario) {
    $email = $usuario['email'];
    $password = $usuario['password'];
    $nombre = $usuario['nombre'];
    $cargo = $usuario['cargo'];
    $unidad = $usuario['unidad'];
    $es_director = $usuario['es_director'] ? 1 : 0;
    $es_jefe = $usuario['es_jefe'] ? 1 : 0;
    
    // Verificar si el usuario existe
    $existe = fetchOne("SELECT id, password_hash FROM usuarios WHERE email = ?", [$email]);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    if ($existe) {
        // Actualizar usuario existente
        query("UPDATE usuarios SET 
                    password_hash = ?,
                    nombre_completo = ?,
                    cargo = ?,
                    unidad = ?,
                    es_director = ?,
                    es_jefe_unidad = ?
                WHERE email = ?", 
                [$hash, $nombre, $cargo, $unidad, $es_director, $es_jefe, $email]);
        $estado = "✅ Actualizado";
        $clase = "badge-info";
        $total_actualizados++;
    } else {
        // Crear nuevo usuario
        query("INSERT INTO usuarios 
                    (nombre_completo, email, password_hash, cargo, unidad, es_director, es_jefe_unidad, activo) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)", 
                [$nombre, $email, $hash, $cargo, $unidad, $es_director, $es_jefe]);
        $estado = "🆕 Creado";
        $clase = "badge-success";
        $total_creados++;
    }
    
    // Verificar que el hash funciona
    $user = fetchOne("SELECT password_hash FROM usuarios WHERE email = ?", [$email]);
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $verify = "✅ OK";
        $verify_clase = "badge-success";
        $total_ok++;
    } else {
        $verify = "❌ FALLA";
        $verify_clase = "badge-danger";
        $total_fail++;
    }
    
    // Rol
    $rol = $es_director ? 'DIRECTOR' : 'FUNCIONARIO';
    if ($es_jefe && !$es_director) {
        $rol = 'JEFE';
    }
    
    echo "<tr>
            <td><strong>" . htmlspecialchars($email) . "</strong></td>
            <td>" . htmlspecialchars($nombre) . "</td>
            <td>" . htmlspecialchars($cargo) . "</td>
            <td>" . htmlspecialchars($unidad) . "</td>
            <td><span class='badge badge-info'>$rol</span></td>
            <td>
                <span class='badge $clase'>$estado</span>
                <span class='badge $verify_clase'>$verify</span>
            </td>
        </tr>";
}

echo "</tbody></table>";

// ============================================
// FUNCIONARIOS (personas que firman)
// ============================================
echo "<h2>👤 Funcionarios (Personas que firman)</h2>";

$funcionarios = [
    ['JAVIER ZARATE TABORGA', 'OFICIAL MAYOR', 'OFICIALIA MAYOR'],
    ['FERNANDO PABLO MEDINA CALABACERO', 'OFICIAL MAYOR', 'OFICIALIA MAYOR'],
    ['PAUL STEVE CURCUY ITURRI', 'DIRECTOR DE RECURSOS HUMANOS', 'DIRECCION DE RRHH'],
];

echo "<table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Cargo</th>
                <th>Unidad</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>";

$func_ok = 0;
foreach ($funcionarios as $f) {
    $existe = fetchOne("SELECT id FROM funcionarios WHERE nombre_completo = ?", [$f[0]]);
    
    if (!$existe) {
        query("INSERT INTO funcionarios (nombre_completo, cargo, unidad, activo) VALUES (?, ?, ?, 1)", 
              [$f[0], $f[1], $f[2]]);
        $estado = "🆕 Creado";
        $clase = "badge-success";
    } else {
        $estado = "✅ Existe";
        $clase = "badge-info";
    }
    $func_ok++;
    
    echo "<tr>
            <td><strong>" . htmlspecialchars($f[0]) . "</strong></td>
            <td>" . htmlspecialchars($f[1]) . "</td>
            <td>" . htmlspecialchars($f[2]) . "</td>
            <td><span class='badge $clase'>$estado</span></td>
        </tr>";
}

echo "</tbody></table>";

// ============================================
// CONFIGURACIÓN INICIAL
// ============================================
echo "<h2>⚙️ Configuración del Sistema</h2>";

$configs = [
    ['ultimo_cite_interno', 228, 'Último número de CITE para notas internas'],
    ['ultimo_cite_externo', 79, 'Último número de CITE para notas externas'],
    ['ultimo_memorandum', 0, 'Último número de memorandum'],
];

echo "<table>
        <thead>
            <tr>
                <th>Clave</th>
                <th>Valor</th>
                <th>Descripción</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>";

foreach ($configs as $c) {
    $existe = fetchOne("SELECT id FROM configuracion_sistema WHERE clave = ?", [$c[0]]);
    
    if (!$existe) {
        query("INSERT INTO configuracion_sistema (clave, valor, descripcion) VALUES (?, ?, ?)", 
              [$c[0], $c[1], $c[2]]);
        $estado = "🆕 Creado";
        $clase = "badge-success";
    } else {
        $estado = "✅ Existe";
        $clase = "badge-info";
    }
    
    echo "<tr>
            <td><strong>" . htmlspecialchars($c[0]) . "</strong></td>
            <td>" . $c[1] . "</td>
            <td>" . htmlspecialchars($c[2]) . "</td>
            <td><span class='badge $clase'>$estado</span></td>
        </tr>";
}

echo "</tbody></table>";

// ============================================
// RESUMEN FINAL
// ============================================
echo "<div class='resumen'>";
echo "<h3>📊 Resumen</h3>";
echo "<ul style='list-style:none;padding:0;'>";
echo "<li>✅ Usuarios OK: <strong>$total_ok</strong></li>";
echo "<li>🆕 Usuarios creados: <strong>$total_creados</strong></li>";
echo "<li>🔄 Usuarios actualizados: <strong>$total_actualizados</strong></li>";
echo "<li>❌ Usuarios con falla: <strong>$total_fail</strong></li>";
echo "<li>👤 Funcionarios verificados: <strong>$func_ok</strong></li>";
echo "</ul>";

if ($total_fail == 0 && $total_ok > 0) {
    echo "<h4 style='color: #27ae60;'>✅ ¡Todos los usuarios están actualizados correctamente!</h4>";
    echo "<p style='color:#666;'>Puedes iniciar sesión con:</p>";
    echo "<ul style='list-style:none;padding:0;'>";
    echo "<li>📧 <strong>director@rrhh.com</strong> → contraseña: <strong>123456</strong></li>";
    echo "<li>📧 <strong>jefe.uapyr@rrhh.com</strong> → contraseña: <strong>123456</strong></li>";
    echo "<li>📧 <strong>funcionario@rrhh.com</strong> → contraseña: <strong>123456</strong></li>";
    echo "</ul>";
} else {
    echo "<h4 style='color: #c0392b;'>⚠️ Algunos usuarios fallaron. Verifica la conexión a la base de datos.</h4>";
}
echo "</div>";

// ============================================
// BOTONES DE ACCIÓN
// ============================================
echo "<div style='margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;'>";
echo "<a href='" . SITE_URL . "login.php' class='btn'>🔐 Ir al Login</a>";
echo "<a href='" . SITE_URL . "' class='btn btn-secondary'>📊 Ir al Dashboard</a>";
echo "</div>";

echo "</div>";
echo "</body></html>";
?>