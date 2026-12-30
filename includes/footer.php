</div> <!-- Cierra .main-content -->

<!-- SCRIPTS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ====================================================
// INICIALIZACIÓN GENERAL
// ====================================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Sistema RRHH iniciado');

    // ============================================
    // TOGGLE SIDEBAR
    // ============================================
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('sidebarToggle');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    const mainContent = document.querySelector('.main-content');

    function updateMainContentMargin() {
        if (!mainContent || !sidebar) return;
        if (window.innerWidth <= 768) {
            mainContent.style.marginLeft = '0';
            mainContent.style.width = '100%';
        } else {
            if (sidebar.classList.contains('collapsed')) {
                mainContent.style.marginLeft = '60px';
                mainContent.style.width = 'calc(100% - 60px)';
            } else {
                mainContent.style.marginLeft = '240px';
                mainContent.style.width = 'calc(100% - 240px)';
            }
        }
    }

    // Toggle sidebar (móvil)
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('open');
                if (overlay) overlay.classList.toggle('active');
                document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
            } else {
                // En desktop, el botón de hamburguesa también colapsa
                sidebar.classList.toggle('collapsed');
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
                updateMainContentMargin();
            }
        });
    }

    // Colapsar sidebar (botón interno)
    if (collapseBtn) {
        collapseBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (window.innerWidth > 768) {
                sidebar.classList.toggle('collapsed');
                const isCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
                updateMainContentMargin();
            }
        });
    }

    // Cerrar con overlay (móvil)
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }

    // Restaurar estado guardado
    const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (isCollapsed && window.innerWidth > 768) {
        sidebar.classList.add('collapsed');
    }

    // Actualizar margen inicial
    updateMainContentMargin();

    // En resize
    window.addEventListener('resize', function() {
        updateMainContentMargin();
        if (window.innerWidth > 768) {
            sidebar.classList.remove('open');
            if (overlay) overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });

    // ============================================
    // SUBMENÚS (toggle)
    // ============================================
    window.toggleSubmenu = function(element) {
        const parent = element;
        const submenu = parent.nextElementSibling;

        if (!submenu) return;

        if (submenu.classList.contains('open')) {
            submenu.classList.remove('open');
            parent.classList.remove('active');
            return;
        }

        document.querySelectorAll('.submenu').forEach(s => s.classList.remove('open'));
        document.querySelectorAll('.has-submenu').forEach(p => p.classList.remove('active'));

        submenu.classList.add('open');
        parent.classList.add('active');
    };

    // ============================================
    // AUTO-CERRAR ALERTAS
    // ============================================
    setTimeout(function() {
        document.querySelectorAll('.alert-floating').forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s, transform 0.5s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(100%)';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // ============================================
    // ANIMACIONES DE ENTRADA
    // ============================================
    const animatedElements = document.querySelectorAll('.stat-card, .card-custom, .mini-card, .welcome-banner');
    animatedElements.forEach((el, index) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        setTimeout(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }, index * 80);
    });

    // ============================================
    // HOVER EN TARJETAS (efecto 3D suave)
    // ============================================
    document.querySelectorAll('.stat-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
});
</script>
<!-- MODAL DE ADVERTENCIA POR INACTIVIDAD -->
<div class="modal-overlay" id="modalInactividad" style="z-index: 99999; background: rgba(0,0,0,0.85);">
    <div class="modal-box" style="max-width:450px; text-align:center;">
        <div class="modal-body" style="padding: 40px;">
            <i class="fas fa-clock" style="font-size: 60px; color: #ffc107; margin-bottom: 20px;"></i>
            <h4 style="color: #1A2A6B; font-weight: 800;">Sesión Expirada</h4>
            <p style="color: #666; margin-top: 15px;">
                Tu sesión ha expirado por inactividad por motivos de seguridad.<br>
                Serás redirigido a la página de inicio de sesión.
            </p>
            <a href="<?= SITE_URL ?>logout.php?motivo=EXPIRADA" class="btn btn-primary-custom mt-3" style="width: 100%;" id="btnAceptarInactividad">
                <i class="fas fa-sign-in-alt"></i> Aceptar y Volver a Iniciar Sesión
            </a>
        </div>
    </div>
</div>

<script>
// ====================================================
// TEMPORIZADOR DE INACTIVIDAD (VISUAL)
// ====================================================
document.addEventListener('DOMContentLoaded', function() {
    // Tiempo en milisegundos (15 minutos)
    const TIEMPO_LIMITE = 15 * 60 * 1000; 
    let temporizador;

    function reiniciarTemporizador() {
        clearTimeout(temporizador);
        temporizador = setTimeout(mostrarModalExpiracion, TIEMPO_LIMITE);
    }

    function mostrarModalExpiracion() {
        // Detenemos el temporizador y mostramos el modal
        const modal = document.getElementById('modalInactividad');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            
            // Si el modal no tiene el botón de aceptar, se lo agregamos dinámicamente
            // (Esto por si acaso el botón se borró en alguna versión)
            if (!document.getElementById('btnAceptarInactividad')) {
                const btn = document.createElement('a');
                btn.id = 'btnAceptarInactividad';
                btn.href = '<?= SITE_URL ?>logout.php?motivo=EXPIRADA';
                btn.className = 'btn btn-primary-custom mt-3';
                btn.style.width = '100%';
                btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Aceptar y Volver a Iniciar Sesión';
                modal.querySelector('.modal-body').appendChild(btn);
            }
        }
    }

    // Reiniciar el temporizador cada vez que el usuario haga algo
    window.onload = reiniciarTemporizador;
    document.onmousemove = reiniciarTemporizador;
    document.onkeypress = reiniciarTemporizador;
    document.onclick = reiniciarTemporizador;
    document.onscroll = reiniciarTemporizador;
});
</script>
</body>
</html>