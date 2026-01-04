// Sistema MOLDUP - JavaScript Principal
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 MOLDUP Sistema iniciado');
    
    // Ocultar notificaciones después de 5 segundos
    setTimeout(() => {
        const notifications = document.querySelectorAll('.notification');
        notifications.forEach(notification => {
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        });
    }, 5000);
    
    // Navegación entre secciones
    const navLinks = document.querySelectorAll('.nav-link');
    const sections = document.querySelectorAll('.content-section');
    
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remover clase active de todos
            navLinks.forEach(l => l.classList.remove('active'));
            sections.forEach(s => s.classList.remove('active'));
            
            // Agregar active al enlace clickeado
            this.classList.add('active');
            
            // Mostrar sección correspondiente
            const sectionId = this.getAttribute('data-section');
            const section = document.getElementById(sectionId + '-section');
            if (section) {
                section.classList.add('active');
            }
            
            console.log(`📂 Sección: ${sectionId}`);
        });
    });
    
    // Botón cerrar lote
    const cerrarLoteBtn = document.getElementById('cerrar-lote-btn');
    if (cerrarLoteBtn) {
        cerrarLoteBtn.addEventListener('click', function() {
            const loteActual = document.querySelector('#produccion-section h3')?.textContent;
            if (confirm(`¿Está seguro de cerrar el lote actual?\n\n${loteActual}`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'controllers/cerrar_lote.php';
                
                // Obtener ID del lote actual (necesitarías almacenarlo en un input hidden)
                const loteIdInput = document.createElement('input');
                loteIdInput.type = 'hidden';
                loteIdInput.name = 'lote_id';
                loteIdInput.value = '1'; // Esto debería venir de la base de datos
                
                form.appendChild(loteIdInput);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
    
    // Botón eliminar lote
    const eliminarLoteBtn = document.getElementById('eliminar-lote-btn');
    if (eliminarLoteBtn) {
        eliminarLoteBtn.addEventListener('click', function() {
            if (confirm('⚠️ ¿Está seguro de eliminar el lote actual?\n\nSe perderán todos los rollos asociados.\nEsta acción no se puede deshacer.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'controllers/eliminar_lote.php';
                
                const loteIdInput = document.createElement('input');
                loteIdInput.type = 'hidden';
                loteIdInput.name = 'lote_id';
                loteIdInput.value = '1'; // Esto debería venir de la base de datos
                
                form.appendChild(loteIdInput);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
    
    // Botón agregar rollo individual
    const agregarRolloBtn = document.getElementById('agregar-rollo-btn');
    const modal = document.getElementById('modal-agregar-rollo');
    const cerrarModalBtns = document.querySelectorAll('.cerrar-modal');
    
    if (agregarRolloBtn && modal) {
        agregarRolloBtn.addEventListener('click', function() {
            modal.style.display = 'flex';
        });
    }
    
    cerrarModalBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            if (modal) modal.style.display = 'none';
        });
    });
    
    // Cerrar modal al hacer click fuera
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });
    }
    
    // Botones ver detalles de lotes
    const verDetallesBtns = document.querySelectorAll('.ver-detalles');
    verDetallesBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const loteId = this.getAttribute('data-id');
            alert(`Ver detalles del lote ${loteId}\n\n(Esta funcionalidad se implementará después)`);
        });
    });
    
    // Validación básica del formulario de lote
    const loteForm = document.getElementById('lote-form');
    if (loteForm) {
        loteForm.addEventListener('submit', function(e) {
            const cantidad = document.getElementById('cantidad-rollos').value;
            const medidaLote = document.getElementById('medida-lote').value;
            const medidaRollo = document.getElementById('medida-rollo').value;
            const empleadoProd = document.getElementById('empleado-produccion').value;
            const empleadoCal = document.getElementById('empleado-calidad').value;
            
            let errores = [];
            
            if (cantidad < 1 || cantidad > 1000) {
                errores.push('La cantidad debe estar entre 1 y 1000');
            }
            
            if (!medidaLote) errores.push('Seleccione una medida para el lote');
            if (!medidaRollo) errores.push('Seleccione una medida para los rollos');
            if (!empleadoProd) errores.push('Seleccione un empleado para producción');
            if (!empleadoCal) errores.push('Seleccione un empleado para calidad');
            
            if (errores.length > 0) {
                e.preventDefault();
                alert('❌ Errores encontrados:\n\n' + errores.join('\n'));
            } else {
                // Mostrar loading
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando...';
                submitBtn.disabled = true;
                
                // Restaurar después de 3 segundos (por si hay error)
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 3000);
            }
        });
    }
    
    // Formularios de empleados y medidas
    const forms = document.querySelectorAll('.form-agregar');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            submitBtn.disabled = true;
            
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 2000);
        });
    });
    
    // Mostrar mensaje de éxito/error en consola
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('success')) {
        console.log('✅ Operación exitosa');
    }
    if (urlParams.has('error')) {
        console.log('❌ Error en la operación');
    }
    
    // Configuración inicial
    console.log('✅ Sistema MOLDUP inicializado correctamente');
});

// Función para mostrar notificación
function mostrarNotificacion(mensaje, tipo = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification ${tipo}`;
    notification.innerHTML = `
        <i class="fas fa-${tipo === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
        ${mensaje}
    `;
    
    document.body.appendChild(notification);
    
    // Posicionar
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.padding = '15px 20px';
    notification.style.borderRadius = '8px';
    notification.style.color = 'white';
    notification.style.zIndex = '1000';
    notification.style.animation = 'slideIn 0.3s ease-out';
    
    if (tipo === 'success') {
        notification.style.background = 'linear-gradient(135deg, #38a169, #2f855a)';
    } else if (tipo === 'error') {
        notification.style.background = 'linear-gradient(135deg, #e53e3e, #c53030)';
    } else {
        notification.style.background = 'linear-gradient(135deg, #3182ce, #2c5282)';
    }
    
    // Remover después de 5 segundos
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease-out forwards';
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

// Animaciones CSS adicionales
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    .fa-spinner {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);