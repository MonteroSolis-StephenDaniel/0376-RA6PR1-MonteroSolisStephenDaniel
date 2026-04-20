/**
 * Time Tracking - JavaScript Principal
 * 0376-RA6PR1-MonteroSolisStephenDaniel
 */

// Esperar que el DOM estigui carregat
document.addEventListener('DOMContentLoaded', function() {
    // Inicialitzar totes les funcionalitats
    initFormValidation();
    initModals();
    initClock();
    initAlerts();
    initConfirmations();
});

/**
 * Validació de formularis
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form');

    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    field.style.borderColor = '#dc3545';
                } else {
                    field.classList.remove('error');
                    field.style.borderColor = '';
                }

                // Validació específica per email
                if (field.type === 'email' && field.value.trim()) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value)) {
                        isValid = false;
                        field.classList.add('error');
                        field.style.borderColor = '#dc3545';
                    }
                }

                // Validació per contrasenyes
                if (field.type === 'password' && field.minLength && field.value.length < field.minLength) {
                    isValid = false;
                    field.classList.add('error');
                    field.style.borderColor = '#dc3545';
                }
            });

            // Validar coincidència de contrasenyes
            const password = form.querySelector('input[name="password"]');
            const confirmPassword = form.querySelector('input[name="confirm_password"]');
            if (password && confirmPassword && password.value !== confirmPassword.value) {
                isValid = false;
                confirmPassword.classList.add('error');
                confirmPassword.style.borderColor = '#dc3545';
            }

            if (!isValid) {
                e.preventDefault();
                showAlert('Si us plau, revisi els camps del formulari', 'error');
            }
        });

        // Netejar errors quan l'usuari comença a escriure
        form.querySelectorAll('input, select, textarea').forEach(field => {
            field.addEventListener('input', function() {
                this.classList.remove('error');
                this.style.borderColor = '';
            });
        });
    });
}

/**
 * Gestió de modals
 */
function initModals() {
    // Tancar modals amb la tecla ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });

    // Tancar modal fent click fora
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    });
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}

function closeAllModals() {
    document.querySelectorAll('.modal.active').forEach(modal => {
        modal.classList.remove('active');
    });
}

/**
 * Relotge per mostrar temps treballat
 */
function initClock() {
    const clockElement = document.getElementById('working-time');
    if (!clockElement) return;

    const clockInTime = new Date(clockElement.dataset.clockIn);
    if (!clockInTime || isNaN(clockInTime)) return;

    function updateClock() {
        const now = new Date();
        const diff = now - clockInTime;

        const hours = Math.floor(diff / 3600000);
        const minutes = Math.floor((diff % 3600000) / 60000);
        const seconds = Math.floor((diff % 60000) / 1000);

        clockElement.textContent =
            String(hours).padStart(2, '0') + ':' +
            String(minutes).padStart(2, '0') + ':' +
            String(seconds).padStart(2, '0');
    }

    updateClock();
    setInterval(updateClock, 1000);
}

/**
 * Alertes automàtiques
 */
function initAlerts() {
    // Tancar alertes automàticament després de 5 segons
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
}

function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;

    const container = document.querySelector('.container') || document.body;
    container.insertBefore(alertDiv, container.firstChild);

    // Tancar automàticament
    setTimeout(() => {
        alertDiv.style.transition = 'opacity 0.5s ease';
        alertDiv.style.opacity = '0';
        setTimeout(() => alertDiv.remove(), 500);
    }, 5000);
}

/**
 * Confirmacions per accions destructives
 */
function initConfirmations() {
    document.querySelectorAll('[data-confirm]').forEach(element => {
        element.addEventListener('click', function(e) {
            const message = this.dataset.confirm;
            if (!confirm(message)) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });
}

/**
 * Funcions utilitàries
 */

// Format de data
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ca-ES', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    });
}

// Format de hora
function formatTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleTimeString('ca-ES', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Format de hores decimals a HH:MM
function formatHours(decimalHours) {
    const hours = Math.floor(decimalHours);
    const minutes = Math.round((decimalHours - hours) * 60);
    return `${hours}h ${minutes}min`;
}

// Calcular hores treballades
function calculateWorkHours(clockIn, clockOut, breakMinutes = 0) {
    const start = new Date(clockIn);
    const end = new Date(clockOut);
    const diffMs = end - start;
    const diffMinutes = (diffMs / 60000) - breakMinutes;
    return diffMinutes / 60;
}

// Exportar funcions per ús global
window.TimeTracking = {
    openModal,
    closeModal,
    closeAllModals,
    showAlert,
    formatDate,
    formatTime,
    formatHours,
    calculateWorkHours
};

// Funcions per a impressió
window.addEventListener('beforeprint', function() {
    document.querySelectorAll('.no-print').forEach(el => {
        el.style.display = 'none';
    });
});

window.addEventListener('afterprint', function() {
    document.querySelectorAll('.no-print').forEach(el => {
        el.style.display = '';
    });
});

// Drecera de teclat per imprimir (Ctrl+P)
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'p') {
        // Permetre impressió només si estem a reports
        if (window.location.pathname.includes('reports')) {
            e.preventDefault();
            window.print();
        }
    }
});