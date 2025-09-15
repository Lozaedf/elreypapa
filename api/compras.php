<?php
/**
 * API de Compras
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
include_once '../models/Compra.php';
include_once '../models/Proveedor.php';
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
    $compraModel = new Compra();
    
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'stats':
                    $estadisticas = $compraModel->obtenerEstadisticas();
                    sendResponse(true, 'Estadísticas de compras', $estadisticas);
                    break;
                    
                case 'por_proveedor':
                    $proveedorId = (int)($_GET['proveedor_id'] ?? 0);
                    if ($proveedorId <= 0) {
                        sendResponse(false, 'ID de proveedor requerido');
                    }
                    
                    $compras = $compraModel->obtenerPorProveedor($proveedorId);
                    sendResponse(true, 'Compras por proveedor', $compras);
                    break;
                    
                case 'por_fechas':
                    $fechaInicio = $_GET['fecha_inicio'] ?? '';
                    $fechaFin = $_GET['fecha_fin'] ?? '';
                    
                    if (empty($fechaInicio) || empty($fechaFin)) {
                        sendResponse(false, 'Fechas de inicio y fin son requeridas');
                    }
                    
                    $compras = $compraModel->obtenerPorFechas($fechaInicio, $fechaFin);
                    sendResponse(true, 'Compras por fechas', $compras);
                    break;
                    
                case 'detalles':
                    if (!$id) {
                        sendResponse(false, 'ID de compra requerido');
                    }
                    
                    $detalles = $compraModel->obtenerDetalles($id);
                    sendResponse(true, 'Detalles de compra', $detalles);
                    break;
                    
                default:
                    if ($id) {
                        $compra = $compraModel->obtenerPorId($id);
                        if ($compra) {
                            sendResponse(true, 'Compra encontrada', $compra);
                        } else {
                            sendResponse(false, 'Compra no encontrada');
                        }
                    } else {
                        $filtros = [];
                        if (isset($_GET['estado'])) {
                            $filtros['c.estado'] = $_GET['estado'];
                        }
                        if (isset($_GET['proveedor'])) {
                            $filtros['c.proveedor_id'] = (int)$_GET['proveedor'];
                        }
                        
                        $compras = $compraModel->obtenerTodos($filtros);
                        sendResponse(true, 'Lista de compras', $compras);
                    }
                    break;
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($action) {
                case 'cambiar_estado':
                    if (!$id) {
                        sendResponse(false, 'ID de compra requerido');
                    }
                    
                    $estado = $input['estado'] ?? '';
                    if (empty($estado)) {
                        sendResponse(false, 'Estado requerido');
                    }
                    
                    $resultado = $compraModel->cambiarEstado($id, $estado);
                    sendResponse($resultado['success'], $resultado['message']);
                    break;
                    
                default:
                    if (empty($input['proveedor_id']) || empty($input['fecha_compra']) || empty($input['detalles'])) {
                        sendResponse(false, 'Proveedor, fecha y productos son requeridos');
                    }
                    
                    $resultado = $compraModel->crear($input);
                    sendResponse($resultado['success'], $resultado['message'], $resultado);
                    break;
            }
            break;
            
        case 'PUT':
            if (!$id) {
                sendResponse(false, 'ID de compra requerido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $resultado = $compraModel->actualizar($id, $input);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        case 'DELETE':
            if (!$id) {
                sendResponse(false, 'ID de compra requerido');
            }
            
            $resultado = $compraModel->eliminar($id);
            sendResponse($resultado['success'], $resultado['message']);
            break;
            
        default:
            sendResponse(false, 'Método no permitido');
            break;
    }
    
} catch (Exception $e) {
    logMessage("Error en API Compras: " . $e->getMessage(), 'ERROR');
    sendResponse(false, 'Error interno del servidor');
}