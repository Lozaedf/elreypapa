<?php
/**
 * API de Productos
 * El Rey Papas
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

session_start();
include_once '../env.php';
include_once '../models/DBAbstract.php';
include_once '../models/Producto.php';
include_once '../models/Categoria.php';
include_once '../models/Proveedor.php';

// Función para enviar respuesta JSON
function sendResponse($success, $message = '', $data = null) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Verificar autenticación
if (!isset($_SESSION['usuario_id'])) {
    sendResponse(false, 'No autorizado');
}

// Obtener método y parámetros
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? '';

try {
    $productoModel = new Producto();
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'search':
                    $termino = $_GET['q'] ?? '';
                    $limite = (int)($_GET['limit'] ?? 50);
                    
                    if (empty($termino)) {
                        sendResponse(false, 'Término de búsqueda requerido');
                    }
                    
                    $productos = $productoModel->buscar($termino, $limite);
                    sendResponse(true, 'Productos encontrados', $productos);
                    break;
                    
                case 'bajo_stock':
                    $limite = (int)($_GET['limit'] ?? 20);
                    $productos = $productoModel->obtenerBajoStock($limite);
                    sendResponse(true, 'Productos con bajo stock', $productos);
                    break;
                    
                case 'sin_stock':
                    $productos = $productoModel->obtenerSinStock();
                    sendResponse(true, 'Productos sin stock', $productos);
                    break;
                    
                case 'stats':
                    $estadisticas = $productoModel->obtenerEstadisticas();
                    sendResponse(true, 'Estadísticas de productos', $estadisticas);
                    break;
                    
                case 'por_categoria':
                    $categoriaId = (int)($_GET['categoria_id'] ?? 0);
                    if ($categoriaId <= 0) {
                        sendResponse(false, 'ID de categoría requerido');
                    }
                    
                    $productos = $productoModel->obtenerTodos(['p.categoria_id' => $categoriaId]);
                    sendResponse(true, 'Productos por categoría', $productos);
                    break;
                    
                default:
                    if ($id) {
                        $producto = $productoModel->obtenerPorId($id);
                        if ($producto) {
                            sendResponse(true, 'Producto encontrado', $producto);
                        } else {
                            sendResponse(false, 'Producto no encontrado');
                        }
                    } else {
                        $filtros = [];
                        if (isset($_GET['estado'])) {
                            $filtros['p.estado'] = (int)$_GET['estado'];
                        }
                        if (isset($_GET['categoria'])) {
                            $filtros['p.categoria_id'] = (int)$_GET['categoria'];
                        }
                        if (isset($_GET['proveedor'])) {
                            $filtros['p.proveedor_id'] = (int)$_GET['proveedor'];
                        }
                        
                        $productos = $productoModel->obtenerTodos($filtros);
                        sendResponse(true, 'Lista de productos', $productos);
                    }
                    break;
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($action) {
                case 'actualizar_stock':
                    if (!$id) {
                        sendResponse(false, 'ID de producto requerido');
                    }
                    
                    $nuevoStock = $input['stock'] ?? null;
                    $motivo = $input['motivo'] ?? 'Ajuste API';
                    
                    if ($nuevoStock === null) {
                        sendResponse(false, 'Stock requerido');
                    }
                    
                    $resultado = $productoModel->actualizarStock($id, (int)$nuevoStock, $motivo);
                    sendResponse($resultado['success'], $resultado['message']);
                    break;
                    
                default:
                    if (empty($input['codigo']) || empty($input['nombre'])) {
                        sendResponse(false, 'Código y nombre son requeridos');
                    }
                    
                    $resultado = $productoModel->crear($input);
                    sendResponse($resultado['success'], $resultado['message'], $resultado);
                    break;
            }
            break;
            
        case 'PUT':
            if (!$id) {
                sendResponse(false, 'ID de producto requerido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $resultado = $productoModel->actualizar($id, $input);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        case 'DELETE':
            if (!$id) {
                sendResponse(false, 'ID de producto requerido');
            }
            
            $resultado = $productoModel->eliminar($id);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        default:
            sendResponse(false, 'Método no permitido');
            break;
    }
    
} catch (Exception $e) {
    logMessage("Error en API Productos: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Error interno del servidor');
}