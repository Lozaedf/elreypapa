<?php
/**
 * El Rey Papas - Sistema de Gestión
 * Router Principal
 */

session_start();

// Incluir configuración
include 'env.php';

// Incluir librerías
include 'libraries/Palta/Palta.php';

// Incluir modelos
include 'models/DBAbstract.php';
include 'models/Usuario.php';
include 'models/Producto.php';
include 'models/Categoria.php';
include 'models/Proveedor.php';
include 'models/Cliente.php';
include 'models/Compra.php';
include 'models/Venta.php';

// Función para verificar autenticación
function verificarAuth($requiereAuth = true) {
    if ($requiereAuth && !isset($_SESSION['usuario_id'])) {
        header("Location: ?slug=login");
        exit;
    }
}

// Obtener la sección solicitada
$section = isset($_GET["slug"]) ? $_GET['slug'] : 'login';

// Rutas que no requieren autenticación
$rutasPublicas = ['login', 'error'];

// Verificar autenticación
if (!in_array($section, $rutasPublicas)) {
    verificarAuth();
}

// Si el usuario está logueado y intenta ir a login, redirigir al dashboard
if (isset($_SESSION['usuario_id']) && $section === 'login') {
    header("Location: ?slug=dashboard");
    exit;
}

// Mapeo de rutas a controladores
$rutasControladores = [
    'login' => 'loginController',
    'logout' => 'logoutController',
    'dashboard' => 'dashboardController',
    'productos' => 'productosController',
    'productos-form' => 'productoFormController',
    'categorias' => 'categoriasController',
    'categorias-form' => 'categoriaFormController',
    'proveedores' => 'proveedoresController',
    'proveedores-form' => 'proveedorFormController',
    'clientes' => 'clientesController',
    'clientes-form' => 'clienteFormController',
    'compras' => 'comprasController',
    'compras-form' => 'compraFormController',
    'ventas' => 'ventasController',
    'ventas-form' => 'ventaFormController',
    'usuarios' => 'usuariosController',
    'usuarios-form' => 'usuarioFormController',
    'perfil' => 'perfilController',
    'error' => 'errorController'
];

// Determinar el controlador a usar
$controlador = isset($rutasControladores[$section]) ? $rutasControladores[$section] : 'errorController';

// Verificar que el archivo del controlador exista
$archivoControlador = 'controllers/' . $controlador . '.php';
if (!file_exists($archivoControlador)) {
    $section = "error";
    $archivoControlador = 'controllers/errorController.php';
}

// Incluir y ejecutar el controlador
include $archivoControlador;
?>