// =============================================
// FUNCIONES GENERALES DEL SISTEMA
// =============================================

// Confirmar acción
function confirmarAccion(mensaje) {
    return confirm(mensaje || '¿Está seguro de realizar esta acción?');
}

// Formatear fecha
function formatearFecha(fecha) {
    if (!fecha) return '-';
    const d = new Date(fecha);
    return d.toLocaleDateString('es-BO') + ' ' + d.toLocaleTimeString('es-BO', {hour: '2-digit', minute: '2-digit'});
}

// Redirigir
function redirigir(url) {
    window.location.href = url;
}

// =============================================
// AUTO-CERRAR ALERTAS
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    // Auto-ocultar alertas después de 5 segundos
    const alerts = document.querySelectorAll('.alert-floating');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
    
    // Cerrar alerta manualmente
    document.querySelectorAll('.alert-close').forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.alert-floating').remove();
        });
    });
});
// =============================================
// TOGGLE SIDEBAR (COLAPSAR/EXPANDIR) - VERSIÓN MEJORADA
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    const toggleBtn = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');
    const mainContent = document.querySelector('.main-content');

    // =============================================
    // FUNCIONES
    // =============================================
    function toggleSidebar() {
        if (window.innerWidth <= 768) {
            // Móvil: abrir/cerrar como overlay
            sidebar.classList.toggle('open');
            if (overlay) overlay.classList.toggle('active');
            document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
        } else {
            // Desktop: colapsar/expandir
            sidebar.classList.toggle('collapsed');
            const collapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', collapsed);

            // Forzar el cambio en el main-content
            if (mainContent) {
                if (collapsed) {
                    mainContent.style.marginLeft = '60px';
                } else {
                    mainContent.style.marginLeft = '240px';
                }
            }
        }
    }

    function closeSidebar() {
        sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    function handleResize() {
        if (window.innerWidth <= 768) {
            // En móvil, el contenido ocupa todo el ancho
            if (mainContent) {
                mainContent.style.marginLeft = '0';
            }
            // Si el sidebar estaba colapsado en desktop, restaurar para móvil
            if (sidebar.classList.contains('collapsed')) {
                sidebar.classList.remove('collapsed');
            }
        } else {
            // En desktop, aplicar el estado guardado
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                sidebar.classList.add('collapsed');
                if (mainContent) mainContent.style.marginLeft = '60px';
            } else {
                sidebar.classList.remove('collapsed');
                if (mainContent) mainContent.style.marginLeft = '240px';
            }

            // Cerrar overlay si estaba abierto en móvil
            if (sidebar.classList.contains('open')) {
                closeSidebar();
            }
        }
    }

    // =============================================
    // EVENTOS
    // =============================================

    // Botón de colapsar (desktop)
    if (collapseBtn) {
        collapseBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (window.innerWidth > 768) {
                toggleSidebar();
            }
        });
    }

    // Botón de toggle (móvil)
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });
    }

    // Overlay (móvil)
    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    // Cerrar sidebar al hacer clic en un enlace (móvil)
    document.querySelectorAll('.menu-item').forEach(item => {
        item.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                closeSidebar();
            }
        });
    });

    // Cerrar con tecla ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) {
            closeSidebar();
        }
    });

    // Manejar cambio de tamaño de ventana
    window.addEventListener('resize', handleResize);

    // Inicializar estado
    handleResize();
});




// =============================================
// ANIMACIONES AVANZADAS
// =============================================

// Animar elementos al hacer scroll
function animarAlScroll() {
    const elementos = document.querySelectorAll('.animate-on-scroll');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });
    
    elementos.forEach(el => observer.observe(el));
}

// Efecto ripple en botones
function efectoRipple(event) {
    const btn = event.currentTarget;
    const ripple = document.createElement('span');
    const rect = btn.getBoundingClientRect();
    
    ripple.style.cssText = `
        position: absolute;
        border-radius: 50%;
        background: rgba(255,255,255,0.4);
        width: 20px;
        height: 20px;
        left: ${event.clientX - rect.left - 10}px;
        top: ${event.clientY - rect.top - 10}px;
        transform: scale(0);
        animation: rippleAnim 0.6s ease-out forwards;
        pointer-events: none;
    `;
    
    btn.appendChild(ripple);
    
    setTimeout(() => {
        ripple.remove();
    }, 700);
}

// Mostrar elementos en cascada (tablas)
function animarTablaCascada() {
    const filas = document.querySelectorAll('.table-row-in');
    filas.forEach((fila, index) => {
        fila.style.animationDelay = (index * 0.05) + 's';
        setTimeout(() => {
            fila.classList.add('animate-in');
        }, 50);
    });
}

// Inicializar animaciones
document.addEventListener('DOMContentLoaded', function() {
    animarAlScroll();
    animarTablaCascada();
    
    // Efecto ripple en botones
    document.querySelectorAll('.btn-ripple').forEach(btn => {
        btn.addEventListener('click', efectoRipple);
    });
});

// Estilos para ripple
const rippleStyle = document.createElement('style');
rippleStyle.textContent = `
    @keyframes rippleAnim {
        to { transform: scale(4); opacity: 0; }
    }
    .animate-in {
        animation: fadeSlideUp 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        opacity: 0;
    }
    @keyframes fadeSlideUp {
        from { opacity: 0; transform: translateY(30px) scale(0.95); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
`;
document.head.appendChild(rippleStyle);

// =============================================
// FUNCIONES PARA CITES (MODAL)
// =============================================

function abrirModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function cerrarModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Cerrar modal al hacer clic en overlay
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// Cerrar con ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.active').forEach(m => {
            m.classList.remove('active');
            document.body.style.overflow = '';
        });
    }
});
// =============================================
// SELECT2 - CONFIGURACIÓN GLOBAL
// =============================================

// ============================================
// SELECT2 CON ANCHO LIMITADO
// ============================================
$(document).ready(function() {
    // Cargo
    $('.select2-cargo').each(function() {
        $(this).select2({
            placeholder: 'Cargo',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: false,
            dropdownParent: $(this).closest('.card-custom')
        });
    });
    
    // Unidad - con ancho limitado
    $('.select2-unidad').each(function() {
        $(this).select2({
            placeholder: 'Unidad',
            allowClear: true,
            width: '100%',
            dropdownAutoWidth: false,
            dropdownParent: $(this).closest('.card-custom')
        });
    });
});