<?php
/**
 * API de Ventas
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
include_once '../models/Venta.php';
include_once '../models/Cliente.php';
include_once '../models/Producto.php';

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
    $ventaModel = new Venta();
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'stats':
                    $estadisticas = $ventaModel->obtenerEstadisticas();
                    sendResponse(true, 'Estadísticas de ventas', $estadisticas);
                    break;
                    
                case 'reporte':
                    $fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
                    $fechaFin = $_GET['fecha_fin'] ?? date('Y-m-d');
                    
                    $reporte = $ventaModel->obtenerReportePorPeriodo($fechaInicio, $fechaFin);
                    sendResponse(true, 'Reporte de ventas', $reporte);
                    break;
                    
                case 'productos_mas_vendidos':
                    $limite = (int)($_GET['limit'] ?? 10);
                    $productos = $ventaModel->obtenerProductosMasVendidos($limite);
                    sendResponse(true, 'Productos más vendidos', $productos);
                    break;
                    
                case 'por_cliente':
                    $clienteId = (int)($_GET['cliente_id'] ?? 0);
                    if ($clienteId <= 0) {
                        sendResponse(false, 'ID de cliente requerido');
                    }
                    
                    $ventas = $ventaModel->obtenerPorCliente($clienteId);
                    sendResponse(true, 'Ventas por cliente', $ventas);
                    break;
                    
                case 'por_fechas':
                    $fechaInicio = $_GET['fecha_inicio'] ?? '';
                    $fechaFin = $_GET['fecha_fin'] ?? '';
                    
                    if (empty($fechaInicio) || empty($fechaFin)) {
                        sendResponse(false, 'Fechas de inicio y fin son requeridas');
                    }
                    
                    $ventas = $ventaModel->obtenerPorFechas($fechaInicio, $fechaFin);
                    sendResponse(true, 'Ventas por fechas', $ventas);
                    break;
                    
                case 'verificar_stock':
                    $input = json_decode(file_get_contents('php://input'), true);
                    $productos = $input['productos'] ?? [];
                    
                    if (empty($productos)) {
                        sendResponse(false, 'Lista de productos requerida');
                    }
                    
                    $productoModel = new Producto();
                    $stockInsuficiente = [];
                    
                    foreach ($productos as $item) {
                        $producto = $productoModel->obtenerPorId($item['producto_id']);
                        if (!$producto || $producto['stock'] < $item['cantidad']) {
                            $stockInsuficiente[] = [
                                'producto_id' => $item['producto_id'],
                                'nombre' => $producto['nombre'] ?? 'Producto no encontrado',
                                'stock_disponible' => $producto['stock'] ?? 0,
                                'cantidad_solicitada' => $item['cantidad']
                            ];
                        }
                    }
                    
                    if (empty($stockInsuficiente)) {
                        sendResponse(true, 'Stock disponible para todos los productos');
                    } else {
                        sendResponse(false, 'Stock insuficiente para algunos productos', $stockInsuficiente);
                    }
                    break;
                    
                default:
                    if ($id) {
                        $venta = $ventaModel->obtenerPorId($id);
                        if ($venta) {
                            sendResponse(true, 'Venta encontrada', $venta);
                        } else {
                            sendResponse(false, 'Venta no encontrada');
                        }
                    } else {
                        $filtros = [];
                        if (isset($_GET['estado'])) {
                            $filtros['v.estado'] = $_GET['estado'];
                        }
                        if (isset($_GET['cliente'])) {
                            $filtros['v.cliente_id'] = (int)$_GET['cliente'];
                        }
                        if (isset($_GET['fecha'])) {
                            $filtros['DATE(v.fecha_venta)'] = $_GET['fecha'];
                        }
                        
                        $ventas = $ventaModel->obtenerTodos($filtros);
                        sendResponse(true, 'Lista de ventas', $ventas);
                    }
                    break;
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($action) {
                case 'cambiar_estado':
                    if (!$id) {
                        sendResponse(false, 'ID de venta requerido');
                    }
                    
                    $estado = $input['estado'] ?? '';
                    if (empty($estado)) {
                        sendResponse(false, 'Estado requerido');
                    }
                    
                    $resultado = $ventaModel->cambiarEstado($id, $estado);
                    sendResponse($resultado['success'], $resultado['message']);
                    break;
                    
                case 'venta_rapida':
                    // Venta rápida para POS
                    if (empty($input['detalles'])) {
                        sendResponse(false, 'Productos requeridos');
                    }
                    
                    $datos = [
                        'cliente_id' => $input['cliente_id'] ?? null,
                        'fecha_venta' => date('Y-m-d'),
                        'descuento' => $input['descuento'] ?? 0,
                        'impuestos' => $input['impuestos'] ?? 0,
                        'metodo_pago' => $input['metodo_pago'] ?? 'Efectivo',
                        'estado' => 'Completada',
                        'observaciones' => $input['observaciones'] ?? '',
                        'detalles' => $input['detalles']
                    ];
                    
                    $resultado = $ventaModel->crear($datos);
                    sendResponse($resultado['success'], $resultado['message'], $resultado);
                    break;
                    
                default:
                    if (empty($input['fecha_venta']) || empty($input['detalles'])) {
                        sendResponse(false, 'Fecha y productos son requeridos');
                    }
                    
                    $resultado = $ventaModel->crear($input);
                    sendResponse($resultado['success'], $resultado['message'], $resultado);
                    break;
            }
            break;
            
        case 'PUT':
            if (!$id) {
                sendResponse(false, 'ID de venta requerido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $resultado = $ventaModel->actualizar($id, $input);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        case 'DELETE':
            if (!$id) {
                sendResponse(false, 'ID de venta requerido');
            }
            
            $resultado = $ventaModel->eliminar($id);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        default:
            sendResponse(false, 'Método no permitido');
            break;
    }
    
} catch (Exception $e) {
    logMessage("Error en API Ventas: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Error interno del servidor');
}