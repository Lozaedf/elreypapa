<?php
/**
 * El Rey Papas - Configuración de la Aplicación
 */

// Configuración de errores para desarrollo
// Cambiar a false en producción
define("DEBUG_MODE", true);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Información de la aplicación
define("APP_NAME", "El Rey Papas");
define("APP_DESCRIPTION", "Sistema de Gestión de Inventario y Ventas");
define("APP_VERSION", "2.0.0");
define("APP_AUTHOR", "Tu Empresa");

// URLs base
define("BASE_URL", "http://localhost/elreypapas/");
define("API_URL", BASE_URL . "api/");

// Configuración de la base de datos
define("DB_HOST", "127.0.0.1");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "elreypapa");

// Configuración de sesiones
define("SESSION_TIMEOUT", 3600); // 1 hora en segundos

// Configuración de archivos
define("UPLOAD_PATH", "uploads/");
define("MAX_FILE_SIZE", 5242880); // 5MB en bytes
define("ALLOWED_EXTENSIONS", ["jpg", "jpeg", "png", "gif", "pdf", "doc", "docx"]);

// Configuración de paginación
define("ITEMS_PER_PAGE", 20);

// Colores y tema de la aplicación
define("COLOR_PRIMARY", "#2c3e50");
define("COLOR_SECONDARY", "#3498db");
define("COLOR_SUCCESS", "#27ae60");
define("COLOR_WARNING", "#f39c12");
define("COLOR_DANGER", "#e74c3c");
define("COLOR_INFO", "#17a2b8");
define("COLOR_LIGHT", "#f8f9fa");
define("COLOR_DARK", "#343a40");

// Configuración de navegación
define("NAV_ITEMS", [
    'dashboard' => [
        'title' => 'Dashboard',
        'icon' => 'fas fa-tachometer-alt',
        'url' => '?slug=dashboard'
    ],
    'productos' => [
        'title' => 'Productos',
        'icon' => 'fas fa-boxes',
        'url' => '?slug=productos'
    ],
    'categorias' => [
        'title' => 'Categorías',
        'icon' => 'fas fa-tags',
        'url' => '?slug=categorias'
    ],
    'proveedores' => [
        'title' => 'Proveedores',
        'icon' => 'fas fa-truck',
        'url' => '?slug=proveedores'
    ],
    'clientes' => [
        'title' => 'Clientes',
        'icon' => 'fas fa-users',
        'url' => '?slug=clientes'
    ],
    'compras' => [
        'title' => 'Compras',
        'icon' => 'fas fa-shopping-cart',
        'url' => '?slug=compras'
    ],
    'ventas' => [
        'title' => 'Ventas',
        'icon' => 'fas fa-cash-register',
        'url' => '?slug=ventas'
    ],
    'usuarios' => [
        'title' => 'Usuarios',
        'icon' => 'fas fa-user-shield',
        'url' => '?slug=usuarios'
    ]
]);

// Roles de usuario
define("ROLES", [
    1 => 'Administrador',
    2 => 'Gerente', 
    3 => 'Vendedor',
    4 => 'Empleado'
]);

// Estados generales
define("ESTADOS", [
    0 => 'Inactivo',
    1 => 'Activo'
]);

// Estados de compras/ventas
define("ESTADOS_TRANSACCIONES", [
    'Pendiente' => 'Pendiente',
    'Completada' => 'Completada',
    'Cancelada' => 'Cancelada'
]);

// Métodos de pago
define("METODOS_PAGO", [
    'Efectivo' => 'Efectivo',
    'Tarjeta de Crédito' => 'Tarjeta de Crédito',
    'Tarjeta de Débito' => 'Tarjeta de Débito',
    'Transferencia' => 'Transferencia',
    'Cheque' => 'Cheque'
]);

// Configuración de email (para futuras notificaciones)
define("SMTP_HOST", "smtp.gmail.com");
define("SMTP_PORT", 587);
define("SMTP_USERNAME", "tu-email@gmail.com");
define("SMTP_PASSWORD", "tu-password");
define("FROM_EMAIL", "noreply@elreypapas.com");
define("FROM_NAME", APP_NAME);

// Configuración de logs
define("LOG_PATH", "logs/");
define("LOG_LEVEL", "INFO"); // DEBUG, INFO, WARNING, ERROR

// Timezone
date_default_timezone_set('America/Argentina/Buenos_Aires');

// Función helper para debug
function debug($data) {
    if (DEBUG_MODE) {
        echo "<pre>";
        var_dump($data);
        echo "</pre>";
    }
}

// Función helper para logging
function logMessage($message, $level = 'INFO') {
    if (!is_dir(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    
    $logFile = LOG_PATH . 'app_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

// Función helper para formatear moneda
function formatMoney($amount) {
    return '$' . number_format($amount, 2, ',', '.');
}

// Función helper para formatear fecha
function formatDate($date, $format = 'd/m/Y H:i') {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return '-';
    }
    return date($format, strtotime($date));
}
?>