<?php
// includes/navbar.php - MENÚ LATERAL CON SUBMENÚS Y PERMISOS

// ============================================
// ASEGURAR QUE LAS FUNCIONES ESTÉN CARGADAS
// ============================================
if (!function_exists('isAdmin')) {
    require_once __DIR__ . '/funciones.php';
}

// ============================================
// OBTENER DATOS DEL USUARIO
// ============================================
$user_cargo = $_SESSION['user_cargo'] ?? '';
$user_unidad = $_SESSION['user_unidad_codigo'] ?? '';
$user_role = $_SESSION['user_role'] ?? '';
$user_es_jefe = $_SESSION['user_es_jefe'] ?? false;
$user_es_externa = $_SESSION['user_es_externa'] ?? false;

// ============================================
// USUARIO EXTERNO (Oficialía / Legal)
// ============================================
$es_usuario_externo = ($user_es_externa == 1 && !isAdmin());

// ============================================
// PERMISO PARA CONTRATOS
// ============================================
$puede_ver_contratos = false;
$es_kardex = (strpos(strtolower($user_cargo), 'kardex') !== false); // ✅ NUEVO PERMISO
$es_planillas = (strpos(strtolower($user_cargo), 'planillas,afp') !== false); // ✅ NUEVO PERMISO
// Admin y Director
if (isAdmin() || $user_role === 'DIRECTOR') $puede_ver_contratos = true;
if ($user_unidad === 'DIRECCION') $puede_ver_contratos = true;

// Dotación (UAPyR)
if ($user_unidad === 'UAPYR' && strpos(strtolower($user_cargo), 'dotacion') !== false) {
    $puede_ver_contratos = true;
}
if ($user_unidad === 'UAPYR' && $user_es_jefe) {
    $puede_ver_contratos = true;
}

// Kardex ✅
if ($es_kardex) {
    $puede_ver_contratos = true;
}
// Planillas ✅
if ($es_planillas) {
    $puede_ver_contratos = true;
}

// ============================================
// PERMISO PARA CREAR MEMORANDUMS
// ============================================
$puede_crear_memo = false;
if (isAdmin() || $user_role === 'DIRECTOR') $puede_crear_memo = true;
if ($user_unidad === 'UAPYR' && $user_es_jefe) $puede_crear_memo = true;
?>

<!-- NAVBAR SUPERIOR -->
<nav class="navbar-top">
    <div class="navbar-left">
        <button class="navbar-toggler" id="sidebarToggle" type="button">
            <i class="fas fa-bars"></i>
        </button>

        <a href="<?= SITE_URL ?>" class="logo">
            <img src="<?= SITE_URL ?>assets/img/logo.png" alt="<?= SITE_NAME ?>" class="logo-img">
            <div class="logo-text-wrapper">
                <span class="logo-text"><?= SITE_NAME ?></span>
                <span class="logo-sub">Sistema de Seguimiento</span>
            </div>
        </a>
    </div>

    <div class="navbar-top-right">
        <?php if (isLoggedIn()): ?>
            <div class="user-info">
                <span class="user-avatar">
                    <?= strtoupper(substr($_SESSION['user_nombre'] ?? 'U', 0, 1)) ?>
                </span>
                <span class="user-name"><?= sanitize($_SESSION['user_nombre'] ?? 'Usuario') ?></span>
                <span class="user-role">
                    <?php if ($es_usuario_externo): ?>
                        <?= htmlspecialchars($user_unidad) ?>
                    <?php else: ?>
                        <?= sanitize($_SESSION['user_role'] ?? '') ?>
                    <?php endif; ?>
                </span>

                <span>
                    <?php if (!$es_usuario_externo): ?>
                        <a href="<?= SITE_URL ?>modulos/usuarios/perfil.php" class="btn btn-sm btn-outline-light" title="Mi Perfil">
                            <i class="fas fa-user-cog"></i>
                        </a>
                    <?php endif; ?>
                    <a href="<?= SITE_URL ?>logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Salir
                    </a>
                </span>
            </div>
        <?php endif; ?>
    </div>
</nav>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-menu">
        <!-- Botón colapsar -->
        <button class="sidebar-collapse-btn" id="sidebarCollapseBtn">
            <i class="fas fa-chevron-left"></i>
        </button>

        <?php if ($es_usuario_externo): ?>
            <!-- ============================================ -->
            <!-- VISTA PARA USUARIOS EXTERNOS -->
            <!-- ============================================ -->
            <div class="menu-section-title">CONTRATOS</div>

            <?php if ($user_unidad == 'OFICIALIA'): ?>
                <a href="<?= SITE_URL ?>modulos/contratos/ingreso.php" class="menu-item <?= $active == 'ingreso' ? 'active' : '' ?>">
                    <i class="fas fa-user-plus"></i>
                    <span class="menu-text">Registro y Recepción</span>
                </a>
                <a href="<?= SITE_URL ?>modulos/contratos/consulta.php" class="menu-item <?= $active == 'consulta_contratos' ? 'active' : '' ?>">
                    <i class="fas fa-search"></i>
                    <span class="menu-text">Consulta</span>
                </a>
            <?php endif; ?>

            <?php if ($user_unidad == 'LEGAL'): ?>
                <a href="<?= SITE_URL ?>modulos/contratos/firma_contrato.php" class="menu-item <?= $active == 'firma_contrato' ? 'active' : '' ?>">
                    <i class="fas fa-file-signature"></i>
                    <span class="menu-text">Firma de Contratos</span>
                </a>
                <a href="<?= SITE_URL ?>modulos/contratos/consulta.php" class="menu-item <?= $active == 'consulta_contratos' ? 'active' : '' ?>">
                    <i class="fas fa-search"></i>
                    <span class="menu-text">Consulta</span>
                </a>
            <?php endif; ?>

        <?php else: ?>
            <!-- ============================================ -->
            <!-- VISTA PARA USUARIOS NORMALES -->
            <!-- ============================================ -->
            <a href="<?= SITE_URL ?>" class="menu-item <?= $active == 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i>
                <span class="menu-text">Inicio</span>
            </a>

            <div class="menu-divider"></div>

            <!-- Gestión -->
            <div class="menu-section-title">Gestión</div>
            <a href="<?= SITE_URL ?>modulos/solicitudes/index.php" class="menu-item <?= $active == 'solicitudes' ? 'active' : '' ?>">
                <i class="fas fa-file-signature"></i>
                <span class="menu-text">Solicitudes</span>
            </a>

            <?php if ($puede_ver_contratos): ?>
                <div class="menu-item has-submenu <?= in_array($active, ['contratos', 'direccion_rrhh', 'revision', 'derivacion', 'contratos_finales', 'consulta_contratos']) ? 'active' : '' ?>" onclick="toggleSubmenu(this)">
                    <i class="fas fa-file-contract"></i>
                    <span class="menu-text">Contratos (V3)</span>
                    <i class="fas fa-chevron-down submenu-arrow"></i>
                </div>
                <div class="submenu <?= in_array($active, ['contratos', 'direccion_rrhh', 'revision', 'derivacion', 'contratos_finales', 'consulta_contratos']) ? 'open' : '' ?>">
                    
                    <?php if (!$es_kardex): ?>
                        <a href="<?= SITE_URL ?>modulos/contratos/index.php" class="submenu-item <?= $active == 'contratos' ? 'active' : '' ?>">
                            <i class="fas fa-arrow-right"></i> Panel
                        </a>
                    <?php endif; ?>
                    
                    <?php if (($user_unidad === 'DIRECCION' || isDirector() || isAdmin()) && !$es_kardex): ?>
                        <a href="<?= SITE_URL ?>modulos/contratos/registro_direccion.php" class="submenu-item <?= $active == 'direccion_rrhh' ? 'active' : '' ?>">
                            <i class="fas fa-arrow-right"></i> 1. Registro Dir. RRHH
                        </a>
                    <?php endif; ?>
                    
                    <?php if ((strpos(strtolower($user_cargo), 'dotacion') !== false || $user_unidad === 'DIRECCION' || isDirector() || isAdmin()) && !$es_kardex): ?>
                        <a href="<?= SITE_URL ?>modulos/contratos/revision.php" class="submenu-item <?= $active == 'revision' ? 'active' : '' ?>">
                            <i class="fas fa-arrow-right"></i> 2. Evaluación Dotación
                        </a>
                        <a href="<?= SITE_URL ?>modulos/contratos/derivacion.php" class="submenu-item <?= $active == 'derivacion' ? 'active' : '' ?>">
                            <i class="fas fa-arrow-right"></i> 3. Derivación a DGAA
                        </a>
                    <?php endif; ?>

                    <?php if (($user_unidad === 'DIRECCION' || isDirector() || isAdmin()) && !$es_kardex): ?>
                        <a href="<?= SITE_URL ?>modulos/contratos/contratos.php" class="submenu-item <?= $active == 'contratos_finales' ? 'active' : '' ?>">
                            <i class="fas fa-arrow-right"></i> 4. N° DIC y Kardex
                        </a>
                    <?php endif; ?>
                    
                    <!-- ✅ CONSULTA SIEMPRE VISIBLE -->
                    <a href="<?= SITE_URL ?>modulos/contratos/consulta.php" class="submenu-item <?= $active == 'consulta_contratos' ? 'active' : '' ?>">
                        <i class="fas fa-arrow-right"></i> Consulta
                    </a>
                </div>
            <?php endif; ?>

            <div class="menu-divider"></div>

            <!-- CITES -->
            <div class="menu-section-title">CITES</div>
                <a href="<?= SITE_URL ?>modulos/cites/internas.php" class="menu-item <?= $active == 'internas' ? 'active' : '' ?>">
                    <i class="fas fa-book"></i>
                    <span class="menu-text">Notas Internas</span>
                </a>
                <a href="<?= SITE_URL ?>modulos/cites/externas.php" class="menu-item <?= $active == 'externas' ? 'active' : '' ?>">
                    <i class="fas fa-envelope"></i>
                    <span class="menu-text">Notas Externas</span>
                </a>
            <!-- MÓDULOS EXCLUSIVOS DE DIRECCIÓN -->
            <?php if ($user_unidad === 'DIRECCION'): ?>
                <div class="menu-divider"></div>
                <div class="menu-section-title">DOCUMENTOS (DIRECCIÓN)</div>
                
                <a href="<?= SITE_URL ?>modulos/correspondencia/index.php" class="menu-item <?= $active == 'correspondencia' ? 'active' : '' ?>">
                    <i class="fas fa-mail-bulk"></i>
                    <span class="menu-text">Correspondencia</span>
                </a>
                
                <a href="<?= SITE_URL ?>modulos/comunicados/index.php" class="menu-item <?= $active == 'comunicados' ? 'active' : '' ?>">
                    <i class="fas fa-bullhorn"></i>
                    <span class="menu-text">Comunicados</span>
                </a>
                
                <a href="<?= SITE_URL ?>modulos/instructivos/index.php" class="menu-item <?= $active == 'instructivos' ? 'active' : '' ?>">
                    <i class="fas fa-clipboard-list"></i>
                    <span class="menu-text">Instructivos</span>
                </a>
                
                <a href="<?= SITE_URL ?>modulos/informes/index.php" class="menu-item <?= $active == 'informes' ? 'active' : '' ?>">
                    <i class="fas fa-file-alt"></i>
                    <span class="menu-text">Informes</span>
                </a>
            <?php endif; ?>

            <!-- Memorandums -->
            <?php if ($puede_crear_memo): ?>
                <div class="menu-item has-submenu <?= $active == 'memorandums' ? 'active' : '' ?>" onclick="toggleSubmenu(this)">
                    <i class="fas fa-memo"></i>
                    <span class="menu-text">Memorandums</span>
                    <i class="fas fa-chevron-down submenu-arrow"></i>
                </div>
                <div class="submenu <?= $active == 'memorandums' ? 'open' : '' ?>">
                    <a href="<?= SITE_URL ?>modulos/memorandums/index.php" class="submenu-item <?= $active == 'memorandums' ? 'active' : '' ?>">
                        <i class="fas fa-arrow-right"></i> Ver todos
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=DESIG" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Designación
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=BAJA" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Agradecimiento/Baja
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=COMIS" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Comisión
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=LLAMA" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Llamada de Atención
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=PROMO" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Promoción
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=TRANS" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Transferencia
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=INTER" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Interinato
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=ASIGF" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Asignación de Función
                    </a>
                    <a href="<?= SITE_URL ?>modulos/memorandums/nuevo.php?tipo=RENUN" class="submenu-item">
                        <i class="fas fa-arrow-right"></i> Renuncia
                    </a>
                </div>
            <?php endif; ?>

            <div class="menu-divider"></div>

            <!-- Reportes -->
            <div class="menu-section-title">Reportes</div>
            <a href="<?= SITE_URL ?>modulos/reportes/index.php" class="menu-item <?= $active == 'reportes' ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i>
                <span class="menu-text">Reportes</span>
            </a>

            <!-- Administración (solo Director/Admin) -->
            <?php if (isDirector() || isAdmin()): ?>
                <div class="menu-divider"></div>
                <div class="menu-section-title">Administración</div>
                <a href="<?= SITE_URL ?>modulos/usuarios/index.php" class="menu-item <?= $active == 'usuarios' ? 'active' : '' ?>">
                    <i class="fas fa-users-cog"></i>
                    <span class="menu-text">Usuarios</span>
                </a>
                <a href="<?= SITE_URL ?>modulos/usuarios/bloqueos.php" class="menu-item <?= $active == 'bloqueos' ? 'active' : '' ?>">
                    <i class="fas fa-lock"></i>
                    <span class="menu-text">Bloqueos CITES</span>
                </a>
            <?php endif; ?>
        <?php endif; // Fin usuarios normales ?>
    </div>
</div>

<!-- OVERLAY PARA MÓVIL -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- CONTENIDO PRINCIPAL -->

    <?php $alert = getAlert(); ?>
    <?php if ($alert): ?>
        <div class="alert-floating alert-<?= $alert['type'] ?>">
            <i class="fas fa-<?= $alert['type'] === 'success' ? 'check-circle' : ($alert['type'] === 'error' ? 'exclamation-circle' : 'info-circle') ?>"></i>
            <?= $alert['message'] ?>
            <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>

<script>
// ====================================================
// FUNCIÓN PARA TOGGLE DE SUBMENÚS
// ====================================================
function toggleSubmenu(element) {
    const parent = element;
    const submenu = parent.nextElementSibling;

    if (submenu.classList.contains('open')) {
        submenu.classList.remove('open');
        parent.classList.remove('active');
        return;
    }

    document.querySelectorAll('.submenu').forEach(s => s.classList.remove('open'));
    document.querySelectorAll('.has-submenu').forEach(p => p.classList.remove('active'));

    submenu.classList.add('open');
    parent.classList.add('active');
}
</script>