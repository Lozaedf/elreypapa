<?php
/**
 * Controlador del Dashboard
 * El Rey Papas
 */

// Verificar sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ?slug=login");
    exit;
}

// Instanciar modelos necesarios
$usuarioModel = new Usuario();
$productoModel = new Producto();
$categoriaModel = new Categoria();
$proveedorModel = new Proveedor();
$clienteModel = new Cliente();

// Obtener estadísticas generales
$estadisticas = [
    'productos' => [
        'total' => 0,
        'activos' => 0,
        'bajo_stock' => 0,
        'sin_stock' => 0
    ],
    'categorias' => [
        'total' => 0,
        'activas' => 0
    ],
    'proveedores' => [
        'total' => 0,
        'activos' => 0
    ],
    'clientes' => [
        'total' => 0,
        'activos' => 0
    ],
    'usuarios' => [
        'total' => 0,
        'activos' => 0
    ]
];

try {
    // Estadísticas de productos
    if (class_exists('Producto')) {
        $statsProductos = $productoModel->obtenerEstadisticas();
        $estadisticas['productos'] = array_merge($estadisticas['productos'], $statsProductos);
    }
    
    // Estadísticas de categorías
    if (class_exists('Categoria')) {
        $statsCategori = $categoriaModel->obtenerEstadisticas();
        $estadisticas['categorias'] = array_merge($estadisticas['categorias'], $statsCategori);
    }
    
    // Estadísticas de proveedores
    if (class_exists('Proveedor')) {
        $statsProveedores = $proveedorModel->obtenerEstadisticas();
        $estadisticas['proveedores'] = array_merge($estadisticas['proveedores'], $statsProveedores);
    }
    
    // Estadísticas de clientes
    if (class_exists('Cliente')) {
        $statsClientes = $clienteModel->obtenerEstadisticas();
        $estadisticas['clientes'] = array_merge($estadisticas['clientes'], $statsClientes);
    }
    
    // Estadísticas de usuarios
    $statsUsuarios = $usuarioModel->obtenerEstadisticas();
    $estadisticas['usuarios'] = array_merge($estadisticas['usuarios'], $statsUsuarios);
    
} catch (Exception $e) {
    logMessage("Error al obtener estadísticas dashboard: " . $e->getMessage(), 'ERROR');
}

// Obtener productos con bajo stock
$productosBajoStock = [];
try {
    if (class_exists('Producto')) {
        $productosBajoStock = $productoModel->obtenerBajoStock(10); // Límite de 10
    }
} catch (Exception $e) {
    logMessage("Error al obtener productos bajo stock: " . $e->getMessage(), 'ERROR');
}

// Obtener actividad reciente (últimas compras/ventas)
$actividadReciente = [];
try {
    // Aquí se pueden agregar las últimas transacciones cuando estén los modelos
    // Por ahora dejamos vacío
} catch (Exception $e) {
    logMessage("Error al obtener actividad reciente: " . $e->getMessage(), 'ERROR');
}

// Datos del usuario actual
$usuarioActual = $usuarioModel->obtenerPorId($_SESSION['usuario_id']);

// Preparar datos para la vista
$datosVista = [
    'USUARIO_ACTUAL' => $usuarioActual,
    'ESTADISTICAS' => $estadisticas,
    'PRODUCTOS_BAJO_STOCK' => $productosBajoStock,
    'ACTIVIDAD_RECIENTE' => $actividadReciente,
    'TOTAL_PRODUCTOS' => $estadisticas['productos']['total'] ?? 0,
    'PRODUCTOS_ACTIVOS' => $estadisticas['productos']['activos'] ?? 0,
    'PRODUCTOS_BAJO_STOCK' => $estadisticas['productos']['bajo_stock'] ?? 0,
    'PRODUCTOS_SIN_STOCK' => $estadisticas['productos']['sin_stock'] ?? 0,
    'TOTAL_CATEGORIAS' => $estadisticas['categorias']['total'] ?? 0,
    'TOTAL_PROVEEDORES' => $estadisticas['proveedores']['total'] ?? 0,
    'TOTAL_CLIENTES' => $estadisticas['clientes']['total'] ?? 0,
    'TOTAL_USUARIOS' => $estadisticas['usuarios']['total'] ?? 0,
    'USUARIOS_ACTIVOS' => $estadisticas['usuarios']['activos'] ?? 0,
    'FECHA_ACTUAL' => date('d/m/Y'),
    'HORA_ACTUAL' => date('H:i'),
    'SALUDO' => obtenerSaludo(),
    'ALERTAS' => generarAlertas($estadisticas)
];

// Función para generar saludo según la hora
function obtenerSaludo() {
    $hora = (int) date('H');
    
    if ($hora >= 5 && $hora < 12) {
        return 'Buenos días';
    } elseif ($hora >= 12 && $hora < 18) {
        return 'Buenas tardes';
    } else {
        return 'Buenas noches';
    }
}

// Función para generar alertas del sistema
function generarAlertas($stats) {
    $alertas = [];
    
    // Alerta productos sin stock
    if (($stats['productos']['sin_stock'] ?? 0) > 0) {
        $alertas[] = [
            'tipo' => 'danger',
            'icono' => 'fas fa-exclamation-triangle',
            'titulo' => 'Productos sin stock',
            'mensaje' => "Hay {$stats['productos']['sin_stock']} producto(s) sin stock disponible",
            'enlace' => '?slug=productos&filter=sin_stock'
        ];
    }
    
    // Alerta productos con bajo stock
    if (($stats['productos']['bajo_stock'] ?? 0) > 0) {
        $alertas[] = [
            'tipo' => 'warning',
            'icono' => 'fas fa-exclamation-circle',
            'titulo' => 'Productos con bajo stock',
            'mensaje' => "Hay {$stats['productos']['bajo_stock']} producto(s) con stock bajo",
            'enlace' => '?slug=productos&filter=bajo_stock'
        ];
    }
    
    // Alerta usuarios bloqueados (se puede implementar después)
    // if (($stats['usuarios']['bloqueados'] ?? 0) > 0) {
    //     $alertas[] = [
    //         'tipo' => 'info',
    //         'icono' => 'fas fa-user-lock',
    //         'titulo' => 'Usuarios bloqueados',
    //         'mensaje' => "Hay {$stats['usuarios']['bloqueados']} usuario(s) bloqueado(s)",
    //         'enlace' => '?slug=usuarios&filter=bloqueados'
    //     ];
    // }
    
    return $alertas;
}

// Renderizar