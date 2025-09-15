/**
 * JavaScript Principal para Admin
 * El Rey Papas
 */

// Variables globales
let adminApp = {
    apiUrl: 'api/',
    currentUser: null,
    loading: false
};

// Inicializar la aplicación
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    loadUserInfo();
    setupEventListeners();
    initializeComponents();
});

// Inicializar aplicación
function initializeApp() {
    console.log('Inicializando El Rey Papas Admin...');
    
    // Configurar CSRF token si existe
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        adminApp.csrfToken = csrfToken.getAttribute('content');
    }
    
    // Verificar sesión activa
    checkSession();
}

// Verificar sesión activa
function checkSession() {
    fetch(adminApp.apiUrl + 'auth.php?action=check_session')
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                // Redirigir a login si no hay sesión activa
                if (!window.location.href.includes('login')) {
                    window.location.href = '?slug=login';
                }
            }
        })
        .catch(error => {
            console.error('Error verificando sesión:', error);
        });
}

// Cargar información del usuario
function loadUserInfo() {
    fetch(adminApp.apiUrl + 'auth.php?action=user_info')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                adminApp.currentUser = data.data;
                updateUserInterface();
            }
        })
        .catch(error => {
            console.error('Error cargando información del usuario:', error);
        });
}

// Actualizar interfaz con datos del usuario
function updateUserInterface() {
    if (!adminApp.currentUser) return;
    
    // Actualizar nombre de usuario en la interfaz
    const userNameElements = document.querySelectorAll('[data-user-name]');
    userNameElements.forEach(el => {
        el.textContent = `${adminApp.currentUser.nombre} ${adminApp.currentUser.apellido}`;
    });
    
    // Actualizar email
    const userEmailElements = document.querySelectorAll('[data-user-email]');
    userEmailElements.forEach(el => {
        el.textContent = adminApp.currentUser.email;
    });
    
    // Actualizar rol
    const userRoleElements = document.querySelectorAll('[data-user-role]');
    userRoleElements.forEach(el => {
        el.textContent = getRoleName(adminApp.currentUser.rol);
    });
}

// Obtener nombre del rol
function getRoleName(rol) {
    const roles = {
        1: 'Administrador',
        2: 'Gerente',
        3: 'Vendedor',
        4: 'Empleado'
    };
    return roles[rol] || 'Desconocido';
}

// Configurar event listeners globales
function setupEventListeners() {
    // Botón de logout
    const logoutBtns = document.querySelectorAll('[data-logout]');
    logoutBtns.forEach(btn => {
        btn.addEventListener('click', handleLogout);
    });
    
    // Formularios con AJAX
    const ajaxForms = document.querySelectorAll('[data-ajax-form]');
    ajaxForms.forEach(form => {
        form.addEventListener('submit', handleAjaxForm);
    });
    
    // Botones de confirmación
    const confirmBtns = document.querySelectorAll('[data-confirm]');
    confirmBtns.forEach(btn => {
        btn.addEventListener('click', handleConfirmAction);
    });
    
    // Enlaces con loading
    const loadingLinks = document.querySelectorAll('[data-loading]');
    loadingLinks.forEach(link => {
        link.addEventListener('click', showLoading);
    });
    
    // Auto-ocultar alertas
    setTimeout(hideAlerts, 5000);
}

// Inicializar componentes
function initializeComponents() {
    // Inicializar tooltips si están disponibles
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        const tooltipElements = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        tooltipElements.forEach(el => new bootstrap.Tooltip(el));
    }